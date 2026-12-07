<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App;

/**
 * Reads the PHP data files the Imunify agent writes into wp-content/imunify-security/
 * as data, without including them: PHP 5.6 cannot catch a parse error from include,
 * so a corrupt file would stop the whole request.
 *
 * @since 4.1.4
 */
class AgentDataFile {

	/**
	 * Read a file written by the agent's format_php_with_embedded_json().
	 *
	 * @param string $path Absolute file path.
	 *
	 * @return mixed The decoded JSON value.
	 *
	 * @throws \UnexpectedValueException When the file is unreadable, incomplete or not in that format.
	 */
	public static function readEmbeddedJson( $path ) {
		$source = self::readSource( $path );
		$marker = 'return json_decode(';
		$start  = strpos( $source, $marker );
		if ( false === $start ) {
			throw new \UnexpectedValueException( 'no json_decode() return statement' );
		}

		$open = $start + strlen( $marker );
		$open = $open + strspn( $source, " \t\r\n", $open );
		if ( "'" !== substr( $source, $open, 1 ) ) {
			throw new \UnexpectedValueException( 'json_decode() argument is not a single-quoted string' );
		}

		$close = self::findClosingQuote( $source, $open + 1 );
		if ( ! preg_match( '/\G\s*,\s*true\s*\)\s*;\s*\z/', $source, $unused, 0, $close + 1 ) ) {
			throw new \UnexpectedValueException( 'unexpected content after the json_decode() string' );
		}

		$json  = self::unescapeSingleQuoted( substr( $source, $open + 1, $close - $open - 1 ) );
		$value = json_decode( $json, true );
		if ( JSON_ERROR_NONE !== json_last_error() ) {
			throw new \UnexpectedValueException( 'invalid JSON: ' . json_last_error_msg() );
		}

		return $value;
	}

	/**
	 * Read a file that returns a PHP array literal, as the agent writes ip_whitelist.php.
	 *
	 * Only keyed arrays, non-negative integers of at most 18 digits and single-quoted strings of [A-Za-z0-9_.:/-]
	 * are accepted. The literal is rewritten to JSON and decoded, which keeps the read
	 * in compiled code; a PHP-level parser costs milliseconds per request on large files.
	 *
	 * @param string $path Absolute file path.
	 *
	 * @return array
	 *
	 * @throws \UnexpectedValueException When the file is unreadable, incomplete or not in that format.
	 */
	public static function readArrayLiteral( $path ) {
		$source = self::readSource( $path );
		if ( ! preg_match( '/\breturn\s++(array\s*+\(.*\))\s*+;\s*+\z/s', $source, $match ) ) {
			throw new \UnexpectedValueException( 'no complete array return statement' );
		}

		$string  = '\'[A-Za-z0-9_.:\/-]*+\'';
		$integer = '(?:0|[1-9][0-9]{0,17}+)(?![0-9])';
		if ( '' !== preg_replace( '/\s++|array\s*+\(|\)|,|=>|' . $string . '|' . $integer . '/', '', $match[1] )
			|| preg_match( '/\(\s*+,/', $match[1] ) ) {
			throw new \UnexpectedValueException( 'unsupported content in the array literal' );
		}

		$json  = preg_replace(
			array(
				'/(' . $integer . ')(\s*+=>)/',
				'/\'([A-Za-z0-9_.:\/-]*+)\'/',
				'/array\s*+\(/',
				'/,(\s*+)\)/',
			),
			array( '"$1"$2', '"$1"', '{', '$1)' ),
			$match[1]
		);
		$value = json_decode( str_replace( array( ')', '=>' ), array( '}', ':' ), $json ), true );
		if ( ! is_array( $value ) ) {
			throw new \UnexpectedValueException( 'malformed array literal' );
		}

		return $value;
	}

	/**
	 * Read the whole file.
	 *
	 * @param string $path Absolute file path.
	 *
	 * @return string
	 *
	 * @throws \UnexpectedValueException When the path is not a readable file.
	 */
	private static function readSource( $path ) {
		// @phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$source = is_file( $path ) ? @file_get_contents( $path ) : false;
		if ( false === $source ) {
			throw new \UnexpectedValueException( 'file is not readable' );
		}
		return $source;
	}

	/**
	 * Find the quote that ends a single-quoted PHP string.
	 *
	 * @param string $source Whole file.
	 * @param int    $offset First byte inside the string.
	 *
	 * @return int Offset of the closing quote.
	 *
	 * @throws \UnexpectedValueException When the string is not closed.
	 */
	private static function findClosingQuote( $source, $offset ) {
		while ( true ) {
			$quote = strpos( $source, "'", $offset );
			if ( false === $quote ) {
				throw new \UnexpectedValueException( 'unterminated string' );
			}
			$backslashes = 0;
			while ( $quote - $backslashes - 1 >= $offset && '\\' === $source[ $quote - $backslashes - 1 ] ) {
				++$backslashes;
			}
			if ( 0 === $backslashes % 2 ) {
				return $quote;
			}
			$offset = $quote + 1;
		}
	}

	/**
	 * Decode the body of a single-quoted PHP string the way the PHP parser does.
	 *
	 * Equivalent to PHP's left-to-right pairing only because the body holds no unescaped quote.
	 *
	 * @param string $body String body without the surrounding quotes.
	 *
	 * @return string
	 */
	private static function unescapeSingleQuoted( $body ) {
		return str_replace( '\\\\', '\\', str_replace( "\\'", "'", $body ) );
	}
}
