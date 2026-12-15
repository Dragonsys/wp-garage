<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * vehicle-picker.php: labels in vehicle relationship fields get the nickname, or the colour when there is none,
 * so two cars of the same year, make and model can be told apart.
 */
final class VehiclePickerTest extends TestCase {
	private const LABEL = '1969 Chevrolet Camaro';

	/** Options as Pods hands them to the filters for a vehicle pick field. */
	private function vehiclePick(): array {
		return array( 'pick_object' => 'post_type', 'pick_val' => 'vehicle' );
	}

	// garage_registry_vehicle_suffix()

	public function testSuffixIsTheNicknameWhenSet(): void {
		$this->meta[1] = array( 'nickname' => ' Betsy ', 'color' => 'Orange' );

		$this->assertSame( 'Betsy', garage_registry_vehicle_suffix( 1 ) );
	}

	public function testSuffixIsTheColourWhenThereIsNoNickname(): void {
		$this->meta[1] = array( 'nickname' => '   ', 'color' => ' Hugger Orange ' );

		$this->assertSame( 'Hugger Orange', garage_registry_vehicle_suffix( 1 ) );
	}

	public function testSuffixIsEmptyWhenNeitherIsSet(): void {
		$this->assertSame( '', garage_registry_vehicle_suffix( 1 ) );
	}

	// garage_registry_vehicle_label()

	public function testLabelGetsTheNicknameAppended(): void {
		$this->meta[1]['nickname'] = 'Betsy';

		$this->assertSame( self::LABEL . ' - Betsy', garage_registry_vehicle_label( self::LABEL, 1 ) );
	}

	public function testLabelGetsTheColourAppendedWithoutANickname(): void {
		$this->meta[1]['color'] = 'Orange';

		$this->assertSame( self::LABEL . ' - Orange', garage_registry_vehicle_label( self::LABEL, 1 ) );
	}

	public function testLabelIsUnchangedWithNothingToAdd(): void {
		$this->assertSame( self::LABEL, garage_registry_vehicle_label( self::LABEL, 1 ) );
	}

	public function testLabelIsUnchangedWhenItAlreadyContainsTheSuffix(): void {
		$this->meta[1]['nickname'] = 'Betsy';

		$this->assertSame( 'Betsy', garage_registry_vehicle_label( 'Betsy', 1 ) );
	}

	// garage_registry_is_vehicle_pick()

	public function testArrayOptionsForVehiclesAreRecognised(): void {
		$this->assertTrue( garage_registry_is_vehicle_pick( $this->vehiclePick() ) );
	}

	public function testObjectOptionsForVehiclesAreRecognised(): void {
		$field = new class {
			public function get_arg( $name ) {
				return array( 'pick_object' => 'post_type', 'pick_val' => 'vehicle' )[ $name ] ?? '';
			}
		};

		$this->assertTrue( garage_registry_is_vehicle_pick( $field ) );
	}

	#[DataProvider( 'otherPicks' )]
	public function testOtherPickFieldsAreNotVehiclePicks( mixed $options ): void {
		$this->assertFalse( garage_registry_is_vehicle_pick( $options ) );
	}

	public static function otherPicks(): array {
		return array(
			'another post type' => array( array( 'pick_object' => 'post_type', 'pick_val' => 'modification' ) ),
			'a taxonomy'        => array( array( 'pick_object' => 'taxonomy', 'pick_val' => 'vehicle' ) ),
			'empty array'       => array( array() ),
			'a string'          => array( 'vehicle' ),
			'null'              => array( null ),
		);
	}

	// The three filters

	public function testPickDataLabelsEveryVehicleOption(): void {
		$this->meta[1]['nickname'] = 'Betsy';
		$this->meta[2]['color']    = 'Blue';

		$data = garage_registry_pick_data( array( '' => '-- Select --', 1 => 'A', 2 => 'B', 3 => 'C' ), 'f', null, $this->vehiclePick(), null, 0 );

		$this->assertSame( array( '' => '-- Select --', 1 => 'A - Betsy', 2 => 'B - Blue', 3 => 'C' ), $data );
	}

	public function testPickDataIsLeftAloneForOtherFields(): void {
		$this->meta[1]['nickname'] = 'Betsy';
		$data                      = array( 1 => 'A' );

		$this->assertSame( $data, garage_registry_pick_data( $data, 'f', null, array( 'pick_object' => 'taxonomy', 'pick_val' => 'mfg' ), null, 0 ) );
	}

	public function testPickDataPassesThroughNonArrayData(): void {
		$this->assertSame( 'oops', garage_registry_pick_data( 'oops', 'f', null, $this->vehiclePick(), null, 0 ) );
	}

	public function testChosenValueLabelsInAnArrayAreSuffixed(): void {
		$this->meta[1]['nickname'] = 'Betsy';

		$this->assertSame( array( 1 => 'A - Betsy' ), garage_registry_pick_labels( array( 1 => 'A' ), 'f', array( 1 ), $this->vehiclePick(), null, 0 ) );
	}

	public function testChosenValueLabelAsAStringUsesTheValueAsTheId(): void {
		$this->meta[1]['nickname'] = 'Betsy';

		$this->assertSame( 'A - Betsy', garage_registry_pick_labels( 'A', 'f', '1', $this->vehiclePick(), null, 0 ) );
	}

	public function testChosenValueLabelIsLeftAloneWhenTheValueIsNotAnId(): void {
		$this->assertSame( 'A', garage_registry_pick_labels( 'A', 'f', 'x', $this->vehiclePick(), null, 0 ) );
	}

	public function testAjaxItemsAsArraysAndObjectsAreBothSuffixed(): void {
		$this->meta[1]['nickname'] = 'Betsy';
		$this->meta[2]['color']    = 'Blue';

		$items = garage_registry_pick_ajax(
			array(
				array( 'id' => 1, 'text' => 'A' ),
				(object) array( 'id' => 2, 'text' => 'B' ),
				array( 'id' => 3 ),   // no text: left alone
			),
			$this->vehiclePick(),
			null,
			0
		);

		$this->assertSame( 'A - Betsy', $items[0]['text'] );
		$this->assertSame( 'B - Blue', $items[1]->text );
		$this->assertSame( array( 'id' => 3 ), $items[2] );
	}

	public function testAjaxItemsForOtherFieldsAreLeftAlone(): void {
		$this->meta[1]['nickname'] = 'Betsy';
		$items                     = array( array( 'id' => 1, 'text' => 'A' ) );

		$this->assertSame( $items, garage_registry_pick_ajax( $items, array( 'pick_object' => 'post_type', 'pick_val' => 'track' ), null, 0 ) );
	}
}
