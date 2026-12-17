<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * maintenance.php: the page that hands out the nonce-protected links to the admin-only tools.
 */
final class MaintenancePageTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'admin_url' )->alias( static fn ( $path = '' ) => 'https://example.test/wp-admin/' . $path );
		Functions\when( 'add_query_arg' )->alias( static fn ( $args, $url ) => $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . http_build_query( $args ) );
		Functions\when( 'wp_nonce_url' )->alias( static fn ( $url, $action ) => $url . '&_wpnonce=NONCE-' . $action );
		Functions\when( 'esc_url' )->returnArg();
	}

	public function testALinkCarriesTheActionAndTheSharedNonce(): void {
		$url = garage_registry_maintenance_url( 'garage_registry_wx', array( 'garage_registry_tool' => 'fill' ) );

		$this->assertStringStartsWith( 'https://example.test/wp-admin/admin-post.php?', $url );
		$this->assertStringContainsString( 'garage_registry_tool=fill', $url );
		$this->assertStringContainsString( 'action=garage_registry_wx', $url );
		$this->assertStringEndsWith( '_wpnonce=NONCE-garage_registry_tools', $url );
	}

	public function testThePageIsLeftBlankForNonAdmins(): void {
		Functions\when( 'current_user_can' )->justReturn( false );

		ob_start();
		garage_registry_maintenance_page();

		$this->assertSame( '', ob_get_clean() );
	}

	public function testThePageListsTheToolLinks(): void {
		Functions\when( 'current_user_can' )->justReturn( true );

		ob_start();
		garage_registry_maintenance_page();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'action=garage_registry_retitle_media', $html );
		$this->assertStringContainsString( 'garage_registry_go=1', $html );
		$this->assertStringContainsString( 'action=garage_registry_wx', $html );
		$this->assertStringContainsString( 'garage_registry_all=1', $html );
		$this->assertStringContainsString( 'garage_registry_tool=compare', $html );
		$this->assertStringContainsString( '_wpnonce=NONCE-garage_registry_tools', $html );
	}

	public function testTheMenuEntryNeedsManageOptions(): void {
		Functions\expect( 'add_submenu_page' )->once()->with(
			'edit.php?post_type=vehicle',
			\Mockery::type( 'string' ),
			'Maintenance',
			'manage_options',
			'garage-registry-maintenance',
			'garage_registry_maintenance_page'
		);

		garage_registry_maintenance_menu();
	}
}
