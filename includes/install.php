<?php
/** Activation: import the content structure and create the two pages. */
if ( ! defined( 'ABSPATH' ) ) { exit; }


/**
 * Pods blocks SQL clauses in shortcodes on new installs, which stops the Garage
 * page queries dead with "WHERE contains SQL that is not allowed".
 *
 * Sites running Pods from before 3.1 are grandfathered to 'simple'; anything
 * installed since defaults to '0'. Turn on the narrowest setting that works,
 * and only when it is currently off.
 *
 * @return string[] What was switched on; empty when nothing needed changing.
 */
function garage_registry_ensure_pods_settings() {
	if ( ! function_exists( 'pods_get_setting' ) ) { return array(); }

	$settings = get_option( 'pods_settings', array() );
	if ( ! is_array( $settings ) ) { $settings = array(); }
	$changed = array();

	if ( empty( $settings['dynamic_features_allow'] ) ) {
		$settings['dynamic_features_allow'] = '1';
		$changed[] = 'dynamic features enabled';
	}

	$enabled = isset( $settings['dynamic_features_enabled'] ) ? (array) $settings['dynamic_features_enabled'] : array();
	if ( ! in_array( 'display', $enabled, true ) ) {
		$enabled[] = 'display';
		$settings['dynamic_features_enabled'] = array_values( $enabled );
		$changed[] = 'display features enabled';
	}

	$sql = isset( $settings['dynamic_features_allow_sql_clauses'] ) ? (string) $settings['dynamic_features_allow_sql_clauses'] : '';
	if ( '' === $sql || '0' === $sql ) {
		$settings['dynamic_features_allow_sql_clauses'] = 'simple';
		$changed[] = 'simple SQL clauses allowed in shortcodes';
	}

	if ( $changed ) {
		update_option( 'pods_settings', $settings );
		if ( function_exists( 'pods_transient_clear' ) ) {
			pods_transient_clear( 'pods_dynamic_features_allow_sql_clauses' );
		}
		update_option( 'garage_registry_pods_changed', $changed );
	}

	return $changed;
}

/** Existing installs heal themselves without needing a reactivation. */
add_action( 'admin_init', function () {
	if ( GARAGE_REGISTRY_VERSION === get_option( 'garage_registry_pods_checked' ) ) { return; }
	if ( ! garage_registry_has_pods() ) { return; }
	garage_registry_ensure_pods_settings();
	update_option( 'garage_registry_pods_checked', GARAGE_REGISTRY_VERSION );
} );

/** Say what was changed, once. */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$changed = get_option( 'garage_registry_pods_changed' );
	if ( empty( $changed ) ) { return; }
	delete_option( 'garage_registry_pods_changed' );
	echo '<div class="notice notice-info is-dismissible"><p><strong>Dragonsys Garage Registry</strong> turned on the Pods settings it needs: ';
	echo esc_html( implode( ', ', (array) $changed ) );
	echo '. These live under Pods Admin &rsaquo; Settings &rsaquo; Dynamic Features, and the Garage page cannot query your vehicles without them.</p></div>';
} );

/**
 * Activation hook: set Pods up, import the structure and create the pages.
 *
 * @return void
 */
function garage_registry_activate() {
	if ( ! garage_registry_has_pods() ) { return; }
	garage_registry_ensure_pods_settings();
	if ( 'imported' === garage_registry_import_structure() ) {
		// A fresh install already has the current structure, so no upgrade notice.
		update_option( 'garage_registry_structure_version', GARAGE_REGISTRY_VERSION, false );
	}
	garage_registry_create_pages();
	flush_rewrite_rules();
	update_option( 'garage_registry_version', GARAGE_REGISTRY_VERSION );
}

/**
 * Import the content types, fields and display templates.
 *
 * Uses Pods' own package importer, the same code its Migrate screen runs, so the
 * bundled data/garage-package.json can also be pasted in by hand if this fails.
 * Skipped entirely when a vehicle pod already exists, so it can never overwrite
 * an existing garage.
 *
 * @return string 'imported', 'skipped', 'missing' or 'error'.
 */
function garage_registry_import_structure() {
	$api = pods_api();

	try {
		$existing = $api->load_pod( array( 'name' => 'vehicle' ), false );
	} catch ( Exception $e ) {
		$existing = null;
	}
	if ( $existing ) {
		update_option( 'garage_registry_import', 'skipped: a vehicle pod already exists' );
		return 'skipped';
	}

	$file = GARAGE_REGISTRY_DIR . 'data/garage-package.json';
	if ( ! file_exists( $file ) ) {
		update_option( 'garage_registry_import', 'failed: data/garage-package.json is missing' );
		return 'missing';
	}

	if ( ! class_exists( 'Pods_Migrate_Packages' ) ) {
		update_option( 'garage_registry_import', 'failed: this build of Pods has no package importer' );
		return 'error';
	}

	try {
		$ok = Pods_Migrate_Packages::import( file_get_contents( $file ) );
		$api->cache_flush_pods();
		update_option( 'garage_registry_import', $ok ? 'imported' : 'failed: the importer returned false' );
		return $ok ? 'imported' : 'error';
	} catch ( Exception $e ) {
		update_option( 'garage_registry_import', 'failed: ' . $e->getMessage() );
		return 'error';
	}
}

/**
 * Create The Garage and Timeslips pages unless those slugs are already taken.
 *
 * @return void
 */
function garage_registry_create_pages() {
	$file = GARAGE_REGISTRY_DIR . 'data/pages.json';
	if ( ! file_exists( $file ) ) { return; }
	$pages = json_decode( file_get_contents( $file ), true );
	foreach ( (array) $pages as $p ) {
		if ( empty( $p['slug'] ) ) { continue; }
		if ( get_page_by_path( $p['slug'] ) ) { continue; }
		wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $p['title'],
			'post_name'    => $p['slug'],
			'post_content' => $p['content'],
		) );
	}
}

/** Say so if the import did not work, rather than failing quietly. */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$state = get_option( 'garage_registry_import', '' );
	if ( 0 !== strpos( (string) $state, 'failed' ) ) { return; }
	echo '<div class="notice notice-error is-dismissible"><p><strong>Dragonsys Garage Registry:</strong> ' . esc_html( rtrim( (string) $state, '.' ) ) . '.';
	echo ' You can still set it up by pasting <code>data/garage-package.json</code> into Pods Admin &rsaquo; Migrate &rsaquo; Packages, or deactivate and reactivate the plugin to try again.</p></div>';
} );
