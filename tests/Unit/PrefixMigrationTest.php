<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;
use Dragonsys\GarageRegistry\Tests\Support\FakeWpdb;

/**
 * prefix-migration.php: the one-time move of options, post meta, transients and cron events to the garage_registry_
 * prefix. $this->options is the options table; $this->cron holds the queued events as WordPress keeps them.
 */
final class PrefixMigrationTest extends TestCase {
	private FakeWpdb $db;

	/** @var array<int, array<string, array<string, array<string, mixed>>>> Queued cron events: timestamp, hook, key. */
	private array $cron = array();

	/** @var list<string> Options removed with delete_option(), in order. */
	private array $deleted = array();

	/** @var list<array{0:int,1:string,2:array<int, mixed>}> Events removed with wp_unschedule_event(). */
	private array $unscheduled = array();

	/** @var list<array{0:int,1:string,2:array<int, mixed>}> Events added with wp_schedule_single_event(). */
	private array $scheduled = array();

	private int $cacheFlushes = 0;

	protected function setUp(): void {
		parent::setUp();

		$this->db           = new FakeWpdb();
		$GLOBALS['wpdb']    = $this->db;
		$this->cron         = array();
		$this->deleted      = array();
		$this->unscheduled  = array();
		$this->scheduled    = array();
		$this->cacheFlushes = 0;

		Functions\when( 'add_option' )->alias( function ( $name, $value, $deprecated = '', $autoload = 'yes' ) {
			if ( array_key_exists( $name, $this->options ) ) {
				return false;
			}
			$this->options[ $name ] = $value;
			return true;
		} );
		Functions\when( 'delete_option' )->alias( function ( $name ) {
			$this->deleted[] = $name;
			unset( $this->options[ $name ] );
			return true;
		} );
		Functions\when( '_get_cron_array' )->alias( fn () => $this->cron );
		Functions\when( 'wp_unschedule_event' )->alias( function ( $ts, $hook, $args = array() ) {
			$this->unscheduled[] = array( $ts, $hook, $args );
			return true;
		} );
		Functions\when( 'wp_schedule_single_event' )->alias( function ( $ts, $hook, $args = array() ) {
			$this->scheduled[] = array( $ts, $hook, $args );
			return true;
		} );
		Functions\when( 'wp_cache_flush' )->alias( function () {
			++$this->cacheFlushes;
			return true;
		} );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		parent::tearDown();
	}

	public function testTheMapSendsEveryNameToTheNewPrefix(): void {
		$map = garage_registry_prefix_map();

		foreach ( array( 'options', 'transients', 'cron' ) as $group ) {
			foreach ( $map[ $group ] as $new ) {
				$this->assertStringStartsWith( 'garage_registry_', $new );
			}
		}
		foreach ( $map['meta'] as $new ) {
			$this->assertStringStartsWith( '_garage_registry_', $new );
		}
		foreach ( $map as $group ) {
			$this->assertSame( count( $group ), count( array_unique( array_values( $group ) ) ), 'No two old names may share a new one.' );
		}
	}

	public function testOptionsAreCopiedToTheNewNamesAndTheOldOnesDeleted(): void {
		$map = garage_registry_prefix_map();
		foreach ( array_keys( $map['options'] ) as $i => $old ) {
			$this->options[ $old ] = array( 'value' => $i );
		}

		$done = garage_registry_migrate_prefix();

		foreach ( array_keys( $map['options'] ) as $i => $old ) {
			$new = $map['options'][ $old ];
			$this->assertSame( array( 'value' => $i ), $this->options[ $new ] );
			$this->assertArrayNotHasKey( $old, $this->options );
			$this->assertContains( $old, $this->deleted );
		}
		$this->assertSame( count( $map['options'] ), $done['options'] );
	}

	public function testAnExistingNewOptionIsNotOverwritten(): void {
		$this->options['dsg_look_colors']             = array( 'red' => '#111111' );
		$this->options['garage_registry_look_colors'] = array( 'red' => '#222222' );

		garage_registry_migrate_prefix();

		$this->assertSame( array( 'red' => '#222222' ), $this->options['garage_registry_look_colors'] );
		$this->assertArrayNotHasKey( 'dsg_look_colors', $this->options, 'The old option is still removed.' );
	}

	public function testAnOptionThatWasNeverSetIsNotCreated(): void {
		garage_registry_migrate_prefix();

		$this->assertSame( array(), $this->options );
		$this->assertSame( array(), $this->deleted );
	}

