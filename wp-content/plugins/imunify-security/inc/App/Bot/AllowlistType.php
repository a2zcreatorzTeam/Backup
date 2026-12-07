<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Allowlist match types: what let a request through the allowlist. The value
 * is recorded in the `bot` field of WHITELISTED stats rows.
 *
 * @since 4.1.4
 */
class AllowlistType {

	const IP          = 'ip';
	const USER_AGENT  = 'user_agent';
	const REST_API    = 'rest_api';
	const PATH        = 'path';
	const WP_INTERNAL = 'wp_internal';
	const WOOCOMMERCE = 'woocommerce';
	const SAME_SERVER = 'same_server';

	/**
	 * Human-readable label for a match type. Unknown values fall back to the
	 * raw identifier.
	 *
	 * @param string $type Match type.
	 * @return string
	 */
	public static function label( $type ) {
		$map = array(
			self::IP          => __( 'IP address', 'imunify-security' ),
			self::USER_AGENT  => __( 'User agent', 'imunify-security' ),
			self::REST_API    => __( 'REST API route', 'imunify-security' ),
			self::PATH        => __( 'Path', 'imunify-security' ),
			self::WP_INTERNAL => __( 'WordPress internals', 'imunify-security' ),
			self::WOOCOMMERCE => __( 'WooCommerce', 'imunify-security' ),
			self::SAME_SERVER => __( 'This server', 'imunify-security' ),
		);
		return isset( $map[ $type ] ) ? $map[ $type ] : (string) $type;
	}
}
