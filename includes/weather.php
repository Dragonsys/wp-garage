<?php
/**
 * Track weather for timeslips.
 *
 * Fills Temp and Density Altitude from Open-Meteo using the track coordinates and the time of the run. Fills blanks only; editing a timeslip never rewrites them.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Fills Temp (F) and Density Altitude (ft) on timeslips from the weather at the
 * track at the time of the run. Data: Open-Meteo (no API key). Values written
 * here are tagged _garage_registry_wx_auto so hand-entered readings are never overwritten.
 */

/**
 * Latitude, longitude and elevation for a track, or null.
 *
 * @param int $track_id Track post ID.
 * @return array{lat: float, lon: float, elev_ft: float}|null
 */
function garage_registry_wx_track_point( $track_id ) {
	$track_id = (int) $track_id;
	if ( ! $track_id ) { return null; }
	$coords = trim( (string) get_post_meta( $track_id, 'track_coords', true ) );
	if ( '' === $coords ) { return null; }
	$parts = array_map( 'trim', explode( ',', $coords ) );
	if ( count( $parts ) < 2 ) { return null; }
	$lat = (float) $parts[0];
	$lon = (float) $parts[1];
	if ( 0.0 === $lat ) { return null; }
	$elev = (string) get_post_meta( $track_id, 'track_elevation', true );
	$elev = (float) preg_replace( '/[^0-9.-]/', '', $elev );
	return array( 'lat' => $lat, 'lon' => $lon, 'elev_ft' => $elev );
}

/**
 * One day (plus the next, to cover rounding past midnight) of hourly weather.
 *
 * @param float  $lat  Latitude.
 * @param float  $lon  Longitude.
 * @param string $date Day, as Y-m-d.
 * @return array<string, mixed>|null The Open-Meteo response, or null when the lookup failed.
 */
function garage_registry_wx_day( $lat, $lon, $date ) {
	$key = 'garage_registry_wx_' . hash( 'sha256', $lat . '|' . $lon . '|' . $date );
	$hit = get_transient( $key );
	if ( false !== $hit ) { return $hit; }

	$end  = gmdate( 'Y-m-d', strtotime( $date . ' +1 day' ) );
	$host = 'https://archive-api.open-meteo.com/v1/archive';
	if ( strtotime( $date ) > ( time() - 6 * DAY_IN_SECONDS ) ) {
		$host = 'https://api.open-meteo.com/v1/forecast';
	}
	$url = add_query_arg( array(
		'latitude'   => $lat,
		'longitude'  => $lon,
		'start_date' => $date,
		'end_date'   => $end,
		'hourly'     => 'temperature_2m,relative_humidity_2m,pressure_msl,dew_point_2m',
		'timezone'   => 'auto',
	), $host );

	$r = wp_remote_get( $url, array( 'timeout' => 25 ) );
	if ( is_wp_error( $r ) ) { return null; }
	if ( 200 !== (int) wp_remote_retrieve_response_code( $r ) ) { return null; }
	$j = garage_registry_wx_clean( json_decode( wp_remote_retrieve_body( $r ), true ) );
	if ( null === $j ) { return null; }
	set_transient( $key, $j, MONTH_IN_SECONDS );
	return $j;
}

/**
 * Keep only what the lookup reads from an Open-Meteo reply.
 *
 * The reply comes from another server and is stored in a transient, so it is cut down to the hour list, the four
 * hourly series the request asked for and the model elevation, with every value checked, before anything is cached.
 * Each series is padded or trimmed to the length of the hour list, so an hour's position always has a value.
 *
 * @param mixed $j The decoded reply.
 * @return array{elevation?: float, hourly: array<string, array<int, float|string|null>>}|null Null when the reply has no usable hours or is missing a series.
 */
function garage_registry_wx_clean( $j ) {
	if ( ! is_array( $j ) || empty( $j['hourly'] ) || ! is_array( $j['hourly'] ) ) { return null; }
	$hourly = $j['hourly'];
	if ( empty( $hourly['time'] ) || ! is_array( $hourly['time'] ) ) { return null; }

	$time = array();
	foreach ( array_values( $hourly['time'] ) as $stamp ) {
		$stamp  = is_string( $stamp ) ? sanitize_text_field( $stamp ) : '';
		$time[] = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $stamp ) ? $stamp : '';
	}

	$clean = array( 'time' => $time );
	foreach ( array( 'temperature_2m', 'relative_humidity_2m', 'pressure_msl', 'dew_point_2m' ) as $series ) {
		if ( ! isset( $hourly[ $series ] ) || ! is_array( $hourly[ $series ] ) ) { return null; }
		$values = array_values( $hourly[ $series ] );
		$clean[ $series ] = array();
		foreach ( array_keys( $time ) as $i ) {
			$clean[ $series ][] = ( isset( $values[ $i ] ) && is_numeric( $values[ $i ] ) ) ? (float) $values[ $i ] : null;
		}
	}

	$out = array( 'hourly' => $clean );
	if ( isset( $j['elevation'] ) && is_numeric( $j['elevation'] ) ) { $out['elevation'] = (float) $j['elevation']; }
	return $out;
}

