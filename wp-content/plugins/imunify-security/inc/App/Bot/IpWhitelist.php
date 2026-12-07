<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

use CloudLinux\Imunify\App\AgentDataFile;

/**
 * Membership test against the Imunify360 local IP whitelist.
 *
 * The agent exports the manual WHITE iplist entries to
 * wp-content/imunify-security/ip_whitelist.php as a PHP return-array
 * literal, bucketed by the network address's first byte:
 *
 *     return array(
 *         'ranges_by_octet' => array( 10 => array( '10.0.0.0/8' => 0 ) ),
 *         'ranges_broad'    => array( '0.0.0.0/0' => 0 ),
 *     );
 *
 * The CIDR is the array key and the value is the entry's expiration as a
 * Unix timestamp, where 0 means "never expires". The file is parsed as data
 * by AgentDataFile::readArrayLiteral(), never included, because PHP 5.6
 * cannot catch a parse error from include. A missing, unreadable, or
 * incomplete file whitelists nothing instead of raising. That is also what
 * makes the plugin work on a server whose agent does not export the file yet.
 *
 * The file is read at most once per request, and only the bucket matching
 * the client IP is scanned, so the match itself stays flat as the whitelist
 * grows. The read does not: it parses the whole file per request, measured at
 * roughly 1us per entry on PHP 8 and 5.6us on PHP 5.6. Small whitelists are
 * cheap; if the export is ever capped in the thousands, split it into one file
 * per octet so a request reads only its own bucket.
 *
 * @since 4.1.1
 */
class IpWhitelist {

	/**
	 * Directory under wp-content that holds the agent-written data files.
	 */
	const DATA_DIR = 'imunify-security';

	/**
	 * Name of the agent-written export inside {@see DATA_DIR}.
	 */
	const FILE_NAME = 'ip_whitelist.php';

	/**
	 * Absolute path to the export, or '' when no path was supplied.
	 *
	 * @var string
	 */
	private $path;

	/**
	 * Bucketed entries as returned by BundledData::bucketsFromPayload(), or
	 * null before the first lookup.
	 *
	 * @var array|null
	 */
	private $entries = null;

	/**
	 * Point the lookup at an export path.
	 *
	 * @param string $path Absolute path to ip_whitelist.php.
	 */
	public function __construct( $path ) {
		$this->path = (string) $path;
	}

	/**
	 * Build the lookup for a site's wp-content directory.
	 *
	 * @param string $wp_content_dir Absolute path to wp-content.
	 * @return IpWhitelist
	 */
	public static function forContentDir( $wp_content_dir ) {
		return new self(
			rtrim( (string) $wp_content_dir, '/' ) . '/' . self::DATA_DIR . '/' . self::FILE_NAME
		);
	}

	/**
	 * The entry that covers $ip and has not expired.
	 *
	 * @since 4.1.4
	 *
	 * @param string   $ip  Anti-spoofed client IP, IPv4 or IPv6 textual form.
	 * @param int|null $now Unix timestamp to evaluate expirations against; defaults to time().
	 * @return AllowlistMatch|null The match names the entry as the agent exported it.
	 */
	public function match( $ip, $now = null ) {
		if ( ! is_string( $ip ) || '' === $ip ) {
			return null;
		}
		if ( null === $this->entries ) {
			// Targeted, not the bare form: clearing the whole stat and realpath
			// cache would make every later file operation in the request redo
			// work it had already cached. Matches OptOutFlag and
			// MuLoader::loadPluginConfig, which read the same directory.
			clearstatcache( true, $this->path );
			$this->entries = BundledData::bucketsFromPayload( self::readExport( $this->path ) );
		}
		$cidr = CidrMatcher::findInBucketedMap(
			$ip,
			$this->entries,
			null === $now ? time() : (int) $now
		);
		return null === $cidr ? null : new AllowlistMatch( AllowlistType::IP, (string) $cidr, AllowlistMatch::SOURCE_HOSTING_PROVIDER );
	}

	/**
	 * The entries that have not expired, in file order, for the admin screen.
	 *
	 * @since 4.1.4
	 *
	 * @param int|null $now Unix timestamp to evaluate expirations against; defaults to time().
	 * @return array List of array( CIDR, expiration ), where an expiration of 0 never expires.
	 */
	public function entries( $now = null ) {
		$now     = null === $now ? time() : (int) $now;
		$buckets = BundledData::bucketsFromPayload( self::readExport( $this->path ) );
		$maps    = $buckets['by_octet'];
		$maps[]  = $buckets['broad'];
		$out     = array();
		foreach ( $maps as $map ) {
			if ( ! is_array( $map ) ) {
				continue;
			}
			foreach ( $map as $cidr => $expires ) {
				$expires = (int) $expires;
				if ( 0 === $expires || $expires > $now ) {
					$out[] = array( (string) $cidr, $expires );
				}
			}
		}
		return $out;
	}

	/**
	 * Read the agent's export without including it.
	 *
	 * @param string $path Absolute path to ip_whitelist.php.
	 * @return array|null Null when the file is missing or not a complete export.
	 */
	private static function readExport( $path ) {
		if ( ! is_readable( $path ) ) {
			return null;
		}
		try {
			return AgentDataFile::readArrayLiteral( $path );
		} catch ( \UnexpectedValueException $e ) {
			self::reportReadFailure( $path, $e->getMessage() );
			return null;
		}
	}

	/**
	 * Report a broken export at plugins_loaded: the read runs in the mu-plugin, before Debug listens.
	 *
	 * @param string $path    Absolute path to ip_whitelist.php.
	 * @param string $message Why the read failed.
	 * @return void
	 */
	private static function reportReadFailure( $path, $message ) {
		$report = function () use ( $path, $message ) {
			BundledData::reportFailOpenError(
				'ip whitelist read failed',
				$message,
				array( 'bot_ip_whitelist_read_failed' ),
				array( 'file' => $path )
			);
		};
		if ( did_action( 'plugins_loaded' ) ) {
			$report();
			return;
		}
		add_action( 'plugins_loaded', $report, 99 );
	}
}
