<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * appearance.php: "Match the reference site" and "Update display templates" back up what they overwrite and record what
 * they add, so Undo can put the site back, including deleting the header, footer, menu and templates the run created.
 *
 * Posts are an in-memory list: $this->posts holds post type and content by ID, and the importer reads the real
 * data/look.json and data/garage-package.json.
 */
final class AppearanceBackupTest extends TestCase {
	/** @var array<int, array{type: string, content: string}> Posts that exist, by ID. */
	private array $posts = array();

	/** @var list<int> IDs passed to wp_delete_post(). */
	private array $deleted = array();

	/** @var list<array<string, mixed>> Arguments of every wp_update_post() call. */
	private array $updated = array();

	/** @var array<string, int> Existing post by "type:slug", so an import finds it. */
	private array $existing = array();

	private int $nextId = 500;

	protected function setUp(): void {
		parent::setUp();

		$this->posts    = array();
		$this->deleted  = array();
		$this->updated  = array();
		$this->existing = array();
		$this->nextId   = 500;

		Functions\when( 'wp_slash' )->returnArg();
		Functions\when( 'current_time' )->justReturn( '2024-06-01 12:00:00' );
		Functions\when( 'get_stylesheet' )->justReturn( 'twentytwentyfive' );
		Functions\when( 'home_url' )->justReturn( 'https://example.test' );
		Functions\when( 'untrailingslashit' )->alias( static fn ( $s ) => rtrim( (string) $s, '/' ) );
		Functions\when( 'get_bloginfo' )->justReturn( 'Test Garage' );
		Functions\when( 'wp_set_object_terms' )->justReturn( array() );
		Functions\when( 'wp_clean_themes_cache' )->justReturn( null );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\when( 'has_action' )->justReturn( false );
		Functions\when( 'pods_transient_clear' )->justReturn( null );
		Functions\when( 'delete_option' )->alias( function ( $name ) {
			unset( $this->options[ $name ] );
			return true;
		} );

		Functions\when( 'get_posts' )->alias( function ( $args ) {
			$key = ( $args['post_type'] ?? '' ) . ':' . ( $args['name'] ?? $args['title'] ?? '' );
			if ( isset( $this->existing[ $key ] ) ) {
				$id = $this->existing[ $key ];
				return array( (object) array( 'ID' => $id, 'post_content' => $this->posts[ $id ]['content'] ) );
			}
			return array();
		} );
		Functions\when( 'wp_insert_post' )->alias( function ( $args ) {
			$id                = $this->nextId++;
			$this->posts[ $id ] = array( 'type' => $args['post_type'], 'content' => (string) ( $args['post_content'] ?? '' ) );

			// Later lookups find it, by slug, by title, or (for global styles, which are looked up by type) by type alone.
			foreach ( array( $args['post_name'] ?? '', $args['post_title'] ?? '', '' ) as $name ) {
				$this->existing[ $args['post_type'] . ':' . $name ] = $id;
			}
			return $id;
		} );
		Functions\when( 'wp_update_post' )->alias( function ( $args ) {
			$this->updated[] = $args;
			if ( isset( $this->posts[ $args['ID'] ] ) ) {
				$this->posts[ $args['ID'] ]['content'] = (string) $args['post_content'];
			}
			return $args['ID'];
		} );
		Functions\when( 'get_post_type' )->alias( fn ( $id ) => $this->posts[ (int) $id ]['type'] ?? false );
		Functions\when( 'wp_delete_post' )->alias( function ( $id ) {
			$this->deleted[] = (int) $id;
			unset( $this->posts[ (int) $id ] );
			return true;
		} );
	}

	/** Make a post exist, so the importer finds it by its type and slug (or title). */
	private function given( string $type, string $slugOrTitle, string $content ): int {
		$id                                        = $this->nextId++;
		$this->posts[ $id ]                        = array( 'type' => $type, 'content' => $content );
		$this->existing[ $type . ':' . $slugOrTitle ] = $id;
		return $id;
	}

	// The importer

	public function testEverythingTheImportCreatesIsRecordedSoUndoCanDeleteIt(): void {
		$log = garage_registry_look_import( false );

		$this->assertIsArray( $log );
		$items = $this->options['garage_registry_look_backup']['items'];
		$types = array();
		foreach ( $items as $item ) {
			$this->assertTrue( $item['created'], 'On a clean site every item is new.' );
			$types[ $item['type'] ] = true;
		}
		$this->assertSame( count( $this->posts ), count( $items ), 'One backup entry per post made.' );
		$this->assertArrayHasKey( 'wp_template_part', $types );
		$this->assertArrayHasKey( 'wp_template', $types );
		$this->assertArrayHasKey( 'wp_navigation', $types );
	}

