<?php
/** Stand-in for the Pods package importer. A test sets what import() returns, or that it throws. */

class Pods_Migrate_Packages {
	/** @var bool|string What import() returns. */
	public static $result = true;

	/** @var Throwable|null Thrown by import() when set. */
	public static ?Throwable $throw = null;

	/** @var list<array> The arguments of every import() call, in order. */
	public static array $calls = array();

	public static function reset(): void {
		self::$result = true;
		self::$throw  = null;
		self::$calls  = array();
	}

	public static function import( $data, $replace = false ) {
		self::$calls[] = array( $data, $replace );
		if ( null !== self::$throw ) {
			throw self::$throw;
		}
		return self::$result;
	}
}
