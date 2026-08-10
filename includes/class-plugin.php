<?php
/**
 * Main plugin loader.
 *
 * @package OdUdemyLinks
 */

namespace OleinDesign\UdemyLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the plugin's hooks and lifecycle callbacks.
 */
final class Plugin {

	/**
	 * Current plugin version.
	 *
	 * @var string
	 */
	const VERSION = '0.2.0';

	/**
	 * Registers runtime hooks.
	 *
	 * @return void
	 */
	public static function boot() {
		Settings::register_hooks();
		Migration::register_hooks();
		Redirector::register_hooks();
	}

	/**
	 * Registers rewrite rules and flushes them on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		Migration::run();
		Redirector::add_rewrite_rules();
		flush_rewrite_rules();
	}

	/**
	 * Flushes rewrite rules on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
