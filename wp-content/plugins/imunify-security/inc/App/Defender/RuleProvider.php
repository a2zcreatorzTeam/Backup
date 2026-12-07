<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2025 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Defender;

use CloudLinux\Imunify\App\DataStore;
use CloudLinux\Imunify\App\Debug;
use CloudLinux\Imunify\Vendor\Imunify\Waf\Contract\ComponentProviderInterface;
use CloudLinux\Imunify\Vendor\Imunify\Waf\Contract\RuleSourceInterface;
use CloudLinux\Imunify\Vendor\Imunify\Waf\Model\Component;
use CloudLinux\Imunify\Vendor\Imunify\Waf\Model\Rule;
use CloudLinux\Imunify\Vendor\Imunify\Waf\Model\RuleCollection;
use CloudLinux\Imunify\Vendor\Imunify\Waf\Model\RuleSet;
use CloudLinux\Imunify\Vendor\Imunify\Waf\TargetResolver;
use CloudLinux\Imunify\Vendor\Imunify\Waf\WordPress\WordPressComponentProvider;

/**
 * Rule provider class.
 *
 * Handles loading and providing rules for the Defender system.
 *
 * @since 2.1.0
 */
class RuleProvider extends CachedFileProvider implements RuleSourceInterface {

	/**
	 * Rules file name.
	 */
	const RULES_FILE_NAME = 'rules.php';

	/**
	 * Transient name for caching rules.
	 */
	const RULES_TRANSIENT = 'imunify_security_rules';

	/**
	 * Debug instance.
	 *
	 * @var Debug
	 * @phpstan-ignore-next-line
	 */
	private $debug;

	/**
	 * Active plugins, theme and core (local cache).
	 *
	 * @var ComponentProviderInterface|null
	 */
	private $components = null;

	/**
	 * Rule validity and target checks.
	 *
	 * @var TargetResolver
	 */
	private $targetResolver;

	/**
	 * Cached rules (local cache for the duration of the request).
	 *
	 * @var RuleCollection|null
	 */
	private $rules = null;

	/**
	 * Ruleset version.
	 *
	 * @var string
	 */
	private $rulesetVersion = '';

	/**
	 * Constructor.
	 *
	 * @param Debug     $debug Debug instance.
	 * @param DataStore $dataStore Data store instance.
	 */
	public function __construct( $debug, $dataStore ) {
		$this->debug          = $debug;
		$this->dataStore      = $dataStore;
		$this->targetResolver = new TargetResolver();

		// Force reload rules when any plugin is activated or deactivated.
		add_action( 'activated_plugin', array( $this, 'onPluginActivation' ), 10, 2 );
		add_action( 'deactivated_plugin', array( $this, 'onPluginDeactivation' ), 10, 2 );

		// Force reload rules when theme is switched.
		add_action( 'switch_theme', array( $this, 'onThemeSwitch' ), 10, 3 );

		// Force reload rules when WordPress, plugins, or themes are updated.
		add_action( 'upgrader_process_complete', array( $this, 'onUpgraderProcessComplete' ), 10, 2 );
	}

	/**
	 * Get the filename for this provider.
	 *
	 * @since 3.0.0
	 *
	 * @return string The filename.
	 */
	protected function getFileName() {
		return self::RULES_FILE_NAME;
	}

	/**
	 * The rules for this request, for the WAF engine.
	 *
	 * @return RuleSet
	 */
	public function getRuleSet() {
		$rules = $this->loadRules();

		return new RuleSet( $rules, $this->getRulesetVersion() );
	}

	/**
	 * Force reload rules when any plugin is activated.
	 *
	 * @param string $plugin The plugin slug.
	 * @param bool   $network_wide Whether the plugin was activated network-wide.
	 * @return void
	 */
	public function onPluginActivation( $plugin, $network_wide ) {
		$this->forceRulesReload();
	}

	/**
	 * Force reload rules when any plugin is deactivated.
	 *
	 * @param string $plugin The plugin slug.
	 * @param bool   $network_deactivating_wide Whether the plugin was deactivated network-wide.
	 *
	 * @return void
	 */
	public function onPluginDeactivation( $plugin, $network_deactivating_wide ) {
		$this->forceRulesReload();
	}

