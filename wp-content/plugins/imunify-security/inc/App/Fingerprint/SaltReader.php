<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * Reads the per-install salt that the agent pipes to the command.
 *
 * @since 4.2.0
 */
class SaltReader {

	const MAX_BYTES = 1024;

	/**
	 * Read the salt, with surrounding whitespace removed.
	 *
	 * @param resource|false $stream Standard input.
	 *
	 * @return string
	 *
	 * @throws \InvalidArgumentException When there is no usable salt.
	 */
	public static function read( $stream ) {
		$data = is_resource( $stream ) ? stream_get_contents( $stream, self::MAX_BYTES + 1 ) : false;
		if ( false === $data ) {
			throw new \InvalidArgumentException( 'Could not read the salt from standard input.' );
		}
		if ( strlen( $data ) > self::MAX_BYTES ) {
			throw new \InvalidArgumentException( 'The salt is longer than ' . self::MAX_BYTES . ' bytes.' );
		}
		$salt = trim( $data );
		if ( '' === $salt ) {
			throw new \InvalidArgumentException( 'No salt on standard input. Pipe the per-install salt to the command.' );
		}

		return $salt;
	}
}
