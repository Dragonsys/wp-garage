<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

/**
 * The pure maths in weather.php: station pressure and density altitude.
 *
 * Reference values:
 * - ICAO Standard Atmosphere (Doc 7488): at 5000 ft (1524 m) the pressure is 843.07 hPa and the temperature 5.09 C,
 *   which is by definition a density altitude of 5000 ft. At sea level, 15 C and 1013.25 hPa, density altitude is 0 ft.
 * - FAA Pilot's Handbook of Aeronautical Knowledge, chapter 11, rule of thumb: density altitude is about
 *   pressure altitude + 120 ft per degree C above standard temperature. Used as a loose cross-check (+/- 5 percent).
 * - Moist air density: rho = pd / (287.058 T) + pv / (461.495 T), the formula in the Wikipedia article "Density of air".
 *   Humid air is lighter, so more moisture means a higher density altitude.
 * A dew point of -60 C stands in for dry air (its vapour pressure is about 2 Pa).
 */
final class WeatherMathTest extends TestCase {
	private const DRY = -60.0;

	public function testStationPressureAtSeaLevelIsUnchanged(): void {
		$this->assertEqualsWithDelta( 1013.25, garage_registry_wx_station_pressure( 1013.25, 0.0 ), 0.0001 );
	}

	public function testStationPressureAt1524MetresMatchesStandardAtmosphere(): void {
		$this->assertEqualsWithDelta( 843.07, garage_registry_wx_station_pressure( 1013.25, 1524.0 ), 0.05 );
	}

	public function testStationPressureBelowSeaLevelIsHigher(): void {
		$this->assertGreaterThan( 1013.25, garage_registry_wx_station_pressure( 1013.25, -100.0 ) );
	}

	public function testDensityAltitudeIsZeroInStandardSeaLevelAir(): void {
		$this->assertEqualsWithDelta( 0.0, garage_registry_wx_density_altitude( 15.0, self::DRY, 1013.25 ), 5.0 );
	}

	public function testDensityAltitudeIs5000FtInStandardAirAt5000Ft(): void {
		$pressure = garage_registry_wx_station_pressure( 1013.25, 1524.0 );
		$temp     = 15.0 - 0.0065 * 1524.0;

		$this->assertEqualsWithDelta( 5000.0, garage_registry_wx_density_altitude( $temp, self::DRY, $pressure ), 10.0 );
	}

	public function testHotDryDayAgreesWithTheRuleOfThumb(): void {
		// 35 C is 20 C above standard: 120 ft x 20 = 2400 ft. The exact figure is 2276 ft.
		$da = garage_registry_wx_density_altitude( 35.0, self::DRY, 1013.25 );

		$this->assertEqualsWithDelta( 2276.0, $da, 5.0 );
		$this->assertEqualsWithDelta( 2400.0, $da, 130.0 );
	}

	public function testColdDayGivesNegativeDensityAltitude(): void {
		// 0 C is 15 C below standard: the rule of thumb gives -1800 ft; the exact figure is -1838 ft.
		$da = garage_registry_wx_density_altitude( 0.0, self::DRY, 1013.25 );

		$this->assertEqualsWithDelta( -1838.0, $da, 5.0 );
		$this->assertEqualsWithDelta( -1800.0, $da, 90.0 );
	}

	public function testMoistureRaisesDensityAltitude(): void {
		$dry   = garage_registry_wx_density_altitude( 35.0, self::DRY, 1013.25 );
		$humid = garage_registry_wx_density_altitude( 35.0, 20.0, 1013.25 );

		$this->assertEqualsWithDelta( 2570.0, $humid, 5.0 );
		$this->assertGreaterThan( $dry, $humid );
	}

	public function testLowerPressureRaisesDensityAltitude(): void {
		$this->assertGreaterThan(
			garage_registry_wx_density_altitude( 20.0, 5.0, 1013.25 ),
			garage_registry_wx_density_altitude( 20.0, 5.0, 990.0 )
		);
	}
}
