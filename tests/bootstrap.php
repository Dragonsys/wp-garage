<?php
/**
 * PHPUnit bootstrap. The unit tests run without WordPress: Brain Monkey stands in for the WordPress functions, and the
 * two classes the code under test needs (WP_Error and the Pods package importer) are small test doubles in tests/Stubs.
 */

use Brain\Monkey;
use Dragonsys\GarageRegistry\Tests\Support\CapturedHooks;

$root = dirname( __DIR__ );

require_once $root . '/vendor/autoload.php';

// Constants the plugin and WordPress define before any include is loaded.
define( 'ABSPATH', $root . '/' );
define( 'GARAGE_REGISTRY_VERSION', '1.1.0-test' );
define( 'GARAGE_REGISTRY_DIR', $root . '/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'MONTH_IN_SECONDS', 2592000 );

require_once __DIR__ . '/Stubs/WP_Error.php';
require_once __DIR__ . '/Stubs/Pods_Migrate_Packages.php';

// The include files call add_action() and add_filter() as they load, so load them with Brain Monkey active.
// Some admin tools are anonymous functions hooked on admin_init; keep those so a test can run them.
Monkey\setUp();
Monkey\Actions\expectAdded( 'admin_init' )->zeroOrMoreTimes()->whenHappen(
	static function ( $callback ) {
		if ( $callback instanceof Closure ) {
			CapturedHooks::$adminInit[ CapturedHooks::$current ] = $callback;
		}
	}
);
foreach ( array( 'install', 'weather', 'vehicle-images', 'titles', 'structure', 'media-titles', 'vehicle-picker', 'manufacturers', 'prefix-migration' ) as $include ) {
	CapturedHooks::$current = $include;
	require_once $root . '/includes/' . $include . '.php';
}
Monkey\tearDown();