	public function testOneUpdateIsIssuedForEveryMetaKey(): void {
		$map = garage_registry_prefix_map();

		garage_registry_migrate_prefix();

		$updates = array_values( array_filter( $this->db->queries, static fn ( $q ) => str_starts_with( $q, 'UPDATE' ) ) );
		$this->assertCount( count( $map['meta'] ), $updates );
		$i = 0;
		foreach ( $map['meta'] as $old => $new ) {
			$this->assertSame( "UPDATE wp_postmeta SET meta_key = '{$new}' WHERE meta_key = '{$old}'", $updates[ $i++ ] );
		}
	}

	public function testRenamedMetaRowsAreCountedAndTheObjectCacheFlushed(): void {
		$this->db->rows = array( "WHERE meta_key = '_dsg_wx_auto'" => 3, "WHERE meta_key = '_dsg_img_error'" => 2 );

		$done = garage_registry_migrate_prefix();

		$this->assertSame( 5, $done['meta'] );
		$this->assertSame( 1, $this->cacheFlushes );
	}

	public function testTheCacheIsLeftAloneWhenNoMetaMoved(): void {
		garage_registry_migrate_prefix();

		$this->assertSame( 0, $this->cacheFlushes );
	}

	public function testOldTransientsAndTheirTimeoutsAreDeleted(): void {
		$map = garage_registry_prefix_map();

		garage_registry_migrate_prefix();

		$deletes = array_values( array_filter( $this->db->queries, static fn ( $q ) => str_starts_with( $q, 'DELETE' ) ) );
		$this->assertCount( count( $map['transients'] ), $deletes );
		$this->assertStringContainsString( "option_name LIKE '\\_transient\\_dsg\\_wx\\_%'", $deletes[0] );
		$this->assertStringContainsString( "option_name LIKE '\\_transient\\_timeout\\_dsg\\_wx\\_%'", $deletes[0] );
		$this->assertStringContainsString( "'\\_transient\\_dsg\\_img\\_preview\\_%'", $deletes[1] );
	}

	public function testQueuedCronEventsMoveToTheNewHookWithTheirTimeAndArguments(): void {
		$this->cron = array(
			1700000000 => array(
				'dsg_img_make' => array( 'abc' => array( 'schedule' => false, 'args' => array( 12 ) ) ),
				'other_hook'   => array( 'def' => array( 'schedule' => false, 'args' => array() ) ),
			),
			1700000100 => array(
				'dsg_img_make' => array( 'ghi' => array( 'schedule' => false, 'args' => array( 15 ) ) ),
			),
		);

		$done = garage_registry_migrate_prefix();

		$this->assertSame( array( array( 1700000000, 'dsg_img_make', array( 12 ) ), array( 1700000100, 'dsg_img_make', array( 15 ) ) ), $this->unscheduled );
		$this->assertSame( array( array( 1700000000, 'garage_registry_img_make', array( 12 ) ), array( 1700000100, 'garage_registry_img_make', array( 15 ) ) ), $this->scheduled );
		$this->assertSame( 2, $done['cron'] );
	}

	public function testTheGuardOptionIsSetAfterTheFirstRun(): void {
		$this->options['dsg_img_settings'] = array( 'enabled' => 1 );

		garage_registry_maybe_migrate_prefix();

		$this->assertSame( 1, $this->options['garage_registry_prefix_migrated'] );
		$this->assertSame( array( 'enabled' => 1 ), $this->options['garage_registry_img_settings'] );
	}

	public function testASecondRunDoesNothing(): void {
		garage_registry_maybe_migrate_prefix();
		$queries = $this->db->queries;
		$writes  = $this->optionWrites;
		$this->options['dsg_look_theme'] = 1;

		garage_registry_maybe_migrate_prefix();

		$this->assertSame( $queries, $this->db->queries, 'No further SQL runs once the guard is set.' );
		$this->assertSame( $writes, $this->optionWrites );
		$this->assertSame( 1, $this->options['dsg_look_theme'], 'Nothing is touched after the guard is set.' );
		$this->assertSame( 0, $this->cacheFlushes );
	}

	public function testRunningTheMigrationTwiceDirectlyIsHarmless(): void {
		$this->options['dsg_look_colors'] = array( 'red' => '#111111' );

		garage_registry_migrate_prefix();
		$done = garage_registry_migrate_prefix();

		$this->assertSame( array( 'red' => '#111111' ), $this->options['garage_registry_look_colors'] );
		$this->assertSame( 0, $done['options'] );
		$this->assertSame( 0, $done['cron'] );
	}
}
