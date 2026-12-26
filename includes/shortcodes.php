<?php
/**
 * Garage Registry - the list shortcode and the front-end files.
 *
 * The display templates and the two pages the plugin creates need to list things:
 * every vehicle you own, the timeslips for one track, the mods on one car. They
 * used to do that with Pods' own [pods] shortcode and SQL clauses written into
 * the shortcode, which Pods switches off by default because anyone who can edit
 * a post could put their own SQL there.
 *
 * [garage_registry_list] does the same job without any of that. The queries live
 * here in PHP, in a fixed list; the shortcode only picks one by name. Nothing a
 * shortcode can say reaches the database except a record number, which is turned
 * into an integer first. Pods' settings are never touched.
 *
 * @package Garage_Registry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'garage_registry_register_shortcodes' );

/**
 * Register the shortcode.
 *
 * @return void
 */
function garage_registry_register_shortcodes() {
	add_shortcode( 'garage_registry_list', 'garage_registry_list_shortcode' );
}

/**
 * The lists the shortcode can print.
 *
 * Each entry names the Pods content type, the filter and the sort order, how many
 * rows to take (-1 for all), and the display templates that may be used for it.
 * The first template is the one used when the shortcode does not name one. In a
 * filter, {id} stands for the record number the list belongs to; it is replaced
 * with an integer and nothing else.
 *
 * @return array<string, array{pod: string, where: string, orderby: string, limit: int, templates: string[]}>
 */
function garage_registry_list_definitions() {
	$by_display_order = "CAST(IFNULL(NULLIF(display_order.meta_value,''),0) AS SIGNED) DESC, post_title ASC";

	return array(
		'vehicles_owned'     => array(
			'pod'       => 'vehicle',
			'where'     => "ownership_status.meta_value = 'owned'",
			'orderby'   => $by_display_order,
			'limit'     => -1,
			'templates' => array( 'Vehicle Card' ),
		),
		'vehicles_previous'  => array(
			'pod'       => 'vehicle',
			'where'     => "ownership_status.meta_value IN ('previous','sold')",
			'orderby'   => $by_display_order,
			'limit'     => -1,
			'templates' => array( 'Vehicle Card' ),
		),
		'vehicles_other'     => array(
			'pod'       => 'vehicle',
			'where'     => "ownership_status.meta_value IN ('wanted','other','sponsor_current','sponsor')",
			'orderby'   => $by_display_order,
			'limit'     => -1,
			'templates' => array( 'Vehicle Card' ),
		),
		'timeslips_all'      => array(
			'pod'       => 'race_result',
			'where'     => '',
			'orderby'   => 'result_date.meta_value DESC',
			'limit'     => -1,
			'templates' => array( 'Timeslip Row (All)' ),
		),
		'best_sixty'         => array(
			'pod'       => 'race_result',
			'where'     => 'result_vehicle.ID = {id} AND result_sixty.meta_value > 0',
			'orderby'   => 'CAST(result_sixty.meta_value AS DECIMAL(10,4)) ASC',
			'limit'     => 1,
			'templates' => array( 'Timeslip Best Sixty' ),
		),
		'best_eighth'        => array(
			'pod'       => 'race_result',
			'where'     => 'result_vehicle.ID = {id} AND result_eighth_et.meta_value > 0',
			'orderby'   => 'CAST(result_eighth_et.meta_value AS DECIMAL(10,4)) ASC',
			'limit'     => 1,
			'templates' => array( 'Timeslip Best Eighth' ),
		),
		'best_quarter'       => array(
			'pod'       => 'race_result',
			'where'     => 'result_vehicle.ID = {id} AND result_et.meta_value > 0',
			'orderby'   => 'CAST(result_et.meta_value AS DECIMAL(10,4)) ASC',
			'limit'     => 1,
			'templates' => array( 'Timeslip Best Quarter' ),
		),
		'modifications'      => array(
			'pod'       => 'modification',
			'where'     => 'mod_vehicle.ID = {id}',
			'orderby'   => 'mod_cat.name ASC, post_title ASC',
			'limit'     => -1,
			'templates' => array( 'Modification Row' ),
		),
		'dyno_runs'          => array(
			'pod'       => 'dyno_run',
			'where'     => 'dyno_vehicle.ID = {id}',
			'orderby'   => 'dyno_date.meta_value DESC',
			'limit'     => -1,
			'templates' => array( 'Dyno Run Row' ),
		),
		'standings_vehicle'  => array(
			'pod'       => 'season_standing',
			'where'     => 'standing_vehicle.ID = {id}',
			'orderby'   => 'standing_season.meta_value ASC',
			'limit'     => -1,
			'templates' => array( 'Season Standing Row' ),
		),
		'standings_series'   => array(
			'pod'       => 'season_standing',
			'where'     => 'standing_series.ID = {id}',
			'orderby'   => 'standing_season.meta_value ASC',
			'limit'     => -1,
			'templates' => array( 'Season Standing Row (Series)' ),
		),
		'series_by_club'     => array(
			'pod'       => 'race_series',
			'where'     => 'series_club.ID = {id}',
			'orderby'   => '',
			'limit'     => -1,
			'templates' => array( 'Race Series Row' ),
		),
		'track_timeslips'    => array(
			'pod'       => 'race_result',
			'where'     => 'result_track.ID = {id}',
			'orderby'   => 'result_date.meta_value DESC',
			'limit'     => -1,
			'templates' => array( 'Timeslip Row (Track)', 'Timeslip Row (Track 1/8)', 'Timeslip Row (Track Other)' ),
		),
	);
}

