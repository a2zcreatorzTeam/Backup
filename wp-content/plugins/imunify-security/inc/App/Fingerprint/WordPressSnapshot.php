<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * Builds the snapshot of the running WordPress site; on multisite, of the main site.
 *
 * @since 4.2.0
 */
class WordPressSnapshot {

	/**
	 * Build the snapshot.
	 *
	 * @param string $salt Per-install salt for the email hash.
	 *
	 * @return array
	 *
	 * @throws \RuntimeException On a multisite sub-site, or when a database query fails.
	 */
	public static function build( $salt ) {
		global $wpdb, $wp_version;

		$multisite = is_multisite();
		$siteId    = $multisite ? (int) get_main_site_id() : 1;
		// switch_to_blog() would keep the sub-site's plugins and theme, which grant capabilities at runtime.
		if ( $multisite && (int) get_current_blog_id() !== $siteId ) {
			throw new \RuntimeException( 'Run the command on the main site of the network (WP-CLI without --url, or --url of the main site).' );
		}

		$users   = new UserTable( $wpdb, $wpdb->get_blog_prefix( $siteId ) . 'capabilities', $multisite, version_compare( $wp_version, '5.5', '>=' ) );
		$builder = new SnapshotBuilder(
			$users,
			array( __CLASS__, 'runtimeCaps' ),
			self::siteSettings( $multisite ),
			array( __CLASS__, 'flushRuntimeCache' ),
			array( __CLASS__, 'primeUsers' )
		);

		return $builder->build( $salt );
	}

	/**
	 * Tracked capabilities the user has with plugins and the theme loaded.
	 *
	 * A persistent object cache can hold capabilities that differ from the database, for
	 * example after a change made with SQL. Then both are checked and either one counts:
	 * the cached ones are what WordPress grants now, the stored ones what it grants once
	 * the cache is refreshed. The cache itself is not changed, except that a failed load
	 * drops the users' user_meta entries (see assertNoDatabaseError()).
	 *
	 * @param int        $userId       User ID.
	 * @param array|null $capabilities Capability map read from the database, or null when there is none.
	 *
	 * @return string[]
	 */
	public static function runtimeCaps( $userId, $capabilities = null ) {
		// get_userdata() loads the user by ID, so user query filters cannot hide it.
		self::clearDatabaseError();
		$user = get_userdata( $userId );
		// Checked before the result: a failed usermeta query still returns a WP_User, with no capabilities.
		self::assertNoDatabaseError( 'User', array( $userId ) );
		if ( ! $user ) {
			// No database error means the user was deleted during the run.
			return array();
		}
		$granted = self::grantedCaps( $user );
		$stored  = is_array( $capabilities ) ? $capabilities : array();
		// Strict: WP_User::get_role_caps() merges roles in map order, so a reordered map can grant differently.
		if ( (array) $user->caps !== $stored ) {
			$fromDatabase       = clone $user;
			$fromDatabase->caps = $stored;
			$fromDatabase->get_role_caps();
			$granted = array_values( array_unique( array_merge( $granted, self::grantedCaps( $fromDatabase ) ) ) );
		}

		return $granted;
	}

	/**
	 * Tracked capabilities user_can() grants to a user object.
	 *
	 * @param \WP_User $user User.
	 *
	 * @return string[]
	 */
	private static function grantedCaps( $user ) {
		$granted = array();
		foreach ( TrackedCapabilities::ALL as $capability ) {
			if ( user_can( $user, $capability ) ) {
				$granted[] = $capability;
			}
		}

		return $granted;
	}

	/**
	 * Load a batch of users and their meta in two queries instead of two per user; fail on a database error.
	 *
	 * @param int[] $userIds User IDs.
	 *
	 * @return void
	 */
	public static function primeUsers( array $userIds ) {
		// Both read by ID, so user query filters cannot hide anyone. The meta is loaded and
		// checked first: since WordPress 6.1 cache_users() runs its users query after the meta
		// query, which clears the meta query's error and leaves the users with no capabilities.
		self::clearDatabaseError();
		update_meta_cache( 'user', $userIds );
		self::assertNoDatabaseError( 'User meta', $userIds );
		cache_users( $userIds );
		self::assertNoDatabaseError( 'User cache', $userIds );
	}

	/**
	 * Forget an earlier error, for example from a plugin's query, so only the next call is checked.
	 *
	 * @return void
	 */
	private static function clearDatabaseError() {
		global $wpdb;

		if ( isset( $wpdb ) ) {
			$wpdb->last_error = '';
		}
	}

	/**
	 * Fail the run on a database error: a user that failed to load would look unprivileged.
	 *
	 * @param string $what    What was being loaded, for the message.
	 * @param int[]  $userIds Users being loaded; their cached meta is dropped on an error.
	 *
	 * @return void
	 *
	 * @throws \RuntimeException On a database error.
	 */
	private static function assertNoDatabaseError( $what, array $userIds ) {
		global $wpdb;

		$error = isset( $wpdb->last_error ) ? (string) $wpdb->last_error : '';
		if ( '' === $error ) {
			return;
		}
		// A failed meta query caches empty meta for these users. A persistent object cache would
		// keep it after the run, leaving them with no roles and no sessions on the site.
		foreach ( $userIds as $userId ) {
			wp_cache_delete( $userId, 'user_meta' );
		}
		throw new \RuntimeException( $what . ' query failed: ' . $error );
	}

	/**
	 * Drop the users loaded so far from memory; a persistent object cache keeps its data.
	 *
	 * @param bool|null $hasRuntimeFlush Whether the object cache supports flushing its runtime part; detected when null.
	 *
	 * @return void
	 */
	public static function flushRuntimeCache( $hasRuntimeFlush = null ) {
		if ( null === $hasRuntimeFlush ) {
			// WordPress 6.1+ always defines wp_cache_flush_runtime(); without support it only raises a notice.
			$hasRuntimeFlush = function_exists( 'wp_cache_supports' ) && function_exists( 'wp_cache_flush_runtime' ) && wp_cache_supports( 'flush_runtime' );
		}
		if ( $hasRuntimeFlush ) {
			wp_cache_flush_runtime();
		} elseif ( ! wp_using_ext_object_cache() ) {
			wp_cache_flush();
		}
	}

	/**
	 * Site settings for the builder.
	 *
	 * @param bool $multisite Whether this is a multisite network.
	 *
	 * @return array
	 */
	private static function siteSettings( $multisite ) {
		global $wp_version;

		$plugins = (array) get_option( 'active_plugins', array() );
		if ( $multisite ) {
			$plugins = array_merge( $plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		$defaultRole = get_option( 'default_role' );

		return array(
			'roles'               => wp_roles()->roles,
			// An option can hold any serialized value, and casting an object to a string throws.
			'default_role'        => is_scalar( $defaultRole ) ? (string) $defaultRole : '',
			'users_can_register'  => (bool) get_option( 'users_can_register' ),
			'active_plugins'      => count( array_unique( $plugins ) ),
			'wp_version'          => (string) $wp_version,
			'plugin_version'      => IMUNIFY_SECURITY_VERSION,
			'always_check_logins' => $multisite ? get_super_admins() : array(),
		);
	}
}
