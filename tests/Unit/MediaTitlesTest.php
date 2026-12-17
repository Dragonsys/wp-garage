<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * media-titles.php: attachment titles come from the filename, not the camera's EXIF title, and the admin-only
 * re-title tool (admin-post.php?action=garage_registry_retitle_media, a dry run unless garage_registry_go is set) renames
 * the old ones. The tool needs the manage_options capability and the garage_registry_tools nonce.
 */
final class MediaTitlesTest extends TestCase {
	/** @var array<string, mixed> */
	private array $getBackup = array();

	/** @var list<array<string, mixed>> wp_update_post() calls. */
	private array $updates = array();

	/** @var mixed What wp_send_json_success() received. */
	private mixed $sent = null;

	/** @var list<string> Nonce actions passed to check_admin_referer(). */
	private array $nonceChecks = array();

	/** @var array<int, mixed> What wp_get_attachment_metadata() returns, by attachment ID. */
	private array $attachmentMeta = array();

	protected function setUp(): void {
		parent::setUp();

		$this->getBackup = $_GET;
		$this->updates   = array();
		$this->sent      = null;
		$this->nonceChecks = array();
		$this->attachmentMeta = array();

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'check_admin_referer' )->alias( function ( $action ) {
			$this->nonceChecks[] = $action;
			return 1;
		} );
		Functions\when( 'wp_die' )->alias( static function ( $message ) {
			throw new \RuntimeException( $message );
		} );
		Functions\when( 'wp_update_post' )->alias( function ( $data ) {
			$this->updates[] = $data;
			return $data['ID'];
		} );
		Functions\when( 'wp_send_json_success' )->alias( function ( $data ) {
			$this->sent = $data;
		} );
		Functions\when( 'wp_get_attachment_metadata' )->alias( function ( $id ) {
			return $this->attachmentMeta[ (int) $id ] ?? false;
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
		unset( $_GET['garage_registry_go'] );
		if ( 'go' === $mode ) {
			$_GET['garage_registry_go'] = '1';
		}
		garage_registry_retitle_media_tool();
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

	public function testToolIsRefusedForNonAdmins(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'get_posts' )->never();

		$this->expectException( \RuntimeException::class );
		try {
			$this->runTool( 'go' );
		} finally {
			$this->assertNull( $this->sent );
			$this->assertSame( array(), $this->nonceChecks );
		}
	}

	public function testToolChecksTheToolsNonceBeforeDoingAnything(): void {
		Functions\when( 'check_admin_referer' )->alias( static function () {
			throw new \RuntimeException( 'bad nonce' );
		} );
		Functions\expect( 'get_posts' )->never();

		$this->expectException( \RuntimeException::class );
		try {
			$this->runTool( 'go' );
		} finally {
			$this->assertNull( $this->sent );
			$this->assertSame( array(), $this->updates );
		}
	}

	public function testTheNonceActionIsTheSharedToolsAction(): void {
		$this->attachments( array() );

		$this->runTool( null );

		$this->assertSame( array( 'garage_registry_tools' ), $this->nonceChecks );
	}

	public function testDryRunReportsTheChangesButWritesNothing(): void {
		$this->attachments( array( 1 => array( 'OLYMPUS DIGITAL CAMERA', '2024/06/IMG_1234.jpg' ) ) );

		$this->runTool( null );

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

	public function testAScaledPhotoKeepsTheTitleOfTheOriginalUpload(): void {
		$this->attachments( array( 1 => array( 'The_Tank', '2024/01/The_Tank-scaled.jpg' ) ) );
		$this->attachmentMeta[1] = array( 'file' => '2024/01/The_Tank-scaled.jpg', 'original_image' => 'The_Tank.jpg' );

		$this->runTool( 'go' );

		$this->assertSame( array(), $this->updates );
		$this->assertSame( 0, $this->sent['retitled'] );
		$this->assertSame( 1, $this->sent['unchanged'] );
	}

	public function testAScaledPhotoIsRetitledFromTheOriginalNotTheScaledCopy(): void {
		$this->attachments( array( 1 => array( 'OLYMPUS DIGITAL CAMERA', '2024/01/The_Tank-scaled.jpg' ) ) );
		$this->attachmentMeta[1] = array( 'original_image' => 'The_Tank.jpg' );

		$this->runTool( 'go' );

		$this->assertSame( array( array( 'ID' => 1, 'post_title' => 'The_Tank' ) ), $this->updates );
	}

	public function testAnUnscaledPhotoIsStillRetitledFromItsFileName(): void {
		$this->attachments( array( 1 => array( 'OLYMPUS DIGITAL CAMERA', '2024/01/The_Tank.jpg' ) ) );
		$this->attachmentMeta[1] = array( 'file' => '2024/01/The_Tank.jpg', 'width' => 800 );

		$this->runTool( 'go' );

		$this->assertSame( array( array( 'ID' => 1, 'post_title' => 'The_Tank' ) ), $this->updates );
	}

	/** @return array<string, array{0:mixed}> */
	public static function unusableMetadata(): array {
		return array(
			'not an array'          => array( false ),
			'empty string'          => array( '' ),
			'no original_image'     => array( array( 'file' => 'x.jpg' ) ),
			'empty original_image'  => array( array( 'original_image' => '' ) ),
		);
	}

	#[DataProvider( 'unusableMetadata' )]
	public function testMetadataWithoutAnOriginalFallsBackToTheAttachedFile( mixed $meta ): void {
		$this->attachments( array( 1 => array( 'Old', '2024/01/The_Tank-scaled.jpg' ) ) );
		$this->attachmentMeta[1] = $meta;

		$this->runTool( 'go' );

		$this->assertSame( 'The_Tank-scaled', $this->updates[0]['post_title'] );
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
