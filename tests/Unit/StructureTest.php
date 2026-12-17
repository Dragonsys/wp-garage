<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * structure.php: the deliberate "Update content structure" flow, the notice that asks for it, and the removal of
 * retired fields.
 *
 * The package file is the real data/garage-package.json; the importer and the Pods API are test doubles.
 */
final class StructureTest extends TestCase {
	/** @var list<array{pod:string,name:string,id:int}> delete_field() calls. */
	private array $deleted = array();

	/** @var int How many times cache_flush_pods() ran. */
	private int $flushes = 0;

	protected function setUp(): void {
		parent::setUp();

		$this->deleted = array();
		$this->flushes = 0;
	}

	/**
	 * A Pods API stand-in. load_pods() answers with each list in $podLists in turn (the last one repeats).
	 *
	 * @param list<list<string>> $podLists
	 */
	private function podsApi( array $podLists = array( array() ), array $fields = array(), ?\Throwable $deleteThrows = null ): void {
		$test = $this;
		$api  = new class( $podLists, $fields, $deleteThrows, $test ) {
			private int $call = 0;

			public function __construct( private array $lists, private array $fields, private ?\Throwable $throws, private object $test ) {}

			public function load_pods( $args ) {
				$list = $this->lists[ min( $this->call, count( $this->lists ) - 1 ) ];
				++$this->call;
				return $list;
			}

			public function cache_flush_pods() {
				$this->test->flushed();
			}

			public function load_field( $args ) {
				return $this->fields[ $args['pod'] . '.' . $args['name'] ] ?? false;
			}

			public function delete_field( $args ) {
				if ( null !== $this->throws ) {
					throw $this->throws;
				}
				$this->test->deleted( $args );
			}
		};
		Functions\when( 'pods_api' )->justReturn( $api );
	}

	/** Called by the Pods API stand-in. */
	public function flushed(): void {
		++$this->flushes;
	}

	/** Called by the Pods API stand-in. */
	public function deleted( array $args ): void {
		$this->deleted[] = $args;
	}

	// garage_registry_update_structure()

	public function testUpdateImportsThePackageWithoutDeletingAnything(): void {
		$this->podsApi();

		garage_registry_update_structure();

		$this->assertCount( 1, \Pods_Migrate_Packages::$calls );
		$this->assertSame( file_get_contents( GARAGE_REGISTRY_DIR . 'data/garage-package.json' ), \Pods_Migrate_Packages::$calls[0][0] );
		$this->assertFalse( \Pods_Migrate_Packages::$calls[0][1], 'The second argument is the "replace" flag: it must stay false so nothing is deleted.' );
	}

	public function testUpdateRecordsTheStructureVersionWithoutAutoload(): void {
		$this->podsApi();

		garage_registry_update_structure();

		$this->assertSame( GARAGE_REGISTRY_VERSION, $this->options['garage_registry_structure_version'] );
		$this->assertSame( array( array( 'garage_registry_structure_version', GARAGE_REGISTRY_VERSION, false ) ), $this->optionWrites );
	}

	public function testUpdateReportsThePodCountAndWhichWereAdded(): void {
		$this->podsApi( array( array( 'vehicle', 'modification' ), array( 'vehicle', 'modification', 'track', 'event' ) ) );

		$this->assertSame( array( 'pods' => 4, 'added' => array( 'track', 'event' ) ), garage_registry_update_structure() );
	}

	public function testUpdateReportsNothingAddedWhenThePodsAlreadyExist(): void {
		$this->podsApi( array( array( 'vehicle', 'track' ) ) );

		$this->assertSame( array( 'pods' => 2, 'added' => array() ), garage_registry_update_structure() );
	}

	public function testUpdateFlushesThePodsCacheAfterTheImport(): void {
		$this->podsApi();

		garage_registry_update_structure();

		$this->assertSame( 1, $this->flushes );
	}

