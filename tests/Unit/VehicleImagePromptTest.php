<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

/** garage_registry_img_prompt_for() fills the image prompt template from a vehicle's post meta. */
final class VehicleImagePromptTest extends TestCase {
	private const VEHICLE = 42;

	protected function setUp(): void {
		parent::setUp();

		$this->meta[ self::VEHICLE ] = array(
			'year'  => '1969',
			'make'  => 'Chevrolet',
			'model' => 'Camaro',
			'color' => 'Hugger Orange',
		);
	}

	private function usePrompt( string $template ): void {
		$this->options['garage_registry_img_settings'] = array( 'prompt' => $template );
	}

	public function testFillsYearMakeModelAndColorFromMeta(): void {
		$this->usePrompt( 'A {year} {make} {model} in {color}.' );

		$this->assertSame( 'A 1969 Chevrolet Camaro in Hugger Orange.', garage_registry_img_prompt_for( self::VEHICLE ) );
	}

	public function testEmptyColorBecomesFactoryColour(): void {
		$this->usePrompt( 'A {year} {make} {model} in {color}.' );
		$this->meta[ self::VEHICLE ]['color'] = '';

		$this->assertSame( 'A 1969 Chevrolet Camaro in its factory colour.', garage_registry_img_prompt_for( self::VEHICLE ) );
	}

	public function testMissingColorMetaBecomesFactoryColour(): void {
		$this->usePrompt( '{color}' );
		unset( $this->meta[ self::VEHICLE ]['color'] );

		$this->assertSame( 'its factory colour', garage_registry_img_prompt_for( self::VEHICLE ) );
	}

	public function testTrimPlaceholderRendersAsEmptyAndWhitespaceCollapses(): void {
		$this->usePrompt( 'A {year} {make} {model} {trim} in {color}.' );

		$this->assertSame( 'A 1969 Chevrolet Camaro in Hugger Orange.', garage_registry_img_prompt_for( self::VEHICLE ) );
	}

	public function testDefaultPromptIsUsedWhenNothingIsSaved(): void {
		$prompt = garage_registry_img_prompt_for( self::VEHICLE );

		$this->assertStringContainsString( '1969 Chevrolet Camaro in Hugger Orange', $prompt );
		$this->assertStringNotContainsString( '{', $prompt, 'No placeholder may be left unfilled.' );
	}
}
