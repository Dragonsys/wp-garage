<?php
/**
 * Garage Registry - one-time move to the garage_registry_ prefix.
 *
 * Before 1.2.0 the plugin stored its options, post meta, transients and one
 * cron hook under a three letter prefix. WordPress.org asks for a distinctive
 * prefix, so everything now lives under garage_registry_. This file carries the
 * single old => new map and the migration that moves an existing site's data
 * across, so nothing configured before the upgrade is lost.
 *
 * It runs once per site, recorded in the garage_registry_prefix_migrated
 * option, and is safe to run twice: an option is copied only when the new name
 * does not exist yet, and a meta rename that finds nothing changes nothing.
 *
 * @package Garage_Registry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'plugins_loaded', 'garage_registry_maybe_migrate_prefix', 1 );

/**
 * Every name the plugin renamed, old => new, in one place.
 *
 * The migration and its tests both read this, so they cannot drift apart.
 *
 * @return array{options: array<string, string>, meta: array<string, string>, transients: array<string, string>, cron: array<string, string>}
 */
function garage_registry_prefix_map() {
	return array(
		// Options.
		'options'    => array(
			'dsg_img_settings'    => 'garage_registry_img_settings',
			'dsg_look_colors'     => 'garage_registry_look_colors',
			'dsg_look_theme'      => 'garage_registry_look_theme',
			'dsg_look_backup'     => 'garage_registry_look_backup',
			'dsg_look_tpl_backup' => 'garage_registry_look_tpl_backup',
		),
		// Post meta keys.
		'meta'       => array(
			'_dsg_synced_nickname' => '_garage_registry_synced_nickname',
			'_dsg_wx_auto'         => '_garage_registry_wx_auto',
			'_dsg_wx_key'          => '_garage_registry_wx_key',
			'_dsg_img_tried'       => '_garage_registry_img_tried',
			'_dsg_img_generated'   => '_garage_registry_img_generated',
			'_dsg_img_auto'        => '_garage_registry_img_auto',
			'_dsg_img_prompt'      => '_garage_registry_img_prompt',
			'_dsg_img_error'       => '_garage_registry_img_error',
		),
		// Transient name prefixes. They are only a cache, so the old ones are deleted and rebuild under the new prefix.
		'transients' => array(
			'dsg_wx_'          => 'garage_registry_wx_',
			'dsg_img_preview_' => 'garage_registry_img_preview_',
		),
		// Cron hooks.
		'cron'       => array(
			'dsg_img_make' => 'garage_registry_img_make',
		),
	);
}

/**
 * Run the prefix migration once, on the first request after upgrading.
 *
 * @return void
 */
function garage_registry_maybe_migrate_prefix() {
	if ( get_option( 'garage_registry_prefix_migrated' ) ) {
		return;
	}

	garage_registry_migrate_prefix();

	update_option( 'garage_registry_prefix_migrated', 1 );
}

/**
 * Move the plugin's stored data from the old names to the new ones.
 *
 * @return array{options: int, meta: int, transients: int, cron: int} How many of each were moved or removed.
 */
function garage_registry_migrate_prefix() {
	global $wpdb;

	$map  = garage_registry_prefix_map();
	$done = array(
		'options'    => 0,
		'meta'       => 0,
		'transients' => 0,
		'cron'       => 0,
	);

	// Options: copy to the new name unless it already exists, then drop the old one.
	foreach ( $map['options'] as $old => $new ) {
		$value = get_option( $old, null );
		if ( null === $value ) {
			continue;
		}
		if ( null === get_option( $new, null ) ) {
			add_option( $new, $value, '', false );
		}
		delete_option( $old );
		++$done['options'];
	}

	// Post meta: one prepared UPDATE per key.
	foreach ( $map['meta'] as $old => $new ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time migration of stored keys; core has no API to rename meta keys in bulk, and nothing is cached to read back.
		$rows = $wpdb->query(
			$wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_key = %s WHERE meta_key = %s", $new, $old )
		);
		if ( is_int( $rows ) ) {
			$done['meta'] += $rows;
		}
	}

	// Transients: delete the old ones, with their timeouts. They rebuild on demand.
	foreach ( array_keys( $map['transients'] ) as $old_prefix ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time migration of stored keys; core has no API to rename meta keys in bulk, and nothing is cached to read back.
		$rows = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $old_prefix ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . $old_prefix ) . '%'
			)
		);
		if ( is_int( $rows ) ) {
			$done['transients'] += $rows;
		}
	}

	// Cron: events already queued under an old hook are moved to the new hook, same time and arguments.
	$cron = _get_cron_array();
	foreach ( $cron as $timestamp => $hooks ) {
		foreach ( $map['cron'] as $old => $new ) {
			if ( empty( $hooks[ $old ] ) ) {
				continue;
			}
			foreach ( $hooks[ $old ] as $event ) {
				$args = $event['args'];
				wp_unschedule_event( (int) $timestamp, $old, $args );
				wp_schedule_single_event( (int) $timestamp, $new, $args );
				++$done['cron'];
			}
		}
	}

	// Cached post meta under the old keys would otherwise linger on a site with a persistent object cache.
	if ( $done['meta'] > 0 ) {
		wp_cache_flush();
	}

	return $done;
}