	public function testFailedImportReturnsAnErrorAndDoesNotRecordTheVersion(): void {
		$this->podsApi();
		\Pods_Migrate_Packages::$result = false;

		$result = garage_registry_update_structure();

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'import', $result->get_error_code() );
		$this->assertSame( array(), $this->optionWrites );
		$this->assertSame( 0, $this->flushes );
	}

	// garage_registry_structure_notice()

	/** Run the notice as $screenId on a screen, as an admin or not, with the stored structure version given. */
	private function renderNotice( ?string $screenId, bool $admin = true ): string {
		Functions\when( 'current_user_can' )->justReturn( $admin );
		Functions\when( 'get_current_screen' )->justReturn( null === $screenId ? null : (object) array( 'id' => $screenId ) );
		Functions\when( 'admin_url' )->alias( static fn ( $path ) => 'https://example.test/wp-admin/' . $path );
		Functions\when( 'esc_url' )->returnArg();

		ob_start();
		garage_registry_structure_notice();
		return (string) ob_get_clean();
	}

	public function testNoticeShowsWhenTheStoredVersionDiffers(): void {
		$this->options['garage_registry_structure_version'] = '1.0.0';

		$html = $this->renderNotice( 'edit-vehicle' );

		$this->assertStringContainsString( 'notice-warning', $html );
		$this->assertStringContainsString( 'Update content structure', $html );
		$this->assertStringContainsString( 'https://example.test/wp-admin/edit.php?post_type=vehicle&page=garage-registry-look', $html );
	}

	public function testNoticeShowsWhenNoVersionHasBeenStored(): void {
		$this->assertStringContainsString( 'notice-warning', $this->renderNotice( 'vehicle' ) );
	}

	public function testNoticeIsHiddenWhenTheStoredVersionMatches(): void {
		$this->options['garage_registry_structure_version'] = GARAGE_REGISTRY_VERSION;

		$this->assertSame( '', $this->renderNotice( 'edit-vehicle' ) );
	}

	public function testNoticeIsHiddenOnScreensOutsideTheGarage(): void {
		$this->assertSame( '', $this->renderNotice( 'dashboard' ) );
	}

	public function testNoticeIsHiddenWhenThereIsNoScreen(): void {
		$this->assertSame( '', $this->renderNotice( null ) );
	}

	public function testNoticeIsHiddenFromUsersWhoCannotManageOptions(): void {
		$this->assertSame( '', $this->renderNotice( 'edit-vehicle', false ) );
	}

	// garage_registry_obsolete_fields()

	public function testObsoleteFieldsAreTheRetiredModificationFields(): void {
		$this->assertSame(
			array( 'modification' => array( 'mod_installed', 'mod_manufacturer', 'mod_manufacturer_link' ) ),
			garage_registry_obsolete_fields()
		);
	}

	// garage_registry_drop_obsolete_fields()

	private function migrationDone(): void {
		$this->options['garage_registry_mfg_migrated'] = array( 'status' => 'done' );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'current_time' )->justReturn( '2024-06-01 12:00:00' );
	}

	public function testDropRemovesRetiredFieldsOnceTheMigrationIsDone(): void {
		$this->migrationDone();
		$this->podsApi(
			array( array() ),
			array(
				'modification.mod_installed'    => new class { public function get_id() { return 11; } },
				'modification.mod_manufacturer' => new class { public function get_id() { return 12; } },
			)
		);

		garage_registry_drop_obsolete_fields();

		$this->assertSame(
			array(
				array( 'pod' => 'modification', 'name' => 'mod_installed', 'id' => 11 ),
				array( 'pod' => 'modification', 'name' => 'mod_manufacturer', 'id' => 12 ),
			),
			$this->deleted,
			'mod_manufacturer_link does not exist, so it is skipped.'
		);
		$this->assertSame(
			array( 'when' => '2024-06-01 12:00:00', 'fields' => array( 'mod_installed', 'mod_manufacturer' ) ),
			$this->options['garage_registry_obsolete_dropped']
		);
	}

	public function testDropWaitsForTheManufacturerMigration(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		$this->podsApi();
		foreach ( array( array(), array( 'status' => 'running' ) ) as $state ) {
			$this->options['garage_registry_mfg_migrated'] = $state;

			garage_registry_drop_obsolete_fields();
		}

		$this->assertSame( array(), $this->deleted );
		$this->assertArrayNotHasKey( 'garage_registry_obsolete_dropped', $this->options );
	}

	public function testDropRunsOnlyOnce(): void {
		$this->migrationDone();
		$this->options['garage_registry_obsolete_dropped'] = array( 'when' => 'earlier', 'fields' => array() );
		$this->podsApi();

		garage_registry_drop_obsolete_fields();

		$this->assertSame( array(), $this->optionWrites );
	}

	public function testDropIsLeftToAdministrators(): void {
		$this->options['garage_registry_mfg_migrated'] = array( 'status' => 'done' );
		Functions\when( 'current_user_can' )->justReturn( false );
		$this->podsApi();

		garage_registry_drop_obsolete_fields();

		$this->assertSame( array(), $this->optionWrites );
		$this->assertSame( array(), $this->deleted );
	}

	public function testDropSkipsAFieldWhoseDeletionThrowsAndStillRecordsTheRun(): void {
		$this->migrationDone();
		$this->podsApi( array( array() ), array( 'modification.mod_installed' => new \stdClass() ), new \RuntimeException( 'nope' ) );

		garage_registry_drop_obsolete_fields();

		$this->assertSame( array(), $this->options['garage_registry_obsolete_dropped']['fields'] );
	}
}
