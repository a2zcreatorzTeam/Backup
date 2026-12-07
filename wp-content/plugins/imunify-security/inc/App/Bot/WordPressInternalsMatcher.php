<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Allowlist WordPress's own loopback / discovery traffic.
 *
 * Matches three things:
 *   - PHP's DOING_CRON constant (wp-cron invoked as an HTTP loopback).
 *   - wp-cron.php URI (catches installs that run cron over HTTP without
 *     the constant being set before mu-plugins load).
 *   - /wp-json/* — REST API discovery + versioned endpoints that WP's
 *     own code polls at boot.
 *   - /wp-admin/admin-ajax.php?action=health-check-* — the Site Health
 *     tool's own probes.
 *
 * UA is intentionally not inspected: a WP install may run cron through
 * any client. IP is not inspected either — loopback-vs-external is not
 * reliable on managed hosts that proxy wp-cron through the frontend.
 *
 * @since 4.0.0
 */
class WordPressInternalsMatcher implements AllowlistMatcher {

	/**
	 * Whether PHP's DOING_CRON constant is defined and truthy.
	 *
	 * @var bool
	 */
	private $doing_cron;

	/**
	 * Path of the home URL, below which the REST API root lives; null when unknown.
	 *
	 * @var string|null
	 */
	private $home_path;

	/**
	 * Path of the site URL, the folder WordPress lives in (wp-cron.php, wp-admin); null when unknown.
	 *
	 * @var string|null
	 */
	private $site_path;

	/**
	 * Which REST route WordPress will serve, so the REST root rule covers only the REST index; null when unknown.
	 *
	 * @var RestRouteResolver|null
	 */
	private $routes;

	/**
	 * Capture the DOING_CRON state for the lifetime of this request.
	 *
	 * @since 4.1.4 $home_path, $site_path and $routes.
	 *
	 * @param bool                   $doing_cron Pass the return of defined('DOING_CRON')&&DOING_CRON.
	 * @param string|null            $home_path  Path of the home URL, '' on a root site, null when unknown.
	 * @param string|null            $site_path  Path of the site URL, '' when WordPress lives at the root, null when unknown.
	 * @param RestRouteResolver|null $routes     The request's REST routing; without it the REST root rule never matches.
	 */
	public function __construct( $doing_cron, $home_path = null, $site_path = null, $routes = null ) {
		$this->doing_cron = (bool) $doing_cron;
		$this->home_path  = is_string( $home_path ) ? $home_path : null;
		$this->site_path  = is_string( $site_path ) ? $site_path : null;
		$this->routes     = $routes instanceof RestRouteResolver ? $routes : null;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @since 4.1.4
	 */
	public function match( $context ) {
		$rule = $this->matchedRule( $context );
		return null === $rule ? null : new AllowlistMatch( AllowlistType::WP_INTERNAL, $rule, AllowlistMatch::SOURCE_IMUNIFY );
	}

	/**
	 * The built-in rule the request falls under.
	 *
	 * @since 4.1.4
	 *
	 * @param array $context Request context.
	 * @return string|null
	 */
	private function matchedRule( $context ) {
		if ( $this->doing_cron ) {
			return '/wp-cron.php';
		}
		if ( ! is_array( $context ) || ! isset( $context['uri'] ) || ! is_string( $context['uri'] ) ) {
			return null;
		}
		$uri = $context['uri'];
		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- pre-WP hot path; wp_parse_url may not be available.
		$raw      = (string) parse_url( $uri, PHP_URL_PATH );
		$site_rel = BasePath::relative( $raw, $this->site_path );
		$home_rel = BasePath::relative( $raw, $this->home_path );
		$path     = null === $home_rel ? null : strtolower( $home_rel );
		// The script rules need the exact file name: on a case-sensitive file system
		// /WP-CRON.PHP is no file, so the front controller serves it, rest_route included.
		$script = null === $site_rel || ( null !== $this->routes && $this->routes->requestCarriesRestRoute( $context ) )
			? null
			: $site_rel;

		// wp-cron.php sits in the folder WordPress lives in. Anchor the match
		// so an attacker can't bypass classification with a request to
		// /anything/wp-cron.php or /wp-cron.php.evil.
		if ( '/wp-cron.php' === $script ) {
			return '/wp-cron.php';
		}
		// Only allowlist the REST API discovery root. The full
		// `/wp-json/...` tree is the primary scraping surface for AI
		// crawlers — letting `/wp-json/wp/v2/posts` etc. bypass
		// classification would defeat the feature. Per-namespace
		// exemptions (e.g. WooCommerce's /wp-json/wc/) are the job of
		// RestNamespaceMatcher later in the chain.
		// Plain permalinks ignore the path, and rest_route replaces it, so ask the router;
		// without one the rule fails closed.
		if ( ( '/wp-json' === $path || '/wp-json/' === $path )
			&& null !== $this->routes && '/' === $this->routes->servedRoute( $context ) ) {
			return '/wp-json';
		}
		if ( '/wp-admin/admin-ajax.php' === $script ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- pre-WP hot path; wp_parse_url may not be available.
			$query = (string) parse_url( $uri, PHP_URL_QUERY );
			if ( '' !== $query ) {
				parse_str( $query, $args );
				if ( isset( $args['action'] )
					&& is_string( $args['action'] )
					&& in_array( $args['action'], self::healthCheckActions(), true ) ) {
					return '/wp-admin/admin-ajax.php?action=' . $args['action'];
				}
			}
		}
		return null;
	}

	/**
	 * Enumerated set of WordPress Site Health AJAX action names that we
	 * allowlist on `/wp-admin/admin-ajax.php`.
	 *
	 * Strict enumeration — not a `health-check*` prefix match — because a
	 * loose prefix lets a bot reach `?action=health-check-anything` and
	 * bypass classification on any plugin that registers an action with
	 * that prefix. Trade-off: a future WP version that adds a new
	 * `health-check-*` action will surface as benign rate-limit hits on
	 * Site Health probes until this list is refreshed; an obvious,
	 * fixable failure mode beats an invisible bypass.
	 *
	 * Sources covered (WP core + the older Site Health plugin
	 * actions WP merged or kept aliases for):
	 *   - wp-admin/includes/class-wp-site-health.php (5.2+)
	 *   - the legacy `health-check-test-*` synonyms
	 *
	 * @return array
	 */
	private static function healthCheckActions() {
		return array(
			// WP core (5.2+).
			'health-check-site-status',
			'health-check-site-status-result',
			'health-check-loopback-requests',
			'health-check-dotorg-communication',
			'health-check-background-updates',
			// Legacy / Site Health plugin synonyms still wired for back-compat.
			'health-check-test-loopback-requests',
			'health-check-test-rest-availability',
			'health-check-test-php-default-timezone',
			'health-check-test-https-status',
			'health-check-test-debug-enabled',
		);
	}
}
