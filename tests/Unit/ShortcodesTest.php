<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The [garage_registry_list] shortcode: a fixed list of queries, picked by name, with nothing from the shortcode
 * reaching the query except a record number that has been turned into an integer.
 */
final class ShortcodesTest extends TestCase {
	/** @var list<array{0:string,1:array<string,mixed>}> Every pods() call, in order. */
	private array $podsCalls = array();

	/** @var list<string> Every template asked of the Pods object, in order. */
	private array $templateCalls = array();

	protected function setUp(): void {
		parent::setUp();

		$this->podsCalls     = array();
		$this->templateCalls = array();

		Functions\when( 'add_shortcode' )->justReturn( null );
		Functions\when( 'garage_registry_has_pods' )->justReturn( true );
		Functions\when( 'absint' )->alias( static fn ( $n ) => abs( (int) $n ) );
		Functions\when( 'sanitize_key' )->alias( static fn ( $k ) => preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ) );
		Functions\when( 'shortcode_atts' )->alias( static fn ( $pairs, $atts ) => array_merge( $pairs, array_intersect_key( $atts, $pairs ) ) );
		Functions\when( 'wp_kses_post' )->alias( static fn ( $html ) => $html );
		Functions\when( 'get_the_ID' )->justReturn( 0 );

		Functions\when( 'pods' )->alias( function ( $pod, $params ) {
			$this->podsCalls[] = array( $pod, $params );
			$test              = $this;

			return new class( $test ) {
				public function __construct( private ShortcodesTest $test ) {}
				public function template( string $name ): string {
					return $this->test->recordTemplate( $name );
				}
			};
		} );

