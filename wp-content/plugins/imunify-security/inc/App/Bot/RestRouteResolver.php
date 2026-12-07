<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * The REST route WordPress will serve for a request, from `/wp-json/…`, `/index.php/wp-json/…` or `rest_route`.
 *
 * @since 4.1.4
 */
class RestRouteResolver {

	/**
	 * Whether the site has a permalink structure, so path-based REST URLs route.
	 *
	 * @var bool
	 */
	private $pretty_permalinks;

	/**
	 * Path of the site's home URL ('' on a root site), or null when unknown.
	 *
	 * @var string|null
	 */
	private $home_path;

	/**
	 * The `rest_route` form variable, or null when the form body has none.
	 *
	 * @var mixed
	 */
	private $form_rest_route;

	/**
	 * Whether the form body carries a `rest_route` variable.
	 *
	 * @var bool
	 */
	private $has_form_rest_route;

	/**
	 * Capture what WordPress routes on for this request.
	 *
	 * @param bool        $pretty_permalinks Whether the permalink_structure option is set.
	 * @param mixed       $form_post         The request's $_POST.
	 * @param string|null $home_path         Path of the home URL, null when unknown.
	 */
	public function __construct( $pretty_permalinks, $form_post = array(), $home_path = null ) {
		$this->pretty_permalinks   = (bool) $pretty_permalinks;
		$this->home_path           = is_string( $home_path ) ? $home_path : null;
		$this->has_form_rest_route = is_array( $form_post ) && isset( $form_post['rest_route'] );
		$this->form_rest_route     = $this->has_form_rest_route ? $form_post['rest_route'] : null;
	}

	/**
	 * The route, with a path-based route left percent-encoded as it appears in the URL.
	 *
	 * @param array $context Request context with 'uri' and optionally 'base_path'.
	 * @return string|null Null for a request WordPress does not serve as a REST call.
	 */
	public function route( $context ) {
		$resolved = $this->resolve( $context );
		return null === $resolved ? null : $resolved['route'];
	}

	/**
	 * The route as WordPress serves it: a path-based route is percent-decoded once, like WordPress's parse_str().
	 *
	 * @param array $context Request context with 'uri' and optionally 'base_path'.
	 * @return string|null Null for a request WordPress does not serve as a REST call.
	 */
	public function servedRoute( $context ) {
		$resolved = $this->resolve( $context );
		if ( null === $resolved ) {
			return null;
		}
		return $resolved['from_path'] ? urldecode( $resolved['route'] ) : $resolved['route'];
	}

