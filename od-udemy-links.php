<?php
/**
 * Plugin Name: OD Udemy Links
 * Description: Udemy links management for WordPress.
 * Version: 0.1.0
 * Requires at least: 5.9
 * Requires PHP: 7.4
 * Author: Koji Kuno
 * Author URI: https://olein-design.com
 * Update URI: https://github.com/Olein-jp/od-udemy-links
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: od-udemy-links
 *
 * @package OdUdemyLinks
 */

defined( 'ABSPATH' ) || exit;

/**
 * Initializes the GitHub-based plugin updater.
 *
 * @return void
 */
function od_udemy_links_initialize_updater() {
	$autoload_path = __DIR__ . '/vendor/autoload.php';

	if ( ! is_readable( $autoload_path ) ) {
		return;
	}

	require_once $autoload_path;

	new Inc2734\WP_GitHub_Plugin_Updater\Bootstrap(
		plugin_basename( __FILE__ ),
		'Olein-jp',
		'od-udemy-links'
	);
}

od_udemy_links_initialize_updater();
