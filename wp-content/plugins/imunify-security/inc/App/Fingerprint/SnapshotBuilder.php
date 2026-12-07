<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * Builds the privileged-state snapshot of a site, in a stable order.
 *
 * @since 4.2.0
 */
class SnapshotBuilder {

	const SCHEMA_VERSION = 1;

	const MAX_PRIVILEGED_USERS = 10000;

	const FULL_RUNTIME_CHECK_MAX_USERS = 10000;

	const BATCH_SIZE = 1000;

	const OPAQUE_ID_PREFIX = 'h-';

	const UNREADABLE_PASSWORDS = 'unreadable';

	/**
	 * Users of the site.
	 *
	 * @var UserSource
	 */
	private $users;

	/**
	 * Returns the tracked capabilities a user really has at runtime, given its ID and stored capability map.
	 *
	 * @var callable
	 */
	private $capabilityChecker;

	/**
	 * Site settings: roles, default_role, users_can_register, active_plugins, wp_version, plugin_version, and optional always_check_logins (logins).
	 *
	 * @var array
	 */
	private $site;

	/**
	 * Called after each batch that ran runtime checks, to free memory.
	 *
	 * @var callable|null
	 */
	private $afterRuntimeBatch;

	/**
	 * Called with the IDs of a batch's users before their runtime checks, to load them in one go.
	 *
	 * @var callable|null
	 */
	private $primeUsers;

	/**
	 * Constructor.
	 *
	 * @param UserSource    $users             Users of the site.
	 * @param callable      $capabilityChecker Returns the tracked capabilities a user has at runtime, given its ID and stored capability map.
	 * @param array         $site              Site settings.
	 * @param callable|null $afterRuntimeBatch Called after each batch that ran runtime checks.
	 * @param callable|null $primeUsers        Called with the IDs to check in a batch, before the checks.
	 */
	public function __construct( UserSource $users, $capabilityChecker, array $site, $afterRuntimeBatch = null, $primeUsers = null ) {
		$this->users             = $users;
		$this->capabilityChecker = $capabilityChecker;
		$this->site              = $site;
		$this->afterRuntimeBatch = $afterRuntimeBatch;
		$this->primeUsers        = $primeUsers;
	}

