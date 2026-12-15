<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Base class: sets Brain Monkey up and tears it down around every test, and gives each test an in-memory stand-in for
 * the post meta and option tables.
 */
abstract class TestCase extends PHPUnitTestCase {
	use MockeryPHPUnitIntegration;

	/** @var array<int, array<string, mixed>> Post meta by post ID, then key. */
	protected array $meta = array();

	/** @var list<array{0:int,1:string,2:mixed}> Every update_post_meta() call, in order. */
	protected array $metaWrites = array();

	/** @var array<string, mixed> Options by name. */
	protected array $options = array();

	/** @var list<array{0:string,1:mixed,2:mixed}> Every update_option() call, in order. */
	protected array $optionWrites = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->meta         = array();
		$this->metaWrites   = array();
		$this->options      = array();
		$this->optionWrites = array();
		\Pods_Migrate_Packages::reset();

		Functions\when( 'is_wp_error' )->alias( static fn ( $thing ) => $thing instanceof \WP_Error );
		Functions\when( 'wp_parse_args' )->alias( static fn ( $args, $defaults = array() ) => array_merge( (array) $defaults, (array) $args ) );

		Functions\when( 'get_post_meta' )->alias( function ( $id, $key = '', $single = false ) {
			return $this->meta[ (int) $id ][ $key ] ?? '';
		} );
		Functions\when( 'update_post_meta' )->alias( function ( $id, $key, $value ) {
			$this->meta[ (int) $id ][ $key ] = $value;
			$this->metaWrites[]              = array( (int) $id, $key, $value );
			return true;
		} );

		Functions\when( 'get_option' )->alias( function ( $name, $default = false ) {
			return $this->options[ $name ] ?? $default;
		} );
		Functions\when( 'update_option' )->alias( function ( $name, $value, $autoload = null ) {
			$this->options[ $name ]  = $value;
			$this->optionWrites[]    = array( $name, $value, $autoload );
			return true;
		} );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/** The keys written to a post by update_post_meta(), in order. */
	protected function writtenKeys( int $postId ): array {
		$keys = array();
		foreach ( $this->metaWrites as $w ) {
			if ( $postId === $w[0] ) { $keys[] = $w[1]; }
		}
		return $keys;
	}
}
