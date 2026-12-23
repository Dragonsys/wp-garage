<?php
/**
 * Garage Registry - content structure updates.
 *
 * Activation imports the content structure only when there isn't one already,
 * which is right: it stops an upgrade trampling a site in use. The cost is
 * that a release which changes the *structure* - a new field, a relationship
 * that now takes several values - never reaches an existing install.
 *
 * This is the deliberate way to pull those changes in. It uses the same
 * package file a fresh install uses, so there is one source of truth.
 *
 * @package Garage_Registry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fields that earlier versions created and this one no longer uses.
 *
 * The importer only adds and updates - it never deletes - so anything retired
 * has to be named here. Removed only after the data that depended on it has
 * been migrated.
 *
 * @return array<string, string[]> Field names to remove, by pod name.
 */
function garage_registry_obsolete_fields() {
	return array(
		'modification' => array(
			// Held 0000-00-00 on every record; never actually used.
			'mod_installed',
			// Replaced by the shared Manufacturers list.
			'mod_manufacturer',
			'mod_manufacturer_link',
		),
	);
}

/**
 * Import the packaged content structure over the top of what's here.
 *
 * Pods matches pods, groups and fields by name and updates them in place, so
 * this adds what is missing and corrects what has changed without duplicating
 * anything or dropping your content.
 *
 * @return array{pods: int, added: string[]}|WP_Error The pod count and the names of the pods added, or why it failed.
 */
function garage_registry_update_structure() {
	$file = GARAGE_REGISTRY_DIR . 'data/garage-package.json';

	if ( ! file_exists( $file ) ) {
		return new WP_Error( 'missing', 'data/garage-package.json is missing from the plugin folder.' );
	}

	if ( ! class_exists( 'Pods_Migrate_Packages' ) ) {
		$component = PODS_DIR . 'components/Migrate-Packages/Migrate-Packages.php';

		if ( file_exists( $component ) ) {
			require_once $component;
		}
	}

	if ( ! class_exists( 'Pods_Migrate_Packages' ) ) {
		return new WP_Error( 'pods', 'The Pods package importer is not available.' );
	}

	$before = array();

	foreach ( pods_api()->load_pods( array( 'names' => true ) ) as $name ) {
		$before[] = $name;
	}

	// false = add and update, never delete. Deletions are handled explicitly
	// in garage_registry_drop_obsolete_fields, and only after migration.
	$imported = Pods_Migrate_Packages::import( (string) file_get_contents( $file ), false );

	if ( ! $imported ) {
		return new WP_Error( 'import', 'Pods reported that the import failed.' );
	}

	pods_api()->cache_flush_pods();

	$after = array();

	foreach ( pods_api()->load_pods( array( 'names' => true ) ) as $name ) {
		$after[] = $name;
	}

	update_option( 'garage_registry_structure_version', GARAGE_REGISTRY_VERSION, false );

	return array(
		'pods'  => count( $after ),
		'added' => array_values( array_diff( $after, $before ) ),
	);
}

add_action( 'admin_init', 'garage_registry_drop_obsolete_fields', 30 );

/**
 * Remove retired fields, but only once their data has been moved.
 *
 * Runs after garage_registry_maybe_migrate_manufacturers, which is at
 * priority 20 - the manufacturer text has to still be readable while that
 * runs.
 *
 * @return void
 */
function garage_registry_drop_obsolete_fields() {
	if ( get_option( 'garage_registry_obsolete_dropped' ) ) {
		return;
	}

	$migrated = get_option( 'garage_registry_mfg_migrated' );

	if ( empty( $migrated['status'] ) || 'done' !== $migrated['status'] ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'pods_api' ) ) {
		return;
	}

	$dropped = array();

	foreach ( garage_registry_obsolete_fields() as $pod => $fields ) {
		foreach ( $fields as $field ) {
			try {
				$existing = pods_api()->load_field( array( 'pod' => $pod, 'name' => $field ) );

				if ( ! $existing ) {
					continue;
				}

				$id = is_object( $existing ) && method_exists( $existing, 'get_id' ) ? $existing->get_id() : 0;

				pods_api()->delete_field(
					array(
						'pod'  => $pod,
						'name' => $field,
						'id'   => $id,
					)
				);

				$dropped[] = $field;
			} catch ( Exception $e ) {
				continue;
			}
		}
	}

	update_option(
		'garage_registry_obsolete_dropped',
		array(
			'when'   => current_time( 'mysql' ),
			'fields' => $dropped,
		),
		false
	);
}

add_action( 'admin_notices', 'garage_registry_structure_notice' );

/**
 * Say so when the installed structure is older than the plugin.
 *
 * @return void
 */
function garage_registry_structure_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || false === strpos( (string) $screen->id, 'vehicle' ) ) {
		return;
	}

	if ( get_option( 'garage_registry_structure_version' ) === GARAGE_REGISTRY_VERSION ) {
		return;
	}

	$url = admin_url( 'edit.php?post_type=vehicle&page=garage-registry-look' );

	echo '<div class="notice notice-warning"><p><strong>Dragonsys Garage Registry</strong> has been updated. Open <a href="' . esc_url( $url ) . '">The Garage &rarr; Appearance</a> and press <em>Update content structure</em> so your fields match this version. It is safe to run even when nothing has changed.</p></div>';
}
