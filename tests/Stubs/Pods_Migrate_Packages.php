<?php
/** Stand-in for the Pods package importer. A test sets what import() returns, or that it throws. */

class Pods_Migrate_Packages {
	/** @var bool|string What import() returns. */
	public static $result = true;

	/** @var Throwable|null Thrown by import() when set. */
	public static ?Throwable $throw = null;

	public static function reset(): void {
		self::$result = true;
		self::$throw  = null;
	}

	public static function import( $data ) {
		if ( null !== self::$throw ) {
			throw self::$throw;
		}
		return self::$result;
	}
}
