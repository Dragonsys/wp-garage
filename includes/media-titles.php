<?php
/**
 * Media library titles.
 *
 * Uses the filename rather than whatever the camera wrote into the EXIF title field.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Camera EXIF descriptions (OLYMPUS DIGITAL CAMERA, DCF 1.0) were being used
 * as the attachment title, making every photo look identical in the picker.
 * Drop the EXIF title so WordPress falls back to the filename.
 */
add_filter( 'wp_read_image_metadata', 'garage_registry_drop_exif_title' );

/**
 * @param mixed $meta Image metadata read from the file; WordPress passes an array, and anything else is left alone.
 * @return mixed The metadata, with an empty title when it was an array.
 */
function garage_registry_drop_exif_title( $meta ) {
	if ( is_array( $meta ) ) { $meta['title'] = ''; }
	return $meta;
}

add_action( 'admin_post_garage_registry_retitle_media', 'garage_registry_retitle_media_tool' );

/**
 * Admin-only re-title tool, run from The Garage > Maintenance (admin-post.php, with a nonce).
 * A dry run unless garage_registry_go is set; answers with JSON.
 *
 * @return void
 */
function garage_registry_retitle_media_tool() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'You do not have permission to run this tool.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'garage_registry_tools' );
	$dry = empty( $_GET['garage_registry_go'] );
	$atts = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1 ) );
	$changed = array(); $skipped = 0;
	foreach ( $atts as $a ) {
		$file = get_post_meta( $a->ID, '_wp_attached_file', true );
		if ( ! $file ) { $skipped++; continue; }
		$stem = pathinfo( basename( $file ), PATHINFO_FILENAME );
		if ( '' === $stem ) { $skipped++; continue; }
		if ( stripos( $stem, 'dragonsys-site-icon' ) !== false ) { $skipped++; continue; }
		if ( $a->post_title === $stem ) { $skipped++; continue; }
		if ( ! $dry ) { wp_update_post( array( 'ID' => $a->ID, 'post_title' => $stem ) ); }
		$changed[] = $a->post_title . '  =>  ' . $stem;
	}
	wp_send_json_success( array( 'dry' => $dry, 'total' => count( $atts ), 'retitled' => count( $changed ), 'unchanged' => $skipped, 'sample' => array_slice( $changed, 0, 8 ) ) );
}
