<?php
/** Activation: import the content structure and create the two pages. */
if ( ! defined( 'ABSPATH' ) ) { exit; }


/**
 * Remove two options that version 1.2 left behind.
 *
 * Earlier versions switched on some of Pods' own settings and kept a note of what they had
 * changed. They no longer touch those settings, so the notes are of no use. The Pods settings
 * themselves are left exactly as they are.
 *
 * @return void
 */
function garage_registry_forget_pods_notes() {
	foreach ( array( 'garage_registry_pods_changed', 'garage_registry_pods_checked' ) as $name ) {
		if ( null !== get_option( $name, null ) ) {
			delete_option( $name );
		}
	}
}

add_action( 'admin_init', 'garage_registry_forget_pods_notes' );

/**
 * The page shortcodes that versions before 1.3 wrote, each with the one that replaces it.
 *
 * Those used the [pods] shortcode with SQL clauses in it, which Pods blocks unless its own
 * security settings are loosened. The strings are matched exactly, so a page you have edited
 * keeps everything you changed.
 *
 * @return array<string, string> Old shortcode text, then the new shortcode.
 */
function garage_registry_legacy_page_shortcodes() {
	$order = "CAST(IFNULL(NULLIF(display_order.meta_value,''),0) AS SIGNED) DESC, post_title ASC";

	return array(
		'[pods name="vehicle" where="ownership_status.meta_value = \'owned\'" limit="-1" orderby="' . $order . '" template="Vehicle Card"]' => '[garage_registry_list list="vehicles_owned"]',
		'[pods name="vehicle" where="ownership_status.meta_value IN (\'previous\',\'sold\')" limit="-1" orderby="' . $order . '" template="Vehicle Card"]' => '[garage_registry_list list="vehicles_previous"]',
		'[pods name="vehicle" where="ownership_status.meta_value IN (\'wanted\',\'other\',\'sponsor_current\',\'sponsor\')" limit="-1" orderby="' . $order . '" template="Vehicle Card"]' => '[garage_registry_list list="vehicles_other"]',
		'[pods name="race_result" orderby="result_date.meta_value DESC" limit="-1" template="Timeslip Row (All)"]' => '[garage_registry_list list="timeslips_all"]',
	);
}

/**
 * Swap the old shortcodes in a page's text for the new ones.
 *
 * @param string $content The page content.
 * @return string The content, unchanged when none of the old shortcodes are in it.
 */
function garage_registry_upgrade_page_content( $content ) {
	return strtr( $content, garage_registry_legacy_page_shortcodes() );
}

add_action( 'admin_init', 'garage_registry_upgrade_pages' );

/**
 * Bring the two pages this plugin created up to date, once for each version.
 *
 * Only the old shortcodes are replaced; the rest of each page is left as you have it.
 *
 * @return int How many pages were changed.
 */
function garage_registry_upgrade_pages() {
	if ( GARAGE_REGISTRY_VERSION === get_option( 'garage_registry_pages_upgraded' ) ) {
		return 0;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return 0;
	}

	$changed = 0;
	$file    = GARAGE_REGISTRY_DIR . 'data/pages.json';
	$pages   = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();

	foreach ( (array) $pages as $page ) {
		if ( empty( $page['slug'] ) ) {
			continue;
		}

		$existing = get_page_by_path( $page['slug'] );

		if ( ! $existing ) {
			continue;
		}

		$content = garage_registry_upgrade_page_content( $existing->post_content );

		if ( $content === $existing->post_content ) {
			continue;
		}

		wp_update_post( array( 'ID' => $existing->ID, 'post_content' => wp_slash( $content ) ) );
		++$changed;
	}

	update_option( 'garage_registry_pages_upgraded', GARAGE_REGISTRY_VERSION, false );

	return $changed;
}
/**
 * Activation hook: import the structure and create the pages.
 *
 * It prints nothing, talks to no other server and leaves Pods' settings alone.
 *
 * @return void
 */
function garage_registry_activate() {
	if ( ! garage_registry_has_pods() ) { return; }
	if ( 'imported' === garage_registry_import_structure() ) {
		// A fresh install already has the current structure, so no upgrade notice.
		update_option( 'garage_registry_structure_version', GARAGE_REGISTRY_VERSION, false );

		// It also has nothing to migrate. These mark the one-off clean-ups written for sites that
		// kept the old free-text manufacturer and the unused fields as already finished.
		update_option( 'garage_registry_mfg_migrated', array( 'when' => current_time( 'mysql' ), 'status' => 'done', 'fresh' => true ), false );
		update_option( 'garage_registry_obsolete_dropped', 1, false );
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
