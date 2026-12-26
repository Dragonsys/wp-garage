<?php
/**
 * Horsepower type inline.
 *
 * Puts the advertised/measured dropdown on the same line as the horsepower number on the vehicle edit screen.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Puts the Horsepower Type dropdown on the same line as the Horsepower number
 * on the vehicle edit screen, and hides its own empty row.
 *
 * The script is assets/js/hp-inline.js and the layout rules are in assets/css/admin.css; both load on the vehicle edit screen only.
 *
 * @return void
 */
function garage_registry_hp_inline_assets() {
	if ( 'vehicle' !== garage_registry_edit_screen_type() ) { return; }
	garage_registry_enqueue_admin_style();
	garage_registry_enqueue_admin_script( 'hp-inline' );
}
add_action( 'admin_enqueue_scripts', 'garage_registry_hp_inline_assets' );
