<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;
use Dragonsys\GarageRegistry\Tests\Support\JsonSent;

/**
 * The admin-only weather maintenance tool (admin-post.php?action=garage_registry_wx&garage_registry_tool=...).
 *
 * It needs manage_options and the garage_registry_tools nonce, reads its arguments from garage_registry_* query
 * arguments, and lists the timeslips through get_posts() (no direct query). garage_registry_wx_for_slip() runs for real
 * against stand-in post meta and a cached Open-Meteo response.
 */
final class WeatherToolTest extends TestCase {
	/** @var array<string, mixed> */
	private array $getBackup = array();

	/** @var list<string> Nonce actions passed to check_admin_referer(). */
	private array $nonceChecks = array();

	/** @var list<int> The IDs get_posts() hands back. */
	private array $slipIds = array();

	/** @var array<string, mixed> The arguments of the last get_posts() call. */
	private array $postsArgs = array();

	protected function setUp(): void {
		parent::setUp();

		$this->getBackup   = $_GET;
		$this->nonceChecks = array();
		$this->slipIds     = array();
		$this->postsArgs   = array();
		$_GET              = array();

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'check_admin_referer' )->alias( function ( $action ) {
			$this->nonceChecks[] = $action;
			return 1;
		} );
		Functions\when( 'wp_die' )->alias( static function ( $message ) {
			throw new \RuntimeException( (string) $message );
		} );
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_key' )->alias( static fn ( $key ) => strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $key ) ) );
		Functions\when( 'absint' )->alias( static fn ( $n ) => abs( (int) $n ) );
		Functions\when( 'get_posts' )->alias( function ( $args ) {
			$this->postsArgs = $args;
			return $this->slipIds;
		} );
		Functions\when( 'wp_send_json_success' )->alias( static function ( $data ) {
			throw new JsonSent( true, $data );
		} );
		Functions\when( 'wp_send_json_error' )->alias( static function ( $data ) {
			throw new JsonSent( false, $data );
		} );

