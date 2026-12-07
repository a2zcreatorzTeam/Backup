<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Bot;

/**
 * Outcome of validating a submitted site-owner allowlist.
 *
 * Each issue is array( 'list', 'index', 'value', 'code', 'message' ); 'index' is the
 * entry's position in the submitted list, -1 for an issue with the whole list.
 *
 * @since 4.1.4
 */
class SiteAllowlistValidation {

	/**
	 * The normalized allowlist.
	 *
	 * @var SiteAllowlist|null
	 */
	private $allowlist;

	/**
	 * Issues that block the save.
	 *
	 * @var array
	 */
	private $errors;

	/**
	 * Issues that do not block the save.
	 *
	 * @var array
	 */
	private $warnings;

	/**
	 * Hold the outcome.
	 *
	 * @param SiteAllowlist|null $allowlist The normalized allowlist, null when there are errors.
	 * @param array              $errors    Issues that block the save.
	 * @param array              $warnings  Issues that do not block the save.
	 */
	public function __construct( $allowlist, $errors, $warnings ) {
		$this->allowlist = $allowlist;
		$this->errors    = $errors;
		$this->warnings  = $warnings;
	}

	/**
	 * Whether the allowlist can be saved.
	 *
	 * @return bool
	 */
	public function isValid() {
		return empty( $this->errors ) && null !== $this->allowlist;
	}

	/**
	 * The normalized allowlist to save, null when any entry is invalid.
	 *
	 * @return SiteAllowlist|null
	 */
	public function allowlist() {
		return $this->isValid() ? $this->allowlist : null;
	}

	/**
	 * Issues that block the save.
	 *
	 * @return array
	 */
	public function errors() {
		return $this->errors;
	}

	/**
	 * Issues that do not block the save.
	 *
	 * @return array
	 */
	public function warnings() {
		return $this->warnings;
	}
}
