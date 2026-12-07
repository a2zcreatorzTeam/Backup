<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * Registers the plugin's WP-CLI commands.
 *
 * @since 4.2.0
 */
class CommandRegistrar {

	/**
	 * Register the commands when running under WP-CLI; outside it this costs one constant check.
	 *
	 * @param bool|null     $isCli      Whether WP-CLI is running; detected when null.
	 * @param callable|null $addCommand Registers a command; WP_CLI::add_command() by default.
	 *
	 * @return void
	 */
	public static function register( $isCli = null, $addCommand = null ) {
		if ( null === $isCli ) {
			$isCli = defined( 'WP_CLI' ) && WP_CLI;
		}
		// On a partly copied plugin WP-CLI would refuse the missing class and end every run with exit 1.
		if ( ! $isCli || ! class_exists( FingerprintCommand::class ) ) {
			return;
		}
		if ( null === $addCommand ) {
			if ( ! class_exists( 'WP_CLI' ) ) {
				return;
			}
			$addCommand = array( 'WP_CLI', 'add_command' );
		}

		call_user_func(
			$addCommand,
			'imunify-security fingerprint',
			FingerprintCommand::class,
			array( 'shortdesc' => 'Print the privileged state of the site as JSON between marker lines.' )
		);
	}
}
