<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The plugin's scripts and styles load through wp_enqueue_*, and only on the screens that use them. Nothing is printed
 * as an inline tag. The files themselves are under assets/.
 */
final class AdminAssetsTest extends TestCase {
	/** @var list<string> Handles passed to wp_enqueue_style(). */
	private array $styles = array();

	/** @var array<string, array{src: string, deps: array, ver: string, footer: bool}> wp_enqueue_script() calls by handle. */
	private array $scripts = array();

	/** @var array<string, array> wp_localize_script() data by handle. */
	private array $localized = array();

	/** @var array<string, string> Inline CSS added by handle. */
	private array $inline = array();

	protected function setUp(): void {
		parent::setUp();

		$this->styles    = array();
		$this->scripts   = array();
		$this->localized = array();
		$this->inline    = array();

		Functions\when( 'plugins_url' )->alias( static fn ( $path ) => 'https://example.test/wp-content/plugins/dragonsys-garage-registry/' . $path );
		Functions\when( 'wp_enqueue_style' )->alias( function ( $handle ) {
			$this->styles[] = $handle;
		} );
		Functions\when( 'wp_enqueue_script' )->alias( function ( $handle, $src = '', $deps = array(), $ver = false, $footer = false ) {
			$this->scripts[ $handle ] = array( 'src' => $src, 'deps' => $deps, 'ver' => $ver, 'footer' => $footer );
		} );
		Functions\when( 'wp_localize_script' )->alias( function ( $handle, $name, $data ) {
			$this->localized[ $handle ] = array( 'name' => $name, 'data' => $data );
			return true;
		} );
	}

	/** Pretend the admin is on a screen of the given base and post type. */
	private function onScreen( string $base, string $postType ): void {
		Functions\when( 'get_current_screen' )->justReturn( (object) array( 'base' => $base, 'post_type' => $postType ) );
	}

	public function testAssetUrlsPointIntoThePluginFolder(): void {
		$this->assertSame( 'https://example.test/wp-content/plugins/dragonsys-garage-registry/assets/js/hp-inline.js', garage_registry_asset_url( 'assets/js/hp-inline.js' ) );
	}

	public function testEditScreenTypeIsEmptyOffTheEditScreen(): void {
		$this->onScreen( 'edit', 'vehicle' );
		$this->assertSame( '', garage_registry_edit_screen_type() );

		$this->onScreen( 'post', 'vehicle' );
		$this->assertSame( 'vehicle', garage_registry_edit_screen_type() );
	}

	// The vehicle screen

	public function testTheVehicleScreenGetsTheHorsepowerScriptAndTheTitleMirror(): void {
		$this->onScreen( 'post', 'vehicle' );

		garage_registry_hp_inline_assets();
		garage_registry_title_mirror_assets();

		$this->assertContains( 'garage-registry-admin', $this->styles );
		$this->assertArrayHasKey( 'garage-registry-hp-inline', $this->scripts );
		$this->assertArrayHasKey( 'garage-registry-title-mirror', $this->scripts );
		$this->assertSame( array( 'name' => 'garageRegistryTitle', 'data' => array( 'type' => 'vehicle' ) ), $this->localized['garage-registry-title-mirror'] );
	}

	public function testScriptsLoadInTheFooterWithTheVersionAsTheirCacheKey(): void {
		$this->onScreen( 'post', 'vehicle' );

		garage_registry_hp_inline_assets();

		$script = $this->scripts['garage-registry-hp-inline'];
		$this->assertTrue( $script['footer'] );
		$this->assertSame( GARAGE_REGISTRY_VERSION, $script['ver'] );
		$this->assertStringEndsWith( '/assets/js/hp-inline.js', $script['src'] );
	}

	/** @return array<string, array{0: string, 1: string}> */
	public static function otherScreens(): array {
		return array(
			'a timeslip'      => array( 'post', 'race_result' ),
			'a page'          => array( 'post', 'page' ),
			'the vehicle list' => array( 'edit', 'vehicle' ),
		);
	}

	#[DataProvider( 'otherScreens' )]
	public function testTheHorsepowerScriptStaysOffOtherScreens( string $base, string $type ): void {
		$this->onScreen( $base, $type );

		garage_registry_hp_inline_assets();

		$this->assertSame( array(), $this->styles );
		$this->assertSame( array(), $this->scripts );
	}

