<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * The site owner's allowlist, kept in an option and dumped to the file requests read.
 *
 * The option is the source of truth: it holds every list in the owner's order with its notes.
 * On multisite it is an option of the main network, because one allowlist covers every site that
 * shares wp-content; otherwise a non-autoloaded option, so it is never loaded on front-end requests.
 * The file carries a hash of its content, so sync() can tell when it is missing or no longer
 * matches the option, however the option changed (a save, a restored backup, a staging push).
 *
 * @since 4.1.4
 */
class SiteAllowlistStore {

	const OPTION_NAME = 'imunify_security_bot_allowlist';
	const VERSION     = 1;

	/**
	 * Result of save(): the option is saved and the file is in place.
	 */
	const SAVED = 'saved';

	/**
	 * Result of save(): the option is saved but the file is not; the next sync writes it.
	 */
	const PENDING = 'pending';

	/**
	 * Result of save(): the option could not be saved; nothing changed.
	 */
	const FAILED = 'failed';

	/**
	 * The file requests read.
	 *
	 * @var SiteAllowlistFile
	 */
	private $file;

	/**
	 * Keep the file the option is dumped to.
	 *
	 * @param SiteAllowlistFile $file The allowlist file.
	 */
	public function __construct( SiteAllowlistFile $file ) {
		$this->file = $file;
	}

	/**
	 * The store of a site's wp-content directory.
	 *
	 * @param string $wp_content_dir Absolute path to wp-content.
	 * @return SiteAllowlistStore
	 */
	public static function forContentDir( $wp_content_dir ) {
		return new self( SiteAllowlistFile::forContentDir( $wp_content_dir ) );
	}

	/**
	 * The saved allowlist with notes and the owner's order; empty when nothing was saved.
	 *
	 * @return SiteAllowlist
	 */
	public function load() {
		$value = $this->readOption();
		return SiteAllowlist::fromArray( is_array( $value ) && isset( $value['lists'] ) ? $value['lists'] : array() );
	}

	/**
	 * Save the allowlist in the option, then write the file requests read, under the lock.
	 *
	 * @param SiteAllowlist $allowlist Allowlist validated by SiteAllowlistValidator.
	 * @return string SAVED, PENDING (the option is saved, the file follows with the next sync)
	 *                or FAILED (the option could not be saved, nothing changed).
	 */
	public function save( SiteAllowlist $allowlist ) {
		$lock  = $this->file->lock( true );
		$saved = $this->writeOption(
			array(
				'version' => self::VERSION,
				'lists'   => $allowlist->toArray(),
			)
		);
		// A file ahead of the option would be rewritten from the old option by the next sync.
		$result = ! $saved ? self::FAILED : ( $this->file->write( $allowlist ) ? self::SAVED : self::PENDING );
		$this->file->unlock( $lock );
		return $result;
	}

	/**
	 * Make the file match the option: write it when it is missing, broken or holds other
	 * content, and remove it when nothing was saved. Gives up when a save holds the lock.
	 *
	 * @return bool True when the file was changed.
	 */
	public function sync() {
		// Nothing saved and no file: leave the disk alone, no data directory or lock file.
		if ( ! file_exists( $this->file->path() ) && false === $this->readOption() ) {
			return false;
		}
		// Without the lock, a sync that read the option just before a save could overwrite the
		// saved file with the old entries, and re-allow a removed one until the next check.
		// When no lock can be taken here at all, go on without it rather than never heal.
		$lock = $this->file->lock( false );
		if ( false === $lock ) {
			return false;
		}
		$value = $this->readOption();
		if ( ! is_array( $value ) ) {
			$changed = ! self::optionReadFailed() && file_exists( $this->file->path() ) && $this->file->delete();
		} else {
			$allowlist = $this->load();
			$changed   = $this->file->readHash() !== SiteAllowlistFile::hashOf( $allowlist ) && $this->file->write( $allowlist );
		}
		$this->file->unlock( $lock );
		return $changed;
	}

	/**
	 * Delete the option, on uninstall.
	 *
	 * @return void
	 */
	public static function deleteOption() {
		if ( is_multisite() ) {
			delete_network_option( get_main_network_id(), self::OPTION_NAME );
			return;
		}
		delete_option( self::OPTION_NAME );
	}

	/**
	 * Whether the last database query failed: WordPress reports a failed option read as a
	 * missing option, and deleting the file on that would switch the allowlist off.
	 *
	 * @return bool
	 */
	private static function optionReadFailed() {
		global $wpdb;
		return isset( $wpdb ) && is_object( $wpdb ) && ! empty( $wpdb->last_error );
	}

	/**
	 * The raw option value, false when it does not exist.
	 *
	 * @return mixed
	 */
	private function readOption() {
		return is_multisite()
			? get_network_option( get_main_network_id(), self::OPTION_NAME, false )
			: get_option( self::OPTION_NAME, false );
	}

	/**
	 * Store the option value; a new single-site option is not autoloaded.
	 *
	 * @param array $value Option value.
	 * @return bool Whether the value was stored.
	 */
	private function writeOption( $value ) {
		// WordPress reports an unchanged value as a failed update; for a save it is a success.
		if ( $this->readOption() === $value ) {
			return true;
		}
		if ( is_multisite() ) {
			return false !== update_network_option( get_main_network_id(), self::OPTION_NAME, $value );
		}
		if ( false === get_option( self::OPTION_NAME, false ) ) {
			return false !== add_option( self::OPTION_NAME, $value, '', false );
		}
		return false !== update_option( self::OPTION_NAME, $value, false );
	}
}
