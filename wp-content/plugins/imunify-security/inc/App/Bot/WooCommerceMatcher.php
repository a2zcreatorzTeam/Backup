<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Allowlist WooCommerce storefront and gateway traffic.
 *
 * The matcher is intentionally permissive: false positives here mean
 * one more allowed request (acceptable), false negatives mean a broken
 * checkout or a dropped payment-gateway callback (never acceptable).
 *
 * Detection is URI-based:
 *   - /cart/ and /checkout/ catch the default WC page slugs. Stores
 *     that rename these pages only lose allowlisting on the renamed
 *     slug, which still funnels to the same wc-ajax endpoints and
 *     stays allowlisted via those.
 *   - The WC REST namespace (/wp-json/wc/) is RestNamespaceMatcher's job.
 *   - ?wc-ajax= and ?wc-api= are accepted ONLY at the site root
 *     (`/`, empty path, or `/index.php`). WooCommerce dispatches
 *     both of these query-arg endpoints from the front controller
 *     at the root, so any other path carrying the same query is a
 *     bypass attempt — typical patterns include
 *     `/imunify-bot-check?wc-ajax=x` to dodge the honeypot or
 *     `/wp-json/wp/v2/posts?wc-ajax=x` to scrape under the WC alibi.
 *     Restricting these to the root preserves Stripe/PayPal/Square
 *     callback delivery (which always POST to the root) and the WC
 *     front-end's own AJAX bus, while closing the bypass.
 *   - ?add-to-cart= is accepted only at the site root for the same
 *     reason; non-root product-permalink variants
 *     (`/product/widget/?add-to-cart=42`) still classify normally
 *     and rely on browser-UA → HUMAN to skip the rate limiter.
 *     This favours catching scrapers that append ?add-to-cart=N to
 *     arbitrary URLs over a marginal allowlisting convenience for
 *     the rare bot-UA add-to-cart callback.
 *
 * UA is not inspected — a gateway callback comes from the gateway's
 * servers with arbitrary (often undocumented) UAs.
 *
 * @since 4.0.0
 */
class WooCommerceMatcher implements AllowlistMatcher {

	/**
	 * Path of the home URL, the folder the shop pages live in; null when unknown.
	 *
	 * @var string|null
	 */
	private $home_path;

	/**
	 * The $_POST snapshot, for a `rest_route` form variable.
	 *
	 * @var array
	 */
	private $form_post;

	/**
	 * Whether the site has a permalink structure; without one WordPress ignores the path.
	 *
	 * @var bool
	 */
	private $pretty_permalinks;

	/**
	 * Set up for a site.
	 *
	 * @since 4.1.4
	 *
	 * @param string|null $home_path         Path of the home URL, '' on a root site, null when unknown.
	 * @param array       $form_post         $_POST snapshot for this request.
	 * @param bool        $pretty_permalinks Whether the site has a permalink structure.
	 */
	public function __construct( $home_path = null, $form_post = array(), $pretty_permalinks = true ) {
		$this->home_path         = is_string( $home_path ) ? $home_path : null;
		$this->form_post         = is_array( $form_post ) ? $form_post : array();
		$this->pretty_permalinks = (bool) $pretty_permalinks;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @since 4.1.4
	 */
	public function match( $context ) {
		$rule = $this->matchedRule( $context );
		return null === $rule ? null : new AllowlistMatch( AllowlistType::WOOCOMMERCE, $rule, AllowlistMatch::SOURCE_IMUNIFY );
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
		if ( ! is_array( $context ) || ! isset( $context['uri'] ) || ! is_string( $context['uri'] ) ) {
			return null;
		}
		$uri = $context['uri'];
		// WordPress would serve the request as REST, not as the shop page.
		if ( RestRouteResolver::carriesRestRoute( $uri, $this->form_post ) ) {
			return null;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- pre-WP hot path; wp_parse_url may not be available.
		$path = BasePath::relative( (string) parse_url( $uri, PHP_URL_PATH ), $this->home_path );
		if ( null === $path ) {
			return null;
		}
		$path = strtolower( $path );

		// Without rewrite rules WordPress ignores the path, so /cart/?p=123 serves post 123.
		if ( $this->pretty_permalinks && ( 0 === strpos( $path, '/cart/' ) || '/cart' === $path ) ) {
			return '/cart';
		}
		if ( $this->pretty_permalinks && ( 0 === strpos( $path, '/checkout/' ) || '/checkout' === $path ) ) {
			return '/checkout';
		}

		// Query-param allowlist is only valid at the site root — see
		// class docblock for the bypass rationale.
		if ( '' !== $path && '/' !== $path && '/index.php' !== $path ) {
			return null;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- pre-WP hot path; wp_parse_url may not be available.
		$query = (string) parse_url( $uri, PHP_URL_QUERY );
		if ( '' === $query ) {
			return null;
		}
		parse_str( $query, $args );
		foreach ( array( 'add-to-cart', 'wc-ajax', 'wc-api' ) as $name ) {
			if ( isset( $args[ $name ] ) ) {
				return '?' . $name;
			}
		}
		return null;
	}
}
