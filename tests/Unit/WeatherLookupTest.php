<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The lookup side of weather.php: the track point, the cached Open-Meteo day, and the readings garage_registry_wx_for_slip()
 * works out from them (rounding to the hour, gaps, the elevation correction).
 *
 * WeatherFillTest covers garage_registry_wx_fill(); these tests stop at what garage_registry_wx_for_slip() returns.
 */
final class WeatherLookupTest extends TestCase {
	private const SLIP  = 10;
	private const TRACK = 5;

	/** @return array<string, mixed> An Open-Meteo reply with one hour of data. */
	private function reply( string $hour = '2024-06-01T14:00', array $over = array() ): array {
		return array_merge(
			array(
				'elevation' => 304.8,
				'hourly'    => array(
					'time'                 => array( $hour ),
					'temperature_2m'       => array( 20.0 ),
					'relative_humidity_2m' => array( 50 ),
					'pressure_msl'         => array( 1013.25 ),
					'dew_point_2m'         => array( 10.0 ),
				),
			),
			$over
		);
	}

	private function slipAt( string $date, string $elevation = '1000 ft' ): void {
		$this->meta[ self::SLIP ]  = array( 'result_track' => self::TRACK, 'result_date' => $date );
		$this->meta[ self::TRACK ] = array( 'track_coords' => '40.0,-100.0', 'track_elevation' => $elevation );
	}

	// garage_registry_wx_track_point()

	public function testTrackPointReadsCoordinatesAndElevation(): void {
		$this->meta[ self::TRACK ] = array( 'track_coords' => ' 40.5 , -100.25 ', 'track_elevation' => '1,250 ft' );

		$this->assertSame( array( 'lat' => 40.5, 'lon' => -100.25, 'elev_ft' => 1250.0 ), garage_registry_wx_track_point( self::TRACK ) );
	}

	public function testTrackPointKeepsNegativeElevation(): void {
		$this->meta[ self::TRACK ] = array( 'track_coords' => '36.0,-116.0', 'track_elevation' => '-282 ft' );

		$this->assertSame( -282.0, garage_registry_wx_track_point( self::TRACK )['elev_ft'] );
	}

	public function testTrackPointWithNoElevationIsSeaLevel(): void {
		$this->meta[ self::TRACK ] = array( 'track_coords' => '40.0,-100.0' );

		$this->assertSame( 0.0, garage_registry_wx_track_point( self::TRACK )['elev_ft'] );
	}

	#[DataProvider( 'unusableTracks' )]
	public function testTrackPointIsNullWhenCoordinatesAreUnusable( array $meta ): void {
		$this->meta[ self::TRACK ] = $meta;

		$this->assertNull( garage_registry_wx_track_point( self::TRACK ) );
	}

	public static function unusableTracks(): array {
		return array(
			'no coordinates'      => array( array() ),
			'blank coordinates'   => array( array( 'track_coords' => '   ' ) ),
			'one number only'     => array( array( 'track_coords' => '40.0' ) ),
			'text, not numbers'   => array( array( 'track_coords' => 'somewhere,else' ) ),
		);
	}

	public function testTrackPointIsNullForNoTrack(): void {
		$this->assertNull( garage_registry_wx_track_point( 0 ) );
	}

	// garage_registry_wx_day(): cache key and response handling

	private function expectedKey( string $date ): string {
		return 'garage_registry_wx_' . hash( 'sha256', '40|-100|' . $date );
	}

	public function testDayServesTheCachedResponseWithoutAnyRequest(): void {
		$cached = $this->reply();
		Functions\expect( 'get_transient' )->once()->with( $this->expectedKey( '2024-06-01' ) )->andReturn( $cached );
		Functions\expect( 'wp_remote_get' )->never();

		$this->assertSame( $cached, garage_registry_wx_day( 40.0, -100.0, '2024-06-01' ) );
	}

	public function testCacheKeyChangesWithCoordinatesAndDate(): void {
		$keys = array();
		Functions\when( 'get_transient' )->alias( function ( $key ) use ( &$keys ) {
			$keys[] = $key;
			return $this->reply();
		} );

		garage_registry_wx_day( 40.0, -100.0, '2024-06-01' );
		garage_registry_wx_day( 40.0, -100.0, '2024-06-02' );
		garage_registry_wx_day( 41.0, -100.0, '2024-06-01' );
		garage_registry_wx_day( 40.0, -100.0, '2024-06-01' );

		$this->assertCount( 3, array_unique( $keys ) );
		$this->assertSame( $keys[0], $keys[3], 'The same track and day must hit the same cache entry.' );
		$this->assertMatchesRegularExpression( '/^garage_registry_wx_[0-9a-f]{64}$/', $keys[0] );
	}

