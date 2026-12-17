<?php
declare( strict_types=1 );

namespace Dragonsys\GarageRegistry\Tests\Support;

/**
 * Thrown by the stand-ins for wp_send_json_success() and wp_send_json_error(), which end the request in WordPress.
 */
final class JsonSent extends \Exception {
	/** @param mixed $data What was sent. */
	public function __construct( public readonly bool $ok, public readonly mixed $data ) {
		parent::__construct( $ok ? 'success' : 'error' );
	}
}
