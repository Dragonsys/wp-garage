<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;
use Dragonsys\GarageRegistry\Tests\Support\CapturedHooks;

/**
 * media-titles.php: attachment titles come from the filename, not the camera's EXIF title, and the admin-only
 * re-title tool (?garage_registry_retitle_media=go, a dry run for any other value) renames the old ones.
 *
 * The tool is an anonymous function hooked on admin_init; the bootstrap keeps it so it can be run here.
 */
final class MediaTitlesTest extends TestCase {
	/** @var array<string, mixed> */
	private array $getBackup = array();

	/** @var list<array<string, mixed>> wp_update_post() calls. */
	private array $updates = array();

	/** @var mixed What wp_send_json_success() received. */
	private mixed $sent = null;

	protected function setUp(): void {
		parent::setUp();

		$this->getBackup = $_GET;
		$this->updates   = array();
		$this->sent      = null;

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_update_post' )->alias( function ( $data ) {
			$this->updates[] = $data;
			return $data['ID'];
		} );
		Functions\when( 'wp_send_json_success' )->alias( function ( $data ) {
			$this->sent = $data;
		} );
	}

	protected function tearDown(): void {
		$_GET = $this->getBackup;
		parent::tearDown();
	}

	/** @param array<int, array{0:string,1:string}> $attachments ID => array( current title, attached file ) */
	private function attachments( array $attachments ): void {
		$posts = array();
		foreach ( $attachments as $id => $a ) {
			$posts[]                                   = (object) array( 'ID' => $id, 'post_title' => $a[0] );
			$this->meta[ $id ]['_wp_attached_file'] = $a[1];
		}
		Functions\when( 'get_posts' )->justReturn( $posts );
	}

	private function runTool( ?string $mode ): void {
		if ( null !== $mode ) {
			$_GET['garage_registry_retitle_media'] = $mode;
		}
		( CapturedHooks::$adminInit['media-titles'] )();
	}

	// The EXIF filter

	public function testExifTitleIsDropped(): void {
		$meta = array( 'title' => 'OLYMPUS DIGITAL CAMERA', 'camera' => 'E-M10', 'credit' => 'me' );

		$this->assertSame( array( 'title' => '', 'camera' => 'E-M10', 'credit' => 'me' ), garage_registry_drop_exif_title( $meta ) );
	}

	public function testNonArrayMetadataIsReturnedUnchanged(): void {
		$this->assertFalse( garage_registry_drop_exif_title( false ) );
	}

	// The re-title tool

	public function testToolDoesNothingForNonAdmins(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'get_posts' )->never();

		$this->runTool( 'go' );

		$this->assertNull( $this->sent );
	}

	public function testToolDoesNothingWithoutTheQueryArgument(): void {
		unset( $_GET['garage_registry_retitle_media'] );
		Functions\expect( 'get_posts' )->never();

		$this->runTool( null );

		$this->assertNull( $this->sent );
	}

	public function testDryRunReportsTheChangesButWritesNothing(): void {
		$this->attachments( array( 1 => array( 'OLYMPUS DIGITAL CAMERA', '2024/06/IMG_1234.jpg' ) ) );

		$this->runTool( '1' );

		$this->assertSame( array(), $this->updates );
		$this->assertTrue( $this->sent['dry'] );
		$this->assertSame( 1, $this->sent['retitled'] );
		$this->assertSame( array( 'OLYMPUS DIGITAL CAMERA  =>  IMG_1234' ), $this->sent['sample'] );
	}

	public function testGoRetitlesFromTheFilenameWithoutPathOrExtension(): void {
		$this->attachments( array( 1 => array( 'OLYMPUS DIGITAL CAMERA', '2024/06/IMG_1234.jpg' ) ) );

		$this->runTool( 'go' );

		$this->assertSame( array( array( 'ID' => 1, 'post_title' => 'IMG_1234' ) ), $this->updates );
		$this->assertFalse( $this->sent['dry'] );
	}

	public function testTheTotalsCountEveryAttachment(): void {
		$this->attachments(
			array(
				1 => array( 'Old', '2024/06/a.jpg' ),
				2 => array( 'b', '2024/06/b.jpg' ),       // already right
				3 => array( 'No file', '' ),              // nothing attached
				4 => array( 'Icon', 'dragonsys-site-icon.png' ),
			)
		);

		$this->runTool( 'go' );

		$this->assertSame( 4, $this->sent['total'] );
		$this->assertSame( 1, $this->sent['retitled'] );
		$this->assertSame( 3, $this->sent['unchanged'] );
		$this->assertSame( array( 1 ), array_column( $this->updates, 'ID' ) );
	}

	public function testTheSiteIconIsLeftAloneWhateverItsCase(): void {
		$this->attachments( array( 1 => array( 'Site icon', '2024/06/Dragonsys-Site-Icon-512.png' ) ) );

		$this->runTool( 'go' );

		$this->assertSame( array(), $this->updates );
		$this->assertSame( 1, $this->sent['unchanged'] );
	}

	public function testAFilenameWithDotsKeepsEverythingButTheLastExtension(): void {
		$this->attachments( array( 1 => array( 'Old', '2024/06/my.car.v2.jpg' ) ) );

		$this->runTool( 'go' );

		$this->assertSame( 'my.car.v2', $this->updates[0]['post_title'] );
	}

	public function testTheSampleIsLimitedToEight(): void {
		$all = array();
		for ( $i = 1; $i <= 12; $i++ ) {
			$all[ $i ] = array( 'Old ' . $i, "2024/06/file{$i}.jpg" );
		}
		$this->attachments( $all );

		$this->runTool( 'go' );

		$this->assertSame( 12, $this->sent['retitled'] );
		$this->assertCount( 8, $this->sent['sample'] );
	}
}
