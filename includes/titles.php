<?php
/**
 * Automatic titles and slugs for vehicles, modifications and timeslips.
 *
 * Vehicles are titled Year Make Model, modifications Manufacturer Part, timeslips date time vehicle. The nickname is shown on the front end when set.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Garage: derive post titles from Pods fields so names are only typed once.
 *   Vehicles      -> title and slug come from Nickname.
 *   Modifications -> title comes from Manufacturer + Part.
 * Pods writes its meta AFTER save_post, so hook the meta write itself.
 * WordPress stores the old slug as _wp_old_slug, so old URLs 301-redirect.
 */

/**
 * One meta value as trimmed text; the first entry when Pods stored several.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key.
 * @return string
 */
function garage_registry_meta( $post_id, $key ) {
	$v = get_post_meta( $post_id, $key, true );
	if ( is_array( $v ) ) { $v = reset( $v ); }
	return trim( (string) $v );
}

/**
 * A vehicle's display name: its nickname, else its title.
 *
 * @param int|string $vehicle_id Vehicle post ID, as stored in meta (a numeric string) or an int.
 * @return string Empty when there is no vehicle.
 */
function garage_registry_vehicle_name( $vehicle_id ) {
	$vehicle_id = (int) $vehicle_id;
	if ( ! $vehicle_id ) { return ''; }
	$nick = garage_registry_meta( $vehicle_id, 'nickname' );
	if ( '' !== $nick ) { return $nick; }
	return get_the_title( $vehicle_id );
}

/**
 * A stored date as a timestamp, or false when it is empty or unusable.
 *
 * Pods stores an empty date as 0000-00-00 00:00:00, which strtotime() reads as -0001-11-30.
 *
 * @param string $date Date as stored, e.g. Y-m-d H:i:s.
 * @return int|false
 */
function garage_registry_slip_stamp( $date ) {
	$date = trim( $date );
	if ( '' === $date || str_starts_with( $date, '0000-00-00' ) ) { return false; }
	$stamp = strtotime( $date );
	return ( false === $stamp || $stamp <= 0 ) ? false : $stamp;
}

/**
 * Timeslip title: date, time and vehicle name.
 *
 * @param int $post_id Timeslip post ID.
 * @return string
 */
function garage_registry_slip_title( $post_id ) {
	$vid  = garage_registry_meta( $post_id, 'result_vehicle' );
	$stamp = garage_registry_slip_stamp( garage_registry_meta( $post_id, 'result_date' ) );
	if ( false === $stamp ) { $stamp = garage_registry_slip_stamp( (string) get_post_field( 'post_date', $post_id ) ); }
	$bits = array();
	if ( false !== $stamp ) { $bits[] = date_i18n( 'Y-m-d H:i', $stamp ); }
	$name = garage_registry_vehicle_name( $vid );
	if ( '' !== $name ) { $bits[] = $name; }
	return implode( ' ', $bits );
}

/**
 * The title a post should have, built from its fields.
 *
 * @param WP_Post $post Vehicle, modification or timeslip.
 * @return string Empty when the fields give no title.
 */
function garage_registry_desired_title( $post ) {
	if ( 'vehicle' === $post->post_type ) {
		$ymm = trim( garage_registry_meta( $post->ID, 'year' ) . ' ' . garage_registry_meta( $post->ID, 'make' ) . ' ' . garage_registry_meta( $post->ID, 'model' ) );
		$ymm = preg_replace( '/\\s+/', ' ', $ymm );
		if ( '' !== $ymm ) { return $ymm; }
		return garage_registry_meta( $post->ID, 'nickname' );
	}
	if ( 'modification' === $post->post_type ) {
		$part = garage_registry_meta( $post->ID, 'mod_part' );
		if ( '' === $part ) { return ''; }
		$mfr = garage_registry_mod_manufacturer( $post->ID );
		if ( '' === $mfr ) { return $part; }
		if ( stripos( $part, $mfr ) === 0 ) { return $part; }
		return $mfr . ' ' . $part;
	}
	if ( 'race_result' === $post->post_type ) {
		return garage_registry_slip_title( $post->ID );
	}
	return '';
}

