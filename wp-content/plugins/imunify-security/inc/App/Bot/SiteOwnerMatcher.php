<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Exempt requests the site owner allowlisted by REST route, path or user agent.
 *
 * Site-owner IP entries are not here: they belong to the IP step, which runs before the honeypot.
 *
 * @since 4.1.4
 */
class SiteOwnerMatcher implements AllowlistMatcher {

	/**
	 * The site owner's entries.
	 *
	 * @var SiteAllowlist
	 */
	private $allowlist;

	/**
	 * Finds the route WordPress will serve.
	 *
	 * @var RestRouteResolver
	 */
	private $routes;

	/**
	 * Whether the form body carries a `rest_route` variable, which makes WordPress serve any path as REST.
	 *
	 * @var bool
	 */
	private $has_form_rest_route;

	/**
	 * Path of the current site's home URL, '' on a root site.
	 *
	 * @var string
	 */
	private $home_path;

	/**
	 * Path of the site URL, where WordPress itself lives; '' at the root.
	 *
	 * @var string
	 */
	private $site_path;

	/**
	 * Wire the matcher for one request.
	 *
	 * @param SiteAllowlist     $allowlist The site owner's entries.
	 * @param RestRouteResolver $routes    Route resolver for this request.
	 * @param mixed             $form_post The request's $_POST.
	 * @param string|null       $home_path Path of the current site's home URL.
	 * @param string|null       $site_path Path of the site URL.
	 */
	public function __construct( SiteAllowlist $allowlist, RestRouteResolver $routes, $form_post, $home_path, $site_path ) {
		$this->allowlist           = $allowlist;
		$this->routes              = $routes;
		$this->has_form_rest_route = is_array( $form_post ) && isset( $form_post['rest_route'] );
		$this->home_path           = is_string( $home_path ) ? $home_path : '';
		$this->site_path           = is_string( $site_path ) ? $site_path : '';
	}

	/**
	 * {@inheritdoc}
	 */
	public function match( $context ) {
		if ( ! is_array( $context ) ) {
			return null;
		}
		$route = $this->routes->servedRoute( $context );
		// WordPress registers every route with a leading slash, so it serves nothing else.
		if ( null !== $route && 0 === strpos( $route, '/' ) ) {
			$match = $this->allowlist->matchRestRoute( $route );
			if ( null !== $match ) {
				return $match;
			}
		}
		if ( ! $this->has_form_rest_route && isset( $context['uri'] ) && is_string( $context['uri'] ) ) {
			$script_name = isset( $context['script_name'] ) && is_string( $context['script_name'] ) ? $context['script_name'] : null;
			$match       = $this->allowlist->matchPath( $context['uri'], $this->home_path, $script_name, $this->site_path );
			if ( null !== $match ) {
				return $match;
			}
		}
		return $this->allowlist->matchUserAgent( isset( $context['ua'] ) ? $context['ua'] : '' );
	}
}