		// Slip 10 was run at 14:00 at a track 1000 ft up; 20 C is exactly 68.0 F.
		foreach ( array( 10, 11 ) as $slip ) {
			$this->meta[ $slip ] = array( 'result_track' => 5, 'result_date' => '2024-06-01 14:10:00' );
		}
		$this->meta[5] = array( 'track_coords' => '40.0,-100.0', 'track_elevation' => '1000 ft' );
		Functions\when( 'get_transient' )->justReturn( array(
			'elevation' => 304.8,
			'hourly'    => array(
				'time'                 => array( '2024-06-01T14:00' ),
				'temperature_2m'       => array( 20.0 ),
				'relative_humidity_2m' => array( 50 ),
				'pressure_msl'         => array( 1013.25 ),
				'dew_point_2m'         => array( 10.0 ),
			),
		) );
	}

	protected function tearDown(): void {
		$_GET = $this->getBackup;
		parent::tearDown();
	}

	/** Run the tool and return what it sent as JSON. */
	private function runTool( array $get ): JsonSent {
		$_GET = $get;
		try {
			garage_registry_wx_tool();
		} catch ( JsonSent $sent ) {
			return $sent;
		}
		$this->fail( 'The tool sent no JSON.' );
	}

	public function testItIsRefusedForNonAdmins(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'get_posts' )->never();

		$this->expectException( \RuntimeException::class );
		garage_registry_wx_tool();
	}

	public function testItChecksTheToolsNonceFirst(): void {
		Functions\when( 'check_admin_referer' )->alias( static function () {
			throw new \RuntimeException( 'bad nonce' );
		} );
		Functions\expect( 'get_posts' )->never();

		$this->expectExceptionMessage( 'bad nonce' );
		$_GET = array( 'garage_registry_tool' => 'fill', 'garage_registry_go' => '1' );
		garage_registry_wx_tool();
	}

	public function testAnUnknownOrMissingToolIsAnError(): void {
		$sent = $this->runTool( array() );

		$this->assertFalse( $sent->ok );
		$this->assertSame( 'unknown tool', $sent->data );
		$this->assertSame( array( 'garage_registry_tools' ), $this->nonceChecks );
	}

	public function testTimeslipsAreListedThroughGetPostsNotADirectQuery(): void {
		$this->slipIds = array( '10', '11' );

		$this->runTool( array( 'garage_registry_tool' => 'fill' ) );

		$this->assertSame( 'race_result', $this->postsArgs['post_type'] );
		$this->assertSame( 'publish', $this->postsArgs['post_status'] );
		$this->assertSame( 'ids', $this->postsArgs['fields'] );
		$this->assertSame( -1, $this->postsArgs['numberposts'] );
	}

	public function testFillIsADryRunUnlessGoIsSet(): void {
		$this->slipIds = array( 10 );

		$sent = $this->runTool( array( 'garage_registry_tool' => 'fill' ) );

		$this->assertTrue( $sent->ok );
		$this->assertTrue( $sent->data['dry'] );
		$this->assertSame( 1, $sent->data['filled'] );
		$this->assertSame( array(), $this->metaWrites, 'A dry run writes nothing.' );
	}

	public function testFillWithGoWritesTheBlankReadings(): void {
		$this->slipIds = array( 10 );

		$sent = $this->runTool( array( 'garage_registry_tool' => 'fill', 'garage_registry_go' => '1' ) );

		$this->assertFalse( $sent->data['dry'] );
		$this->assertSame( 68.0, $this->meta[10]['result_temp'] );
	}

	public function testFillSkipsFilledSlipsUnlessAllIsSet(): void {
		$this->slipIds                  = array( 10 );
		$this->meta[10]['result_temp'] = '75';
		$this->meta[10]['result_da']   = '1234';

		$plain = $this->runTool( array( 'garage_registry_tool' => 'fill', 'garage_registry_go' => '1' ) );
		$this->assertSame( 1, $plain->data['skipped'] );
		$this->assertSame( 0, $plain->data['filled'] );
		$this->assertSame( '75', $this->meta[10]['result_temp'] );

		$all = $this->runTool( array( 'garage_registry_tool' => 'fill', 'garage_registry_go' => '1', 'garage_registry_all' => '1' ) );
		$this->assertSame( 1, $all->data['filled'] );
		$this->assertSame( 68.0, $this->meta[10]['result_temp'] );
	}

	public function testFillStopsAtTheLimit(): void {
		$this->slipIds = array( 10, 11 );

		$sent = $this->runTool( array( 'garage_registry_tool' => 'fill', 'garage_registry_limit' => '1' ) );

		$this->assertSame( 1, $sent->data['filled'] );
		$this->assertSame( 1, $sent->data['remaining'] );
	}

	public function testCompareSkipsTheFirstSlipsAndLimitsTheRest(): void {
		$this->slipIds = array( 10, 11 );
		foreach ( array( 10, 11 ) as $slip ) {
			$this->meta[ $slip ]['result_temp'] = '70';
			$this->meta[ $slip ]['result_da']   = '1500';
		}

		$sent = $this->runTool( array( 'garage_registry_tool' => 'compare', 'garage_registry_skip' => '1', 'garage_registry_limit' => '5' ) );

		$this->assertSame( 2, $sent->data['withReadings'] );
		$this->assertSame( 1, $sent->data['compared'] );
		$this->assertSame( 11, $sent->data['rows'][0]['id'] );
	}

	public function testOneLooksUpASingleSlipById(): void {
		$this->meta[10]['result_temp'] = '70';

		$sent = $this->runTool( array( 'garage_registry_tool' => 'one', 'garage_registry_id' => '10' ) );

		$this->assertTrue( $sent->ok );
		$this->assertSame( 68.0, $sent->data['temp_f'] );
		$this->assertSame( '70', $sent->data['storedTemp'] );
	}

	public function testTheOldUnprefixedArgumentsAreIgnored(): void {
		$this->slipIds = array( 10 );

		$sent = $this->runTool( array( 'garage_registry_tool' => 'fill', 'go' => '1', 'limit' => '0', 'all' => '1' ) );

		$this->assertTrue( $sent->data['dry'] );
		$this->assertSame( 1, $sent->data['filled'] );
	}
}