	/**
	 * Build the snapshot.
	 *
	 * @param string $salt Per-install salt for the email hash.
	 *
	 * @return array
	 */
	public function build( $salt ) {
		$roleCaps    = $this->roleCapabilities();
		$totalUsers  = $this->users->countUsers();
		$fullRuntime = $totalUsers <= self::FULL_RUNTIME_CHECK_MAX_USERS;
		$defaultRole = (string) $this->site['default_role'];
		$entries     = array();
		$privileged  = 0;
		$beforeId    = null;
		// Role => whether its probe user had a tracked capability at runtime; null while the probe is pending.
		$roleGrants  = array();
		$alwaysCheck = $this->alwaysCheckLogins();

		do {
			$batch     = $this->users->usersBefore( $beforeId, self::BATCH_SIZE );
			$batchSize = count( $batch );
			$toCheck   = array();
			$probes    = array();
			$skipRoles = array();
			foreach ( $batch as $user ) {
				$beforeId = $user['id'];
				$role     = $fullRuntime || ! is_array( $user['capabilities'] ) || self::matchesLogin( $user['login'], $alwaysCheck ) ? null : self::unprivilegedRole( $user['capabilities'], $roleCaps );
				if ( null === $role || ( isset( $roleGrants[ $role ] ) && true === $roleGrants[ $role ] ) ) {
					$toCheck[ $user['id'] ] = true;
				} elseif ( ! array_key_exists( $role, $roleGrants ) ) {
					// Plugins usually grant runtime capabilities to a whole role, so one user per role is checked.
					$roleGrants[ $role ]    = null;
					$probes[ $user['id'] ]  = $role;
					$toCheck[ $user['id'] ] = true;
				} else {
					$skipRoles[ $user['id'] ] = $role;
				}
			}
			if ( $toCheck && $this->primeUsers ) {
				call_user_func( $this->primeUsers, array_keys( $toCheck ) );
			}
			foreach ( $batch as $user ) {
				$capabilities = is_array( $user['capabilities'] ) ? $user['capabilities'] : null;
				$granted      = array();
				if ( isset( $toCheck[ $user['id'] ] ) ) {
					$granted = $this->runtimeCaps( $user['id'], $capabilities );
					if ( isset( $probes[ $user['id'] ] ) ) {
						$roleGrants[ $probes[ $user['id'] ] ] = (bool) $granted;
						if ( $granted ) {
							$this->primeRole( $probes[ $user['id'] ], $skipRoles );
						}
					}
				} elseif ( true === $roleGrants[ $skipRoles[ $user['id'] ] ] ) {
					$granted = $this->runtimeCaps( $user['id'], $capabilities );
				}
				if ( ! $granted ) {
					continue;
				}
				++$privileged;
				if ( count( $entries ) < self::MAX_PRIVILEGED_USERS ) {
					$entries[] = $this->entry( $user, (array) $capabilities, $granted, $roleCaps, $salt );
				}
			}
			if ( $toCheck && $this->afterRuntimeBatch ) {
				call_user_func( $this->afterRuntimeBatch );
			}
		} while ( self::BATCH_SIZE === $batchSize );

		$entries = $this->withApplicationPasswords( array_reverse( $entries ), $salt );

		return array(
			'schema_version'     => self::SCHEMA_VERSION,
			'plugin_version'     => (string) $this->site['plugin_version'],
			'wp_version'         => (string) $this->site['wp_version'],
			'default_role'       => $defaultRole,
			'users_can_register' => (bool) $this->site['users_can_register'],
			'counts'             => array(
				'users'            => $totalUsers,
				'active_plugins'   => (int) $this->site['active_plugins'],
				'privileged_users' => $privileged,
			),
			'truncated'          => $privileged > self::MAX_PRIVILEGED_USERS,
			'runtime_caps_scope' => $fullRuntime ? 'all' : 'partial',
			'roles'              => $this->privilegedRoles( $roleCaps ),
			'privileged_users'   => $entries,
		);
	}

	/**
	 * Load together the users of a role that turned out privileged at runtime, in this batch.
	 *
	 * @param string $role      Role whose probe had a tracked capability.
	 * @param array  $skipRoles User ID => role, for users not checked yet.
	 *
	 * @return void
	 */
	private function primeRole( $role, array $skipRoles ) {
		$ids = array_keys( $skipRoles, $role, true );
		if ( $ids && $this->primeUsers ) {
			call_user_func( $this->primeUsers, $ids );
		}
	}

	/**
	 * Logins to check at runtime whatever their role: on multisite, the super admins, whom WordPress grants capabilities whatever their role.
	 *
	 * Like is_super_admin(), a list that is not an array counts as empty. Entries that are not scalars are ignored.
	 *
	 * @return array
	 */
	private function alwaysCheckLogins() {
		$logins = isset( $this->site['always_check_logins'] ) ? $this->site['always_check_logins'] : array();
		if ( ! is_array( $logins ) ) {
			return array();
		}

		return array_values( array_filter( $logins, 'is_scalar' ) );
	}

	/**
	 * Whether a login is in the list, compared loosely.
	 *
	 * WordPress 5.0 compares loosely in is_super_admin() and newer versions strictly; the loose match covers both.
	 *
	 * @param string $login  Username.
	 * @param array  $logins Logins.
	 *
	 * @return bool
	 */
	private static function matchesLogin( $login, array $logins ) {
		// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- loose on purpose, see above.
		return $logins && in_array( $login, $logins );
	}

	/**
	 * Role name => capability map, skipping malformed role definitions.
	 *
	 * @return array
	 */
	private function roleCapabilities() {
		$result = array();
		foreach ( (array) $this->site['roles'] as $name => $role ) {
			if ( ! is_array( $role ) ) {
				continue;
			}
			$result[ $name ] = isset( $role['capabilities'] ) && is_array( $role['capabilities'] ) ? $role['capabilities'] : array();
		}

		return $result;
	}

