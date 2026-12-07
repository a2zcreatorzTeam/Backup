<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * "Check a request": whether a request the site owner describes by its URL, IP address and
 * user agent would be allowlisted, and by which rule. The request is never sent. It is
 * turned into the $_SERVER snapshot a web server would hand WordPress and given to the
 * request pipeline's own allowlist steps.
 *
 * @since 4.1.4
 */
class AllowlistCheck {

	const FIELD_URL        = 'url';
	const FIELD_IP         = 'ip';
	const FIELD_USER_AGENT = 'user_agent';

	/**
	 * Scheme and host of a URL, or the host alone after //.
	 */
	const AUTHORITY_PATTERN = '#^(?:[a-z][a-z0-9+.-]*:)?//[^/?\#]*#i';

	/**
	 * Absolute path to wp-content.
	 *
	 * @var string
	 */
	private $wpContentDir;

	/**
	 * Routing of the site, as MuLoader::siteRouting() returns it.
	 *
	 * @var array
	 */
	private $site;

	/**
	 * Address of this server, for the same-server rule.
	 *
	 * @var string
	 */
	private $serverAddr;

	/**
	 * The WordPress folder: 'dir' on disk, the URL 'path' it is served at (a network's path) and
	 * whether it runs a 'subfolder_network'; a network with WordPress in its own folder serves the
	 * files at 'folder' below its path. Null when unknown: a named script is then taken to exist.
	 *
	 * @var array|null
	 */
	private $wordpress;

	/**
	 * Set up for a site.
	 *
	 * @param string     $wp_content_dir Absolute path to wp-content.
	 * @param array      $site           Routing of the site, as MuLoader::siteRouting() returns it.
	 * @param string     $server_addr    Address of this server.
	 * @param array|null $wordpress      The WordPress folder: 'dir', 'path', 'subfolder_network', 'folder'.
	 */
	public function __construct( $wp_content_dir, $site, $server_addr, $wordpress = null ) {
		$this->wpContentDir = (string) $wp_content_dir;
		$this->site         = is_array( $site ) ? $site : array();
		$this->serverAddr   = (string) $server_addr;
		$this->wordpress    = is_array( $wordpress ) && isset( $wordpress['dir'] ) ? $wordpress : null;
	}

	/**
	 * The first field that cannot describe a request, null when all can. The user agent may be empty.
	 *
	 * @param mixed $url URL or path.
	 * @param mixed $ip  Client IP address.
	 * @param mixed $ua  User agent.
	 * @return string|null One of the FIELD_* values.
	 */
	public static function invalidField( $url, $ip, $ua ) {
		if ( ! self::isOneLine( $url ) || null === self::requestTarget( $url ) ) {
			return self::FIELD_URL;
		}
		if ( ! is_string( $ip ) || false === filter_var( trim( $ip ), FILTER_VALIDATE_IP ) ) {
			return self::FIELD_IP;
		}
		if ( ! self::isOneLine( $ua ) ) {
			return self::FIELD_USER_AGENT;
		}
		return null;
	}

	/**
	 * The rule the request would be allowlisted by, with the given entries as the site owner's.
	 *
	 * @param string        $url       URL or path; check it with invalidField() first.
	 * @param string        $ip        Client IP address.
	 * @param string        $ua        User agent.
	 * @param SiteAllowlist $allowlist The site owner's entries, saved or not.
	 * @return AllowlistMatch|null
	 */
	public function match( $url, $ip, $ua, SiteAllowlist $allowlist ) {
		return MuLoader::allowlistMatch( $this->wpContentDir, $this->server( $url, $ip, $ua ), $allowlist, $this->site );
	}

	/**
	 * The $_SERVER snapshot of the request, sent straight from the client: no proxy headers.
	 * A path without a host is relative to the site's home path, like a path entry.
	 *
	 * @param string $url URL or path.
	 * @param string $ip  Client IP address.
	 * @param string $ua  User agent; empty sends no header.
	 * @return array
	 */
	public function server( $url, $ip, $ua ) {
		$target = (string) self::requestTarget( $url );
		if ( 1 !== preg_match( self::AUTHORITY_PATTERN, trim( $url ) ) ) {
			$target = $this->homePath() . $target;
		}
		$server = array(
			'REQUEST_URI'     => $target,
			'SCRIPT_NAME'     => $this->scriptName( $target ),
			'REMOTE_ADDR'     => trim( $ip ),
			'SERVER_ADDR'     => $this->serverAddr,
			'SERVER_PROTOCOL' => 'HTTP/1.1',
		);
		if ( '' !== $ua ) {
			$server['HTTP_USER_AGENT'] = $ua;
		}
		return $server;
	}

