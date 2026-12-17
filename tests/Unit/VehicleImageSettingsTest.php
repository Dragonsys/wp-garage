<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * The Vehicle Images settings form: the nonce is required, every field is read with isset(), unslashed and sanitized,
 * and the field names carry the garage_registry_ prefix.
 *
 * The handler runs first and then prints the screen; get_posts() is the first call after it, so the stand-in throws
 * there to stop the test before any markup is built.
 */
final class VehicleImageSettingsTest extends TestCase {
	/** @var array<string, mixed> */
	private array $postBackup = array();

	protected function setUp(): void {
		parent::setUp();

		$this->postBackup = $_POST;
		$_POST            = array();

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_unslash' )->alias( static fn ( $value ) => is_string( $value ) ? stripslashes( $value ) : $value );
		Functions\when( 'sanitize_text_field' )->alias( static fn ( $value ) => trim( strip_tags( (string) $value ) ) );
		Functions\when( 'sanitize_textarea_field' )->alias( static fn ( $value ) => trim( strip_tags( (string) $value ) ) );
		Functions\when( 'absint' )->alias( static fn ( $n ) => abs( (int) $n ) );
		Functions\when( 'wp_verify_nonce' )->alias( static fn ( $nonce, $action ) => 'good' === $nonce && 'garage_registry_img_save' === $action );
		Functions\when( 'get_posts' )->alias( static function () {
			throw new \RuntimeException( 'handler finished' );
		} );
	}

	protected function tearDown(): void {
		$_POST = $this->postBackup;
		parent::tearDown();
	}

	private function submit( array $post ): void {
		$_POST = $post;
		try {
			garage_registry_img_page();
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 'handler finished', $e->getMessage() );
		}
	}

	public function testNothingIsSavedWithoutAValidNonce(): void {
		$this->submit( array( 'garage_registry_save' => 'Save', 'garage_registry_provider' => 'openai' ) );
		$this->submit( array( 'garage_registry_img_nonce' => 'bad', 'garage_registry_save' => 'Save', 'garage_registry_provider' => 'openai' ) );

		$this->assertSame( array(), $this->optionWrites );
	}

	public function testSaveReadsTheGarageRegistryFieldNames(): void {
		$this->submit( array(
			'garage_registry_img_nonce'          => 'good',
			'garage_registry_save'               => 'Save',
			'garage_registry_enabled'            => '1',
			'garage_registry_provider'           => 'openai',
			'garage_registry_model_gemini'       => 'gem-model',
			'garage_registry_model_openai'       => 'oa-model',
			'garage_registry_model_pollinations' => 'flux',
			'garage_registry_size'               => '1024x1024',
			'garage_registry_prompt'             => 'A {year} {make}',
			'garage_registry_key_gemini'         => '  gem-key  ',
			'garage_registry_key_openai'         => 'oa-key',
			'garage_registry_token_pollinations' => 'tok',
		) );

		$saved = $this->options['garage_registry_img_settings'];
		$this->assertSame( 1, $saved['enabled'] );
		$this->assertSame( 'openai', $saved['provider'] );
		$this->assertSame( 'gem-model', $saved['model_gemini'] );
		$this->assertSame( 'oa-model', $saved['model_openai'] );
		$this->assertSame( 'flux', $saved['model_pollinations'] );
		$this->assertSame( '1024x1024', $saved['size'] );
		$this->assertSame( 'A {year} {make}', $saved['prompt'] );
		$this->assertSame( 'gem-key', $saved['key_gemini'] );
		$this->assertSame( 'oa-key', $saved['key_openai'] );
		$this->assertSame( 'tok', $saved['token_pollinations'] );
	}

	public function testTheOldUnprefixedFieldNamesAreIgnored(): void {
		$this->submit( array( 'garage_registry_img_nonce' => 'good', 'garage_registry_save' => 'Save', 'provider' => 'openai', 'size' => '1x1' ) );

		$saved = $this->options['garage_registry_img_settings'];
		$this->assertSame( 'gemini', $saved['provider'] );
		$this->assertSame( '', $saved['size'] );
	}

	public function testAMissingFieldDoesNotRaiseAnError(): void {
		$this->submit( array( 'garage_registry_img_nonce' => 'good', 'garage_registry_save' => 'Save' ) );

		$this->assertSame( 0, $this->options['garage_registry_img_settings']['enabled'] );
	}

	public function testAnUnknownProviderFallsBackToGemini(): void {
		$this->submit( array( 'garage_registry_img_nonce' => 'good', 'garage_registry_save' => 'Save', 'garage_registry_provider' => 'evil' ) );

		$this->assertSame( 'gemini', $this->options['garage_registry_img_settings']['provider'] );
	}

	public function testAKeyIsKeptWhenTheFieldIsBlankAndClearedOnRequest(): void {
		$this->options['garage_registry_img_settings'] = array( 'key_gemini' => 'old', 'key_openai' => 'old2' );

		$this->submit( array( 'garage_registry_img_nonce' => 'good', 'garage_registry_save' => 'Save', 'garage_registry_clear_openai' => '1' ) );

		$saved = $this->options['garage_registry_img_settings'];
		$this->assertSame( 'old', $saved['key_gemini'] );
		$this->assertSame( '', $saved['key_openai'] );
	}

	public function testTheVehicleFieldIsReadAsAPositiveInteger(): void {
		$calls = array();
		Functions\when( 'garage_registry_img_generate' )->alias( static function ( $vid, $replace ) use ( &$calls ) {
			$calls[] = array( $vid, $replace );
			return 1;
		} );
		Functions\when( 'get_the_title' )->justReturn( 'Car' );
		Functions\when( 'esc_html' )->returnArg();
		Functions\when( 'is_wp_error' )->justReturn( false );

		$this->submit( array( 'garage_registry_img_nonce' => 'good', 'garage_registry_one' => 'Go', 'garage_registry_vehicle' => '42', 'garage_registry_replace' => '1' ) );

		$this->assertSame( array( array( 42, true ) ), $calls );
	}
}
