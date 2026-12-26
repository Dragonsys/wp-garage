<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * Sites that already have the two plugin pages get the new shortcode in place of the old [pods] ones, and nothing
 * else on those pages changes.
 */
final class PageUpgradeTest extends TestCase {
	private const OLD_OWNED = '[pods name="vehicle" where="ownership_status.meta_value = \'owned\'" limit="-1" orderby="CAST(IFNULL(NULLIF(display_order.meta_value,\'\'),0) AS SIGNED) DESC, post_title ASC" template="Vehicle Card"]';

	private const OLD_ALL = '[pods name="race_result" orderby="result_date.meta_value DESC" limit="-1" template="Timeslip Row (All)"]';

	/** @var array<string, object> Pages by slug. */
	private array $pages = array();

	/** @var list<array<string, mixed>> Every wp_update_post() call. */
	private array $updates = array();

	protected function setUp(): void {
		parent::setUp();

		$this->pages   = array();
		$this->updates = array();

		Functions\when( 'add_shortcode' )->justReturn( null );
		require_once GARAGE_REGISTRY_DIR . 'includes/shortcodes.php';

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_slash' )->alias( static fn ( $value ) => $value );
		Functions\when( 'get_page_by_path' )->alias( fn ( $slug ) => $this->pages[ $slug ] ?? null );
		Functions\when( 'wp_update_post' )->alias( function ( $post ) {
			$this->updates[] = $post;
			foreach ( $this->pages as $page ) {
				if ( $page->ID === $post['ID'] ) {
					$page->post_content = $post['post_content'];
				}
			}
			return $post['ID'];
		} );
	}

	private function page( int $id, string $content ): object {
		return (object) array( 'ID' => $id, 'post_content' => $content );
	}

	public function testOldShortcodesAreReplacedAndTheRestOfThePageIsKept(): void {
		$old = "<p>My own intro</p>\r\n<div class=\"dr-garage\">" . self::OLD_OWNED . "</div>\r\n<p>My own outro</p>";

		$this->assertSame(
			"<p>My own intro</p>\r\n<div class=\"dr-garage\">[garage_registry_list list=\"vehicles_owned\"]</div>\r\n<p>My own outro</p>",
			garage_registry_upgrade_page_content( $old )
		);
	}

	public function testPagesWithoutTheOldShortcodesComeBackUnchanged(): void {
		$text = '<p>Just text, and a [pods name="vehicle" limit="3" template="Vehicle Card"] that is not one of ours.</p>';

		$this->assertSame( $text, garage_registry_upgrade_page_content( $text ) );
	}

	public function testAShortcodeThatWasEditedByHandIsLeftAlone(): void {
		$edited = str_replace( 'limit="-1"', 'limit="4"', self::OLD_OWNED );

		$this->assertSame( $edited, garage_registry_upgrade_page_content( $edited ) );
	}

	public function testEveryOldShortcodeMapsToAListThatExists(): void {
		$definitions = garage_registry_list_definitions();
		$this->assertCount( 4, garage_registry_legacy_page_shortcodes() );

		foreach ( garage_registry_legacy_page_shortcodes() as $old => $new ) {
			$this->assertStringStartsWith( '[pods ', $old );
			$this->assertSame( 1, preg_match( '/^\[garage_registry_list list="(\w+)"\]$/', $new, $m ), $new );
			$this->assertArrayHasKey( $m[1], $definitions );
		}
	}

	public function testTheNewPagesCarryTheShortcodesTheOldOnesMapTo(): void {
		$pages = json_decode( (string) file_get_contents( GARAGE_REGISTRY_DIR . 'data/pages.json' ), true );
		$text  = implode( "\n", array_column( $pages, 'content' ) );

		foreach ( garage_registry_legacy_page_shortcodes() as $new ) {
			$this->assertStringContainsString( $new, $text );
		}
	}

	public function testBothPagesAreUpgradedOnceAndTheVersionIsRecorded(): void {
		$this->pages['garage']    = $this->page( 10, '<div>' . self::OLD_OWNED . '</div>' );
		$this->pages['timeslips'] = $this->page( 11, '<tbody>' . self::OLD_ALL . '</tbody>' );

		$this->assertSame( 2, garage_registry_upgrade_pages() );
		$this->assertSame( '<div>[garage_registry_list list="vehicles_owned"]</div>', $this->pages['garage']->post_content );
		$this->assertSame( '<tbody>[garage_registry_list list="timeslips_all"]</tbody>', $this->pages['timeslips']->post_content );
		$this->assertSame( GARAGE_REGISTRY_VERSION, $this->options['garage_registry_pages_upgraded'] );

		$this->assertSame( 0, garage_registry_upgrade_pages(), 'The second run finds the version already done.' );
		$this->assertCount( 2, $this->updates );
	}

	public function testAPageThatNeedsNothingIsNotSaved(): void {
		$this->pages['garage'] = $this->page( 10, '<p>Already new: [garage_registry_list list="vehicles_owned"]</p>' );

		$this->assertSame( 0, garage_registry_upgrade_pages() );
		$this->assertSame( array(), $this->updates );
		$this->assertSame( GARAGE_REGISTRY_VERSION, $this->options['garage_registry_pages_upgraded'] );
	}

	public function testNothingHappensForSomeoneWhoCannotManageOptions(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		$this->pages['garage'] = $this->page( 10, self::OLD_OWNED );

		$this->assertSame( 0, garage_registry_upgrade_pages() );
		$this->assertSame( array(), $this->updates );
		$this->assertArrayNotHasKey( 'garage_registry_pages_upgraded', $this->options, 'An admin can still do it later.' );
	}
}
