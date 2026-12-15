<?php
/** Minimal stand-in for WordPress's WP_Error: the code and message are all the plugin reads. */

class WP_Error {
	private string $code;
	private string $message;

	public function __construct( $code = '', $message = '', $data = '' ) {
		$this->code    = (string) $code;
		$this->message = (string) $message;
	}

	public function get_error_code() {
		return $this->code;
	}

	public function get_error_message() {
		return $this->message;
	}
}