	/**
	 * Resolve the route and where it came from.
	 *
	 * @param array $context Request context.
	 * @return array|null array( 'route' => string, 'from_path' => bool ), or null.
	 */
	private function resolve( $context ) {
		if ( ! is_array( $context ) || ! isset( $context['uri'] ) || ! is_string( $context['uri'] ) ) {
			return null;
		}
		$uri = $context['uri'];
		// A leading "//" would make parse_url() read the first segment as a host.
		if ( 0 === strpos( $uri, '//' ) ) {
			$uri = '/' . ltrim( $uri, '/' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- pre-WP hot path; wp_parse_url may not be available.
		$path      = (string) parse_url( $uri, PHP_URL_PATH );
		$base_path = $this->home_path;
		if ( null === $base_path ) {
			$base_path = isset( $context['base_path'] ) && is_string( $context['base_path'] ) ? $context['base_path'] : '';
		}
		$path = self::stripBase( $path, $base_path );

		// Without rewrite rules WordPress ignores the path and serves `/wp-json/wc/?p=1` as a post.
		$route = $this->pretty_permalinks ? self::routeFromPath( $path ) : null;
		$lower = strtolower( $path );
		// Elsewhere a rest_route value would turn an ordinary page into an exempt one.
		if ( null === $route && '' !== $lower && '/' !== $lower && '/index.php' !== $lower ) {
			return null;
		}

		$query_route = $this->queryVarRoute( $uri );
		if ( false === $query_route ) {
			return null;
		}
		if ( null !== $query_route ) {
			return array(
				'route'     => $query_route,
				'from_path' => false,
			);
		}
		if ( null === $route ) {
			return null;
		}
		return array(
			'route'     => $route,
			'from_path' => true,
		);
	}

	/**
	 * The route a `rest_route` query or form value selects, as WP::parse_request() lets it replace the permalink route.
	 *
	 * @param string $uri Request URI.
	 * @return string|null|false Null when absent, false when unusable or when query and form disagree.
	 */
	private function queryVarRoute( $uri ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- pre-WP hot path; wp_parse_url may not be available.
		$query = (string) parse_url( $uri, PHP_URL_QUERY );
		$args  = array();
		if ( '' !== $query ) {
			parse_str( $query, $args );
		}
		$in_get = isset( $args['rest_route'] );
		if ( ! $in_get && ! $this->has_form_rest_route ) {
			return null;
		}
		if ( $in_get && $this->has_form_rest_route && $args['rest_route'] !== $this->form_rest_route ) {
			return false;
		}
		$value = $this->has_form_rest_route ? $this->form_rest_route : $args['rest_route'];
		if ( ! is_string( $value ) || '' === $value ) {
			return false;
		}
		return $value;
	}

	/**
	 * The REST route a pretty or PATH_INFO permalink resolves to.
	 *
	 * @param string $path Request path with the base stripped.
	 * @return string|null Route with a leading slash, or null for a non-REST path.
	 */
	private static function routeFromPath( $path ) {
		// Case-sensitive, like the rewrite rules WordPress matches against.
		foreach ( array( '/wp-json', '/index.php/wp-json' ) as $prefix ) {
			if ( $prefix === $path ) {
				return '/';
			}
			if ( 0 === strpos( $path, $prefix . '/' ) ) {
				return substr( $path, strlen( $prefix ) );
			}
		}
		return null;
	}

	/**
	 * Strip the base path case-insensitively on a segment boundary, as WP::parse_request() does.
	 *
	 * @param string $path      Request path.
	 * @param string $base_path Subdirectory, '' on a root install.
	 * @return string
	 */
	private static function stripBase( $path, $base_path ) {
		$base_path = rtrim( $base_path, '/' );
		if ( '' === $base_path || '/' !== $base_path[0] ) {
			return $path;
		}
		if ( 0 === strcasecmp( $path, $base_path ) ) {
			return '';
		}
		if ( 0 === strncasecmp( $path, $base_path . '/', strlen( $base_path ) + 1 ) ) {
			return substr( $path, strlen( $base_path ) );
		}
		return $path;
	}

	/**
	 * Whether a request carries a `rest_route` query or form variable, which makes
	 * WP::parse_request() serve it as REST whatever its path is.
	 *
	 * @since 4.1.4
	 *
	 * @param string $uri       Request URI.
	 * @param mixed  $form_post $_POST snapshot.
	 * @return bool
	 */
	public static function carriesRestRoute( $uri, $form_post ) {
		if ( is_array( $form_post ) && isset( $form_post['rest_route'] ) ) {
			return true;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- pre-WP hot path; wp_parse_url may not be available.
		$query = (string) parse_url( $uri, PHP_URL_QUERY );
		if ( '' === $query ) {
			return false;
		}
		parse_str( $query, $args );
		return isset( $args['rest_route'] );
	}

	/**
	 * Whether this request carries a `rest_route` query or form variable.
	 *
	 * @since 4.1.4
	 *
	 * @param array $context Request context with 'uri'.
	 * @return bool
	 */
	public function requestCarriesRestRoute( $context ) {
		if ( $this->has_form_rest_route ) {
			return true;
		}
		return is_array( $context ) && isset( $context['uri'] ) && is_string( $context['uri'] )
			&& self::carriesRestRoute( $context['uri'], array() );
	}
}