	/**
	 * The request target of a URL: path and query, without the fragment a browser never sends.
	 *
	 * @param string $url Full URL, or a path that starts with /.
	 * @return string|null Null when there is no path to request.
	 */
	private static function requestTarget( $url ) {
		$target = trim( $url );
		if ( 1 === preg_match( self::AUTHORITY_PATTERN, $target, $authority ) ) {
			$target = (string) substr( $target, strlen( $authority[0] ) );
			if ( '' === $target || '/' !== $target[0] ) {
				$target = '/' . $target;
			}
		}
		$target = (string) substr( $target, 0, strcspn( $target, '#' ) );
		return '' !== $target && '/' === $target[0] ? $target : null;
	}

	/**
	 * The script a web server would run for the target: the PHP file the path names (what follows
	 * is PATH_INFO), the index.php of a WordPress admin folder, else WordPress's front controller.
	 *
	 * @param string $target Request target.
	 * @return string
	 */
	private function scriptName( $target ) {
		$path     = rawurldecode( substr( $target, 0, strcspn( $target, '?' ) ) );
		$segments = array_values(
			array_filter(
				explode( '/', $path ),
				function ( $segment ) {
					return '' !== $segment;
				}
			)
		);
		foreach ( $segments as $index => $segment ) {
			// Case-sensitive like the PHP handler: on Linux /WP-CRON.PHP is no file, the front controller serves it.
			if ( '.php' === substr( $segment, -4 ) ) {
				$script = $this->existingScript( array_slice( $segments, 0, $index + 1 ), '.php' === substr( $path, -4 ) );
				if ( null !== $script ) {
					return $script;
				}
				break;
			}
		}
		// On a network the core-folder rule also rewrites an admin folder, which then runs its own index.php.
		if ( $this->rewritesCoreFolders() && 1 === preg_match( '#/wp-admin(/network|/user)?/$#', $path ) ) {
			$script = $this->existingScript( array_merge( $segments, array( 'index.php' ) ), false );
			if ( null !== $script ) {
				return $script;
			}
		}
		$site = isset( $this->site['site_path'] ) && is_string( $this->site['site_path'] ) ? $this->site['site_path'] : $this->homePath();
		foreach ( array( 'wp-admin', 'wp-admin/network', 'wp-admin/user' ) as $folder ) {
			if ( rtrim( $path, '/' ) === $site . '/' . $folder ) {
				return $site . '/' . $folder . '/index.php';
			}
		}
		return $this->homePath() . '/index.php';
	}

	/**
	 * The script a named PHP file resolves to on disk, null when the front controller serves the request.
	 *
	 * On a subfolder network WordPress's Apache rules drop the first folder of a path that ends in
	 * .php, or that goes on into wp-content, wp-admin or wp-includes, until the path names a file, so
	 * /shop/feed/wp-login.php runs /wp-login.php. Without the WordPress folder, or for a path with a
	 * dot segment or a NUL byte, which is never looked up, the named file is taken to exist.
	 *
	 * @param string[] $named       Segments up to and including the PHP file.
	 * @param bool     $ends_in_php Whether the whole request path ends in .php.
	 * @return string|null
	 */
	private function existingScript( $named, $ends_in_php ) {
		if ( null === $this->wordpress || array_intersect( $named, array( '.', '..' ) ) || false !== strpos( implode( '/', $named ), "\0" ) ) {
			return '/' . implode( '/', $named );
		}
		$base = self::segments( isset( $this->wordpress['path'] ) ? (string) $this->wordpress['path'] : '' );
		if ( array_slice( $named, 0, count( $base ) ) !== $base ) {
			return '/' . implode( '/', $named );
		}
		$relative = array_slice( $named, count( $base ) );
		$network  = ! empty( $this->wordpress['subfolder_network'] );
		$folder   = self::segments( isset( $this->wordpress['folder'] ) ? (string) $this->wordpress['folder'] : '' );
		if ( ! empty( $folder ) ) {
			return $this->scriptBelowFolder( $base, $folder, $relative, $network, $ends_in_php );
		}
		while ( ! empty( $relative ) ) {
			if ( is_file( rtrim( $this->wordpress['dir'], '/' ) . '/' . implode( '/', $relative ) ) ) {
				return '/' . implode( '/', array_merge( $base, $relative ) );
			}
			$core_folder = isset( $relative[1] ) && 1 === preg_match( '/^wp-(content|admin|includes)/', $relative[1] );
			if ( ! $network || ! ( $ends_in_php || $core_folder ) || count( $relative ) < 2 || 1 !== preg_match( '/^[_0-9a-zA-Z-]+$/', $relative[0] ) ) {
				return null;
			}
			array_shift( $relative );
		}
		return null;
	}