/**
 * Work out the query for one list, without running it.
 *
 * Returns null for a list that is not on the fixed list, a template that list does
 * not allow, or a list that needs a record when none was given.
 *
 * @param string $list     The list name.
 * @param int    $id       The record the list belongs to; 0 when there is none.
 * @param string $template The display template asked for; empty for the list's own.
 * @return array{pod: string, template: string, params: array<string, int|string>}|null
 */
function garage_registry_list_query( $list, $id, $template ) {
	$definitions = garage_registry_list_definitions();

	if ( ! isset( $definitions[ $list ] ) ) {
		return null;
	}

	$definition = $definitions[ $list ];

	if ( '' === $template ) {
		$template = $definition['templates'][0];
	}

	if ( ! in_array( $template, $definition['templates'], true ) ) {
		return null;
	}

	$id = absint( $id );

	if ( false !== strpos( $definition['where'], '{id}' ) && ! $id ) {
		return null;
	}

	$params = array( 'limit' => $definition['limit'] );

	if ( '' !== $definition['where'] ) {
		$params['where'] = str_replace( '{id}', (string) $id, $definition['where'] );
	}

	if ( '' !== $definition['orderby'] ) {
		$params['orderby'] = $definition['orderby'];
	}

	return array(
		'pod'      => $definition['pod'],
		'template' => $template,
		'params'   => $params,
	);
}

/**
 * Print one of the garage's lists.
 *
 * Attributes: list (required, one of the names in garage_registry_list_definitions),
 * id (the record the list belongs to; the display templates pass {@ID}, which Pods
 * fills in before the shortcode runs, and the current post is used when it is
 * missing) and template (optional, one of that list's own templates).
 *
 * @param array<string, string>|string $atts The shortcode attributes.
 * @return string The rendered rows, or an empty string.
 */
function garage_registry_list_shortcode( $atts ) {
	if ( ! garage_registry_has_pods() ) {
		return '';
	}

	if ( ! function_exists( 'pods' ) ) {
		return '';
	}

	$atts = shortcode_atts(
		array(
			'list'     => '',
			'id'       => 0,
			'template' => '',
		),
		(array) $atts,
		'garage_registry_list'
	);

	$id = absint( $atts['id'] );

	if ( ! $id ) {
		$id = absint( get_the_ID() );
	}

	$query = garage_registry_list_query( sanitize_key( $atts['list'] ), $id, trim( (string) $atts['template'] ) );

	if ( ! $query ) {
		return '';
	}

	// The Pods PHP API, not its shortcode: the SQL-clause setting guards only the shortcode.
	$pod = pods( $query['pod'], $query['params'] );

	if ( ! is_object( $pod ) || ! method_exists( $pod, 'template' ) ) {
		return '';
	}

	return wp_kses_post( (string) $pod->template( $query['template'] ) );
}

/**
 * The content types whose own pages show garage content.
 *
 * @return string[]
 */
function garage_registry_front_post_types() {
	return array( 'vehicle', 'track', 'club', 'race_series', 'event_type', 'race_result', 'modification', 'dyno_run', 'season_standing' );
}

/**
 * Whether the page being shown has garage content on it.
 *
 * @return bool
 */
function garage_registry_front_needs_assets() {
	if ( is_singular( garage_registry_front_post_types() ) || is_page( array( 'garage', 'timeslips' ) ) ) {
		return true;
	}

	$post = get_queried_object();

	return $post instanceof WP_Post && has_shortcode( $post->post_content, 'garage_registry_list' );
}

add_action( 'wp_enqueue_scripts', 'garage_registry_front_assets' );

/**
 * Load the garage's stylesheet and script, but only where there is garage content.
 *
 * @return void
 */
function garage_registry_front_assets() {
	if ( ! garage_registry_front_needs_assets() ) {
		return;
	}

	$base = GARAGE_REGISTRY_DIR . 'garage-registry.php';

	wp_enqueue_style( 'garage-registry-front', plugins_url( 'assets/css/garage.css', $base ), array(), GARAGE_REGISTRY_VERSION );
	wp_enqueue_script( 'garage-registry-front', plugins_url( 'assets/js/garage.js', $base ), array(), GARAGE_REGISTRY_VERSION, true );
}
