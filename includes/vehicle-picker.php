<?php
/**
 * Garage Registry - vehicle picker labels.
 *
 * Two cars can share a year, make and model, and the post title is all a
 * relationship dropdown normally shows - so you end up choosing between two
 * identical looking rows. Append the nickname, or the colour if there is no
 * nickname, to every vehicle option.
 *
 * @package Garage_Registry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The suffix for one vehicle, or an empty string if there is nothing useful.
 *
 * @param int $post_id Vehicle post ID.
 * @return string
 */
function garage_registry_vehicle_suffix( $post_id ) {
	$nickname = get_post_meta( $post_id, 'nickname', true );

	if ( is_string( $nickname ) && '' !== trim( $nickname ) ) {
		return trim( $nickname );
	}

	$color = get_post_meta( $post_id, 'color', true );

	if ( is_string( $color ) && '' !== trim( $color ) ) {
		return trim( $color );
	}

	return '';
}

/**
 * A vehicle's option label with its nickname or colour appended.
 *
 * @param string $label   The label the picker would show.
 * @param int    $post_id Vehicle post ID.
 * @return string
 */
function garage_registry_vehicle_label( $label, $post_id ) {
	$suffix = garage_registry_vehicle_suffix( $post_id );

	if ( '' === $suffix ) {
		return $label;
	}

	// Don't repeat the nickname if it is already the whole label.
	if ( false !== strpos( $label, $suffix ) ) {
		return $label;
	}

	return $label . ' - ' . $suffix;
}

/**
 * Is this pick field pointing at vehicles?
 *
 * @param mixed $options The Pods field, as an array of options or a field object.
 * @return bool
 */
function garage_registry_is_vehicle_pick( $options ) {
	$object = '';
	$value  = '';

	if ( is_array( $options ) ) {
		$object = isset( $options['pick_object'] ) ? $options['pick_object'] : '';
		$value  = isset( $options['pick_val'] ) ? $options['pick_val'] : '';
	} elseif ( is_object( $options ) && method_exists( $options, 'get_arg' ) ) {
		$object = $options->get_arg( 'pick_object' );
		$value  = $options->get_arg( 'pick_val' );
	}

	return 'post_type' === $object && 'vehicle' === $value;
}

add_filter( 'pods_field_pick_data', 'garage_registry_pick_data', 10, 6 );

/**
 * The dropdown / checkbox list.
 *
 * @param mixed $data    Option labels by post ID.
 * @param mixed $name    Field name.
 * @param mixed $value   Current value.
 * @param mixed $options The Pods field.
 * @param mixed $pod     The Pods object.
 * @param mixed $id      The item ID.
 * @return mixed The options, with vehicle labels extended.
 */
function garage_registry_pick_data( $data, $name, $value, $options, $pod, $id ) {
	if ( ! is_array( $data ) || ! garage_registry_is_vehicle_pick( $options ) ) {
		return $data;
	}

	foreach ( $data as $post_id => $label ) {
		if ( is_numeric( $post_id ) && is_string( $label ) ) {
			$data[ $post_id ] = garage_registry_vehicle_label( $label, (int) $post_id );
		}
	}

	return $data;
}

add_filter( 'pods_field_pick_value_to_label', 'garage_registry_pick_labels', 10, 6 );

/**
 * The labels shown for values already chosen.
 *
 * @param mixed $labels  A label, or labels by post ID.
 * @param mixed $name    Field name.
 * @param mixed $value   Current value.
 * @param mixed $options The Pods field.
 * @param mixed $pod     The Pods object.
 * @param mixed $id      The item ID.
 * @return mixed The labels, with vehicle labels extended.
 */
function garage_registry_pick_labels( $labels, $name, $value, $options, $pod, $id ) {
	if ( ! garage_registry_is_vehicle_pick( $options ) ) {
		return $labels;
	}

	if ( is_array( $labels ) ) {
		foreach ( $labels as $post_id => $label ) {
			if ( is_numeric( $post_id ) && is_string( $label ) ) {
				$labels[ $post_id ] = garage_registry_vehicle_label( $label, (int) $post_id );
			}
		}
	} elseif ( is_string( $labels ) && is_numeric( $value ) ) {
		$labels = garage_registry_vehicle_label( $labels, (int) $value );
	}

	return $labels;
}

add_filter( 'pods_field_pick_data_ajax_items', 'garage_registry_pick_ajax', 10, 4 );

/**
 * The autocomplete list, which is fetched over ajax and so misses the above.
 *
 * @param mixed $items The autocomplete items, as arrays or objects with id and text.
 * @param mixed $field The Pods field.
 * @param mixed $pod   The Pods object.
 * @param mixed $id    The item ID.
 * @return mixed The items, with vehicle labels extended.
 */
function garage_registry_pick_ajax( $items, $field, $pod, $id ) {
	if ( ! garage_registry_is_vehicle_pick( $field ) || ! is_array( $items ) ) {
		return $items;
	}

	foreach ( $items as $key => $item ) {
		if ( is_array( $item ) && isset( $item['id'], $item['text'] ) ) {
			$items[ $key ]['text'] = garage_registry_vehicle_label( $item['text'], (int) $item['id'] );
		} elseif ( is_object( $item ) && isset( $item->id, $item->text ) ) {
			$items[ $key ]->text = garage_registry_vehicle_label( $item->text, (int) $item->id );
		}
	}

	return $items;
}
