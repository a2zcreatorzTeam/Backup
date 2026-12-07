<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Defender;

use CloudLinux\Imunify\App\Debug;
use CloudLinux\Imunify\Vendor\Imunify\Waf\Contract\ErrorReporterInterface;

/**
 * Sends WAF engine errors to Sentry through the plugin's error handler.
 *
 * Engine errors can fire on every request, so each error code passes the
 * hourly throttle, and one request sends at most a few of them.
 */
class DebugErrorReporter implements ErrorReporterInterface {

	/** Bounds blocking sends per request; above the number of broken patterns one site's rule set can realistically hit. */
	const MAX_REPORTS_PER_REQUEST = 5;

	/**
	 * Reports already sent; static, so the budget lasts one request on a per-request SAPI.
	 *
	 * @var int
	 */
	private static $reportsThisRequest = 0;

	/**
	 * Report an engine error.
	 *
	 * @param string $code    Stable error code; the throttle key.
	 * @param string $message Message.
	 * @param array  $context Extra data; a "fingerprint" entry is passed to Sentry as is.
	 *
	 * @return void
	 */
	public function report( $code, $message, array $context = array() ) {
		// Codes the cap skips keep their hourly slot, so they surface on a later request.
		if ( self::$reportsThisRequest >= self::MAX_REPORTS_PER_REQUEST ) {
			return;
		}

		if ( ! function_exists( 'do_action' ) || ! Debug::throttleGate( $code ) ) {
			return;
		}

		++self::$reportsThisRequest;

		$extra = isset( $context['fingerprint'] )
			? $context
			: array(
				'fingerprint' => array( $code ),
				'context'     => $context,
			);

		do_action( 'imunify_security_set_error', E_WARNING, $message, __FILE__, __LINE__, $extra );
	}
}
