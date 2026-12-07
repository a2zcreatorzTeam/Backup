<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Ordered composite of AllowlistMatcher instances.
 *
 * Matcher order carries intent: cheapest / most likely matchers first
 * (WP internals → WooCommerce URIs → REST namespaces → monitoring UAs →
 * site-owner entries → same-server requests). Construction order is preserved,
 * and match() short-circuits on the first match, so a request one of the early
 * matchers accepts never reaches the rest of the chain, and the first match is
 * the one recorded.
 *
 * Non-matcher entries in the constructor list are silently dropped so
 * a mis-wired container does not fatal the hot path.
 *
 * @since 4.0.0
 */
class RequestAllowlist {

	/**
	 * Ordered list of matchers kept for first-match short-circuit.
	 *
	 * @var AllowlistMatcher[]
	 */
	private $matchers = array();

	/**
	 * Wire up the composite over an ordered list of matchers.
	 *
	 * @param array $matchers Ordered list of AllowlistMatcher.
	 */
	public function __construct( $matchers ) {
		if ( ! is_array( $matchers ) ) {
			return;
		}
		foreach ( $matchers as $m ) {
			if ( $m instanceof AllowlistMatcher ) {
				$this->matchers[] = $m;
			}
		}
	}

	/**
	 * The first rule that allowlists this request context.
	 *
	 * @since 4.1.4
	 *
	 * @param array $context Keys: uri, base_path, headers (lower-case names),
	 *                       ip, remote_addr, ua, script_name.
	 * @return AllowlistMatch|null
	 */
	public function match( $context ) {
		foreach ( $this->matchers as $matcher ) {
			$match = $matcher->match( $context );
			if ( $match instanceof AllowlistMatch ) {
				return $match;
			}
		}
		return null;
	}
}
