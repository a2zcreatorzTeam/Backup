<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * The privileged capabilities the fingerprint tracks.
 *
 * @since 4.2.0
 */
class TrackedCapabilities {

	const ALL = array(
		'activate_plugins',
		'create_users',
		'edit_files',
		'edit_plugins',
		'edit_themes',
		'edit_users',
		'install_plugins',
		'manage_options',
		'promote_users',
		'unfiltered_upload',
	);

	/**
	 * Tracked capabilities granted in a capability map, in the order of ALL.
	 *
	 * @param array $capabilities Capability name => granted.
	 *
	 * @return string[]
	 */
	public static function filter( array $capabilities ) {
		$granted = array();
		foreach ( self::ALL as $capability ) {
			if ( ! empty( $capabilities[ $capability ] ) ) {
				$granted[] = $capability;
			}
		}

		return $granted;
	}
}
