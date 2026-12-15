<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Support;

/**
 * Keeps the closures the include files register on admin_init, so a test can run an admin-only tool directly.
 * The bootstrap fills it while the files load, keyed by the include's name (for example 'media-titles').
 */
final class CapturedHooks {
	/** @var array<string, \Closure> */
	public static array $adminInit = array();

	/** The include being loaded; set by the bootstrap. */
	public static string $current = '';
}
