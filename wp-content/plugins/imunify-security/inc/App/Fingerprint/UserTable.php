<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table names come from $wpdb; every value goes through prepare().

/**
 * Reads users straight from the user tables, so `pre_user_query` / `users_pre_query` filters cannot hide anyone.
 *
 * @since 4.2.0
 */
class UserTable implements UserSource {

	const APP_PASSWORDS_KEY = '_application_passwords';

	const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i';

	const IN_CHUNK = 1000;

	/**
	 * WordPress database.
	 *
	 * @var \wpdb
	 */
	private $wpdb;

	/**
	 * Meta key of the site's capabilities, for example `wp_capabilities`.
	 *
	 * @var string
	 */
	private $capabilitiesKey;

	/**
	 * Read only users that have a capabilities row for the site (multisite).
	 *
	 * @var bool
	 */
	private $membersOnly;

	/**
	 * Whether WordPress ignores whitespace at the start of a capabilities value (5.5 and newer).
	 *
	 * @var bool
	 */
	private $trimStart;

	/**
	 * Constructor.
	 *
	 * @param \wpdb  $wpdb            WordPress database.
	 * @param string $capabilitiesKey Meta key of the site's capabilities.
	 * @param bool   $membersOnly     Read only users with that meta key.
	 * @param bool   $trimStart       Whether WordPress ignores whitespace at the start of a capabilities value.
	 */
	public function __construct( $wpdb, $capabilitiesKey, $membersOnly, $trimStart = true ) {
		$this->wpdb            = $wpdb;
		$this->capabilitiesKey = (string) $capabilitiesKey;
		$this->membersOnly     = (bool) $membersOnly;
		$this->trimStart       = (bool) $trimStart;
	}

	/**
	 * {@inheritdoc}
	 */
	public function countUsers() {
		if ( $this->membersOnly ) {
			$count = $this->wpdb->get_var(
				$this->wpdb->prepare(
					"SELECT COUNT(*) FROM {$this->wpdb->users} u WHERE EXISTS (SELECT 1 FROM {$this->wpdb->usermeta} m WHERE m.user_id = u.ID AND m.meta_key = %s AND HEX(m.meta_key) = HEX(%s))",
					$this->capabilitiesKey,
					$this->capabilitiesKey
				)
			);
		} else {
			$count = $this->wpdb->get_var( "SELECT COUNT(*) FROM {$this->wpdb->users}" );
		}
		$this->assertQuerySucceeded( null !== $count, 'User count' );

		return (int) $count;
	}

	/**
	 * {@inheritdoc}
	 */
	public function usersBefore( $beforeId, $limit ) {
		$where = array();
		$args  = array();
		if ( $this->membersOnly ) {
			$where[] = $this->membershipCondition();
			$args[]  = $this->capabilitiesKey;
			$args[]  = $this->capabilitiesKey;
		}
		if ( null !== $beforeId ) {
			$where[] = 'u.ID < %d';
			$args[]  = (int) $beforeId;
		}
		$args[] = (int) $limit;

		$sql  = "SELECT u.ID, u.user_login, u.user_email FROM {$this->wpdb->users} u"
			. ( $where ? ' WHERE ' . implode( ' AND ', $where ) : '' )
			. ' ORDER BY u.ID DESC LIMIT %d';
		$rows = $this->wpdb->get_results( $this->wpdb->prepare( $sql, $args ), ARRAY_A );
		$this->assertQuerySucceeded( is_array( $rows ), 'User' );
		if ( ! $rows ) {
			return array();
		}

		$ids          = array_map( 'intval', array_column( $rows, 'ID' ) );
		$capabilities = $this->firstMetaValues( $this->capabilitiesKey, $ids );

		$users = array();
		foreach ( $rows as $row ) {
			$id      = (int) $row['ID'];
			$users[] = array(
				'id'           => $id,
				'login'        => (string) $row['user_login'],
				'email'        => (string) $row['user_email'],
				'capabilities' => isset( $capabilities[ $id ] ) ? StoredCapabilities::unserializeArray( $capabilities[ $id ], $this->trimStart ) : null,
			);
		}

		return $users;
	}

