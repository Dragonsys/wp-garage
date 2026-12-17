<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * garage_registry_wx_fill() writes Temp and Density Altitude onto a timeslip, filling blanks only unless forced.
 *
 * garage_registry_wx_for_slip() is not replaced: it runs for real against stand-in post meta and a cached Open-Meteo response
 * (served through get_transient), so the tests also cover the readings it hands to garage_registry_wx_fill().
 */
final class WeatherFillTest extends TestCase {
	private const SLIP  = 10;
	private const TRACK = 5;

	protected function setUp(): void {
		parent::setUp();

		// A timeslip run at 14:00 at a track 1000 ft up; the weather model's own elevation matches the track,
		// so no altitude correction is applied and 20 C is exactly 68.0 F.
		$this->meta[ self::SLIP ]  = array(
			'result_track' => self::TRACK,
			'result_date'  => '2024-06-01 14:10:00',
		);
		$this->meta[ self::TRACK ] = array(
			'track_coords'    => '40.0,-100.0',
			'track_elevation' => '1000 ft',
		);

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

	public function testBothBlankWritesBoth(): void {
		$wx = garage_registry_wx_fill( self::SLIP );

		$this->assertIsArray( $wx );
		$this->assertSame( 68.0, $wx['temp_f'] );
		$this->assertSame( $wx['temp_f'], $this->meta[ self::SLIP ]['result_temp'] );
		$this->assertSame( $wx['da_ft'], $this->meta[ self::SLIP ]['result_da'] );
		$this->assertSame( 1, $this->meta[ self::SLIP ]['_garage_registry_wx_auto'] );
	}

	public function testOnlyTempBlankWritesOnlyTemp(): void {
		$this->meta[ self::SLIP ]['result_da'] = '1234';

		$wx = garage_registry_wx_fill( self::SLIP );

		$this->assertIsArray( $wx );
		$keys = $this->writtenKeys( self::SLIP );
		$this->assertContains( 'result_temp', $keys );
		$this->assertNotContains( 'result_da', $keys );
		$this->assertSame( '1234', $this->meta[ self::SLIP ]['result_da'] );
	}

	public function testOnlyDaBlankWritesOnlyDa(): void {
		$this->meta[ self::SLIP ]['result_temp'] = '75';

		$wx = garage_registry_wx_fill( self::SLIP );

		$this->assertIsArray( $wx );
		$keys = $this->writtenKeys( self::SLIP );
		$this->assertContains( 'result_da', $keys );
		$this->assertNotContains( 'result_temp', $keys );
		$this->assertSame( '75', $this->meta[ self::SLIP ]['result_temp'] );
	}

	public function testBlankMeansWhitespaceOnlyToo(): void {
		$this->meta[ self::SLIP ]['result_temp'] = '   ';
		$this->meta[ self::SLIP ]['result_da']   = '1234';

		garage_registry_wx_fill( self::SLIP );

		$this->assertContains( 'result_temp', $this->writtenKeys( self::SLIP ) );
	}

	public function testBothPresentWithoutForceReturnsCurrentError(): void {
		$this->meta[ self::SLIP ]['result_temp'] = '75';
		$this->meta[ self::SLIP ]['result_da']   = '1234';

		$result = garage_registry_wx_fill( self::SLIP );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'current', $result->get_error_code() );
		$this->assertSame( array(), $this->metaWrites, 'Nothing may be written when both readings are present.' );
	}

	public function testBothPresentWithForceWritesBoth(): void {
		$this->meta[ self::SLIP ]['result_temp'] = '75';
		$this->meta[ self::SLIP ]['result_da']   = '1234';

		$wx = garage_registry_wx_fill( self::SLIP, true );

		$this->assertIsArray( $wx );
		$this->assertSame( $wx['temp_f'], $this->meta[ self::SLIP ]['result_temp'] );
		$this->assertSame( $wx['da_ft'], $this->meta[ self::SLIP ]['result_da'] );
	}

	public function testLookupErrorIsReturnedAndNothingWritten(): void {
		unset( $this->meta[ self::SLIP ]['result_track'] );

		$result = garage_registry_wx_fill( self::SLIP );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'no_track', $result->get_error_code() );
		$this->assertSame( array(), $this->metaWrites );
	}
}
