<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * manufacturers.php: the one-time move of free-text manufacturers onto the shared Manufacturers list.
 *
 * Posts, terms and Pods saves are in-memory stand-ins. $this->terms holds the list as name => term ID.
 */
final class ManufacturersMigrationTest extends TestCase {
	/** @var list<int> IDs of the modifications get_posts() returns. */
	private array $mods = array();

	/** @var array<string, int> The Manufacturers list: name => term ID. */
	private array $terms = array();

	/** @var array<int, list<object>> Terms already assigned to a modification, by post ID. */
	private array $assigned = array();

	/** @var array<int, array<string, mixed>> Term meta by term ID. */
	private array $termMeta = array();

	/** @var list<array<string, mixed>> Every Pods save_pod_item() call. */
	private array $saves = array();

	/** @var bool Whether the Pods save succeeds. */
	private bool $saveWorks = true;

	/** @var bool Whether creating a term fails. */
	private bool $insertFails = false;

	private int $nextTerm = 100;

	protected function setUp(): void {
		parent::setUp();

		$this->mods        = array();
		$this->terms       = array();
		$this->assigned    = array();
		$this->termMeta    = array();
		$this->saves       = array();
		$this->saveWorks   = true;
		$this->insertFails = false;
		$this->nextTerm    = 100;

		Functions\when( 'current_time' )->justReturn( '2024-06-01 12:00:00' );
		Functions\when( 'get_posts' )->alias( fn () => $this->mods );
		Functions\when( 'get_the_terms' )->alias( fn ( $id ) => $this->assigned[ $id ] ?? false );
		Functions\when( 'get_term_by' )->alias( function ( $field, $name ) {
			return isset( $this->terms[ $name ] ) ? (object) array( 'term_id' => $this->terms[ $name ], 'name' => $name ) : false;
		} );
		Functions\when( 'wp_insert_term' )->alias( function ( $name ) {
			if ( $this->insertFails ) {
				return new \WP_Error( 'term_exists', 'no' );
			}
			$this->terms[ $name ] = $this->nextTerm++;
			return array( 'term_id' => $this->terms[ $name ] );
		} );
		Functions\when( 'get_term_meta' )->alias( fn ( $id, $key ) => $this->termMeta[ $id ][ $key ] ?? '' );
		Functions\when( 'update_term_meta' )->alias( function ( $id, $key, $value ) {
			$this->termMeta[ $id ][ $key ] = $value;
			return true;
		} );

		$test = $this;
		Functions\when( 'pods_api' )->justReturn( new class( $test ) {
			public function __construct( private object $test ) {}

			public function save_pod_item( $args ) {
				return $this->test->save( $args );
			}
		} );
	}

	/** Called by the Pods API stand-in. */
	public function save( array $args ): int|false {
		$this->saves[] = $args;
		return $this->saveWorks ? (int) $args['id'] : false;
	}

	public function testFreeTextCreatesTheManufacturerAndAssignsItThroughPods(): void {
		$this->mods                           = array( 1 );
		$this->meta[1]['mod_manufacturer']    = '  Holley ';

		$result = garage_registry_migrate_manufacturers();

		$this->assertSame( 100, $this->terms['Holley'] );
		$this->assertSame( array( array( 'pod' => 'modification', 'id' => 1, 'data' => array( 'mod_mfg' => 100 ) ) ), $this->saves );
		$this->assertSame( 'Holley', $this->meta[1]['_mod_manufacturer_text'], 'The original text is kept so the mapping can be checked.' );
		$this->assertSame( 1, $result['terms_created'] );
		$this->assertSame( 1, $result['assigned'] );
		$this->assertSame( 0, $result['failed'] );
	}

	public function testTwoPartsWithTheSameManufacturerShareOneListEntry(): void {
		$this->mods                        = array( 1, 2 );
		$this->meta[1]['mod_manufacturer'] = 'Holley';
		$this->meta[2]['mod_manufacturer'] = 'Holley';

		$result = garage_registry_migrate_manufacturers();

		$this->assertSame( 1, $result['terms_created'] );
		$this->assertSame( 2, $result['assigned'] );
		$this->assertSame( array( 100, 100 ), array_column( array_column( $this->saves, 'data' ), 'mod_mfg' ) );
	}

	public function testAnExistingListEntryIsReusedNotDuplicated(): void {
		$this->terms                       = array( 'Holley' => 55 );
		$this->mods                        = array( 1 );
		$this->meta[1]['mod_manufacturer'] = 'Holley';

		$result = garage_registry_migrate_manufacturers();

		$this->assertSame( 0, $result['terms_created'] );
		$this->assertSame( 55, $this->saves[0]['data']['mod_mfg'] );
	}

