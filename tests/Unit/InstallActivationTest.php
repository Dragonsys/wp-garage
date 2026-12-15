<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * garage_registry_activate() records the structure version only when the structure import reports 'imported'.
 *
 * garage_registry_import_structure() runs for real; its outcome is steered through the Pods API and the importer
 * test double, which is how the plugin itself sees them.
 */
final class InstallActivationTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'garage_registry_has_pods' )->justReturn( true );
		Functions\when( 'get_page_by_path' )->justReturn( (object) array( 'ID' => 1 ) );   // pages already exist
		Functions\when( 'flush_rewrite_rules' )->justReturn( null );
	}

	/** Make pods_api()->load_pod() return $existing for the 'vehicle' pod. */
	private function podsApiWithVehiclePod( mixed $existing ): void {
		$api = new class( $existing ) {
			public function __construct( private mixed $existing ) {}
			public function load_pod( $args, $strict = true ) {
				return $this->existing;
			}
			public function cache_flush_pods() {}
		};
		Functions\when( 'pods_api' )->justReturn( $api );
	}

	/** @return list<string> The option names written during activation. */
	private function writtenOptionNames(): array {
		return array_column( $this->optionWrites, 0 );
	}

	public function testStoresStructureVersionWhenImported(): void {
		$this->podsApiWithVehiclePod( null );
		\Pods_Migrate_Packages::$result = true;

		garage_registry_activate();

		$this->assertSame( 'imported', $this->options['garage_registry_import'] );
		$this->assertSame( GARAGE_REGISTRY_VERSION, $this->options['garage_registry_structure_version'] );
		$this->assertContains( array( 'garage_registry_structure_version', GARAGE_REGISTRY_VERSION, false ), $this->optionWrites );
		$this->assertSame( GARAGE_REGISTRY_VERSION, $this->options['garage_registry_version'] );
	}

	public function testDoesNotStoreStructureVersionWhenSkipped(): void {
		$this->podsApiWithVehiclePod( array( 'name' => 'vehicle' ) );

		garage_registry_activate();

		$this->assertStringStartsWith( 'skipped', $this->options['garage_registry_import'] );
		$this->assertNotContains( 'garage_registry_structure_version', $this->writtenOptionNames() );
		$this->assertSame( GARAGE_REGISTRY_VERSION, $this->options['garage_registry_version'], 'Activation itself still completes.' );
	}

	public function testDoesNotStoreStructureVersionWhenImporterReturnsFalse(): void {
		$this->podsApiWithVehiclePod( null );
		\Pods_Migrate_Packages::$result = false;

		garage_registry_activate();

		$this->assertStringStartsWith( 'failed', $this->options['garage_registry_import'] );
		$this->assertNotContains( 'garage_registry_structure_version', $this->writtenOptionNames() );
	}

	public function testDoesNotStoreStructureVersionWhenImporterThrows(): void {
		$this->podsApiWithVehiclePod( null );
		\Pods_Migrate_Packages::$throw = new \RuntimeException( 'boom' );

		garage_registry_activate();

		$this->assertSame( 'failed: boom', $this->options['garage_registry_import'] );
		$this->assertNotContains( 'garage_registry_structure_version', $this->writtenOptionNames() );
	}

	public function testDoesNothingWithoutPods(): void {
		Functions\when( 'garage_registry_has_pods' )->justReturn( false );

		garage_registry_activate();

		$this->assertSame( array(), $this->optionWrites );
	}
}