	/**
	 * Force reload rules when theme is switched.
	 *
	 * @param string    $new_name The new theme name.
	 * @param \WP_Theme $new_theme The new theme object.
	 * @param \WP_Theme $old_theme The old theme object.
	 *
	 * @return void
	 */
	public function onThemeSwitch( $new_name, $new_theme, $old_theme ) {
		$this->forceRulesReload();
	}

	/**
	 * Drop the cached rules when WordPress, a plugin, or a theme is updated or installed.
	 *
	 * Other entity types and actions are ignored.
	 *
	 * @param \WP_Upgrader $upgrader   Upgrader instance.
	 * @param array        $hook_extra Extra arguments passed to hooked filters.
	 *
	 * @return void
	 */
	public function onUpgraderProcessComplete( $upgrader, $hook_extra ) {
		if ( ! isset( $hook_extra['type'] ) || ! in_array( $hook_extra['type'], array( 'core', 'plugin', 'theme' ), true ) ) {
			return;
		}

		// An install can overwrite an active plugin or theme just as an update does.
		if ( ! isset( $hook_extra['action'] ) || ! in_array( $hook_extra['action'], array( 'update', 'install' ), true ) ) {
			return;
		}

		// This runs in the process that still holds the old plugin, so a rebuild
		// here would key the new files' rules on the old version.
		$this->clearRulesCache();
	}

	/**
	 * Drop the cached rules without rebuilding them.
	 *
	 * @since 4.1.3
	 *
	 * @return void
	 */
	public function clearRulesCache() {
		$this->components = null;
		$this->rules      = null;

		if ( ! $this->dataStore->isDataFileAvailable( self::RULES_FILE_NAME ) ) {
			return;
		}

		$fileStats = stat( $this->getRulesFilePath() );
		if ( is_array( $fileStats ) ) {
			delete_transient( $this->buildTransientName( $fileStats ) );
		}
	}

	/**
	 * Load rules from transient cache or rules file.
	 *
	 * @param bool $ignoreCache Whether to ignore cache and force reload from file.
	 *
	 * @return RuleCollection Collection of rules or empty collection if no rules are available.
	 */
	public function loadRules( $ignoreCache = false ) {

		// Return cached rules if already loaded during this request.
		if ( null !== $this->rules && ! $ignoreCache ) {
			return $this->rules;
		}

		if ( $this->dataStore->isDataFileAvailable( self::RULES_FILE_NAME ) ) {

			// Use atomic stat call to avoid race conditions between mtime and size checks.
			$rulesFilePath = $this->getRulesFilePath();
			$fileStats     = stat( $rulesFilePath );

			if ( is_array( $fileStats ) ) {
				// Create unique transient name using both modification time and file size.
				$transientName = $this->buildTransientName( $fileStats );

				// Try to load from transient first (unless cache should be ignored).
				if ( ! $ignoreCache ) {
					$cachedData = get_transient( $transientName );

					if ( is_array( $cachedData ) && isset( $cachedData['rules'] ) ) {
						// Return cached rules if available.
						$this->rulesetVersion = isset( $cachedData['version'] ) ? $cachedData['version'] : '';
						$result               = RuleCollection::fromArray( $cachedData['rules'] );
						$this->rules          = $result;
						return $result;
					}
				}

				// If no cached rules or cache should be ignored, load from file and cache them.
				// WordPress transients provide built-in stampede protection.
				$rulesData = $this->loadRulesFromFile();
				$rules     = isset( $rulesData['rules'] ) ? $rulesData['rules'] : array();
				$result    = $this->getRelevantRules( $rules );

				// Cache the rules and version for 6 hours if we have valid rules.
				$cacheData = array(
					'version' => $this->rulesetVersion,
					'rules'   => $result->toArray(),
				);
				set_transient( $transientName, $cacheData, self::TRANSIENT_LIFETIME );
				$this->rules = $result;
				return $result;
			}
		}

		$result      = RuleCollection::withNoRules();
		$this->rules = $result;
		return $result;
	}