/**
 * Bring a post's title (and slug, for vehicles and timeslips) in line with its fields.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function garage_registry_sync_title_from_fields( $post_id ) {
	static $busy = false;
	if ( $busy ) { return; }

	$post = get_post( $post_id );
	if ( ! $post ) { return; }
	if ( ! in_array( $post->post_type, array( 'vehicle', 'modification', 'race_result' ), true ) ) { return; }
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) { return; }
	if ( in_array( $post->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) ) { return; }

	$want = garage_registry_desired_title( $post );
	if ( '' === $want ) { return; }

	$sync_slug = in_array( $post->post_type, array( 'vehicle', 'race_result' ), true );
	$last        = (string) get_post_meta( $post_id, '_garage_registry_synced_nickname', true );
	$needs_title = ( $want !== $post->post_title );
	$needs_slug  = ( $sync_slug && $want !== $last );
	if ( ! $needs_title && ! $needs_slug ) { return; }

	$data = array( 'ID' => $post_id );
	if ( $needs_title ) { $data['post_title'] = $want; }
	if ( $needs_slug )  { $data['post_name']  = sanitize_title( $want ); }

	$busy = true;
	wp_update_post( $data );
	$busy = false;

	update_post_meta( $post_id, '_garage_registry_synced_nickname', $want );
}

/**
 * Re-sync the title when one of the fields it is built from is written.
 *
 * @param int    $meta_id  Meta row ID.
 * @param int    $post_id  Post ID.
 * @param string $meta_key Meta key.
 * @return void
 */
function garage_registry_field_meta_written( $meta_id, $post_id, $meta_key ) {
	$watched = array( 'year', 'make', 'model', 'nickname', 'mod_part', 'mod_mfg', 'result_vehicle', 'result_date' );
	if ( ! in_array( $meta_key, $watched, true ) ) { return; }
	garage_registry_sync_title_from_fields( $post_id );
}

add_action( 'added_post_meta',        'garage_registry_field_meta_written', 20, 3 );
add_action( 'updated_post_meta',      'garage_registry_field_meta_written', 20, 3 );
add_action( 'save_post_vehicle',      'garage_registry_sync_title_from_fields', 99, 1 );
add_action( 'save_post_modification', 'garage_registry_sync_title_from_fields', 99, 1 );
add_action( 'save_post_race_result',  'garage_registry_sync_title_from_fields', 99, 1 );

/**
 * Live-mirror the derived name into the editor title as you type.
 * Pods fields sit in classic meta boxes, which the block editor does not
 * watch - so without this a new post stays empty/not-dirty and Publish
 * does nothing until a title is typed by hand.
 */
add_action( 'admin_footer-post.php',     'garage_registry_title_mirror_js' );
add_action( 'admin_footer-post-new.php', 'garage_registry_title_mirror_js' );

/**
 * Print the script that mirrors the derived name into the editor title.
 *
 * @return void
 */
