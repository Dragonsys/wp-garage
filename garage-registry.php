<?php
/**
 * Plugin Name:       Dragonsys Garage Registry
 * Plugin URI:        https://github.com/Dragonsys/wp-garage
 * Description:       A registry for car projects: vehicles, modifications, timeslips, dyno runs, tracks, clubs and race series. It titles your entries for you, looks up the weather at the track to work out density altitude, and can generate a vehicle illustration with an AI image service if you switch that on. Requires the free Pods plugin.
 * Version:           1.3.0-dev
 * Requires at least: 6.7
 * Requires PHP:      8.4
 * Requires Plugins:  pods
 * Author:            Dragonsys
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dragonsys-garage-registry
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'GARAGE_REGISTRY_VERSION', '1.3.0-dev' );
define( 'GARAGE_REGISTRY_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Pods does the heavy lifting; without it there is nothing to hang this on.
 *
 * @return bool
 */
function garage_registry_has_pods() {
	return function_exists( 'pods_api' ) && defined( 'PODS_VERSION' );
}

require_once GARAGE_REGISTRY_DIR . 'includes/install.php';
require_once GARAGE_REGISTRY_DIR . 'includes/media-titles.php';
require_once GARAGE_REGISTRY_DIR . 'includes/maintenance.php';
require_once GARAGE_REGISTRY_DIR . 'includes/prefix-migration.php';

/**
 * Load the Pods dependent pieces on plugins_loaded, not at file scope.
 *
 * WordPress loads plugins in alphabetical order, so dragonsys-garage-registry runs before
 * pods and a check for pods_api() at file scope is always false.
 */
add_action( 'plugins_loaded', function () {
	if ( ! garage_registry_has_pods() ) { return; }
	require_once GARAGE_REGISTRY_DIR . 'includes/titles.php';
	require_once GARAGE_REGISTRY_DIR . 'includes/weather.php';
	require_once GARAGE_REGISTRY_DIR . 'includes/hp-inline.php';
	require_once GARAGE_REGISTRY_DIR . 'includes/vehicle-images.php';
	require_once GARAGE_REGISTRY_DIR . 'includes/appearance.php';
	require_once GARAGE_REGISTRY_DIR . 'includes/editor.php';
	require_once GARAGE_REGISTRY_DIR . 'includes/vehicle-picker.php';
	require_once GARAGE_REGISTRY_DIR . 'includes/manufacturers.php';
	require_once GARAGE_REGISTRY_DIR . 'includes/structure.php';
	require_once GARAGE_REGISTRY_DIR . 'includes/shortcodes.php';
}, 5 );

add_action( 'admin_notices', function () {
	if ( garage_registry_has_pods() ) { return; }
	echo '<div class="notice notice-error"><p><strong>Dragonsys Garage Registry</strong> needs the free ';
	echo '<a href="https://wordpress.org/plugins/pods/">Pods</a> plugin. Install and activate Pods, ';
	echo 'then deactivate and reactivate Dragonsys Garage Registry so the content structure can be imported.</p></div>';
} );

register_activation_hook( __FILE__, 'garage_registry_activate' );
