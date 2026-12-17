<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Only real PNG, JPEG and WebP data from an image provider is kept. Anything else (an error page, JSON, a GIF, an
 * empty reply) is refused with a not_image error before a file is written to the uploads folder.
 */
final class VehicleImageBytesTest extends TestCase {
	private const PNG  = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
	private const JPEG = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
	private const WEBP = 'UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA';

	/** @var list<string> File names passed to wp_upload_bits(). */
	private array $uploads = array();

	protected function setUp(): void {
		parent::setUp();
		$this->uploads = array();

		Functions\when( 'get_post_type' )->justReturn( 'vehicle' );
		Functions\when( 'get_the_title' )->justReturn( 'Dark Phoenix' );
		Functions\when( 'sanitize_title' )->justReturn( 'dark-phoenix' );
		Functions\when( 'wp_upload_bits' )->alias( function ( $name ) {
			$this->uploads[] = $name;
			return array( 'error' => 'stop here' );
		} );
	}

	/** @return array<string, array{0:string,1:string}> */
	public static function images(): array {
		return array(
			'png'  => array( self::PNG, 'image/png' ),
			'jpeg' => array( self::JPEG, 'image/jpeg' ),
			'webp' => array( self::WEBP, 'image/webp' ),
		);
	}

	/** @return array<string, array{0:mixed}> */
	public static function notImages(): array {
		return array(
			'html error page' => array( '<!DOCTYPE html><html><body>502 Bad Gateway</body></html>' ),
			'json'            => array( '{"error":{"message":"quota exceeded"}}' ),
			'gif'             => array( 'GIF89a' . pack( 'vv', 1, 1 ) . str_repeat( "\0", 10 ) ),
			'php'             => array( '<?php echo 1;' ),
			'png header only' => array( "\x89PNG\r\n\x1a\n" ),
			'empty string'    => array( '' ),
			'not a string'    => array( false ),
		);
	}

	#[DataProvider( 'images' )]
	public function testRealImagesAreRecognisedFromTheirBytes( string $b64, string $mime ): void {
		$this->assertSame( $mime, garage_registry_img_mime( base64_decode( $b64 ) ) );
	}

	#[DataProvider( 'notImages' )]
	public function testAnythingElseIsNotAnImage( $bytes ): void {
		$this->assertSame( '', garage_registry_img_mime( $bytes ) );
	}

	#[DataProvider( 'notImages' )]
	public function testAttachRefusesItWithoutWritingAFile( $bytes ): void {
		$r = garage_registry_img_attach( 12, $bytes );

		$this->assertInstanceOf( \WP_Error::class, $r );
		$this->assertSame( 'not_image', $r->get_error_code() );
		$this->assertSame( array(), $this->uploads );
	}

	#[DataProvider( 'images' )]
	public function testAttachNamesTheFileAfterTheRealType( string $b64, string $mime ): void {
		$ext = array( 'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp' )[ $mime ];

		garage_registry_img_attach( 12, base64_decode( $b64 ) );

		$this->assertSame( array( 'dark-phoenix-illustration.' . $ext ), $this->uploads );
	}

	private function openAiReplies( string $bytes ): void {
		$this->options['garage_registry_img_settings'] = array( 'provider' => 'openai', 'key_openai' => 'sk-test' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'wp_remote_post' )->justReturn( array( 'response' => array( 'code' => 200 ) ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( json_encode( array( 'data' => array( array( 'b64_json' => base64_encode( $bytes ) ) ) ) ) );
	}

	public function testAProviderReplyThatIsNotAnImageIsAnError(): void {
		$this->openAiReplies( '<html>Service unavailable</html>' );

		$r = garage_registry_img_call( 'a red car' );

		$this->assertInstanceOf( \WP_Error::class, $r );
		$this->assertSame( 'not_image', $r->get_error_code() );
	}

	public function testAProviderReplyThatIsAnImageIsPassedOn(): void {
		$png = base64_decode( self::PNG );
		$this->openAiReplies( $png );

		$this->assertSame( $png, garage_registry_img_call( 'a red car' ) );
	}
}