function garage_registry_title_mirror_js() {
	global $post;
	if ( ! $post || ! in_array( $post->post_type, array( 'vehicle', 'modification', 'race_result' ), true ) ) { return; }

	$js  = 'var TYPE="' . esc_js( $post->post_type ) . '";';
	$js .= 'function val(n){var e=document.getElementsByName("pods_meta_"+n)[0];return e?e.value.trim():"";}';
	$js .= 'function desired(){';
	$js .= 'if(TYPE==="vehicle"){var y=[val("year"),val("make"),val("model")];var o=[];for(var k=0;k<y.length;k++){if(y[k]){o.push(y[k]);}}return o.join(" ");}';
	$js .= 'var p=val("mod_part");if(!p){return "";}';
	$js .= 'var m=(function(){var e=document.getElementsByName("pods_meta_mod_mfg")[0];if(!e)return "";if("SELECT"===e.tagName)return ((e.options[e.selectedIndex]||{}).text||"").trim();return e.value.trim();})();if(!m){return p;}';
	$js .= 'if(p.toLowerCase().indexOf(m.toLowerCase())===0){return p;}';
	$js .= 'return m+" "+p;}';
	$js .= 'function sync(){';
	$js .= 'if(!window.wp||!wp.data||!wp.data.select("core/editor")){return;}';
	$js .= 'var w=desired();if(!w){return;}';
	$js .= 'var c=wp.data.select("core/editor").getEditedPostAttribute("title");';
	$js .= 'if(c===w){return;}';
	$js .= 'wp.data.dispatch("core/editor").editPost({title:w});}';
	$js .= 'var watch=TYPE==="vehicle"?["year","make","model"]:["mod_part","mod_mfg"];';
	$js .= 'document.addEventListener("input",function(e){';
	$js .= 'if(!e.target||!e.target.name){return;}';
	$js .= 'for(var i=0;i<watch.length;i++){if(e.target.name==="pods_meta_"+watch[i]){sync();return;}}});';

	wp_print_inline_script_tag( '(function(){' . $js . '})();' );
}

/**
 * Display name: Nickname when set, otherwise the Year/Make/Model title.
 * Front end only - the admin, REST and the saved title stay as the YMM.
 */
add_filter( 'the_title', 'garage_registry_vehicle_display_title', 10, 2 );

/**
 * The_title filter: show a vehicle's nickname in place of its title on the front end.
 *
 * @param string   $title   The post title.
 * @param int|null $post_id Post ID, when the filter passes one.
 * @return string
 */
function garage_registry_vehicle_display_title( $title, $post_id = null ) {
	if ( is_admin() ) { return $title; }
	if ( defined( 'REST_REQUEST' ) ) { if ( REST_REQUEST ) { return $title; } }
	if ( ! $post_id ) { return $title; }
	if ( 'vehicle' !== get_post_type( $post_id ) ) { return $title; }
	$nick = garage_registry_meta( $post_id, 'nickname' );
	if ( '' === $nick ) { return $title; }
	return $nick;
}

/**
 * Garage cards: swap in the Nickname and drop the Year/Make/Model line
 * when it would just repeat the name directly above it.
 */
add_action( 'wp_footer', 'garage_registry_card_name_js' );

/**
 * Print the script that tidies the garage cards.
 *
 * @return void
 */
function garage_registry_card_name_js() {
	$js  = 'var names=document.querySelectorAll(".dr-card-name");';
	$js .= 'for(var i=0;i<names.length;i++){';
	$js .= 'var el=names[i];';
	$js .= 'var nick=(el.getAttribute("data-nick")||"").trim();';
	$js .= 'if(nick){ el.textContent=nick; }';
	$js .= 'var card=el.closest?el.closest(".dr-card"):null;';
	$js .= 'if(!card){ continue; }';
	$js .= 'var ymm=card.querySelector(".dr-card-ymm");';
	$js .= 'if(!ymm){ continue; }';
	$js .= 'var a=el.textContent.replace(/\\s+/g," ").trim().toLowerCase();';
	$js .= 'var b=ymm.textContent.replace(/\\s+/g," ").trim().toLowerCase();';
	$js .= 'if(a===b){ ymm.style.display="none"; }';
	$js .= '}';

	wp_print_inline_script_tag( '(function(){' . $js . '})();' );
}

/**
 * A modification's manufacturer name.
 *
 * Reads the Manufacturers list first, and falls back to the free text a
 * pre-1.0.7 install stored so titles keep working before the migration runs.
 *
 * @param int $post_id Modification post ID.
 * @return string Empty when none is set.
 */
function garage_registry_mod_manufacturer( $post_id ) {
	$terms = get_the_terms( $post_id, 'mfg' );

	if ( $terms && ! is_wp_error( $terms ) ) {
		$first = reset( $terms );
		return $first->name;
	}

	$legacy = get_post_meta( $post_id, 'mod_manufacturer', true );

	return is_string( $legacy ) ? trim( $legacy ) : '';
}
