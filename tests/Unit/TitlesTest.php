<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * titles.php: the automatic titles and slugs of vehicles, modifications and timeslips (race_result posts), the
 * manufacturer lookup behind modification titles, and the front-end nickname.
 *
 * Posts and the term lookup are stand-ins: get_post() hands back objects held in $this->posts, titles come from
 * $this->titles, and wp_update_post() calls are recorded in $this->updates.
 */
final class TitlesTest extends TestCase {
	/** @var array<int, object> */
	private array $posts = array();

	/** @var array<int, string> */
	private array $titles = array();

	/** @var list<array<string, mixed>> */
	private array $updates = array();

	/** @var array<int, mixed> What get_the_terms() returns, by post ID. */
	private array $terms = array();

	protected function setUp(): void {
		parent::setUp();

		$this->posts   = array();
		$this->titles  = array();
		$this->updates = array();
		$this->terms   = array();

		Functions\when( 'get_post' )->alias( fn ( $id ) => $this->posts[ (int) $id ] ?? null );
		Functions\when( 'get_the_title' )->alias( fn ( $id ) => $this->titles[ (int) $id ] ?? '' );
		Functions\when( 'get_post_field' )->alias( fn ( $field, $id ) => $this->posts[ (int) $id ]->$field ?? '' );
		Functions\when( 'get_the_terms' )->alias( fn ( $id, $tax ) => $this->terms[ (int) $id ] ?? false );
		Functions\when( 'date_i18n' )->alias( static fn ( $format, $stamp ) => gmdate( $format, $stamp ) );
		Functions\when( 'sanitize_title' )->alias( static fn ( $t ) => trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $t ) ), '-' ) );
		Functions\when( 'wp_is_post_revision' )->justReturn( false );
		Functions\when( 'wp_is_post_autosave' )->justReturn( false );
		Functions\when( 'wp_update_post' )->alias( function ( $data ) {
			$this->updates[] = $data;
			return $data['ID'];
		} );
	}

	private function post( int $id, string $type, string $title = '', string $status = 'publish', string $postDate = '' ): object {
		$this->posts[ $id ] = (object) array(
			'ID'          => $id,
			'post_type'   => $type,
			'post_title'  => $title,
			'post_status' => $status,
			'post_date'   => $postDate,
		);
		return $this->posts[ $id ];
	}

	// garage_registry_meta()

	public function testMetaTrimsAString(): void {
		$this->meta[1]['year'] = '  1969 ';

		$this->assertSame( '1969', garage_registry_meta( 1, 'year' ) );
	}

	public function testMetaTakesTheFirstValueOfAnArray(): void {
		$this->meta[1]['make'] = array( ' Chevrolet ', 'Ford' );

		$this->assertSame( 'Chevrolet', garage_registry_meta( 1, 'make' ) );
	}

	public function testMetaIsEmptyWhenUnset(): void {
		$this->assertSame( '', garage_registry_meta( 1, 'nothing' ) );
	}

	// garage_registry_vehicle_name()

	public function testVehicleNamePrefersTheNickname(): void {
		$this->meta[7]['nickname'] = 'Betsy';
		$this->titles[7]           = '1969 Chevrolet Camaro';

		$this->assertSame( 'Betsy', garage_registry_vehicle_name( 7 ) );
	}

	public function testVehicleNameFallsBackToThePostTitle(): void {
		$this->titles[7] = '1969 Chevrolet Camaro';

		$this->assertSame( '1969 Chevrolet Camaro', garage_registry_vehicle_name( 7 ) );
	}

	public function testVehicleNameIsEmptyForNoVehicle(): void {
		$this->assertSame( '', garage_registry_vehicle_name( 0 ) );
		$this->assertSame( '', garage_registry_vehicle_name( '' ) );
	}

	// garage_registry_slip_title()

	public function testSlipTitleIsDateTimeAndVehicle(): void {
		$this->meta[20] = array( 'result_vehicle' => '7', 'result_date' => '2024-06-01 14:10:00' );
		$this->meta[7]  = array( 'nickname' => 'Betsy' );

		$this->assertSame( '2024-06-01 14:10 Betsy', garage_registry_slip_title( 20 ) );
	}

	public function testSlipTitleUsesThePostDateWhenNoRunDate(): void {
		$this->post( 20, 'race_result', '', 'publish', '2023-03-04 09:30:00' );
		$this->meta[20] = array( 'result_vehicle' => '7' );
		$this->titles[7] = '1969 Chevrolet Camaro';

		$this->assertSame( '2023-03-04 09:30 1969 Chevrolet Camaro', garage_registry_slip_title( 20 ) );
	}

	public function testSlipTitleWithNoVehicleIsJustTheDate(): void {
		$this->meta[20] = array( 'result_date' => '2024-06-01 14:10:00' );

		$this->assertSame( '2024-06-01 14:10', garage_registry_slip_title( 20 ) );
	}

	public function testSlipTitleWithNoDateIsJustTheVehicle(): void {
		$this->post( 20, 'race_result' );   // no post_date either
		$this->meta[20] = array( 'result_vehicle' => '7' );
		$this->meta[7]  = array( 'nickname' => 'Betsy' );

		$this->assertSame( 'Betsy', garage_registry_slip_title( 20 ) );
	}

	public function testSlipTitleOfAnEmptySlipIsEmpty(): void {
		$this->post( 20, 'race_result' );

		$this->assertSame( '', garage_registry_slip_title( 20 ) );
	}

	public function testSlipTitleTakesTheFirstVehicleOfARelationshipArray(): void {
		$this->meta[20] = array( 'result_vehicle' => array( '7', '8' ), 'result_date' => '2024-06-01 14:10:00' );
		$this->meta[7]  = array( 'nickname' => 'Betsy' );

		$this->assertSame( '2024-06-01 14:10 Betsy', garage_registry_slip_title( 20 ) );
	}

	/**
	 * Pods stores an empty date as 0000-00-00 00:00:00; an empty or unreadable date falls back to the post date.
	 */
	#[DataProvider( 'unusableDates' )]
	public function testSlipTitleFallsBackToThePostDateForAnUnusableDate( string $date ): void {
		$this->post( 20, 'race_result', '', 'publish', '2023-03-04 09:30:00' );
		$this->meta[20] = array( 'result_vehicle' => '7', 'result_date' => $date );
		$this->meta[7]  = array( 'nickname' => 'Betsy' );

		$this->assertSame( '2023-03-04 09:30 Betsy', garage_registry_slip_title( 20 ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function unusableDates(): array {
		return array(
			'Pods empty date-time' => array( '0000-00-00 00:00:00' ),
			'Pods empty date'      => array( '0000-00-00' ),
			'whitespace'           => array( '   ' ),
			'not a date'           => array( 'next race' ),
		);
	}

	public function testSlipTitleHasNoDateWhenBothDatesAreUnusable(): void {
		$this->post( 20, 'race_result', '', 'publish', '0000-00-00 00:00:00' );
		$this->meta[20] = array( 'result_vehicle' => '7', 'result_date' => '0000-00-00 00:00:00' );
		$this->meta[7]  = array( 'nickname' => 'Betsy' );

		$this->assertSame( 'Betsy', garage_registry_slip_title( 20 ) );
	}

	// garage_registry_desired_title(): vehicles

	public function testVehicleTitleIsYearMakeModel(): void {
		$this->meta[1] = array( 'year' => '1969', 'make' => 'Chevrolet', 'model' => 'Camaro', 'nickname' => 'Betsy' );

		$this->assertSame( '1969 Chevrolet Camaro', garage_registry_desired_title( $this->post( 1, 'vehicle' ) ) );
	}

	public function testVehicleTitleSkipsMissingParts(): void {
		$this->meta[1] = array( 'year' => '1969', 'model' => 'Camaro' );

		$this->assertSame( '1969 Camaro', garage_registry_desired_title( $this->post( 1, 'vehicle' ) ) );
	}

	public function testVehicleTitleCollapsesInnerWhitespace(): void {
		$this->meta[1] = array( 'year' => '1969', 'make' => 'Chevrolet', 'model' => 'Chevy   II  Nova' );

		$this->assertSame( '1969 Chevrolet Chevy II Nova', garage_registry_desired_title( $this->post( 1, 'vehicle' ) ) );
	}

	public function testVehicleTitleFallsBackToTheNicknameWhenYearMakeModelAreEmpty(): void {
		$this->meta[1] = array( 'nickname' => 'Betsy' );

		$this->assertSame( 'Betsy', garage_registry_desired_title( $this->post( 1, 'vehicle' ) ) );
	}

	public function testVehicleTitleIsEmptyWithNothingFilledIn(): void {
		$this->assertSame( '', garage_registry_desired_title( $this->post( 1, 'vehicle' ) ) );
	}

	// garage_registry_desired_title(): modifications

	public function testModificationTitleIsManufacturerAndPart(): void {
		$this->meta[2]  = array( 'mod_part' => 'Cold Air Intake' );
		$this->terms[2] = array( (object) array( 'name' => 'K&N' ) );

		$this->assertSame( 'K&N Cold Air Intake', garage_registry_desired_title( $this->post( 2, 'modification' ) ) );
	}

	public function testModificationTitleIsJustThePartWithoutAManufacturer(): void {
		$this->meta[2] = array( 'mod_part' => 'Cold Air Intake' );

		$this->assertSame( 'Cold Air Intake', garage_registry_desired_title( $this->post( 2, 'modification' ) ) );
	}

	public function testModificationTitleDoesNotRepeatAManufacturerThePartAlreadyStartsWith(): void {
		$this->meta[2]  = array( 'mod_part' => 'edelbrock Performer Intake' );
		$this->terms[2] = array( (object) array( 'name' => 'Edelbrock' ) );

		$this->assertSame( 'edelbrock Performer Intake', garage_registry_desired_title( $this->post( 2, 'modification' ) ) );
	}

	public function testModificationTitleKeepsAManufacturerThatOnlyAppearsLaterInThePart(): void {
		$this->meta[2]  = array( 'mod_part' => 'Cam by Comp', );
		$this->terms[2] = array( (object) array( 'name' => 'Comp' ) );

		$this->assertSame( 'Comp Cam by Comp', garage_registry_desired_title( $this->post( 2, 'modification' ) ) );
	}

	public function testModificationTitleIsEmptyWithoutAPart(): void {
		$this->terms[2] = array( (object) array( 'name' => 'K&N' ) );

		$this->assertSame( '', garage_registry_desired_title( $this->post( 2, 'modification' ) ) );
	}

	// garage_registry_desired_title(): timeslips and others

	public function testTimeslipTitleIsTheSlipTitle(): void {
		$this->meta[20] = array( 'result_date' => '2024-06-01 14:10:00' );

		$this->assertSame( '2024-06-01 14:10', garage_registry_desired_title( $this->post( 20, 'race_result' ) ) );
	}

	public function testOtherPostTypesGetNoTitle(): void {
		$this->meta[3] = array( 'year' => '1969' );

		$this->assertSame( '', garage_registry_desired_title( $this->post( 3, 'post' ) ) );
	}

	// garage_registry_mod_manufacturer()

	public function testManufacturerComesFromTheFirstTerm(): void {
		$this->terms[2] = array( (object) array( 'name' => 'Holley' ), (object) array( 'name' => 'Edelbrock' ) );

		$this->assertSame( 'Holley', garage_registry_mod_manufacturer( 2 ) );
	}

	public function testManufacturerFallsBackToTheLegacyTextTrimmed(): void {
		$this->meta[2]['mod_manufacturer'] = '  Holley ';

		$this->assertSame( 'Holley', garage_registry_mod_manufacturer( 2 ) );
	}

	public function testManufacturerFallsBackToLegacyTextWhenTheTermLookupFails(): void {
		$this->terms[2]                    = new \WP_Error( 'bad', 'no such taxonomy' );
		$this->meta[2]['mod_manufacturer'] = 'Holley';

		$this->assertSame( 'Holley', garage_registry_mod_manufacturer( 2 ) );
	}

	public function testManufacturerIsEmptyWhenNothingIsRecorded(): void {
		$this->assertSame( '', garage_registry_mod_manufacturer( 2 ) );
	}

	// garage_registry_sync_title_from_fields()

	public function testSyncRetitlesAVehicleAndSetsItsSlug(): void {
		$this->meta[1] = array( 'year' => '1969', 'make' => 'Chevrolet', 'model' => 'Camaro' );
		$this->post( 1, 'vehicle', 'Draft' );

		garage_registry_sync_title_from_fields( 1 );

		$this->assertSame( array( array( 'ID' => 1, 'post_title' => '1969 Chevrolet Camaro', 'post_name' => '1969-chevrolet-camaro' ) ), $this->updates );
		$this->assertSame( '1969 Chevrolet Camaro', $this->meta[1]['_garage_registry_synced_nickname'] );
	}

	public function testSyncRetitlesAModificationButLeavesItsSlugAlone(): void {
		$this->meta[2] = array( 'mod_part' => 'Cold Air Intake' );
		$this->post( 2, 'modification', '' );

		garage_registry_sync_title_from_fields( 2 );

		$this->assertSame( array( array( 'ID' => 2, 'post_title' => 'Cold Air Intake' ) ), $this->updates );
	}

	public function testSyncDoesNothingWhenTitleAndSlugAreAlreadyRight(): void {
		$this->meta[1] = array( 'year' => '1969', 'make' => 'Chevrolet', 'model' => 'Camaro', '_garage_registry_synced_nickname' => '1969 Chevrolet Camaro' );
		$this->post( 1, 'vehicle', '1969 Chevrolet Camaro' );

		garage_registry_sync_title_from_fields( 1 );

		$this->assertSame( array(), $this->updates );
		$this->assertSame( array(), $this->metaWrites );
	}

	public function testSyncFixesTheSlugWhenTheTitleIsRightButTheSlugWasNeverSynced(): void {
		$this->meta[1] = array( 'year' => '1969', 'make' => 'Chevrolet', 'model' => 'Camaro' );
		$this->post( 1, 'vehicle', '1969 Chevrolet Camaro' );

		garage_registry_sync_title_from_fields( 1 );

		$this->assertSame( array( array( 'ID' => 1, 'post_name' => '1969-chevrolet-camaro' ) ), $this->updates );
	}

	public function testSyncLeavesTheTitleAloneWhenNothingIsFilledIn(): void {
		$this->post( 1, 'vehicle', 'Typed by hand' );

		garage_registry_sync_title_from_fields( 1 );

		$this->assertSame( array(), $this->updates );
	}

	public function testSyncIgnoresOtherPostTypes(): void {
		$this->meta[3] = array( 'year' => '1969' );
		$this->post( 3, 'page', 'About' );

		garage_registry_sync_title_from_fields( 3 );

		$this->assertSame( array(), $this->updates );
	}

	public function testSyncIgnoresAMissingPost(): void {
		garage_registry_sync_title_from_fields( 99 );

		$this->assertSame( array(), $this->updates );
	}

	public function testSyncIgnoresRevisions(): void {
		Functions\when( 'wp_is_post_revision' )->justReturn( 5 );
		$this->meta[1] = array( 'year' => '1969' );
		$this->post( 1, 'vehicle', '' );

		garage_registry_sync_title_from_fields( 1 );

		$this->assertSame( array(), $this->updates );
	}

	public function testSyncIgnoresAutosaves(): void {
		Functions\when( 'wp_is_post_autosave' )->justReturn( 5 );
		$this->meta[1] = array( 'year' => '1969' );
		$this->post( 1, 'vehicle', '' );

		garage_registry_sync_title_from_fields( 1 );

		$this->assertSame( array(), $this->updates );
	}

	public function testSyncIgnoresPostsStillInAnUnusableStatus(): void {
		$this->meta[1] = array( 'year' => '1969' );
		foreach ( array( 'auto-draft', 'trash', 'inherit' ) as $status ) {
			$this->post( 1, 'vehicle', '', $status );

			garage_registry_sync_title_from_fields( 1 );
		}

		$this->assertSame( array(), $this->updates );
	}

	public function testSyncTitlesATimeslipAndSetsItsSlug(): void {
		$this->meta[20] = array( 'result_date' => '2024-06-01 14:10:00' );
		$this->post( 20, 'race_result', '' );

		garage_registry_sync_title_from_fields( 20 );

		$this->assertSame( array( array( 'ID' => 20, 'post_title' => '2024-06-01 14:10', 'post_name' => '2024-06-01-14-10' ) ), $this->updates );
	}

	public function testSyncDoesNotLoopWhenTheUpdateTriggersTheHookAgain(): void {
		$this->meta[1] = array( 'year' => '1969', 'make' => 'Chevrolet', 'model' => 'Camaro' );
		$this->post( 1, 'vehicle', 'Draft' );
		Functions\when( 'wp_update_post' )->alias( function ( $data ) {
			$this->updates[] = $data;
			garage_registry_sync_title_from_fields( $data['ID'] );   // what save_post does inside wp_update_post()
			return $data['ID'];
		} );

		garage_registry_sync_title_from_fields( 1 );

		$this->assertCount( 1, $this->updates );
	}

	// garage_registry_field_meta_written()

	public function testWatchedMetaKeyTriggersTheSync(): void {
		$this->meta[1] = array( 'year' => '1969' );
		$this->post( 1, 'vehicle', '' );

		garage_registry_field_meta_written( 100, 1, 'year' );

		$this->assertCount( 1, $this->updates );
	}

	public function testOtherMetaKeysDoNotTriggerTheSync(): void {
		$this->meta[1] = array( 'year' => '1969' );
		$this->post( 1, 'vehicle', '' );

		garage_registry_field_meta_written( 100, 1, 'color' );

		$this->assertSame( array(), $this->updates );
	}

	// garage_registry_vehicle_display_title()

	public function testFrontEndShowsTheNicknameForAVehicle(): void {
		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'get_post_type' )->justReturn( 'vehicle' );
		Functions\when( 'esc_html' )->returnArg();
		$this->meta[1]['nickname'] = 'Betsy';

		$this->assertSame( 'Betsy', garage_registry_vehicle_display_title( '1969 Chevrolet Camaro', 1 ) );
	}

	public function testFrontEndEscapesTheNickname(): void {
		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'get_post_type' )->justReturn( 'vehicle' );
		Functions\when( 'esc_html' )->alias( static fn ( $text ) => htmlspecialchars( (string) $text, ENT_QUOTES ) );
		$this->meta[1]['nickname'] = '<script>alert(1)</script> & Co';

		$this->assertSame( '&lt;script&gt;alert(1)&lt;/script&gt; &amp; Co', garage_registry_vehicle_display_title( '1969 Chevrolet Camaro', 1 ) );
	}

	public function testFrontEndKeepsTheTitleWhenThereIsNoNickname(): void {
		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'get_post_type' )->justReturn( 'vehicle' );

		$this->assertSame( '1969 Chevrolet Camaro', garage_registry_vehicle_display_title( '1969 Chevrolet Camaro', 1 ) );
	}

	public function testAdminKeepsTheSavedTitle(): void {
		Functions\when( 'is_admin' )->justReturn( true );
		$this->meta[1]['nickname'] = 'Betsy';

		$this->assertSame( '1969 Chevrolet Camaro', garage_registry_vehicle_display_title( '1969 Chevrolet Camaro', 1 ) );
	}

	public function testOtherPostTypesKeepTheirTitleOnTheFrontEnd(): void {
		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'get_post_type' )->justReturn( 'page' );
		$this->meta[1]['nickname'] = 'Betsy';

		$this->assertSame( 'About', garage_registry_vehicle_display_title( 'About', 1 ) );
	}

	public function testTitleWithoutAPostIdIsUnchanged(): void {
		Functions\when( 'is_admin' )->justReturn( false );

		$this->assertSame( 'Menu', garage_registry_vehicle_display_title( 'Menu' ) );
	}
}
