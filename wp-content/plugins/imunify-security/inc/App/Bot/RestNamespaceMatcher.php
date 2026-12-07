<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Exempt REST API calls whose route WordPress will serve from under an allowed route prefix.
 *
 * @since 4.1.3
 */
class RestNamespaceMatcher implements AllowlistMatcher {

	/**
	 * Allowed route prefixes, lower-case, one or more segments each ending in a slash.
	 *
	 * @var string[]
	 */
	private $namespaces = array();

	/**
	 * Finds the route WordPress will serve.
	 *
	 * @var RestRouteResolver
	 */
	private $routes;

	/**
	 * Keep the valid route prefixes, falling back to `wc/` when none remain.
	 *
	 * @param mixed       $namespaces        List of route prefixes such as `atarim/` or `elementor/mcp/`.
	 * @param bool        $pretty_permalinks Whether the permalink_structure option is set.
	 * @param mixed       $form_post         The request's $_POST.
	 * @param string|null $home_path         Path of the home URL, null when unknown.
	 */
	public function __construct( $namespaces, $pretty_permalinks, $form_post = array(), $home_path = null ) {
		if ( is_array( $namespaces ) ) {
			foreach ( $namespaces as $namespace ) {
				if ( ! is_string( $namespace ) ) {
					continue;
				}
				$namespace = strtolower( $namespace );
				// The core REST API is the main scraping surface; no feed may exempt it.
				if ( 0 !== strpos( $namespace, 'wp/' ) && preg_match( '#^(?:[a-z0-9][a-z0-9._-]*/)+$#', $namespace ) ) {
					$this->namespaces[] = $namespace;
				}
			}
		}
		if ( empty( $this->namespaces ) ) {
			$this->namespaces = array( 'wc/' );
		}

		$this->routes = new RestRouteResolver( $pretty_permalinks, $form_post, $home_path );
	}

	/**
	 * The namespaces this matcher allows, after validation and the fallback.
	 *
	 * @since 4.1.4
	 *
	 * @return string[]
	 */
	public function namespaces() {
		return $this->namespaces;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @since 4.1.4
	 */
	public function match( $context ) {
		$route = $this->routes->route( $context );
		// WP_REST_Server matches routes case-insensitively.
		$namespace = null === $route ? null : $this->allowedPrefix( strtolower( $route ) );
		return null === $namespace ? null : new AllowlistMatch( AllowlistType::REST_API, $namespace, AllowlistMatch::SOURCE_IMUNIFY );
	}

	/**
	 * The allowed route prefix a route falls under.
	 *
	 * @since 4.1.4
	 *
	 * @param string $route Lower-case route with a leading slash.
	 * @return string|null
	 */
	private function allowedPrefix( $route ) {
		if ( false !== strpos( $route, '..' ) || false !== strpos( $route, '%2e' ) ) {
			return null;
		}
		$route = rtrim( $route, '/' ) . '/';
		foreach ( $this->namespaces as $namespace ) {
			if ( 0 === strpos( $route, '/' . $namespace ) ) {
				return $namespace;
			}
		}
		return null;
	}
}