	/**
	 * Load rules from the rules file.
	 *
	 * @return array Array with 'version' and 'rules' keys, or empty array if file doesn't exist or is invalid.
	 */
	public function loadRulesFromFile() {
		$data = $this->loadDataFromFile();

		if ( ! $data || ! is_array( $data ) ) {
			$this->rulesetVersion = '';
			return array(
				'version' => '',
				'rules'   => array(),
			);
		}

		// Extract version and rules from the new structure.
		$this->rulesetVersion = isset( $data['version'] ) ? $data['version'] : '';
		$rules                = isset( $data['rules'] ) && is_array( $data['rules'] ) ? $data['rules'] : array();

		return array(
			'version' => $this->rulesetVersion,
			'rules'   => $rules,
		);
	}

	/**
	 * Get the rules file path.
	 *
	 * @return string The rules file path.
	 */
	public function getRulesFilePath() {
		return $this->getFilePath();
	}

	/**
	 * Build transient name from file statistics.
	 *
	 * @param array $fileStats File statistics from stat() call.
	 *
	 * @return string Transient name.
	 */
	public function buildTransientName( $fileStats ) {
		// The cached value is filtered by plugin version, so the key has to carry it.
		return self::RULES_TRANSIENT . '_' . $this->getPluginVersion() . '_' . $fileStats['mtime'] . '_' . $fileStats['size'];
	}

	/**
	 * Get the plugin version used to key the rules cache.
	 *
	 * @since 4.1.3
	 *
	 * @return string Plugin version.
	 */
	protected function getPluginVersion() {
		return defined( 'IMUNIFY_SECURITY_VERSION' ) ? IMUNIFY_SECURITY_VERSION : 'dev';
	}

	/**
	 * Force reload rules from file and update cache.
	 *
	 * @return RuleCollection Collection of rules.
	 */
	public function forceRulesReload() {
		$this->components = null;
		$this->rules      = null;
		return $this->loadRules( true );
	}

	/**
	 * Force reload data from file.
	 *
	 * Implementation of abstract method from CachedFileProvider.
	 *
	 * @since 3.0.0
	 *
	 * @return RuleCollection Collection of rules.
	 */
	public function forceReload() {
		return $this->forceRulesReload();
	}

	/**
	 * Check if the rule has all required fields.
	 *
	 * @param Rule $rule Rule object.
	 *
	 * @return bool True if the rule is valid, false otherwise.
	 */
	public function isRuleValid( $rule ) {
		return $this->targetResolver->isRuleValid( $rule );
	}

	/**
	 * The active component the rule targets, when its version is in the rule's range,
	 * named by the rule's slug.
	 *
	 * @param Rule $rule Rule object.
	 *
	 * @return Component|null
	 */
	public function getTargetInfo( $rule ) {
		if ( null === $this->components ) {
			$this->components = $this->createComponentProvider();
		}

		$component = $this->targetResolver->resolve( $rule, $this->components->getComponents() );
		if ( null === $component ) {
			return null;
		}

		// Incidents report the rule's slug, and none for core.
		$slug = 'core' === $component->getType() ? '' : (string) $rule->getSlug();

		return new Component( $component->getType(), $slug, $component->getVersion() );
	}

	/**
	 * Create the provider of the site's active components.
	 *
	 * @return ComponentProviderInterface
	 */
	protected function createComponentProvider() {
		return new WordPressComponentProvider();
	}

	/**
	 * Filter and return only relevant rules.
	 *
	 * Rule is relevant if it is valid and its target is present on the site.
	 *
	 * @param array $rules Array of rules.
	 *
	 * @return RuleCollection Collection of relevant rules.
	 */
	private function getRelevantRules( $rules ) {
		// Validate and filter rules.
		$result = new RuleCollection();
		if ( ! empty( $rules ) ) {
			foreach ( $rules as $id => $ruleData ) {
				$rule = Rule::fromArray( $id, $ruleData );
				if ( $this->isRuleValid( $rule ) && $this->getTargetInfo( $rule ) ) {
					$result->addRule( $rule );
				}
			}
		}
		return $result;
	}

	/**
	 * Get the ruleset version.
	 *
	 * @return string Ruleset version.
	 */
	public function getRulesetVersion() {
		return $this->rulesetVersion;
	}
}