	public function testUndoDeletesTheHeaderFooterMenuAndTemplatesTheImportAdded(): void {
		garage_registry_look_import( false );
		$made = array_keys( $this->posts );

		$count = garage_registry_look_undo();

		$this->assertSame( count( $made ), $count );
		$this->assertEqualsCanonicalizing( $made, $this->deleted );
		$this->assertSame( array(), $this->posts, 'Nothing the import added is left behind.' );
		$this->assertSame( array(), $this->updated );
		$this->assertArrayNotHasKey( 'garage_registry_look_backup', $this->options );
	}

	public function testAnOverwrittenPostIsRestoredNotDeleted(): void {
		$data = json_decode( (string) file_get_contents( GARAGE_REGISTRY_DIR . 'data/look.json' ), true );
		$part = $data['parts'][0];
		$id   = $this->given( 'wp_template_part', $part['slug'], 'my own header' );

		garage_registry_look_import( false );
		$this->assertNotSame( 'my own header', $this->posts[ $id ]['content'], 'The import replaced it.' );

		garage_registry_look_undo();

		$this->assertSame( 'my own header', $this->posts[ $id ]['content'] );
		$this->assertNotContains( $id, $this->deleted, 'A post that was there before is never deleted.' );
	}

	public function testApplyingTwiceStillUndoesToTheOriginal(): void {
		garage_registry_look_import( false );
		$first = array_keys( $this->posts );

		// The second run finds the first run's posts and overwrites them. It must not forget they were new.
		garage_registry_look_import( false );
		foreach ( $this->options['garage_registry_look_backup']['items'] as $item ) {
			if ( in_array( $item['id'], $first, true ) ) {
				$this->assertNotEmpty( $item['created'], 'Posts the first run made stay marked as created.' );
			}
		}

		garage_registry_look_undo();

		$this->assertSame( array(), array_intersect( $first, array_keys( $this->posts ) ), 'Undo takes the site back to before the first run.' );
	}

	public function testUndoWontDeleteAPostThatIsNowSomethingElse(): void {
		$this->options['garage_registry_look_backup'] = array(
			'when'  => 'then',
			'items' => array( array( 'id' => 42, 'created' => true, 'type' => 'wp_template' ) ),
		);
		$this->posts[42] = array( 'type' => 'page', 'content' => 'a real page' );

		garage_registry_look_undo();

		$this->assertSame( array(), $this->deleted );
		$this->assertArrayHasKey( 42, $this->posts );
	}

	public function testUndoRestoresAFrontPageSetting(): void {
		$this->options['garage_registry_look_backup'] = array(
			'when'  => 'then',
			'items' => array( array( 'id' => 7, 'content' => 'old' ) ),
			'front' => array( 'show_on_front' => 'posts', 'page_on_front' => 0 ),
		);
		$this->posts[7] = array( 'type' => 'wp_template', 'content' => 'new' );

		garage_registry_look_undo();

		$this->assertSame( 'posts', $this->options['show_on_front'] );
		$this->assertSame( 'old', $this->posts[7]['content'] );
	}

	public function testUndoWithNoBackupSaysSo(): void {
		$this->assertInstanceOf( \WP_Error::class, garage_registry_look_undo() );
	}

	// The display template refresh

	public function testRefreshRecordsTheTemplatesItAddsAndUndoDeletesThem(): void {
		$package = json_decode( (string) file_get_contents( GARAGE_REGISTRY_DIR . 'data/garage-package.json' ), true );
		$first   = $package['templates'][0];
		$old     = $this->given( '_pods_template', $first['name'], 'edited by hand' );
		Functions\when( 'get_page_by_path' )->justReturn( null );

		$out = garage_registry_look_refresh_templates();

		$this->assertIsArray( $out );
		$this->assertSame( 1, $out['updated'] );
		$this->assertGreaterThan( 0, $out['added'], 'The other templates did not exist, so they were added.' );

		$items   = $this->options['garage_registry_look_tpl_backup']['items'];
		$created = array_filter( $items, static fn ( $i ) => ! empty( $i['created'] ) );
		$this->assertCount( $out['added'], $created );

		$count = garage_registry_look_refresh_undo();

		$this->assertSame( count( $items ), $count );
		$this->assertCount( $out['added'], $this->deleted );
		$this->assertSame( 'edited by hand', $this->posts[ $old ]['content'], 'The template that was there is put back.' );
		$this->assertArrayNotHasKey( 'garage_registry_look_tpl_backup', $this->options );
	}

	public function testRefreshUndoWithNothingRecordedSaysSo(): void {
		$this->assertInstanceOf( \WP_Error::class, garage_registry_look_refresh_undo() );
	}
}
