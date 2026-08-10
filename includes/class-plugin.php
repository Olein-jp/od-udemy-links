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
	 * Registers runtime hooks.
	 *
	 * @return void
	 */
	public static function boot() {
		Post_Types::register_hooks();
		Redirector::register_hooks();

		if ( is_admin() ) {
			Admin::register_hooks();
		}
	}

	/**
	 * Registers rewrite rules and flushes them on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		Post_Types::register();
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