		require_once GARAGE_REGISTRY_DIR . 'includes/shortcodes.php';
	}

	/** Called by the Pods stand-in. */
	public function recordTemplate( string $name ): string {
		$this->templateCalls[] = $name;
		return '<tr><td>' . $name . '</td></tr>';
	}

	public function testUnknownListPrintsNothing(): void {
		$this->assertSame( '', garage_registry_list_shortcode( array( 'list' => 'users', 'id' => '5' ) ) );
		$this->assertSame( '', garage_registry_list_shortcode( array() ) );
		$this->assertSame( '', garage_registry_list_shortcode( '' ) );
		$this->assertSame( array(), $this->podsCalls );
	}

	public function testListNameIsMatchedOnlyAgainstTheFixedList(): void {
		$this->assertSame( '', garage_registry_list_shortcode( array( 'list' => "vehicles_owned' OR 1=1 --" ) ) );
		$this->assertSame( array(), $this->podsCalls );
	}

	public function testTemplateThatTheListDoesNotAllowPrintsNothing(): void {
		$this->assertSame( '', garage_registry_list_shortcode( array( 'list' => 'dyno_runs', 'id' => '7', 'template' => 'Vehicle Card' ) ) );
		$this->assertSame( '', garage_registry_list_shortcode( array( 'list' => 'vehicles_owned', 'template' => 'Vehicle Card; DROP TABLE x' ) ) );
		$this->assertSame( array(), $this->podsCalls );
	}

	public function testTheTrackListAcceptsItsThreeTemplatesAndNoOthers(): void {
		foreach ( array( 'Timeslip Row (Track)', 'Timeslip Row (Track 1/8)', 'Timeslip Row (Track Other)' ) as $template ) {
			$html = garage_registry_list_shortcode( array( 'list' => 'track_timeslips', 'id' => '12', 'template' => $template ) );
			$this->assertSame( '<tr><td>' . $template . '</td></tr>', $html );
		}

		$this->assertSame( '', garage_registry_list_shortcode( array( 'list' => 'track_timeslips', 'id' => '12', 'template' => 'Timeslip Row (All)' ) ) );
		$this->assertCount( 3, $this->podsCalls );
	}

	public function testTemplateDefaultsToTheListsOwn(): void {
		garage_registry_list_shortcode( array( 'list' => 'track_timeslips', 'id' => '3' ) );
		$this->assertSame( array( 'Timeslip Row (Track)' ), $this->templateCalls );
	}

	public function testRecordNumberIsCastToAnIntegerBeforeItReachesTheQuery(): void {
		garage_registry_list_shortcode( array( 'list' => 'modifications', 'id' => "42 OR 1=1; DROP TABLE wp_posts" ) );
		$this->assertSame( 'mod_vehicle.ID = 42', $this->podsCalls[0][1]['where'] );

		$this->podsCalls = array();
		garage_registry_list_shortcode( array( 'list' => 'modifications', 'id' => '-9' ) );
		$this->assertSame( 'mod_vehicle.ID = 9', $this->podsCalls[0][1]['where'] );
	}

	public function testListsThatNeedARecordPrintNothingWithoutOne(): void {
		$this->assertSame( '', garage_registry_list_shortcode( array( 'list' => 'dyno_runs', 'id' => 'abc' ) ) );
		$this->assertSame( '', garage_registry_list_shortcode( array( 'list' => 'dyno_runs' ) ) );
		$this->assertSame( array(), $this->podsCalls );
	}

	public function testTheCurrentPostIsUsedWhenNoRecordIsGiven(): void {
		Functions\when( 'get_the_ID' )->justReturn( 77 );

		garage_registry_list_shortcode( array( 'list' => 'dyno_runs' ) );

		$this->assertSame( 'dyno_vehicle.ID = 77', $this->podsCalls[0][1]['where'] );
	}

	public function testListsThatNeedNoRecordRunWithoutOne(): void {
		$html = garage_registry_list_shortcode( array( 'list' => 'timeslips_all' ) );

		$this->assertSame( '<tr><td>Timeslip Row (All)</td></tr>', $html );
		$this->assertSame( 'race_result', $this->podsCalls[0][0] );
		$this->assertArrayNotHasKey( 'where', $this->podsCalls[0][1] );
	}

	public function testNothingIsPrintedWithoutPods(): void {
		Functions\when( 'garage_registry_has_pods' )->justReturn( false );

		$this->assertSame( '', garage_registry_list_shortcode( array( 'list' => 'timeslips_all' ) ) );
		$this->assertSame( array(), $this->podsCalls );
	}

	public function testNothingIsPrintedWhenPodsHasNoSuchContentType(): void {
		Functions\when( 'pods' )->justReturn( false );

		$this->assertSame( '', garage_registry_list_shortcode( array( 'list' => 'timeslips_all' ) ) );
	}

	/** @return array<string, array{0:string,1:string,2:string,3:int,4:string}> */
	public static function lists(): array {
		$display = "CAST(IFNULL(NULLIF(display_order.meta_value,''),0) AS SIGNED) DESC, post_title ASC";

		return array(
			'owned'             => array( 'vehicles_owned', 'vehicle', $display, -1, 'Vehicle Card' ),
			'previous and sold' => array( 'vehicles_previous', 'vehicle', $display, -1, 'Vehicle Card' ),
			'other'             => array( 'vehicles_other', 'vehicle', $display, -1, 'Vehicle Card' ),
			'all timeslips'     => array( 'timeslips_all', 'race_result', 'result_date.meta_value DESC', -1, 'Timeslip Row (All)' ),
			'best 60 ft'        => array( 'best_sixty', 'race_result', 'CAST(result_sixty.meta_value AS DECIMAL(10,4)) ASC', 1, 'Timeslip Best Sixty' ),
			'best 1/8 ET'       => array( 'best_eighth', 'race_result', 'CAST(result_eighth_et.meta_value AS DECIMAL(10,4)) ASC', 1, 'Timeslip Best Eighth' ),
			'best 1/4 ET'       => array( 'best_quarter', 'race_result', 'CAST(result_et.meta_value AS DECIMAL(10,4)) ASC', 1, 'Timeslip Best Quarter' ),
			'mods'              => array( 'modifications', 'modification', 'mod_cat.name ASC, post_title ASC', -1, 'Modification Row' ),
			'dyno runs'         => array( 'dyno_runs', 'dyno_run', 'dyno_date.meta_value DESC', -1, 'Dyno Run Row' ),
			'standings, car'    => array( 'standings_vehicle', 'season_standing', 'standing_season.meta_value ASC', -1, 'Season Standing Row' ),
			'standings, series' => array( 'standings_series', 'season_standing', 'standing_season.meta_value ASC', -1, 'Season Standing Row (Series)' ),
			'series by club'    => array( 'series_by_club', 'race_series', '', -1, 'Race Series Row' ),
			'track timeslips'   => array( 'track_timeslips', 'race_result', 'result_date.meta_value DESC', -1, 'Timeslip Row (Track)' ),
		);
	}

	#[DataProvider( 'lists' )]
	public function testEachListRunsItsOwnQuery( string $list, string $pod, string $orderby, int $limit, string $template ): void {
		$html = garage_registry_list_shortcode( array( 'list' => $list, 'id' => '15' ) );

		$this->assertSame( '<tr><td>' . $template . '</td></tr>', $html );
		$this->assertSame( $pod, $this->podsCalls[0][0] );

		$params = $this->podsCalls[0][1];
		$this->assertSame( $limit, $params['limit'] );

		if ( '' === $orderby ) {
			$this->assertArrayNotHasKey( 'orderby', $params );
		} else {
			$this->assertSame( $orderby, $params['orderby'] );
		}

		if ( isset( $params['where'] ) ) {
			$this->assertStringNotContainsString( '{id}', $params['where'] );
		}
	}

	public function testTheVehicleListsFilterOnOwnershipStatus(): void {
		garage_registry_list_shortcode( array( 'list' => 'vehicles_owned' ) );
		garage_registry_list_shortcode( array( 'list' => 'vehicles_previous' ) );
		garage_registry_list_shortcode( array( 'list' => 'vehicles_other' ) );

		$this->assertSame( "ownership_status.meta_value = 'owned'", $this->podsCalls[0][1]['where'] );
		$this->assertSame( "ownership_status.meta_value IN ('previous','sold')", $this->podsCalls[1][1]['where'] );
		$this->assertSame( "ownership_status.meta_value IN ('wanted','other','sponsor_current','sponsor')", $this->podsCalls[2][1]['where'] );
	}

	public function testTheBestOfListsFilterOnTheirOwnTimeColumn(): void {
		garage_registry_list_shortcode( array( 'list' => 'best_sixty', 'id' => '4' ) );
		garage_registry_list_shortcode( array( 'list' => 'best_eighth', 'id' => '4' ) );
		garage_registry_list_shortcode( array( 'list' => 'best_quarter', 'id' => '4' ) );

		$this->assertSame( 'result_vehicle.ID = 4 AND result_sixty.meta_value > 0', $this->podsCalls[0][1]['where'] );
		$this->assertSame( 'result_vehicle.ID = 4 AND result_eighth_et.meta_value > 0', $this->podsCalls[1][1]['where'] );
		$this->assertSame( 'result_vehicle.ID = 4 AND result_et.meta_value > 0', $this->podsCalls[2][1]['where'] );
	}

	public function testPagesAndTemplatesOnlyUseListsAndTemplatesThatExist(): void {
		$definitions = garage_registry_list_definitions();
		$found       = 0;

		foreach ( array( 'garage-package', 'pages' ) as $name ) {
			$text = (string) file_get_contents( GARAGE_REGISTRY_DIR . 'data/' . $name . '.json' );
			$data = json_decode( $text, true );
			$this->assertIsArray( $data );

			$this->assertStringNotContainsString( '[pods ', $text, "$name.json still has a [pods] shortcode." );
			$this->assertStringNotContainsStringIgnoringCase( '<script', $text, "$name.json still has an inline script." );
			$this->assertStringNotContainsStringIgnoringCase( '<style', $text, "$name.json still has an inline style." );

			$strings = array();
			array_walk_recursive( $data, static function ( $value ) use ( &$strings ) {
				if ( is_string( $value ) ) {
					$strings[] = $value;
				}
			} );

			foreach ( $strings as $string ) {
				preg_match_all( '/\[garage_registry_list\s+([^\]]*)\]/', $string, $shortcodes );

				foreach ( $shortcodes[1] as $attributes ) {
					preg_match_all( '/(\w+)="([^"]*)"/', $attributes, $pairs, PREG_SET_ORDER );
					$atts = array();
					foreach ( $pairs as $pair ) {
						$atts[ $pair[1] ] = $pair[2];
					}

					$this->assertArrayHasKey( $atts['list'], $definitions, $attributes );
					$template = $atts['template'] ?? $definitions[ $atts['list'] ]['templates'][0];
					$this->assertContains( $template, $definitions[ $atts['list'] ]['templates'], $attributes );

					if ( str_contains( $definitions[ $atts['list'] ]['where'], '{id}' ) ) {
						$this->assertSame( '{@ID}', $atts['id'] ?? '', $attributes );
					}

					++$found;
				}
			}
		}

		$this->assertSame( 15, $found, 'The 11 template and 4 page shortcodes.' );
	}
}