	/**
	 * {@inheritdoc}
	 */
	public function applicationPasswords( array $userIds ) {
		$result = array();
		foreach ( $this->firstMetaValues( self::APP_PASSWORDS_KEY, $userIds ) as $id => $value ) {
			$value = trim( $value );
			// WordPress reads anything but a serialized array as no application passwords.
			if ( 0 !== strpos( $value, 'a:' ) || ! in_array( substr( $value, -1 ), array( ';', '}' ), true ) ) {
				continue;
			}
			$passwords = StoredCapabilities::unserializeArray( $value );
			$uuids     = array();
			$opaque    = array();
			foreach ( (array) $passwords as $password ) {
				// WordPress fills in a missing id and never checks its shape, so every entry can log in.
				if ( is_array( $password ) && isset( $password['uuid'] ) && is_string( $password['uuid'] )
					&& preg_match( self::UUID_PATTERN, $password['uuid'] ) ) {
					$uuids[] = $password['uuid'];
				} elseif ( is_array( $password ) && isset( $password['uuid'] ) ) {
					$opaque[] = 'uuid:' . self::stableSerialize( $password['uuid'] );
				} else {
					$opaque[] = 'entry:' . self::stableSerialize( $password );
				}
			}
			if ( null !== $passwords && ! $uuids && ! $opaque ) {
				continue;
			}
			// A second entry with the same id still logs in, because WordPress checks every entry.
			sort( $uuids, SORT_STRING );
			$result[ $id ] = array(
				'uuids'      => $uuids,
				'opaque'     => $opaque,
				'unreadable' => null === $passwords,
			);
		}

		return $result;
	}

	/**
	 * A serialization that does not depend on PHP's version or float settings.
	 *
	 * Floats are replaced by their bytes, because serialize() prints them according to
	 * serialize_precision, which differs between PHP versions and php.ini files.
	 *
	 * @param mixed $value Value without objects.
	 *
	 * @return string
	 */
	private static function stableSerialize( $value ) {
		return serialize( self::floatsAsBytes( $value ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- a stable identifier, hashed before output.
	}

	/**
	 * Replace every float with its bytes.
	 *
	 * @param mixed $value Value.
	 *
	 * @return mixed
	 */
	private static function floatsAsBytes( $value ) {
		if ( is_float( $value ) ) {
			return 'float:' . bin2hex( pack( 'd', $value ) );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				$value[ $key ] = self::floatsAsBytes( $item );
			}
		}

		return $value;
	}

	/**
	 * The first meta row per user for a key, like get_user_meta( ..., true ).
	 *
	 * @param string $key     Meta key.
	 * @param int[]  $userIds User IDs.
	 *
	 * @return array<int, string>
	 */
	private function firstMetaValues( $key, array $userIds ) {
		$values = array();
		foreach ( array_chunk( $userIds, self::IN_CHUNK ) as $chunk ) {
			$placeholders = implode( ',', array_fill( 0, count( $chunk ), '%d' ) );
			$sql          = "SELECT user_id, meta_key, meta_value FROM {$this->wpdb->usermeta} WHERE meta_key = %s AND user_id IN ({$placeholders}) ORDER BY umeta_id ASC";
			$rows         = $this->wpdb->get_results( $this->wpdb->prepare( $sql, array_merge( array( $key ), $chunk ) ), ARRAY_A );
			$this->assertQuerySucceeded( is_array( $rows ), 'User meta' );
			foreach ( $rows as $row ) {
				// MySQL's default collations ignore case and trailing spaces; WordPress looks the key up exactly.
				if ( $key !== (string) $row['meta_key'] ) {
					continue;
				}
				$id = (int) $row['user_id'];
				if ( ! array_key_exists( $id, $values ) ) {
					$values[ $id ] = (string) $row['meta_value'];
				}
			}
		}

		return $values;
	}

	/**
	 * SQL condition that the user has a capabilities row for the site, with two %s placeholders for the key.
	 *
	 * @return string
	 */
	private function membershipCondition() {
		// The first comparison uses the index; HEX() makes it exact, as WordPress looks the key up.
		return "EXISTS (SELECT 1 FROM {$this->wpdb->usermeta} m WHERE m.user_id = u.ID AND m.meta_key = %s AND HEX(m.meta_key) = HEX(%s))";
	}

	/**
	 * Fail loudly: an empty result after a failed query would look like every user was removed.
	 *
	 * @param bool   $ok    Whether the query returned a result.
	 * @param string $query Query name for the message.
	 *
	 * @return void
	 *
	 * @throws \RuntimeException When the query failed.
	 */
	private function assertQuerySucceeded( $ok, $query ) {
		$error = (string) $this->wpdb->last_error;
		if ( ! $ok || '' !== $error ) {
			throw new \RuntimeException( $query . ' query failed: ' . ( '' !== $error ? $error : 'no result' ) );
		}
	}
}
// phpcs:enable