/**
 * Reduce mean sea level pressure (hPa) to a station elevation (metres).
 *
 * @param float $msl_hpa Mean sea level pressure, hPa.
 * @param float $elev_m  Station elevation, metres.
 * @return float Station pressure, hPa.
 */
function garage_registry_wx_station_pressure( $msl_hpa, $elev_m ) {
	return $msl_hpa * pow( 1 - ( 0.0065 * $elev_m / 288.15 ), 5.25588 );
}

/**
 * Density altitude in feet from temperature, dew point (C) and station pressure (hPa).
 *
 * @param float $t_c   Air temperature, degrees C.
 * @param float $td_c  Dew point, degrees C.
 * @param float $p_hpa Station pressure, hPa.
 * @return float Density altitude, feet.
 */
function garage_registry_wx_density_altitude( $t_c, $td_c, $p_hpa ) {
	$t_k = $t_c + 273.15;
	$pv  = 6.1121 * exp( ( 18.678 - $td_c / 234.5 ) * ( $td_c / ( 257.14 + $td_c ) ) ) * 100.0;
	$p   = $p_hpa * 100.0;
	$pd  = $p - $pv;
	$rho = ( $pd / ( 287.058 * $t_k ) ) + ( $pv / ( 461.495 * $t_k ) );
	$km  = 44.3308 - 42.2665 * pow( $rho, 0.234969 );
	return $km * 3280.8399;
}

/**
 * Work out the conditions for one timeslip. Returns array or WP_Error.
 *
 * @param int $post_id Timeslip post ID.
 * @return array{temp_f: float, da_ft: int, hour: string, rh: mixed, press: float}|WP_Error
 */
function garage_registry_wx_for_slip( $post_id ) {
	$post_id  = (int) $post_id;
	$track_id = (int) get_post_meta( $post_id, 'result_track', true );
	if ( ! $track_id ) { return new WP_Error( 'no_track', 'No track on this timeslip' ); }
	$pt = garage_registry_wx_track_point( $track_id );
	if ( ! $pt ) { return new WP_Error( 'no_coords', 'Track has no coordinates' ); }

	$raw = (string) get_post_meta( $post_id, 'result_date', true );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/', $raw, $m ) ) {
		return new WP_Error( 'no_date', 'No usable date and time' );
	}
	if ( '0000' === $m[1] ) { return new WP_Error( 'no_date', 'No usable date and time' ); }
	$date  = $m[1] . '-' . $m[2] . '-' . $m[3];
	$stamp = strtotime( $date . ' ' . $m[4] . ':' . $m[5] . ':00 UTC' );
	$stamp = (int) ( round( $stamp / 3600 ) * 3600 );
	$want  = gmdate( 'Y-m-d\TH:00', $stamp );

	$j = garage_registry_wx_day( $pt['lat'], $pt['lon'], $date );
	if ( ! $j ) { return new WP_Error( 'no_data', 'Weather lookup failed' ); }

	$idx = array_search( $want, $j['hourly']['time'], true );
	if ( false === $idx ) { return new WP_Error( 'no_hour', 'Hour ' . $want . ' not in response' ); }

	$t_c  = $j['hourly']['temperature_2m'][ $idx ];
	$td_c = $j['hourly']['dew_point_2m'][ $idx ];
	$msl  = $j['hourly']['pressure_msl'][ $idx ];
	if ( null === $t_c || null === $msl ) { return new WP_Error( 'gap', 'Weather data has a gap at that hour' ); }
	if ( null === $td_c ) { $td_c = $t_c - 10; }

	$model_m = isset( $j['elevation'] ) ? (float) $j['elevation'] : 0.0;
	$track_m = $pt['elev_ft'] * 0.3048;
	$delta   = $track_m - $model_m;
	$t_c     = $t_c - 0.0065 * $delta;
	$td_c    = $td_c - 0.0018 * $delta;

	$p_station = garage_registry_wx_station_pressure( (float) $msl, $track_m );
	$da        = garage_registry_wx_density_altitude( $t_c, $td_c, $p_station );

	return array(
		'temp_f'  => round( $t_c * 9 / 5 + 32, 1 ),
		'da_ft'   => (int) round( $da ),
		'hour'    => $want,
		'rh'      => $j['hourly']['relative_humidity_2m'][ $idx ],
		'press'   => round( $p_station, 1 ),
	);
}

