<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * Replaces each character of a username with its character class, so the name itself is never reported.
 *
 * @since 4.2.0
 */
class UsernameShape {

	const MAX_LENGTH = 60;

	const SEPARATORS = '_-.@ ';

	/**
	 * Shape of a username, for example `sys_monitor_3f2a9b1c` gives `aaa_aaaaaaa_ffffffff`.
	 *
	 * @param string $login Username.
	 *
	 * @return string
	 */
	public static function fromLogin( $login ) {
		$chars  = self::characters( (string) $login );
		$count  = count( $chars );
		$shape  = '';
		$length = 0;
		$i      = 0;

		while ( $i < $count && $length < self::MAX_LENGTH ) {
			$lower = self::hexRunLength( $chars, $i, '/^[0-9a-f]$/' );
			$upper = self::hexRunLength( $chars, $i, '/^[0-9A-F]$/' );
			if ( $lower > 0 || $upper > 0 ) {
				$run     = max( $lower, $upper );
				$shape  .= str_repeat( $lower >= $upper ? 'f' : 'F', $run );
				$length += $run;
				$i      += $run;
				continue;
			}
			$shape .= self::characterClass( $chars[ $i ] );
			++$length;
			++$i;
		}

		return substr( $shape, 0, self::MAX_LENGTH );
	}

	/**
	 * Length of the hex run that starts at $start, or 0 when the run lacks a digit or a letter.
	 *
	 * @param string[] $chars   Characters.
	 * @param int      $start   Start position.
	 * @param string   $pattern One-character pattern of the hex class.
	 *
	 * @return int
	 */
	private static function hexRunLength( array $chars, $start, $pattern ) {
		$hasDigit  = false;
		$hasLetter = false;
		$length    = 0;
		$count     = count( $chars );

		for ( $j = $start; $j < $count; $j++ ) {
			if ( ! preg_match( $pattern, $chars[ $j ] ) ) {
				break;
			}
			if ( ctype_digit( $chars[ $j ] ) ) {
				$hasDigit = true;
			} else {
				$hasLetter = true;
			}
			++$length;
		}

		return $hasDigit && $hasLetter ? $length : 0;
	}

	/**
	 * Class symbol of one character outside a hex run.
	 *
	 * @param string $char One character.
	 *
	 * @return string
	 */
	private static function characterClass( $char ) {
		if ( 1 === strlen( $char ) ) {
			if ( false !== strpos( self::SEPARATORS, $char ) ) {
				return $char;
			}
			if ( ctype_digit( $char ) ) {
				return '9';
			}
			if ( ctype_lower( $char ) ) {
				return 'a';
			}
			if ( ctype_upper( $char ) ) {
				return 'A';
			}

			return 'x';
		}
		if ( preg_match( '/^\p{Lu}$/u', $char ) ) {
			return 'A';
		}
		if ( preg_match( '/^\p{L}$/u', $char ) ) {
			return 'a';
		}
		if ( preg_match( '/^\p{Nd}$/u', $char ) ) {
			return '9';
		}

		return 'x';
	}

	/**
	 * UTF-8 characters of the string, or its bytes when it is not valid UTF-8.
	 *
	 * @param string $value String.
	 *
	 * @return string[]
	 */
	private static function characters( $value ) {
		if ( '' === $value ) {
			return array();
		}
		if ( preg_match( '//u', $value ) ) {
			return preg_split( '//u', $value, -1, PREG_SPLIT_NO_EMPTY );
		}

		return str_split( $value );
	}
}
