<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Support;

/**
 * A small stand-in for $wpdb: it fills the placeholders the way prepare() does, records every query, and answers each
 * query with a row count a test can set per SQL fragment.
 */
final class FakeWpdb {
	public string $postmeta = 'wp_postmeta';

	public string $options = 'wp_options';

	/** @var list<string> Every query run, in order, with its placeholders filled. */
	public array $queries = array();

	/** @var array<string, int> Rows affected, by a fragment of the SQL. A query matching none affects no rows. */
	public array $rows = array();

	public function prepare( string $query, mixed ...$args ): string {
		$i = 0;
		return (string) preg_replace_callback(
			'/%s/',
			static function () use ( &$i, $args ) {
				return "'" . str_replace( "'", "\\'", (string) ( $args[ $i++ ] ?? '' ) ) . "'";
			},
			$query
		);
	}

	public function esc_like( string $text ): string {
		return addcslashes( $text, '_%\\' );
	}

	public function query( string $sql ): int {
		$this->queries[] = $sql;
		foreach ( $this->rows as $fragment => $count ) {
			if ( str_contains( $sql, $fragment ) ) {
				return $count;
			}
		}
		return 0;
	}
}