/**
 * Write the conditions onto a timeslip. Returns array or WP_Error.
 *
 * @param int  $post_id Timeslip post ID.
 * @param bool $force   Overwrite readings that are already there.
 * @return array{temp_f: float, da_ft: int, hour: string, rh: mixed, press: float}|WP_Error
 */
function garage_registry_wx_fill( $post_id, $force = false ) {
	$post_id = (int) $post_id;
	$temp = trim( (string) get_post_meta( $post_id, 'result_temp', true ) );
	$da   = trim( (string) get_post_meta( $post_id, 'result_da', true ) );
	$key  = (int) get_post_meta( $post_id, 'result_track', true ) . '|' . (string) get_post_meta( $post_id, 'result_date', true );

	// Only ever fills blanks. Editing a timeslip never rewrites its weather.
	if ( ! $force ) {
		if ( '' !== $temp && '' !== $da ) { return new WP_Error( 'current', 'Already has readings' ); }
	}

	$wx = garage_registry_wx_for_slip( $post_id );
	if ( is_wp_error( $wx ) ) { return $wx; }

	if ( $force || '' === $temp ) { update_post_meta( $post_id, 'result_temp', $wx['temp_f'] ); }
	if ( $force || '' === $da ) { update_post_meta( $post_id, 'result_da', $wx['da_ft'] ); }
	update_post_meta( $post_id, '_garage_registry_wx_auto', 1 );
	update_post_meta( $post_id, '_garage_registry_wx_key', $key );
	return $wx;
}

/**
 * Run the lookup at shutdown, once per timeslip touched in this request.
 * Pods writes its meta after save_post, so deferring is what makes this reliable.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function garage_registry_wx_queue( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) { return; }
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( wp_is_post_revision( $post_id ) ) { return; }
	if ( 'race_result' !== get_post_type( $post_id ) ) { return; }
	if ( ! isset( $GLOBALS['garage_registry_wx_queue'] ) ) { $GLOBALS['garage_registry_wx_queue'] = array(); }
	$GLOBALS['garage_registry_wx_queue'][ $post_id ] = 1;
	add_action( 'shutdown', 'garage_registry_wx_run_queue', 5 );
}

/**
 * Shutdown worker: fill the timeslips queued during this request.
 *
 * @return void
 */
function garage_registry_wx_run_queue() {
	if ( empty( $GLOBALS['garage_registry_wx_queue'] ) ) { return; }
	$ids = array_keys( $GLOBALS['garage_registry_wx_queue'] );
	$GLOBALS['garage_registry_wx_queue'] = array();
	foreach ( $ids as $id ) { garage_registry_wx_fill( $id, false ); }
}

/**
 * Queue a lookup when a timeslip's track or date is written.
 *
 * @param int    $mid     Meta row ID.
 * @param int    $post_id Post ID.
 * @param string $key     Meta key.
 * @return void
 */
function garage_registry_wx_meta_touch( $mid, $post_id, $key ) {
	if ( 'result_track' === $key || 'result_date' === $key ) { garage_registry_wx_queue( $post_id ); }
}

add_action( 'save_post_race_result', 'garage_registry_wx_queue', 100, 1 );
add_action( 'added_post_meta', 'garage_registry_wx_meta_touch', 10, 3 );
add_action( 'updated_post_meta', 'garage_registry_wx_meta_touch', 10, 3 );


/**
 * Temp and DA are filled automatically, so keep them off the timeslip form.
 *
 * The rule that hides the two rows is in assets/css/admin.css, which loads on the timeslip edit screen.
 *
 * @return void
 */
function garage_registry_wx_admin_assets() {
	if ( 'race_result' !== garage_registry_edit_screen_type() ) { return; }
	garage_registry_enqueue_admin_style();
}
add_action( 'admin_enqueue_scripts', 'garage_registry_wx_admin_assets' );

/**
 * IDs of every published timeslip, oldest first.
 *
 * @return int[]
 */
