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
 * Reads and writes wp-content/imunify-security/bot-allowlist.php, the allowlist file requests read.
 *
 * The file is a dump of the allowlist option (SiteAllowlistStore): values only, no notes, IPs
 * grouped by first byte, stamped with a hash of that content. It uses the agent's
 * `return json_decode('...', true);` format and is read with AgentDataFile::readEmbeddedJson(),
 * never included. It is kept apart from bot-settings.php, which the agent parses with regular
 * expressions.
 *
 * @since 4.1.4
 */
class SiteAllowlistFile {

	const DATA_DIR       = 'imunify-security';
	const FILE_NAME      = 'bot-allowlist.php';
	const LOCK_FILE_NAME = '.bot-allowlist.lock';
	const VERSION        = 1;

	/**
	 * Absolute path to wp-content, '' when unknown.
	 *
	 * @var string
	 */
	private $wp_content_dir;

	/**
	 * Point at a site's wp-content directory.
	 *
	 * @param string $wp_content_dir Absolute path to wp-content.
	 */
	private function __construct( $wp_content_dir ) {
		$this->wp_content_dir = rtrim( (string) $wp_content_dir, '/' );
	}

	/**
	 * The allowlist file of a site's wp-content directory.
	 *
	 * @param string $wp_content_dir Absolute path to wp-content.
	 * @return SiteAllowlistFile
	 */
	public static function forContentDir( $wp_content_dir ) {
		return new self( $wp_content_dir );
	}

	/**
	 * Absolute path to the file.
	 *
	 * @return string
	 */
	public function path() {
		return $this->wp_content_dir . '/' . self::DATA_DIR . '/' . self::FILE_NAME;
	}

	/**
	 * Read the allowlist for matching requests: values only, every note empty.
	 *
	 * A missing or broken file is an empty allowlist.
	 *
	 * @return SiteAllowlist
	 */
	public function read() {
		return SiteAllowlist::fromStored( $this->readFile() );
	}

	/**
	 * The content hash the file was stamped with.
	 *
	 * @return string|null Null when the file is missing, broken or carries no hash.
	 */
	public function readHash() {
		$data = $this->readFile();
		return isset( $data['hash'] ) && is_string( $data['hash'] ) ? $data['hash'] : null;
	}

	/**
	 * The hash of the content an allowlist's file holds: its values, not its notes.
	 *
	 * @param SiteAllowlist $allowlist Allowlist.
	 * @return string SHA-256 in hex.
	 */
	public static function hashOf( SiteAllowlist $allowlist ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- no WordPress dependency, like the rest of the bot data files.
		return hash( 'sha256', (string) json_encode( $allowlist->toStored() ) );
	}

	/**
	 * Take the lock that orders reading the option and writing the file across requests.
	 *
	 * A lock file the PHP user cannot write (created by another user) is opened read-only:
	 * flock() works on that handle too.
	 *
	 * @param bool $wait Whether to wait for another holder instead of giving up.
	 * @return resource|false|null Lock handle; false when another request holds the lock;
	 *                             null when no lock can be taken here at all.
	 */
	public function lock( $wait ) {
		$dir = $this->wp_content_dir . '/' . self::DATA_DIR;
		// @phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( '' === $this->wp_content_dir || ( ! is_dir( $dir ) && ! @mkdir( $dir, 0750, true ) && ! is_dir( $dir ) ) ) {
			return null;
		}
		$path = $dir . '/' . self::LOCK_FILE_NAME;
		// @phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_read_fopen
		$handle = @fopen( $path, 'c+' );
		if ( false === $handle ) {
			// @phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_read_fopen
			$handle = @fopen( $path, 'r' );
		}
		if ( false === $handle ) {
			return null;
		}
		$would_block = 0;
		// @phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_flock
		if ( flock( $handle, $wait ? LOCK_EX : LOCK_EX | LOCK_NB, $would_block ) ) {
			return $handle;
		}
		// @phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
		fclose( $handle );
		return $would_block ? false : null;
	}

	/**
	 * Release a lock taken with lock().
	 *
	 * @param resource|false|null $handle What lock() returned.
	 * @return void
	 */
	public function unlock( $handle ) {
		if ( ! is_resource( $handle ) ) {
			return;
		}
		// @phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_flock
		flock( $handle, LOCK_UN );
		// @phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
		fclose( $handle );
	}

	/**
	 * Remove the file.
	 *
	 * @return bool True when no file is left.
	 */
	public function delete() {
		$path = $this->path();
		clearstatcache( true, $path );
		if ( ! file_exists( $path ) && ! is_link( $path ) ) {
			return true;
		}
		// @phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink
		return @unlink( $path );
	}

	/**
	 * Read one file as data.
	 *
	 * @return array|null Null when the file is missing or broken.
	 */
	private function readFile() {
		$path = $this->path();
		if ( '' === $this->wp_content_dir ) {
			return null;
		}
		clearstatcache( true, $path );
		if ( ! is_file( $path ) ) {
			return null;
		}
		try {
			$data = AgentDataFile::readEmbeddedJson( $path );
		} catch ( \UnexpectedValueException $e ) {
			self::reportReadFailure( $path, $e->getMessage() );
			return null;
		}
		if ( ! is_array( $data ) ) {
			self::reportReadFailure( $path, 'the JSON value is not an object' );
			return null;
		}
		return $data;
	}

	/**
	 * Replace the file with the given allowlist's values, atomically.
	 *
	 * @param SiteAllowlist $allowlist Allowlist to store, as validated by SiteAllowlistValidator.
	 * @return bool True when the file is in place.
	 */
	public function write( SiteAllowlist $allowlist ) {
		if ( '' === $this->wp_content_dir ) {
			return false;
		}
		$dir = $this->wp_content_dir . '/' . self::DATA_DIR;
		// @phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_dir( $dir ) && ! @mkdir( $dir, 0750, true ) && ! is_dir( $dir ) ) {
			return false;
		}
		$body = self::body( array( 'hash' => self::hashOf( $allowlist ) ) + $allowlist->toStored() );
		return null !== $body && AtomicFileWriter::write( $this->path(), $body, 0440 );
	}

	/**
	 * The PHP source of a data file.
	 *
	 * @param array $data Data to store.
	 * @return string|null Null when the data cannot be encoded.
	 */
	private static function body( $data ) {
		// The HEX flags keep quotes and tags out of the file, so no value can end the PHP string or tag.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- no WordPress dependency, like the rest of the bot data files.
		$json = json_encode(
			array( 'version' => self::VERSION ) + $data,
			JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES
		);
		if ( ! is_string( $json ) ) {
			return null;
		}
		return "<?php\n"
			. "// Auto-generated by CloudLinux\\Imunify\\App\\Bot\\SiteAllowlistFile. Do not edit by hand.\n"
			. "return json_decode('" . addcslashes( $json, "\\'" ) . "', true);\n";
	}

	/**
	 * Report a broken file once an hour, at plugins_loaded when read from the mu-plugin.
	 *
	 * @param string $path    Absolute file path.
	 * @param string $message Why the read failed.
	 * @return void
	 */
	private static function reportReadFailure( $path, $message ) {
		$report = function () use ( $path, $message ) {
			BundledData::reportFailOpenError(
				'site allowlist read failed',
				$message,
				array( 'bot_site_allowlist_read_failed' ),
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
