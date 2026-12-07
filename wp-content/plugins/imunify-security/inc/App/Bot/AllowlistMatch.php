<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Which allowlist rule let a request through, and who owns that rule.
 *
 * The type is an AllowlistType value, recorded in the stats `bot` field of the `whitelisted` category.
 *
 * @since 4.1.4
 */
class AllowlistMatch {

	const TYPE_IP          = AllowlistType::IP;
	const TYPE_USER_AGENT  = AllowlistType::USER_AGENT;
	const TYPE_REST_API    = AllowlistType::REST_API;
	const TYPE_PATH        = AllowlistType::PATH;
	const TYPE_WP_INTERNAL = AllowlistType::WP_INTERNAL;
	const TYPE_WOOCOMMERCE = AllowlistType::WOOCOMMERCE;
	const TYPE_SAME_SERVER = AllowlistType::SAME_SERVER;

	const SOURCE_HOSTING_PROVIDER = 'hosting_provider';
	const SOURCE_IMUNIFY          = 'imunify_security';
	const SOURCE_SITE_OWNER       = 'site_owner';

	/**
	 * One of the TYPE_* values.
	 *
	 * @var string
	 */
	private $type;

	/**
	 * The rule that matched, as the site owner sees it.
	 *
	 * @var string
	 */
	private $entry;

	/**
	 * One of the SOURCE_* values.
	 *
	 * @var string
	 */
	private $source;

	/**
	 * Site-owner note on the rule, '' otherwise.
	 *
	 * @var string
	 */
	private $note;

	/**
	 * Describe a match.
	 *
	 * @param string $type   One of the TYPE_* values.
	 * @param string $entry  The rule that matched.
	 * @param string $source One of the SOURCE_* values.
	 * @param string $note   Site-owner note on the rule.
	 */
	public function __construct( $type, $entry, $source, $note = '' ) {
		$this->type   = (string) $type;
		$this->entry  = (string) $entry;
		$this->source = (string) $source;
		$this->note   = (string) $note;
	}

	/**
	 * The match type.
	 *
	 * @return string
	 */
	public function type() {
		return $this->type;
	}

	/**
	 * The rule that matched.
	 *
	 * @return string
	 */
	public function entry() {
		return $this->entry;
	}

	/**
	 * Who owns the rule.
	 *
	 * @return string
	 */
	public function source() {
		return $this->source;
	}

	/**
	 * Site-owner note on the rule.
	 *
	 * @return string
	 */
	public function note() {
		return $this->note;
	}

	/**
	 * The match as a plain array, for JSON responses.
	 *
	 * @return array
	 */
	public function toArray() {
		return array(
			'type'   => $this->type,
			'entry'  => $this->entry,
			'source' => $this->source,
			'note'   => $this->note,
		);
	}
}
