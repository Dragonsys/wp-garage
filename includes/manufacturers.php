<?php
/**
 * Garage Registry - manufacturers.
 *
 * Manufacturer used to be free text on every modification, which meant the
 * same company was typed slightly differently on different parts and its
 * website had to be pasted in again each time. It is now a shared list, with
 * the website recorded once against the manufacturer.
 *
 * This file also carries the one-time migration that turns existing free text
 * into list entries. It runs once per site and records what it did.
 *
 * @package Garage_Registry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'garage_registry_maybe_migrate_manufacturers', 20 );

/**
 * Run the migration once, the first time an admin loads a page after upgrading.
 *
 * @return void
 */
function garage_registry_maybe_migrate_manufacturers() {
	if ( get_option( 'garage_registry_mfg_migrated' ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) || ! taxonomy_exists( 'mfg' ) || ! function_exists( 'pods_api' ) ) {
		return;
	}

	// Claim it first, so a timeout can't leave this looping on every request.
	update_option( 'garage_registry_mfg_migrated', array( 'when' => current_time( 'mysql' ), 'status' => 'running' ), false );

	$result           = garage_registry_migrate_manufacturers();
	$result['status'] = 'done';

	update_option( 'garage_registry_mfg_migrated', $result, false );
}

/**
 * Move every modification onto the shared manufacturer list.
 *
 * Safe to run more than once: anything already pointing at a list entry is
 * re-saved rather than duplicated.
 *
 * @return array{when: string, modifications: int, terms_created: int, assigned: int, urls_moved: int, blank: int, failed: int}
 */
function garage_registry_migrate_manufacturers() {
	$created  = 0;
	$assigned = 0;
	$urls     = 0;
	$blank    = 0;
	$failed   = 0;

	$mods = get_posts(
		array(
			'post_type'        => 'modification',
			'post_status'      => 'any',
			'numberposts'      => -1,
			'fields'           => 'ids',
			'suppress_filters' => false,
		)
	);

	foreach ( $mods as $id ) {
		$term_id = 0;
		$terms   = get_the_terms( $id, 'mfg' );

		if ( $terms && ! is_wp_error( $terms ) ) {
			$first   = reset( $terms );
			$term_id = (int) $first->term_id;
		} else {
			$name = trim( (string) get_post_meta( $id, 'mod_manufacturer', true ) );

			if ( '' === $name ) {
				$blank++;
				continue;
			}

			$term = get_term_by( 'name', $name, 'mfg' );

			if ( $term ) {
				$term_id = (int) $term->term_id;
			} else {
				$new = wp_insert_term( $name, 'mfg' );

				if ( is_wp_error( $new ) ) {
					$failed++;
					continue;
				}

				$term_id = (int) $new['term_id'];
				$created++;
			}

			// Keep the original text in case anyone needs to check the mapping.
			update_post_meta( $id, '_mod_manufacturer_text', $name );
		}

		if ( ! $term_id ) {
			continue;
		}

		// The website was recorded per part; move it onto the manufacturer,
		// where it only has to be right once.
		$url = trim( (string) get_post_meta( $id, 'mod_manufacturer_link', true ) );

		if ( '' !== $url && ! get_term_meta( $term_id, 'mfg_url', true ) ) {
			update_term_meta( $term_id, 'mfg_url', $url );
			$urls++;
		}

		// Save through Pods, not just wp_set_object_terms. Pods keeps its own
		// record of a relationship, and a bare term assignment leaves the
		// dropdown on the edit screen showing nothing selected.
		$saved = pods_api()->save_pod_item(
			array(
				'pod'  => 'modification',
				'id'   => $id,
				'data' => array( 'mod_mfg' => $term_id ),
			)
		);

		if ( $saved && ! is_wp_error( $saved ) ) {
			$assigned++;
		} else {
			$failed++;
		}
	}

	return array(
		'when'          => current_time( 'mysql' ),
		'modifications' => count( $mods ),
		'terms_created' => $created,
		'assigned'      => $assigned,
		'urls_moved'    => $urls,
		'blank'         => $blank,
		'failed'        => $failed,
	);
}

add_action( 'admin_menu', 'garage_registry_manufacturers_menu', 70 );

/**
 * Put Manufacturers in The Garage menu next to Categories.
 *
 * The taxonomy is attached to modifications, so WordPress files it under that
 * post type's own menu - which this plugin hides in favour of one Garage menu.
 * Adding the link explicitly is more predictable than chasing menu settings.
 *
 * @return void
 */
function garage_registry_manufacturers_menu() {
	if ( ! taxonomy_exists( 'mfg' ) ) {
		return;
	}

	add_submenu_page(
		'edit.php?post_type=vehicle',
		'Manufacturers',
		'Manufacturers',
		'manage_categories',
		'edit-tags.php?taxonomy=mfg&post_type=modification'
	);
}

add_action( 'admin_enqueue_scripts', 'garage_registry_manufacturer_add_new' );

/**
 * Add New, next to the Manufacturer dropdown.
 *
 * Pods only draws its own Add New button for post type relationships, not for
 * taxonomies, so this supplies one: type a name, it is created and selected
 * without leaving the page.
 *
 * @param string $hook Admin page hook suffix.
 * @return void
 */
function garage_registry_manufacturer_add_new( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || 'modification' !== $screen->post_type ) {
		return;
	}

	$js = 'jQuery(function($){'
		. 'var sel=$("[name=\'pods_meta_mod_mfg\']");'
		. 'if(!sel.length){return;}'
		. 'var btn=$("<button type=\'button\' class=\'button\' style=\'margin-left:8px\'>Add New</button>");'
		. 'sel.after(btn);'
		. 'btn.on("click",function(){'
		. 'var name=window.prompt("New manufacturer name");'
		. 'if(!name){return;}'
		. 'btn.prop("disabled",true).text("Adding...");'
		. '$.post(ajaxurl,{action:"garage_registry_add_manufacturer",name:name,nonce:"' . wp_create_nonce( 'garage_registry_add_manufacturer' ) . '"},function(res){'
		. 'btn.prop("disabled",false).text("Add New");'
		. 'if(!res||!res.success){window.alert((res&&res.data)?res.data:"Could not add that one.");return;}'
		. 'if(!sel.find("option[value=\'"+res.data.id+"\']").length){sel.append($("<option>").val(res.data.id).text(res.data.name));}'
		. 'sel.val(String(res.data.id)).trigger("change");'
		. '});'
		. '});'
		. '});';

	wp_add_inline_script( 'jquery-core', $js );
}

add_action( 'wp_ajax_garage_registry_add_manufacturer', 'garage_registry_ajax_add_manufacturer' );

/**
 * AJAX: add a manufacturer, or return the one that already has that name.
 *
 * @return void Ends the request with a JSON response.
 */
function garage_registry_ajax_add_manufacturer() {
	check_ajax_referer( 'garage_registry_add_manufacturer', 'nonce' );

	if ( ! current_user_can( 'manage_categories' ) ) {
		wp_send_json_error( 'You do not have permission to add manufacturers.' );
	}

	$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

	if ( '' === $name ) {
		wp_send_json_error( 'Give it a name first.' );
	}

	$existing = get_term_by( 'name', $name, 'mfg' );

	if ( $existing ) {
		wp_send_json_success( array( 'id' => (int) $existing->term_id, 'name' => $existing->name ) );
	}

	$new = wp_insert_term( $name, 'mfg' );

	if ( is_wp_error( $new ) ) {
		wp_send_json_error( $new->get_error_message() );
	}

	wp_send_json_success( array( 'id' => (int) $new['term_id'], 'name' => $name ) );
}