	// The timeslip screen

	public function testTheTimeslipScreenGetsTheStyleThatHidesTempAndDensityAltitude(): void {
		$this->onScreen( 'post', 'race_result' );

		garage_registry_wx_admin_assets();

		$this->assertSame( array( 'garage-registry-admin' ), $this->styles );
		$this->assertSame( array(), $this->scripts );
	}

	public function testTheWeatherStyleStaysOffOtherScreens(): void {
		$this->onScreen( 'post', 'vehicle' );

		garage_registry_wx_admin_assets();

		$this->assertSame( array(), $this->styles );
	}

	public function testTheTitleMirrorKnowsWhichTypeItIsOn(): void {
		$this->onScreen( 'post', 'modification' );

		garage_registry_title_mirror_assets();

		$this->assertSame( 'modification', $this->localized['garage-registry-title-mirror']['data']['type'] );
	}

	public function testTheTitleMirrorStaysOffOtherPostTypes(): void {
		$this->onScreen( 'post', 'track' );

		garage_registry_title_mirror_assets();

		$this->assertSame( array(), $this->scripts );
	}

	// The modification screen

	public function testTheModificationScreenGetsTheAddManufacturerScriptWithANonce(): void {
		Functions\when( 'admin_url' )->alias( static fn ( $path ) => 'https://example.test/wp-admin/' . $path );
		Functions\when( 'wp_create_nonce' )->justReturn( 'abc123' );
		$this->onScreen( 'post', 'modification' );

		garage_registry_manufacturer_add_new( 'post.php' );

		$this->assertSame( array( 'jquery' ), $this->scripts['garage-registry-manufacturer-add']['deps'] );
		$this->assertSame(
			array(
				'name' => 'garageRegistryMfg',
				'data' => array( 'ajaxUrl' => 'https://example.test/wp-admin/admin-ajax.php', 'nonce' => 'abc123' ),
			),
			$this->localized['garage-registry-manufacturer-add']
		);
	}

	public function testTheAddManufacturerScriptStaysOffOtherScreens(): void {
		$this->onScreen( 'post', 'vehicle' );
		garage_registry_manufacturer_add_new( 'post.php' );
		garage_registry_manufacturer_add_new( 'edit.php' );

		$this->assertSame( array(), $this->scripts );
	}

	// The plugin's own pages

	public function testTheVehicleImagesPageLoadsItsStyleAndScript(): void {
		garage_registry_img_assets();

		$this->assertContains( 'garage-registry-admin', $this->styles );
		$this->assertArrayHasKey( 'garage-registry-vehicle-images', $this->scripts );
	}

	public function testTheAppearancePageLoadsItsStyleAndScript(): void {
		garage_registry_look_assets();

		$this->assertContains( 'garage-registry-admin', $this->styles );
		$this->assertArrayHasKey( 'garage-registry-appearance', $this->scripts );
	}

	public function testTheVehicleImagesAssetsAreOnlyQueuedWhileThatPageLoads(): void {
		Functions\when( 'add_submenu_page' )->justReturn( 'vehicle_page_images' );
		garage_registry_img_menu();

		$this->assertNotFalse( has_action( 'load-vehicle_page_images', 'garage_registry_img_hook_assets' ) );
	}

	public function testTheAppearanceAssetsAreOnlyQueuedWhileThatPageLoads(): void {
		Functions\when( 'add_submenu_page' )->justReturn( 'vehicle_page_look' );
		garage_registry_look_menu();

		$this->assertNotFalse( has_action( 'load-vehicle_page_look', 'garage_registry_look_hook_assets' ) );
	}

	public function testLoadingAPluginPageQueuesItsAssetsForTheEnqueueHook(): void {
		garage_registry_img_hook_assets();
		garage_registry_look_hook_assets();

		$this->assertNotFalse( has_action( 'admin_enqueue_scripts', 'garage_registry_img_assets' ) );
		$this->assertNotFalse( has_action( 'admin_enqueue_scripts', 'garage_registry_look_assets' ) );
	}

	// The front end

	public function testTheCardScriptLoadsInTheFooterOfFrontEndPages(): void {
		garage_registry_card_name_assets();

		$script = $this->scripts['garage-registry-card-names'];
		$this->assertTrue( $script['footer'] );
		$this->assertStringEndsWith( '/assets/js/card-names.js', $script['src'] );
	}

