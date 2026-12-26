<?php
/**
 * PHPUnit bootstrap. The unit tests run without WordPress: Brain Monkey stands in for the WordPress functions, and the
 * two classes the code under test needs (WP_Error and the Pods package importer) are small test doubles in tests/Stubs.
 */

use Brain\Monkey;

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
Monkey\setUp();
foreach ( array( 'install', 'weather', 'vehicle-images', 'titles', 'structure', 'media-titles', 'vehicle-picker', 'manufacturers', 'prefix-migration', 'maintenance', 'editor', 'hp-inline', 'appearance' ) as $include ) {
	require_once $root . '/includes/' . $include . '.php';
}
Monkey\tearDown();
