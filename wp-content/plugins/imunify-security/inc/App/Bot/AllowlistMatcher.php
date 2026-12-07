<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Classifier-agnostic allowlist rule set.
 *
 * Each implementation inspects a loosely-typed $context array (keys:
 * 'uri', 'base_path', 'headers', 'ip', 'remote_addr', 'ua', 'script_name') and
 * returns the rule that matched when the request must bypass classification and
 * rate limiting. The interface is narrow on purpose — RequestAllowlist
 * composes matchers in priority order and returns on the first match,
 * so each matcher can be reasoned about in isolation.
 *
 * 'headers' arrives with lower-case header names — Pipeline guarantees it,
 * so matchers look keys up directly instead of re-normalising the map on
 * every request.
 *
 * 'base_path' is the install's subdirectory ('' on a root install), derived
 * from SCRIPT_NAME the way Honeypot::basePathFromScriptName() does.
 *
 * @since 4.0.0
 * @since 4.1.3 Added 'base_path' to the context.
 * @since 4.1.4 match() replaces matches() and reports the rule; added 'script_name' to the context.
 */
interface AllowlistMatcher {

	/**
	 * The rule that allowlists the given request context.
	 *
	 * @param array $context Request context (uri/base_path/headers/ip/remote_addr/ua/script_name).
	 * @return AllowlistMatch|null Null when no rule matches.
	 */
	public function match( $context );
}
