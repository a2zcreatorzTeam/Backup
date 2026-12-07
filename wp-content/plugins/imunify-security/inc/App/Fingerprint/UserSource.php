<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * Where the fingerprint reads the users of the site from.
 *
 * @since 4.2.0
 */
interface UserSource {

	/**
	 * Number of users of the site.
	 *
	 * @return int
	 */
	public function countUsers();

	/**
	 * Users with an ID below $beforeId (all users for null), highest ID first.
	 *
	 * Each user is an array with `id`, `login`, `email` and `capabilities`
	 * (the stored capability map, or null when there is none).
	 *
	 * @param int|null $beforeId Upper bound, exclusive.
	 * @param int      $limit    Maximum number of users.
	 *
	 * @return array[]
	 */
	public function usersBefore( $beforeId, $limit );

	/**
	 * Application passwords per user ID; users without any are left out.
	 *
	 * Each user has `uuids` (UUID-shaped ids, sorted), `opaque` (raw identifiers of
	 * entries without a UUID-shaped id, never printed as they are) and `unreadable`
	 * (the stored value could not be read safely).
	 *
	 * @param int[] $userIds User IDs.
	 *
	 * @return array<int, array>
	 */
	public function applicationPasswords( array $userIds );
}
