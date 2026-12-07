<?php
/**
 * PSR-0-ish autoloader for CloudLinux\Imunify\* classes. Shared by the main
 * plugin bootstrap and uninstall.php, which runs without the plugin loaded.
 */

if ( ! defined( 'IMUNIFY_SECURITY_PATH' ) ) {
	define( 'IMUNIFY_SECURITY_PATH', dirname( __DIR__ ) );
}

if ( ! defined( 'IMUNIFY_SECURITY_AUTOLOADER_REGISTERED' ) ) {
	define( 'IMUNIFY_SECURITY_AUTOLOADER_REGISTERED', true );

	spl_autoload_register(
		function ( $class ) {
			// Longest prefix first: the first match wins.
			$prefixes = array(
				'CloudLinux\\Imunify\\Vendor\\Imunify\\Waf\\' => IMUNIFY_SECURITY_PATH . '/lib/imunify/malware-scanner/src/WafEngine/',
				'CloudLinux\\Imunify\\Vendor\\Imunify\\Composer\\Semver\\' => IMUNIFY_SECURITY_PATH . '/lib/imunify/malware-scanner/lib/Imunify/Composer/Semver/',
				// The previous release's copy, for its code that OPcache still runs right after an update.
				'CloudLinux\\Imunify\\Composer\\Semver\\' => IMUNIFY_SECURITY_PATH . '/lib/CloudLinux/Imunify/Composer/Semver/',
				'CloudLinux\\Imunify\\'                   => IMUNIFY_SECURITY_PATH . '/inc/',
			);

			foreach ( $prefixes as $prefix => $base_dir ) {
				if ( 0 === strpos( $class, $prefix ) ) {
					$relative_class = substr( $class, strlen( $prefix ) );
					$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';
					// @phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
					if ( @file_exists( $file ) ) {
						include_once $file;
					}
					break;
				}
			}
		}
	);
}