	/**
	 * The role, when the stored map is one defined role, set to true, that grants no tracked capability.
	 *
	 * Large sites check only one such user per role at runtime.
	 *
	 * @param array $capabilities Stored capability map.
	 * @param array $roleCaps     Role name => capability map.
	 *
	 * @return string|null
	 */
	private static function unprivilegedRole( array $capabilities, array $roleCaps ) {
		if ( 1 !== count( $capabilities ) ) {
			return null;
		}
		$role = key( $capabilities );
		if ( empty( $capabilities[ $role ] ) || ! array_key_exists( $role, $roleCaps ) || TrackedCapabilities::filter( $roleCaps[ $role ] ) ) {
			return null;
		}

		return (string) $role;
	}

	/**
	 * Tracked capabilities the user has at runtime.
	 *
	 * @param int        $userId       User ID.
	 * @param array|null $capabilities Stored capability map read from the database, or null when there is none.
	 *
	 * @return string[]
	 */
	private function runtimeCaps( $userId, $capabilities ) {
		$granted = array();
		foreach ( (array) call_user_func( $this->capabilityChecker, $userId, $capabilities ) as $capability ) {
			if ( is_string( $capability ) ) {
				$granted[ $capability ] = true;
			}
		}

		return TrackedCapabilities::filter( $granted );
	}

	/**
	 * One privileged user, without any username, display name or email address.
	 *
	 * @param array    $user         User row.
	 * @param array    $capabilities Stored capability map.
	 * @param string[] $granted      Tracked capabilities the user has.
	 * @param array    $roleCaps     Role name => capability map.
	 * @param string   $salt         Salt for the email hash.
	 *
	 * @return array
	 */
	private function entry( array $user, array $capabilities, array $granted, array $roleCaps, $salt ) {
		$roles = array_map( array( __CLASS__, 'safeName' ), StoredCapabilities::roles( $capabilities, $roleCaps ) );
		sort( $roles, SORT_STRING );

		return array(
			'id'               => (int) $user['id'],
			'roles'            => $roles,
			'caps'             => $granted,
			'shape'            => UsernameShape::fromLogin( $user['login'] ),
			'email_hash'       => EmailHash::compute( $salt, $user['email'] ),
			'app_password_ids' => array(),
		);
	}

	/**
	 * Fill in application password ids: UUIDs as stored, other entries as salted opaque ids.
	 *
	 * @param array[] $entries Privileged users.
	 * @param string  $salt    Per-install salt.
	 *
	 * @return array[]
	 */
	private function withApplicationPasswords( array $entries, $salt ) {
		$passwords = $this->users->applicationPasswords( array_column( $entries, 'id' ) );
		foreach ( $entries as $index => $entry ) {
			if ( ! isset( $passwords[ $entry['id'] ] ) ) {
				continue;
			}
			$found = $passwords[ $entry['id'] ];
			$ids   = $found['uuids'];
			foreach ( $found['opaque'] as $raw ) {
				$ids[] = self::OPAQUE_ID_PREFIX . substr( hash_hmac( 'sha256', (string) $raw, (string) $salt ), 0, 16 );
			}
			if ( $found['unreadable'] ) {
				$ids[] = self::UNREADABLE_PASSWORDS;
			}
			sort( $ids, SORT_STRING );
			$entries[ $index ]['app_password_ids'] = $ids;
		}

		return $entries;
	}

	/**
	 * Roles that hold at least one tracked capability, sorted by name.
	 *
	 * @param array $roleCaps Role name => capability map.
	 *
	 * @return array[]
	 */
	private function privilegedRoles( array $roleCaps ) {
		$roles = array();
		foreach ( $roleCaps as $name => $capabilities ) {
			$tracked = TrackedCapabilities::filter( $capabilities );
			if ( $tracked ) {
				$roles[] = array(
					'name' => self::safeName( (string) $name ),
					'caps' => $tracked,
				);
			}
		}
		usort(
			$roles,
			function ( $a, $b ) {
				return strcmp( $a['name'], $b['name'] );
			}
		);

		return $roles;
	}

	/**
	 * A role name that JSON can carry: invalid UTF-8 is written as hex.
	 *
	 * @param string $name Role name.
	 *
	 * @return string
	 */
	private static function safeName( $name ) {
		return preg_match( '//u', $name ) ? $name : 'invalid-utf8:' . bin2hex( $name );
	}
}
