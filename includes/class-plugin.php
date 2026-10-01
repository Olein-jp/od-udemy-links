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
	const VERSION = '0.3.2';

	/**
	 * Registers runtime hooks.
	 *
	 * @return void
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		Settings::register_hooks();
		Migration::register_hooks();
		Redirector::register_hooks();
	}

	/**
	 * Loads the plugin translations for non-WordPress.org installations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain(
			'od-udemy-links',
			false,
			dirname( plugin_basename( dirname( __DIR__ ) . '/od-udemy-links.php' ) ) . '/languages'
		);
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
