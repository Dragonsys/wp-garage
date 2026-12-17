<?php
/**
 * Garage Registry - editor behaviour.
 *
 * Every garage type is edited through the Pods form, not the post editor.
 * The pod definitions say so, but the activation import is skipped when a
 * vehicle pod already exists, so a site that installed an earlier version
 * keeps its old definitions and never receives that setting. Enforcing it in
 * code fixes every install regardless of when it was set up.
 *
 * Filterable: return false from garage_registry_use_pods_form to get the
 * normal WordPress editor back for a given type.
 *
 * @package Garage_Registry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The post types the plugin registers through Pods.
 *
 * @return string[] Post type names, filterable with garage_registry_post_types.
 */
function garage_registry_post_types() {
	return apply_filters(
		'garage_registry_post_types',
		array(
			'vehicle',
			'modification',
			'race_result',
			'dyno_run',
			'season_standing',
			'track',
			'club',
			'event_type',
			'race_series',
		)
	);
}

/**
 * Is this post type edited through the Pods form?
 *
 * @param string $type Post type name.
 * @return bool
 */
function garage_registry_uses_pods_form( $type ) {
	return (bool) apply_filters( 'garage_registry_use_pods_form', true, $type );
}

add_action( 'init', 'garage_registry_drop_editor_support', 99 );

/**
 * Drop editor support after Pods has registered the post types.
 *
 * @return void
 */
function garage_registry_drop_editor_support() {
	foreach ( garage_registry_post_types() as $type ) {
		if ( ! post_type_exists( $type ) ) {
			continue;
		}
		if ( ! garage_registry_uses_pods_form( $type ) ) {
			continue;
		}
		remove_post_type_support( $type, 'editor' );
	}
}

add_filter( 'use_block_editor_for_post_type', 'garage_registry_no_block_editor', 20, 2 );

/**
 * Belt and braces: some setups re-add editor support late.
 *
 * @param bool   $use  Whether the block editor is used for the post type.
 * @param string $type Post type name.
 * @return bool
 */
function garage_registry_no_block_editor( $use, $type ) {
	if ( in_array( $type, garage_registry_post_types(), true ) && garage_registry_uses_pods_form( $type ) ) {
		return false;
	}

	return $use;
}

add_action( 'add_meta_boxes', 'garage_registry_tidy_meta_boxes', 99 );

/**
 * Strip the WordPress boxes the Pods form makes redundant.
 *
 * Custom Fields: the pods carry custom-field support, which is what lets Pods
 * keep its values in post meta - so the support stays. What goes is the
 * generic name/value editor it also switches on, which duplicates the Pods
 * groups and is an easy way to corrupt a record by hand.
 *
 * Discussion and Trackbacks: a garage record is a spec sheet, not an article.
 *
 * Each is filterable if you want one of them back.
 *
 * @return void
 */
function garage_registry_tidy_meta_boxes() {
	$boxes = array(
		'postcustom'       => 'garage_registry_hide_custom_fields',
		'commentstatusdiv' => 'garage_registry_hide_discussion',
		'commentsdiv'      => 'garage_registry_hide_discussion',
		'trackbacksdiv'    => 'garage_registry_hide_discussion',
		// The Manufacturers taxonomy is set through the Pods dropdown, which
		// is single-choice and offers Add New. WordPress' own tag box would
		// sit alongside it letting you pick several - two ways to set one
		// thing, which is one too many.
		'tagsdiv-mfg'      => 'garage_registry_hide_manufacturer_box',
	);

	foreach ( garage_registry_post_types() as $type ) {
		if ( ! garage_registry_uses_pods_form( $type ) ) {
			continue;
		}

		foreach ( $boxes as $box => $filter ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- every name in $boxes above starts with garage_registry_.
			if ( ! apply_filters( $filter, true, $type ) ) {
				continue;
			}

			// Meta boxes live in different contexts - Custom Fields and
			// Discussion are 'normal', a non-hierarchical taxonomy box is
			// 'side'. Ask for all three rather than guess.
			foreach ( array( 'normal', 'side', 'advanced' ) as $context ) {
				remove_meta_box( $box, $type, $context );
			}
		}
	}
}