	public function testTheColoursAreAddedAsInlineStyleOnTheirOwnHandle(): void {
		Functions\when( 'get_option' )->alias( fn ( $name, $default = false ) => 'garage_registry_look_theme' === $name ? 1 : array( 'red' => '#112233' ) );
		Functions\when( 'sanitize_hex_color' )->returnArg();
		$registered = null;
		Functions\when( 'wp_register_style' )->alias( function ( $handle, $src, $deps, $ver ) use ( &$registered ) {
			$registered = array( $handle, $src, $ver );
			return true;
		} );
		Functions\when( 'wp_add_inline_style' )->alias( function ( $handle, $css ) {
			$this->inline[ $handle ] = $css;
			return true;
		} );

		garage_registry_look_inline_css();

		$this->assertSame( array( 'garage-registry-colors', false, GARAGE_REGISTRY_VERSION ), $registered );
		$this->assertSame( array( 'garage-registry-colors' ), $this->styles );
		$css = $this->inline['garage-registry-colors'];
		$this->assertStringContainsString( ':root:root{--dr-red:#112233;', $css );
		$this->assertStringContainsString( 'body [class^="dr-"],body [class*=" dr-"]{', $css );
		$this->assertStringContainsString( '--wp--preset--color--accent-1:#112233;', $css, 'Whole-site colours are included when that box is ticked.' );
	}

	public function testTheWholeSiteColoursAreLeftOutWhenTheBoxIsNotTicked(): void {
		Functions\when( 'get_option' )->justReturn( array() );
		Functions\when( 'wp_register_style' )->justReturn( true );
		Functions\when( 'wp_add_inline_style' )->alias( function ( $handle, $css ) {
			$this->inline[ $handle ] = $css;
			return true;
		} );

		garage_registry_look_inline_css();

		$this->assertStringNotContainsString( '--wp--preset--color', $this->inline['garage-registry-colors'] );
		$this->assertStringContainsString( '--dr-red:#e01b24;', $this->inline['garage-registry-colors'] );
	}

	// The files themselves

	/** @return array<string, array{0: string}> */
	public static function assetFiles(): array {
		$files = array();
		foreach ( array( 'assets/css/admin.css', 'assets/js/hp-inline.js', 'assets/js/title-mirror.js', 'assets/js/card-names.js', 'assets/js/vehicle-images.js', 'assets/js/appearance.js', 'assets/js/manufacturer-add.js' ) as $file ) {
			$files[ $file ] = array( $file );
		}
		return $files;
	}

	#[DataProvider( 'assetFiles' )]
	public function testEveryAssetFileExists( string $file ): void {
		$this->assertFileExists( GARAGE_REGISTRY_DIR . $file );
	}

	public function testTheAdminStylesheetOnlyReachesThePluginsOwnElements(): void {
		$css = (string) file_get_contents( GARAGE_REGISTRY_DIR . 'assets/css/admin.css' );
		$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );

		preg_match_all( '/([^{}]+)\{/', $css, $blocks );
		foreach ( $blocks[1] as $selectorList ) {
			foreach ( explode( ',', $selectorList ) as $selector ) {
				$this->assertMatchesRegularExpression(
					'/garage-registry|body\.post-type-(vehicle|modification|race_result)/',
					$selector,
					'Selector "' . trim( $selector ) . '" does not start from a plugin class or a plugin post type.'
				);
			}
		}
	}

	/** @return array<string, array{0: string}> */
	public static function pluginScreenFiles(): array {
		$files = array();
		foreach ( array( 'vehicle-images', 'titles', 'appearance', 'weather', 'hp-inline', 'structure', 'manufacturers', 'editor', 'vehicle-picker', 'maintenance', 'media-titles' ) as $name ) {
			$files[ $name ] = array( $name );
		}
		return $files;
	}

	#[DataProvider( 'pluginScreenFiles' )]
	public function testNoScreenFilePrintsAScriptOrStyleTag( string $name ): void {
		$code = (string) file_get_contents( GARAGE_REGISTRY_DIR . 'includes/' . $name . '.php' );

		$this->assertDoesNotMatchRegularExpression( '/<script|<style|wp_print_inline_script_tag|wp_add_inline_script|\sstyle="|onclick=/i', $code );
	}
}