	/**
	 * The script on a network with WordPress in its own folder, null when the front controller serves
	 * the request. Its rewrite rules add the folder: a .php path, or one going into wp-content,
	 * wp-admin or wp-includes, runs <folder>/<path>, on a subfolder network after dropping at most
	 * one leading folder, so /feed/wp-login.php runs /wp/wp-login.php. A path already in the folder
	 * runs as named.
	 *
	 * @param string[] $base        Segments of the network path.
	 * @param string[] $folder      Segments of the folder WordPress is served from.
	 * @param string[] $relative    Segments of the named script below the network path.
	 * @param bool     $network     Whether it is a subfolder network.
	 * @param bool     $ends_in_php Whether the whole request path ends in .php.
	 * @return string|null
	 */
	private function scriptBelowFolder( $base, $folder, $relative, $network, $ends_in_php ) {
		$dir = rtrim( $this->wordpress['dir'], '/' ) . '/';
		if ( array_slice( $relative, 0, count( $folder ) ) === $folder ) {
			$inner = array_slice( $relative, count( $folder ) );
			return ! empty( $inner ) && is_file( $dir . implode( '/', $inner ) ) ? '/' . implode( '/', array_merge( $base, $relative ) ) : null;
		}
		$core      = '/^wp-(content|admin|includes)/';
		$droppable = $network && count( $relative ) > 1 && 1 === preg_match( '/^[_0-9a-zA-Z-]+$/', $relative[0] );
		// The core-folder rule comes first and its optional leading folder is greedy.
		if ( $droppable && 1 === preg_match( $core, $relative[1] ) ) {
			array_shift( $relative );
		} elseif ( 1 !== preg_match( $core, $relative[0] ) ) {
			if ( ! $ends_in_php ) {
				return null;
			}
			if ( $droppable ) {
				array_shift( $relative );
			}
		}
		return is_file( $dir . implode( '/', $relative ) ) ? '/' . implode( '/', array_merge( $base, $folder, $relative ) ) : null;
	}

	/**
	 * Whether the network's rewrite rules handle wp-content, wp-admin and wp-includes paths.
	 *
	 * @return bool
	 */
	private function rewritesCoreFolders() {
		return null !== $this->wordpress
			&& ( ! empty( $this->wordpress['subfolder_network'] ) || ! empty( $this->wordpress['folder'] ) );
	}

	/**
	 * The non-empty segments of a path.
	 *
	 * @param string $path Path.
	 * @return string[]
	 */
	private static function segments( $path ) {
		return array_values(
			array_filter(
				explode( '/', $path ),
				function ( $segment ) {
					return '' !== $segment;
				}
			)
		);
	}

	/**
	 * Path of the site's home URL, '' at the root.
	 *
	 * @return string
	 */
	private function homePath() {
		return isset( $this->site['home_path'] ) && is_string( $this->site['home_path'] ) ? $this->site['home_path'] : '';
	}

	/**
	 * Whether a value can be sent in a request line or a header: one line of UTF-8 text of limited size.
	 *
	 * @param mixed $value Field value.
	 * @return bool
	 */
	private static function isOneLine( $value ) {
		return is_string( $value )
			&& strlen( $value ) <= SiteAllowlistValidator::INPUT_MAX_BYTES
			&& 1 === preg_match( '/^[^\x00-\x08\x0A-\x1F\x7F]*\z/u', $value );
	}
}
