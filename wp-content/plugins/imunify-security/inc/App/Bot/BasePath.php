<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Cuts the folder a site lives in off a request path, so built-in rules match on sites
 * installed in a subfolder too.
 *
 * @since 4.1.4
 */
class BasePath {

	/**
	 * The request path below a base path, compared without letter case like WP::parse_request().
	 *
	 * @param string      $path Request path.
	 * @param string|null $base Base path without a trailing slash, '' at the root, null when unknown.
	 * @return string|null The path below the base ('' for the base itself); the path unchanged when the
	 *                     base is unknown or the root; null when the path is outside the base.
	 */
	public static function relative( $path, $base ) {
		$base = is_string( $base ) ? rtrim( $base, '/' ) : '';
		if ( '' === $base ) {
			return $path;
		}
		if ( 0 === strcasecmp( $path, $base ) ) {
			return '';
		}
		if ( 0 === strncasecmp( $path, $base . '/', strlen( $base ) + 1 ) ) {
			return substr( $path, strlen( $base ) );
		}
		return null;
	}
}