	public function testThePartsWebsiteMovesOntoTheManufacturerOnce(): void {
		$this->mods                             = array( 1, 2 );
		$this->meta[1]                          = array( 'mod_manufacturer' => 'Holley', 'mod_manufacturer_link' => 'https://holley.example/' );
		$this->meta[2]                          = array( 'mod_manufacturer' => 'Holley', 'mod_manufacturer_link' => 'https://other.example/' );

		$result = garage_registry_migrate_manufacturers();

		$this->assertSame( 'https://holley.example/', $this->termMeta[100]['mfg_url'], 'The first website wins; a later part must not overwrite it.' );
		$this->assertSame( 1, $result['urls_moved'] );
	}

	public function testAPartAlreadyOnTheListIsResavedWithoutCreatingAnything(): void {
		$this->mods        = array( 1 );
		$this->assigned[1] = array( (object) array( 'term_id' => 77, 'name' => 'Edelbrock' ) );

		$result = garage_registry_migrate_manufacturers();

		$this->assertSame( 77, $this->saves[0]['data']['mod_mfg'] );
		$this->assertSame( 0, $result['terms_created'] );
		$this->assertArrayNotHasKey( '_mod_manufacturer_text', $this->meta[1] ?? array() );
	}

	public function testAPartWithNoManufacturerIsCountedAsBlank(): void {
		$this->mods                        = array( 1, 2 );
		$this->meta[2]['mod_manufacturer'] = '   ';

		$result = garage_registry_migrate_manufacturers();

		$this->assertSame( 2, $result['blank'] );
		$this->assertSame( array(), $this->saves );
	}

	public function testAFailedTermCreationIsCountedAndSkipped(): void {
		$this->mods                        = array( 1 );
		$this->meta[1]['mod_manufacturer'] = 'Holley';
		$this->insertFails                 = true;

		$result = garage_registry_migrate_manufacturers();

		$this->assertSame( 1, $result['failed'] );
		$this->assertSame( 0, $result['assigned'] );
		$this->assertSame( array(), $this->saves );
	}

	public function testAFailedPodsSaveIsCountedAsFailedNotAssigned(): void {
		$this->mods                        = array( 1 );
		$this->meta[1]['mod_manufacturer'] = 'Holley';
		$this->saveWorks                   = false;

		$result = garage_registry_migrate_manufacturers();

		$this->assertSame( 1, $result['failed'] );
		$this->assertSame( 0, $result['assigned'] );
	}

	public function testTheResultRecordsTheTimeAndTheNumberOfModifications(): void {
		$this->mods = array( 1, 2, 3 );

		$result = garage_registry_migrate_manufacturers();

		$this->assertSame( '2024-06-01 12:00:00', $result['when'] );
		$this->assertSame( 3, $result['modifications'] );
	}

	// garage_registry_maybe_migrate_manufacturers()

	public function testTheMigrationRunsOnceAndRecordsDone(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'taxonomy_exists' )->justReturn( true );
		$this->mods                        = array( 1 );
		$this->meta[1]['mod_manufacturer'] = 'Holley';

		garage_registry_maybe_migrate_manufacturers();

		$this->assertSame( 'running', $this->optionWrites[0][1]['status'], 'It claims the run first, so a timeout cannot make it loop.' );
		$this->assertSame( 'done', $this->options['garage_registry_mfg_migrated']['status'] );
		$this->assertSame( 1, $this->options['garage_registry_mfg_migrated']['assigned'] );
	}

	public function testASiteWithNoModificationsIsMarkedDoneWithoutTouchingPods(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'taxonomy_exists' )->justReturn( true );
		$this->mods = array();

		garage_registry_maybe_migrate_manufacturers();

		$this->assertCount( 1, $this->optionWrites, 'One write, with no running claim first.' );
		$this->assertSame( 'done', $this->options['garage_registry_mfg_migrated']['status'] );
		$this->assertSame( 0, $this->options['garage_registry_mfg_migrated']['modifications'] );
		$this->assertSame( array(), $this->saves );
	}

	public function testAFreshInstallMarkerStopsTheMigrationBeforeAnyLookup(): void {
		$this->options['garage_registry_mfg_migrated'] = array( 'status' => 'done', 'fresh' => true );
		$this->mods                                    = array( 1 );
		$this->meta[1]['mod_manufacturer']             = 'Holley';

		garage_registry_maybe_migrate_manufacturers();

		$this->assertSame( array(), $this->saves );
		$this->assertSame( array(), $this->optionWrites );
	}

	public function testTheMigrationDoesNotRunAgain(): void {
		$this->options['garage_registry_mfg_migrated'] = array( 'status' => 'done' );
		Functions\expect( 'get_posts' )->never();

		garage_registry_maybe_migrate_manufacturers();

		$this->assertSame( array(), $this->optionWrites );
	}

	public function testTheMigrationWaitsForAnAdministrator(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'taxonomy_exists' )->justReturn( true );

		garage_registry_maybe_migrate_manufacturers();

		$this->assertSame( array(), $this->optionWrites );
	}

	public function testTheMigrationWaitsForTheManufacturerTaxonomy(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'taxonomy_exists' )->justReturn( false );

		garage_registry_maybe_migrate_manufacturers();

		$this->assertSame( array(), $this->optionWrites );
	}
}
