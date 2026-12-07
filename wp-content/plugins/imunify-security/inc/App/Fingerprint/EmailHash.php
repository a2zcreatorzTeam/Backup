<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * Salted hash prefix of an email address.
 *
 * @since 4.2.0
 */
class EmailHash {

	const LENGTH = 8;

	/**
	 * First 8 hex characters of HMAC-SHA256(salt, lowercase(email)).
	 *
	 * @param string $salt  Per-install salt from the agent.
	 * @param string $email Email address.
	 *
	 * @return string
	 */
	public static function compute( $salt, $email ) {
		return substr( hash_hmac( 'sha256', strtolower( (string) $email ), (string) $salt ), 0, self::LENGTH );
	}
}