	/** Make a miss and capture the URL requested; the reply is given as a status and a body. */
	private function serve( int $status, string $body, ?string &$url = null ): void {
		Functions\when( 'sanitize_text_field' )->alias( static fn ( $text ) => trim( strip_tags( (string) $text ) ) );
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'add_query_arg' )->alias( static fn ( $args, $host ) => $host . '?' . http_build_query( $args ) );
		Functions\when( 'wp_remote_get' )->alias( function ( $u ) use ( &$url ) {
			$url = $u;
			return array( 'status' => 0 );
		} );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( $status );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $body );
	}

	public function testOldDateUsesTheArchiveAndAsksForTheNextDayToo(): void {
		$url = null;
		$this->serve( 200, (string) json_encode( $this->reply() ), $url );
		Functions\expect( 'set_transient' )->once();

		garage_registry_wx_day( 40.0, -100.0, '2024-06-01' );

		$this->assertStringStartsWith( 'https://archive-api.open-meteo.com/v1/archive?', $url );
		$this->assertStringContainsString( 'start_date=2024-06-01&end_date=2024-06-02', $url );
		$this->assertStringContainsString( 'latitude=40&longitude=-100', $url );
	}

	public function testRecentDateUsesTheForecastHost(): void {
		$url = null;
		$this->serve( 200, (string) json_encode( $this->reply() ), $url );
		Functions\when( 'set_transient' )->justReturn( true );

		garage_registry_wx_day( 40.0, -100.0, gmdate( 'Y-m-d' ) );

		$this->assertStringStartsWith( 'https://api.open-meteo.com/v1/forecast?', $url );
	}

	public function testGoodResponseIsDecodedAndCachedForAMonth(): void {
		$this->serve( 200, (string) json_encode( $this->reply() ) );
		Functions\expect( 'set_transient' )->once()->with( $this->expectedKey( '2024-06-01' ), $this->reply(), MONTH_IN_SECONDS );

		$this->assertEquals( $this->reply(), garage_registry_wx_day( 40.0, -100.0, '2024-06-01' ) );
	}

	public function testTransportErrorGivesNullAndCachesNothing(): void {
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'add_query_arg' )->justReturn( 'https://example.test/' );
		Functions\when( 'wp_remote_get' )->justReturn( new \WP_Error( 'http', 'timeout' ) );
		Functions\expect( 'set_transient' )->never();

		$this->assertNull( garage_registry_wx_day( 40.0, -100.0, '2024-06-01' ) );
	}

	#[DataProvider( 'badReplies' )]
	public function testBadReplyGivesNullAndCachesNothing( int $status, string $body ): void {
		$this->serve( $status, $body );
		Functions\expect( 'set_transient' )->never();

		$this->assertNull( garage_registry_wx_day( 40.0, -100.0, '2024-06-01' ) );
	}

	public static function badReplies(): array {
		return array(
			'server error'       => array( 500, '{"hourly":{"time":["2024-06-01T14:00"]}}' ),
			'not JSON'           => array( 200, 'oops' ),
			'no hourly block'    => array( 200, '{"error":true,"reason":"out of range"}' ),
			'empty time list'    => array( 200, '{"hourly":{"time":[]}}' ),
		);
	}

	// garage_registry_wx_clean(): only what the lookup reads is cached

	public function testOnlyTheKeysTheLookupReadsAreCached(): void {
		$body = $this->reply();
		$body['latitude']              = 40.0;
		$body['generationtime_ms']     = 0.2;
		$body['hourly_units']          = array( 'temperature_2m' => 'C' );
		$body['hourly']['snowfall']    = array( 0.0 );
		$body['hourly']['wind_gusts']  = array( '<b>12</b>' );
		$this->serve( 200, (string) json_encode( $body ) );
		Functions\expect( 'set_transient' )->once()->with( $this->expectedKey( '2024-06-01' ), $this->reply(), MONTH_IN_SECONDS );

		$this->assertEquals( $this->reply(), garage_registry_wx_day( 40.0, -100.0, '2024-06-01' ) );
	}

	public function testReadingsAreCastToNumbersOrNull(): void {
		$body = $this->reply();
		$body['hourly']['temperature_2m']       = array( '20.5' );
		$body['hourly']['relative_humidity_2m'] = array( 'wet' );
		$body['hourly']['pressure_msl']         = array( array( 1 ) );
		$body['hourly']['dew_point_2m']         = array( '<i>10</i>' );
		$this->serve( 200, (string) json_encode( $body ) );
		Functions\when( 'set_transient' )->justReturn( true );

		$clean = garage_registry_wx_day( 40.0, -100.0, '2024-06-01' );

		$this->assertSame( array( 20.5 ), $clean['hourly']['temperature_2m'] );
		$this->assertSame( array( null ), $clean['hourly']['relative_humidity_2m'] );
		$this->assertSame( array( null ), $clean['hourly']['pressure_msl'] );
		$this->assertSame( array( null ), $clean['hourly']['dew_point_2m'] );
	}

	public function testHourNamesMustLookLikeADateAndHour(): void {
		$body = $this->reply();
		$body['hourly']['time']                 = array( '2024-06-01T14:00', '<script>x</script>', 'tomorrow', 5 );
		$body['hourly']['temperature_2m']       = array( 1, 2, 3, 4 );
		$body['hourly']['relative_humidity_2m'] = array( 1, 2, 3, 4 );
		$body['hourly']['pressure_msl']         = array( 1, 2, 3, 4 );
		$body['hourly']['dew_point_2m']         = array( 1, 2, 3, 4 );
		$this->serve( 200, (string) json_encode( $body ) );
		Functions\when( 'set_transient' )->justReturn( true );

		$clean = garage_registry_wx_day( 40.0, -100.0, '2024-06-01' );

		$this->assertSame( array( '2024-06-01T14:00', '', '', '' ), $clean['hourly']['time'], 'Odd entries are blanked, so the other hours keep their position.' );
	}

	public function testShortSeriesArePaddedWithNull(): void {
		$body = $this->reply();
		$body['hourly']['time']           = array( '2024-06-01T14:00', '2024-06-01T15:00' );
		$body['hourly']['temperature_2m'] = array( 20.0 );
		$this->serve( 200, (string) json_encode( $body ) );
		Functions\when( 'set_transient' )->justReturn( true );

		$clean = garage_registry_wx_day( 40.0, -100.0, '2024-06-01' );

		$this->assertSame( array( 20.0, null ), $clean['hourly']['temperature_2m'] );
	}

	public function testANonNumericElevationIsDropped(): void {
		$this->serve( 200, (string) json_encode( $this->reply( '2024-06-01T14:00', array( 'elevation' => 'high' ) ) ) );
		Functions\when( 'set_transient' )->justReturn( true );

		$this->assertArrayNotHasKey( 'elevation', garage_registry_wx_day( 40.0, -100.0, '2024-06-01' ) );
	}

	#[DataProvider( 'incompleteReplies' )]
	public function testAReplyMissingASeriesIsNotCached( array $body ): void {
		$this->serve( 200, (string) json_encode( $body ) );
		Functions\expect( 'set_transient' )->never();

		$this->assertNull( garage_registry_wx_day( 40.0, -100.0, '2024-06-01' ) );
	}

	public static function incompleteReplies(): array {
		$hourly = array(
			'time'                 => array( '2024-06-01T14:00' ),
			'temperature_2m'       => array( 20.0 ),
			'relative_humidity_2m' => array( 50 ),
			'pressure_msl'         => array( 1013.25 ),
			'dew_point_2m'         => array( 10.0 ),
		);

		$cases = array();
		foreach ( array( 'temperature_2m', 'relative_humidity_2m', 'pressure_msl', 'dew_point_2m' ) as $series ) {
			$without = $hourly;
			unset( $without[ $series ] );
			$cases[ 'no ' . $series ] = array( array( 'hourly' => $without ) );
		}
		$cases['series is not a list'] = array( array( 'hourly' => array_merge( $hourly, array( 'pressure_msl' => 'x' ) ) ) );
		$cases['hours are not a list'] = array( array( 'hourly' => array_merge( $hourly, array( 'time' => '2024-06-01T14:00' ) ) ) );

		return $cases;
	}

	// garage_registry_wx_for_slip()

	private function cacheReply( array $reply ): void {
		Functions\when( 'get_transient' )->justReturn( $reply );
	}

	public function testReadingsMatchTheHourlyDataAtTheTrackElevation(): void {
		$this->slipAt( '2024-06-01 14:10:00' );
		$this->cacheReply( $this->reply() );

		$wx = garage_registry_wx_for_slip( self::SLIP );

		$this->assertSame( 68.0, $wx['temp_f'] );          // 20 C
		$this->assertSame( '2024-06-01T14:00', $wx['hour'] );
		$this->assertSame( 50, $wx['rh'] );
		$this->assertEqualsWithDelta( 977.2, $wx['press'], 0.1 );  // 1013.25 hPa reduced to 304.8 m
		$this->assertIsInt( $wx['da_ft'] );
	}

	public function testTimeRoundsToTheNearestHour(): void {
		$this->slipAt( '2024-06-01 14:40:00' );
		$this->cacheReply( $this->reply( '2024-06-01T15:00' ) );

		$this->assertSame( '2024-06-01T15:00', garage_registry_wx_for_slip( self::SLIP )['hour'] );
	}

	public function testTimeJustAfterTheHourRoundsDown(): void {
		$this->slipAt( '2024-06-01 14:29:00' );
		$this->cacheReply( $this->reply( '2024-06-01T14:00' ) );

		$this->assertSame( '2024-06-01T14:00', garage_registry_wx_for_slip( self::SLIP )['hour'] );
	}

	public function testLateRunRoundsIntoTheNextDay(): void {
		$this->slipAt( '2024-06-01 23:45:00' );
		$this->cacheReply( $this->reply( '2024-06-02T00:00' ) );

		$this->assertSame( '2024-06-02T00:00', garage_registry_wx_for_slip( self::SLIP )['hour'] );
	}

	public function testDateWithTSeparatorIsAccepted(): void {
		$this->slipAt( '2024-06-01T14:10' );
		$this->cacheReply( $this->reply() );

		$this->assertSame( '2024-06-01T14:00', garage_registry_wx_for_slip( self::SLIP )['hour'] );
	}

	public function testTemperatureIsCorrectedForTheGapBetweenModelAndTrackElevation(): void {
		// The model grid cell sits at sea level, the track 1000 ft (304.8 m) up: 20 C becomes 20 - 0.0065 x 304.8.
		$this->slipAt( '2024-06-01 14:10:00' );
		$this->cacheReply( $this->reply( '2024-06-01T14:00', array( 'elevation' => 0 ) ) );

		$this->assertSame( round( ( 20.0 - 0.0065 * 304.8 ) * 9 / 5 + 32, 1 ), garage_registry_wx_for_slip( self::SLIP )['temp_f'] );
	}

	public function testMissingDewPointFallsBackToTenDegreesBelowTemperature(): void {
		$this->slipAt( '2024-06-01 14:10:00' );
		$withNull = $this->reply();
		$withNull['hourly']['dew_point_2m'] = array( null );
		$this->cacheReply( $withNull );
		$null = garage_registry_wx_for_slip( self::SLIP );

		$this->cacheReply( $this->reply() );   // dew point 10 C, which is 20 C - 10
		$ten = garage_registry_wx_for_slip( self::SLIP );

		$this->assertSame( $ten['da_ft'], $null['da_ft'] );
	}

	public function testGapInTemperatureOrPressureIsAnError(): void {
		$this->slipAt( '2024-06-01 14:10:00' );
		$gap = $this->reply();
		$gap['hourly']['pressure_msl'] = array( null );
		$this->cacheReply( $gap );

		$result = garage_registry_wx_for_slip( self::SLIP );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'gap', $result->get_error_code() );
	}

	public function testHourMissingFromTheResponseIsAnError(): void {
		$this->slipAt( '2024-06-01 14:10:00' );
		$this->cacheReply( $this->reply( '2024-06-01T09:00' ) );

		$result = garage_registry_wx_for_slip( self::SLIP );

		$this->assertSame( 'no_hour', $result->get_error_code() );
		$this->assertSame( 'Hour 2024-06-01T14:00 not in response', $result->get_error_message() );
	}

	public function testFailedLookupIsAnError(): void {
		$this->slipAt( '2024-06-01 14:10:00' );
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'add_query_arg' )->justReturn( 'https://example.test/' );
		Functions\when( 'wp_remote_get' )->justReturn( new \WP_Error( 'http', 'down' ) );

		$this->assertSame( 'no_data', garage_registry_wx_for_slip( self::SLIP )->get_error_code() );
	}

	public function testTrackWithoutCoordinatesIsAnError(): void {
		$this->slipAt( '2024-06-01 14:10:00' );
		unset( $this->meta[ self::TRACK ]['track_coords'] );

		$this->assertSame( 'no_coords', garage_registry_wx_for_slip( self::SLIP )->get_error_code() );
	}

	#[DataProvider( 'unusableDates' )]
	public function testUnusableDateIsAnError( string $date ): void {
		$this->slipAt( $date );

		$this->assertSame( 'no_date', garage_registry_wx_for_slip( self::SLIP )->get_error_code() );
	}

	public static function unusableDates(): array {
		return array(
			'empty'                  => array( '' ),
			'date only, no time'     => array( '2024-06-01' ),
			'Pods empty date'        => array( '0000-00-00 00:00:00' ),
			'free text'              => array( 'last summer' ),
		);
	}
}
