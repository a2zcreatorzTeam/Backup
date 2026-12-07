<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * Roles and capabilities as stored in the database, resolved the way WP_User::get_role_caps() does.
 *
 * @since 4.2.0
 */
class StoredCapabilities {

	/**
	 * Deepest nesting of non-empty arrays accepted in a stored value; WordPress stores at most 2.
	 */
	const MAX_DEPTH = 32;

	/**
	 * Unserialize a stored meta value that must be an array; objects are refused.
	 *
	 * @param mixed $value     Raw meta value.
	 * @param bool  $trimStart Whether to ignore whitespace at the start, as maybe_unserialize() does from WordPress 5.5.
	 *
	 * @return array|null
	 */
	public static function unserializeArray( $value, $trimStart = true ) {
		if ( ! is_string( $value ) ) {
			return null;
		}
		// Before WordPress 5.5, maybe_unserialize() does not trim, and unserialize() refuses leading whitespace.
		$value = $trimStart ? trim( $value ) : rtrim( $value );
		// Like is_serialized(), which leaves a value that ends in anything else as a plain string.
		if ( ! preg_match( '/^a:\d+:\{/', $value ) || ! in_array( substr( $value, -1 ), array( ';', '}' ), true ) ) {
			return null;
		}
		// The check also covers PHP 5.6, where unserialize() has no allowed_classes option.
		// Before PHP 7.4, unserialize() has no depth limit and a deeply nested row crashes PHP.
		if ( self::hasUnsafeToken( $value, PHP_VERSION_ID < 70400 ? self::MAX_DEPTH : 0 ) ) {
			return null;
		}
		if ( PHP_VERSION_ID >= 70400 ) {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, PHPCompatibility.FunctionUse.NewFunctionParameters.unserialize_optionsFound -- PHP 7.4+ only; a broken row must not raise a notice.
			$data = @unserialize(
				$value,
				array(
					'allowed_classes' => false,
					'max_depth'       => self::MAX_DEPTH,
				)
			);
		} elseif ( PHP_VERSION_ID >= 70000 ) {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, PHPCompatibility.FunctionUse.NewFunctionParameters.unserialize_optionsFound -- PHP 7+ only; a broken row must not raise a notice.
			$data = @unserialize( $value, array( 'allowed_classes' => false ) );
		} else {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- objects are refused above.
			$data = @unserialize( $value );
		}

		return is_array( $data ) ? $data : null;
	}

	/**
	 * Role names in a stored capability map, sorted; like WordPress, the value does not matter.
	 *
	 * @param array $capabilities Stored capability map.
	 * @param array $roleCaps     Role name => capability map.
	 *
	 * @return string[]
	 */
	public static function roles( array $capabilities, array $roleCaps ) {
		$roles = array();
		foreach ( array_keys( $capabilities ) as $key ) {
			if ( array_key_exists( $key, $roleCaps ) ) {
				$roles[] = (string) $key;
			}
		}
		sort( $roles, SORT_STRING );

		return $roles;
	}

	/**
	 * Whether the serialized value holds an object, or something this walk cannot check.
	 *
	 * String values are skipped by their byte length, so text such as `O:1:"` inside
	 * a name is not taken for an object. `S:` (escaped strings) is refused because its
	 * length does not match its bytes, and `R:` / `r:` because a reference can make an
	 * array contain itself. `E:` (enums) is refused because PHP 8.1+ autoloads the enum's
	 * class. A string length or element count that the rest of the value
	 * cannot hold is refused before PHP reads it.
	 *
	 * @param string $value    Serialized value.
	 * @param int    $maxDepth Deepest nesting of non-empty arrays allowed; 0 for no limit.
	 *
	 * @return bool
	 */
	private static function hasUnsafeToken( $value, $maxDepth = 0 ) {
		$length = strlen( $value );
		$depth  = 0;
		$i      = 0;
		while ( $i < $length ) {
			$type = $value[ $i ];
			if ( '}' === $type ) {
				--$depth;
				++$i;
				continue;
			}
			if ( ':' !== substr( $value, $i + 1, 1 ) ) {
				++$i;
				continue;
			}
			// R: and r: are references: they can make an array contain itself. WordPress never stores them here.
			// E: is an enum: PHP 8.1+ autoloads its class even when allowed_classes is false.
			if ( 'O' === $type || 'C' === $type || 'S' === $type || 'E' === $type || 'R' === $type || 'r' === $type ) {
				return true;
			}
			if ( 's' !== $type && 'a' !== $type ) {
				++$i;
				continue;
			}
			$colon = strpos( $value, ':', $i + 2 );
			if ( false === $colon ) {
				return true;
			}
			$size = substr( $value, $i + 2, $colon - $i - 2 );
			$rest = $length - $colon;
			// Compared as digits first, so a size near the integer limit never turns into a float.
			if ( ! ctype_digit( $size ) || strlen( $size ) > strlen( (string) $rest ) || (int) $size > $rest ) {
				return true;
			}
			if ( 'a' === $type ) {
				// Each element takes at least 6 bytes (i:0;N;); PHP 7.3 reserves memory for the count it is given.
				if ( (int) $size * 6 > $rest || '{' !== substr( $value, $colon + 1, 1 ) ) {
					return true;
				}
				// Like unserialize()'s max_depth, an empty array is not a level, so its brace is skipped here.
				if ( 0 === (int) $size ) {
					if ( '}' !== substr( $value, $colon + 2, 1 ) ) {
						return true;
					}
					$i = $colon + 3;
					continue;
				}
				++$depth;
				if ( $maxDepth > 0 && $depth > $maxDepth ) {
					return true;
				}
				$i = $colon + 2;
				continue;
			}
			$end = $colon + 2 + (int) $size;
			if ( '"' !== substr( $value, $colon + 1, 1 ) || '";' !== substr( $value, $end, 2 ) ) {
				return true;
			}
			$i = $end + 2;
		}

		return false;
	}
}