function garage_registry_wx_slip_ids() {
	$ids = get_posts(
		array(
			'post_type'              => 'race_result',
			'post_status'            => 'publish',
			'numberposts'            => -1,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);

	return array_map( 'intval', $ids );
}

add_action( 'admin_post_garage_registry_wx', 'garage_registry_wx_tool' );

/**
 * Admin-only maintenance tools, run from The Garage > Maintenance (admin-post.php, with a nonce).
 * garage_registry_tool picks one: fill (a dry run unless garage_registry_go is set), compare or one. Answers with JSON.
 *
 * @return void
 */
function garage_registry_wx_tool() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'You do not have permission to run this tool.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'garage_registry_tools' );
	$tool = isset( $_GET['garage_registry_tool'] ) ? sanitize_key( wp_unslash( $_GET['garage_registry_tool'] ) ) : '';

	if ( 'one' === $tool ) {
		$id = isset( $_GET['garage_registry_id'] ) ? absint( wp_unslash( $_GET['garage_registry_id'] ) ) : 0;
		$wx = garage_registry_wx_for_slip( $id );
		if ( is_wp_error( $wx ) ) { wp_send_json_error( $wx->get_error_message() ); }
		$wx['storedTemp'] = get_post_meta( $id, 'result_temp', true );
		$wx['storedDa']   = get_post_meta( $id, 'result_da', true );
		wp_send_json_success( $wx );
	}

	if ( 'compare' === $tool ) {
		$limit = isset( $_GET['garage_registry_limit'] ) ? absint( wp_unslash( $_GET['garage_registry_limit'] ) ) : 25;
		$skip  = isset( $_GET['garage_registry_skip'] ) ? absint( wp_unslash( $_GET['garage_registry_skip'] ) ) : 0;
		$ids = garage_registry_wx_slip_ids();
		$rows = array(); $done = 0; $seen = 0;
		foreach ( $ids as $pid ) {
			$pid = (int) $pid;
			$t = trim( (string) get_post_meta( $pid, 'result_temp', true ) );
			$d = trim( (string) get_post_meta( $pid, 'result_da', true ) );
			if ( '' === $t || '' === $d ) { continue; }
			if ( get_post_meta( $pid, '_garage_registry_wx_auto', true ) ) { continue; }
			$seen++;
			if ( $seen <= $skip ) { continue; }
			if ( $done >= $limit ) { break; }
			$wx = garage_registry_wx_for_slip( $pid );
			$done++;
			if ( is_wp_error( $wx ) ) { $rows[] = array( 'id' => $pid, 'err' => $wx->get_error_message() ); continue; }
			$rows[] = array(
				'id'   => $pid,
				'when' => get_post_meta( $pid, 'result_date', true ),
				'tAct' => (float) $t,  'tMod' => $wx['temp_f'],
				'dAct' => (float) $d,  'dMod' => $wx['da_ft'],
			);
		}
		wp_send_json_success( array( 'withReadings' => $seen, 'compared' => $done, 'rows' => $rows ) );
	}

	if ( 'fill' === $tool ) {
		$go    = ! empty( $_GET['garage_registry_go'] );
		$all   = ! empty( $_GET['garage_registry_all'] );
		$limit = isset( $_GET['garage_registry_limit'] ) ? absint( wp_unslash( $_GET['garage_registry_limit'] ) ) : 40;
		$ids = garage_registry_wx_slip_ids();
		$out = array( 'dry' => ! $go, 'filled' => 0, 'skipped' => 0, 'errors' => array(), 'remaining' => 0, 'sample' => array() );
		foreach ( $ids as $pid ) {
			$pid = (int) $pid;
			$t = trim( (string) get_post_meta( $pid, 'result_temp', true ) );
			$d = trim( (string) get_post_meta( $pid, 'result_da', true ) );
			if ( '' !== $t && '' !== $d ) {
				$already = get_post_meta( $pid, '_garage_registry_wx_auto', true );
				if ( ! $all || $already ) { $out['skipped']++; continue; }
			}
			if ( $out['filled'] >= $limit ) { $out['remaining']++; continue; }
			$wx = $go ? garage_registry_wx_fill( $pid, $all ) : garage_registry_wx_for_slip( $pid );
			if ( is_wp_error( $wx ) ) {
				$msg = $wx->get_error_message();
				if ( ! isset( $out['errors'][ $msg ] ) ) { $out['errors'][ $msg ] = 0; }
				$out['errors'][ $msg ]++;
				continue;
			}
			$out['filled']++;
			if ( count( $out['sample'] ) < 5 ) { $out['sample'][] = array( 'id' => $pid, 'temp' => $wx['temp_f'], 'da' => $wx['da_ft'], 'hour' => $wx['hour'] ); }
		}
		wp_send_json_success( $out );
	}

	wp_send_json_error( 'unknown tool' );
}
