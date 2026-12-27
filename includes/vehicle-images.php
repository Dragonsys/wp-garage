<?php
/**
 * Vehicle illustrations.
 *
 * Generates a featured image for a vehicle published without one. Settings under The Garage > Vehicle Images.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Generates an illustration for a vehicle and sets it as the featured image
 * when one is published without a picture of its own.
 *
 * Provider, model and API key are configured in The Garage > Vehicle Images.
 * Keys are stored in the options table, never in this file.
 */

/**
 * The default settings.
 *
 * @return array<string, int|string>
 */
function garage_registry_img_defaults() {
	return array(
		'enabled'      => 0,
		'provider'     => 'gemini',
		'key_openai'   => '',
		'key_gemini'   => '',
		'model_openai' => 'gpt-image-1',
		'model_pollinations' => 'flux',
		'token_pollinations' => '',
		'model_gemini' => 'gemini-2.5-flash-image',
		'size'         => '1536x1024',
		'prompt'       => 'Flat vector illustration of a {year} {make} {model} in {color}, three quarter front left view, parked on a stylised city street with simple geometric buildings and trees under a clear blue sky. Clean modern digital art, flat colours, soft shadows, wide cinematic composition. No text, no lettering, no watermark.',
	);
}

/**
 * One saved setting, or all of them.
 *
 * @param string|null $key Setting name; null for the whole list.
 * @return mixed The setting ('' when unset), or the array of every setting when $key is null.
 */
function garage_registry_img_opt( $key = null ) {
	$o = wp_parse_args( (array) get_option( 'garage_registry_img_settings', array() ), garage_registry_img_defaults() );
	if ( null === $key ) { return $o; }
	return isset( $o[ $key ] ) ? $o[ $key ] : '';
}

/**
 * Build the prompt for one vehicle.
 *
 * @param int $vid Vehicle post ID.
 * @return string
 */
function garage_registry_img_prompt_for( $vid ) {
	$vid = (int) $vid;
	$repl = array(
		'{year}'  => (string) get_post_meta( $vid, 'year', true ),
		'{make}'  => (string) get_post_meta( $vid, 'make', true ),
		'{model}' => (string) get_post_meta( $vid, 'model', true ),
		'{color}' => (string) get_post_meta( $vid, 'color', true ),
		'{trim}'  => '', // Retired: vehicles have no trim field. Kept so saved prompts that still use it render cleanly.
	);
	if ( '' === $repl['{color}'] ) { $repl['{color}'] = 'its factory colour'; }
	$p = strtr( garage_registry_img_opt( 'prompt' ), $repl );
	return trim( preg_replace( '/\s+/', ' ', $p ) );
}

/**
 * Ask Gemini for a picture. Returns raw bytes or WP_Error.
 *
 * @param string $prompt The image prompt.
 * @return string|WP_Error
 */
function garage_registry_img_call_gemini( $prompt ) {
	$key = garage_registry_img_opt( 'key_gemini' );
	if ( '' === $key ) { return new WP_Error( 'nokey', 'No Gemini API key saved.' ); }
	$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( garage_registry_img_opt( 'model_gemini' ) ) . ':generateContent';
	$r = wp_remote_post( $url, array(
		'timeout' => 120,
		'headers' => array( 'Content-Type' => 'application/json', 'x-goog-api-key' => $key ),
		'body'    => wp_json_encode( array( 'contents' => array( array( 'parts' => array( array( 'text' => $prompt ) ) ) ) ) ),
	) );
	if ( is_wp_error( $r ) ) { return $r; }
	$code = (int) wp_remote_retrieve_response_code( $r );
	$body = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( 200 !== $code ) {
		$msg = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
		return new WP_Error( 'api', 'Gemini: ' . $msg );
	}
	if ( ! empty( $body['candidates'][0]['content']['parts'] ) ) {
		foreach ( $body['candidates'][0]['content']['parts'] as $part ) {
			if ( ! empty( $part['inlineData']['data'] ) ) { return base64_decode( $part['inlineData']['data'] ); }
			if ( ! empty( $part['inline_data']['data'] ) ) { return base64_decode( $part['inline_data']['data'] ); }
		}
	}
	return new WP_Error( 'noimage', 'Gemini replied without an image. Check that the model you chose can produce images.' );
}

/**
 * Ask OpenAI for a picture. Returns raw bytes or WP_Error.
 *
 * @param string $prompt The image prompt.
 * @return string|WP_Error
 */
function garage_registry_img_call_openai( $prompt ) {
	$key = garage_registry_img_opt( 'key_openai' );
	if ( '' === $key ) { return new WP_Error( 'nokey', 'No OpenAI API key saved.' ); }
	$r = wp_remote_post( 'https://api.openai.com/v1/images/generations', array(
		'timeout' => 120,
		'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $key ),
		'body'    => wp_json_encode( array(
			'model'  => garage_registry_img_opt( 'model_openai' ),
			'prompt' => $prompt,
			'n'      => 1,
			'size'   => garage_registry_img_opt( 'size' ),
		) ),
	) );
	if ( is_wp_error( $r ) ) { return $r; }
	$code = (int) wp_remote_retrieve_response_code( $r );
	$body = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( 200 !== $code ) {
		$msg = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
		return new WP_Error( 'api', 'OpenAI: ' . $msg );
	}
	if ( ! empty( $body['data'][0]['b64_json'] ) ) { return base64_decode( $body['data'][0]['b64_json'] ); }
	if ( ! empty( $body['data'][0]['url'] ) ) {
		$img = wp_remote_get( $body['data'][0]['url'], array( 'timeout' => 90 ) );
		if ( is_wp_error( $img ) ) { return $img; }
		return wp_remote_retrieve_body( $img );
	}
	return new WP_Error( 'noimage', 'OpenAI replied without an image.' );
}

/**
 * Ask Pollinations for a picture. Free, no key, lower quality. Returns bytes or WP_Error.
 *
 * @param string $prompt The image prompt.
 * @return string|WP_Error
 */
function garage_registry_img_call_pollinations( $prompt ) {
	$args = array(
		'model'  => garage_registry_img_opt( 'model_pollinations' ),
		'nologo' => 'true',
		'seed'   => wp_rand( 1, 999999 ),
	);
	$size = explode( 'x', (string) garage_registry_img_opt( 'size' ) );
	if ( 2 === count( $size ) ) {
		$args['width']  = (int) $size[0];
		$args['height'] = (int) $size[1];
	}
	$token = trim( (string) garage_registry_img_opt( 'token_pollinations' ) );
	if ( '' !== $token ) { $args['token'] = $token; }

	$url = add_query_arg( $args, 'https://image.pollinations.ai/prompt/' . rawurlencode( $prompt ) );
	$r   = wp_remote_get( $url, array( 'timeout' => 180 ) );
	if ( is_wp_error( $r ) ) { return $r; }

	$code = (int) wp_remote_retrieve_response_code( $r );
	$type = (string) wp_remote_retrieve_header( $r, 'content-type' );
	$body = wp_remote_retrieve_body( $r );
	if ( 200 !== $code ) {
		return new WP_Error( 'api', 'Pollinations: HTTP ' . $code . ' ' . substr( wp_strip_all_tags( $body ), 0, 200 ) );
	}
	if ( 0 !== strpos( $type, 'image/' ) ) {
		return new WP_Error( 'api', 'Pollinations returned ' . ( $type ? $type : 'no content type' ) . ': ' . substr( wp_strip_all_tags( $body ), 0, 200 ) );
	}
	if ( strlen( $body ) < 1000 ) { return new WP_Error( 'api', 'Pollinations returned only ' . strlen( $body ) . ' bytes.' ); }
	return $body;
}

/**
 * Route to the configured provider. Returns raw bytes or WP_Error.
 *
 * @param string $prompt The image prompt.
 * @return string|WP_Error
 */
function garage_registry_img_call( $prompt ) {
	$provider = garage_registry_img_opt( 'provider' );
	if ( 'openai' === $provider ) {
		$bytes = garage_registry_img_call_openai( $prompt );
	} elseif ( 'pollinations' === $provider ) {
		$bytes = garage_registry_img_call_pollinations( $prompt );
	} else {
		$bytes = garage_registry_img_call_gemini( $prompt );
	}
	if ( is_wp_error( $bytes ) ) { return $bytes; }
	if ( ! $bytes ) { return new WP_Error( 'empty', 'The provider returned no image data.' ); }
	if ( '' === garage_registry_img_mime( $bytes ) ) { return garage_registry_img_not_image(); }
	return $bytes;
}

/**
 * The MIME type of image data, read from the bytes themselves, or an empty string
 * when they are not a PNG, JPEG or WebP image (an error page, JSON, an empty reply).
 *
 * @param mixed $bytes Raw data from a provider.
 * @return string image/png, image/jpeg, image/webp, or ''.
 */
function garage_registry_img_mime( $bytes ) {
	if ( ! is_string( $bytes ) || '' === $bytes ) { return ''; }
	$info = @getimagesizefromstring( $bytes );
	$mime = ( is_array( $info ) && ! empty( $info['mime'] ) ) ? (string) $info['mime'] : '';
	return in_array( $mime, array( 'image/png', 'image/jpeg', 'image/webp' ), true ) ? $mime : '';
}

/**
 * The error for a reply that is not an image.
 *
 * @return WP_Error
 */
function garage_registry_img_not_image() {
	return new WP_Error( 'not_image', 'The provider did not return a PNG, JPEG or WebP image, so nothing was saved.' );
}

/**
 * Sideload bytes into the media library and make them the featured image.
 *
 * @param int    $vid    Vehicle post ID.
 * @param string $bytes  Raw image data.
 * @param string $prompt The prompt that produced it, kept as post meta.
 * @return int|WP_Error The attachment ID, or the error.
 */
function garage_registry_img_attach( $vid, $bytes, $prompt = '' ) {
	$vid = (int) $vid;
	if ( 'vehicle' !== get_post_type( $vid ) ) { return new WP_Error( 'type', 'Not a vehicle.' ); }

	// Trust the bytes, not the provider: Pollinations returns JPEG, Gemini PNG. Anything
	// that is not a real image is refused before a file is written.
	$mime = garage_registry_img_mime( $bytes );
	if ( '' === $mime ) { return garage_registry_img_not_image(); }
	$ext = array( 'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp' )[ $mime ];

	$slug = sanitize_title( get_the_title( $vid ) );
	if ( '' === $slug ) { $slug = 'vehicle-' . $vid; }
	$up = wp_upload_bits( $slug . '-illustration.' . $ext, null, $bytes );
	if ( ! empty( $up['error'] ) ) { return new WP_Error( 'upload', $up['error'] ); }

	$aid = wp_insert_attachment( array(
		'post_mime_type' => $mime,
		'post_title'     => get_the_title( $vid ) . ' illustration',
		'post_status'    => 'inherit',
	), $up['file'], $vid, true );
	if ( is_wp_error( $aid ) ) { return $aid; }

	// wp_generate_attachment_metadata() lives in an admin include that cron and front-end requests do not load.
	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $up['file'] ) );
	update_post_meta( $aid, '_wp_attachment_image_alt', get_the_title( $vid ) );
	update_post_meta( $aid, '_garage_registry_img_generated', 1 );
	set_post_thumbnail( $vid, $aid );
	update_post_meta( $vid, '_garage_registry_img_auto', $aid );
	if ( '' !== $prompt ) { update_post_meta( $vid, '_garage_registry_img_prompt', $prompt ); }
	delete_post_meta( $vid, '_garage_registry_img_error' );
	return $aid;
}

/**
 * Generate, sideload and attach. Returns attachment ID or WP_Error.
 *
 * @param int  $vid   Vehicle post ID.
 * @param bool $force Replace a featured image that is already set.
 * @return int|WP_Error
 */
function garage_registry_img_generate( $vid, $force = false ) {
	$vid = (int) $vid;
	if ( 'vehicle' !== get_post_type( $vid ) ) { return new WP_Error( 'type', 'Not a vehicle.' ); }
	if ( ! $force && has_post_thumbnail( $vid ) ) { return new WP_Error( 'has', 'This vehicle already has a featured image.' ); }

	$prompt = garage_registry_img_prompt_for( $vid );
	$bytes  = garage_registry_img_call( $prompt );
	if ( is_wp_error( $bytes ) ) { return $bytes; }
	return garage_registry_img_attach( $vid, $bytes, $prompt );
}

add_action( 'garage_registry_img_make', 'garage_registry_img_cron', 10, 1 );

/**
 * Cron worker.
 *
 * @param int $vid Vehicle post ID.
 * @return void
 */
function garage_registry_img_cron( $vid ) {
	$r = garage_registry_img_generate( $vid, false );
	if ( is_wp_error( $r ) ) { update_post_meta( (int) $vid, '_garage_registry_img_error', $r->get_error_message() ); }
}

add_action( 'save_post_vehicle', 'garage_registry_img_maybe_queue', 100, 1 );

/**
 * Queue a job when a vehicle is published without a featured image.
 * Deferred to cron so the editor never waits on the API, and so Pods has
 * finished writing year/make/model/colour before the prompt is built.
 *
 * @param int $post_id Vehicle post ID.
 * @return void
 */
function garage_registry_img_maybe_queue( $post_id ) {
	$post_id = (int) $post_id;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( wp_is_post_revision( $post_id ) ) { return; }
	if ( ! garage_registry_img_opt( 'enabled' ) ) { return; }
	if ( 'publish' !== get_post_status( $post_id ) ) { return; }
	if ( has_post_thumbnail( $post_id ) ) { return; }
	if ( get_post_meta( $post_id, '_garage_registry_img_tried', true ) ) { return; }
	update_post_meta( $post_id, '_garage_registry_img_tried', 1 );
	if ( ! wp_next_scheduled( 'garage_registry_img_make', array( $post_id ) ) ) {
		wp_schedule_single_event( time() + 15, 'garage_registry_img_make', array( $post_id ) );
	}
}

/**
 * Vehicles that are published with no featured image.
 *
 * @return array<int, string> Title by vehicle post ID.
 */
function garage_registry_img_missing() {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'vehicle', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $v ) {
		if ( has_post_thumbnail( $v->ID ) ) { continue; }
		$out[ $v->ID ] = $v->post_title;
	}
	return $out;
}

/** Settings screen under The Garage. */
add_action( 'admin_menu', 'garage_registry_img_menu', 30 );

/**
 * Register the Vehicle Images screen under The Garage, and load its styles and script on that screen only.
 *
 * @return void
 */
function garage_registry_img_menu() {
	$hook = add_submenu_page( 'edit.php?post_type=vehicle', 'Vehicle Images', 'Vehicle Images', 'manage_options', 'garage-registry-vehicle-images', 'garage_registry_img_page' );
	if ( $hook ) { add_action( 'load-' . $hook, 'garage_registry_img_hook_assets' ); }
}

/**
 * Queue the Vehicle Images assets; runs only while that screen loads.
 *
 * @return void
 */
function garage_registry_img_hook_assets() {
	add_action( 'admin_enqueue_scripts', 'garage_registry_img_assets' );
}

/**
 * Load the Vehicle Images styles and the script that scrolls a new preview into view.
 *
 * @return void
 */
function garage_registry_img_assets() {
	garage_registry_enqueue_admin_style();
	garage_registry_enqueue_admin_script( 'vehicle-images' );
}

/**
 * Print the Vehicle Images settings screen and handle its forms.
 *
 * @return void
 */
function garage_registry_img_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$notice  = '';
	$preview = array();

	$nonce = isset( $_POST['garage_registry_img_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['garage_registry_img_nonce'] ) ) : '';
	if ( '' !== $nonce && wp_verify_nonce( $nonce, 'garage_registry_img_save' ) ) {
		$o = garage_registry_img_opt();
		if ( isset( $_POST['garage_registry_save'] ) ) {
			$o['enabled']      = empty( $_POST['garage_registry_enabled'] ) ? 0 : 1;
			$prov = isset( $_POST['garage_registry_provider'] ) ? sanitize_text_field( wp_unslash( $_POST['garage_registry_provider'] ) ) : '';
			$o['provider'] = in_array( $prov, array( 'gemini', 'openai', 'pollinations' ), true ) ? $prov : 'gemini';
			$o['model_gemini'] = isset( $_POST['garage_registry_model_gemini'] ) ? sanitize_text_field( wp_unslash( $_POST['garage_registry_model_gemini'] ) ) : '';
			$o['model_openai'] = isset( $_POST['garage_registry_model_openai'] ) ? sanitize_text_field( wp_unslash( $_POST['garage_registry_model_openai'] ) ) : '';
			$o['model_pollinations'] = isset( $_POST['garage_registry_model_pollinations'] ) ? sanitize_text_field( wp_unslash( $_POST['garage_registry_model_pollinations'] ) ) : '';
			$o['size']         = isset( $_POST['garage_registry_size'] ) ? sanitize_text_field( wp_unslash( $_POST['garage_registry_size'] ) ) : '';
			$o['prompt']       = isset( $_POST['garage_registry_prompt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['garage_registry_prompt'] ) ) : '';
			$kg = isset( $_POST['garage_registry_key_gemini'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['garage_registry_key_gemini'] ) ) ) : '';
			$ko = isset( $_POST['garage_registry_key_openai'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['garage_registry_key_openai'] ) ) ) : '';
			if ( '' !== $kg ) { $o['key_gemini'] = $kg; }
			if ( '' !== $ko ) { $o['key_openai'] = $ko; }
			if ( ! empty( $_POST['garage_registry_clear_gemini'] ) ) { $o['key_gemini'] = ''; }
			if ( ! empty( $_POST['garage_registry_clear_openai'] ) ) { $o['key_openai'] = ''; }
			$kp = isset( $_POST['garage_registry_token_pollinations'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['garage_registry_token_pollinations'] ) ) ) : '';
			if ( '' !== $kp ) { $o['token_pollinations'] = $kp; }
			if ( ! empty( $_POST['garage_registry_clear_pollinations'] ) ) { $o['token_pollinations'] = ''; }
			update_option( 'garage_registry_img_settings', $o );
			$notice = 'Settings saved.';
		}
		if ( isset( $_POST['garage_registry_one'] ) ) {
			$vid = isset( $_POST['garage_registry_vehicle'] ) ? absint( wp_unslash( $_POST['garage_registry_vehicle'] ) ) : 0;
			$r = garage_registry_img_generate( $vid, ! empty( $_POST['garage_registry_replace'] ) );
			$notice = is_wp_error( $r ) ? 'Failed: ' . $r->get_error_message() : 'Generated and set as the featured image for ' . get_the_title( $vid ) . '.';
		}
		if ( isset( $_POST['garage_registry_test'] ) ) {
			$vid    = isset( $_POST['garage_registry_vehicle'] ) ? absint( wp_unslash( $_POST['garage_registry_vehicle'] ) ) : 0;
			$prompt = garage_registry_img_prompt_for( $vid );
			$t0     = microtime( true );
			$bytes  = garage_registry_img_call( $prompt );
			$secs   = round( microtime( true ) - $t0, 1 );
			if ( is_wp_error( $bytes ) ) {
				$notice = 'Test failed after ' . $secs . 's: ' . $bytes->get_error_message();
			} else {
				$dim  = @getimagesizefromstring( $bytes );
				$mime = garage_registry_img_mime( $bytes );
				set_transient( 'garage_registry_img_preview_' . get_current_user_id(), array( 'vid' => $vid, 'bytes' => $bytes, 'prompt' => $prompt ), 20 * MINUTE_IN_SECONDS );
				$preview = array(
					'vid'    => $vid,
					'src'    => 'data:' . $mime . ';base64,' . base64_encode( $bytes ),
					'meta'   => size_format( strlen( $bytes ) ) . ( $dim ? ', ' . (int) $dim[0] . ' x ' . (int) $dim[1] . ' ' . $mime : '' ) . ', ' . $secs . 's',
					'prompt' => $prompt,
				);
			}
		}
		if ( isset( $_POST['garage_registry_keep'] ) ) {
			$stash = get_transient( 'garage_registry_img_preview_' . get_current_user_id() );
			if ( empty( $stash['bytes'] ) ) {
				$notice = 'That preview has expired. Run the test again.';
			} else {
				$r = garage_registry_img_attach( (int) $stash['vid'], $stash['bytes'], (string) $stash['prompt'] );
				delete_transient( 'garage_registry_img_preview_' . get_current_user_id() );
				$notice = is_wp_error( $r )
					? 'Could not save it: ' . $r->get_error_message()
					: 'Saved as the featured image for ' . get_the_title( (int) $stash['vid'] ) . '.';
			}
		}
		if ( isset( $_POST['garage_registry_all'] ) ) {
			$n = 0; $when = time() + 10;
			foreach ( array_keys( garage_registry_img_missing() ) as $vid ) {
				delete_post_meta( $vid, '_garage_registry_img_tried' );
				if ( ! wp_next_scheduled( 'garage_registry_img_make', array( $vid ) ) ) {
					wp_schedule_single_event( $when, 'garage_registry_img_make', array( $vid ) );
					$when += 20; $n++;
				}
			}
			$notice = 'Queued ' . $n . ' vehicle(s). They will fill in over the next few minutes as the site gets traffic.';
		}
	}

	$o       = garage_registry_img_opt();
	$missing = garage_registry_img_missing();
	$vehicles = get_posts( array( 'post_type' => 'vehicle', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	?>
	<div class="wrap garage-registry-img">
	<h1>Vehicle Images</h1>
	<?php if ( $notice ) { echo '<div class="notice notice-info"><p>' . esc_html( $notice ) . '</p></div>'; } ?>
	<p>When a vehicle is published without a featured image, an illustration is generated from its year, make, model and colour and attached automatically. Nothing you upload yourself is ever replaced.</p>
	<form method="post">
	<?php wp_nonce_field( 'garage_registry_img_save', 'garage_registry_img_nonce' ); ?>
	<table class="form-table">
		<tr><th scope="row">Automatic generation</th><td>
			<label><input type="checkbox" name="garage_registry_enabled" value="1" <?php checked( $o['enabled'], 1 ); ?>> Generate on publish when no featured image is set</label>
		</td></tr>
		<tr><th scope="row"><label for="garage_registry_provider">Provider</label></th><td>
			<select name="garage_registry_provider" id="garage_registry_provider">
				<option value="gemini" <?php selected( $o['provider'], 'gemini' ); ?>>Google Gemini (paid API)</option>
				<option value="openai" <?php selected( $o['provider'], 'openai' ); ?>>OpenAI (paid API)</option>
				<option value="pollinations" <?php selected( $o['provider'], 'pollinations' ); ?>>Pollinations (free, no key)</option>
			</select>
			<p class="description">
				<strong>Pollinations</strong> is free: no account, no key, no billing. The results are rougher.<br>
				<strong>Gemini</strong> and <strong>OpenAI</strong> give better pictures but need an API account with
				billing enabled, charged per image. That is separate from a ChatGPT Plus or Gemini Advanced
				subscription, which does not include API access.
			</p>
		</td></tr>
		<tr><th scope="row"><label for="garage_registry_key_gemini">Gemini API key</label></th><td>
			<input type="password" name="garage_registry_key_gemini" id="garage_registry_key_gemini" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( $o['key_gemini'] ? 'Saved. Leave blank to keep it.' : 'not set' ); ?>">
			<?php if ( $o['key_gemini'] ) { ?><label><input type="checkbox" name="garage_registry_clear_gemini" value="1"> clear</label><?php } ?>
			<p class="description">From Google AI Studio. Stored in the database, never shown again.</p>
		</td></tr>
		<tr><th scope="row"><label for="garage_registry_model_gemini">Gemini model</label></th><td>
			<input type="text" name="garage_registry_model_gemini" id="garage_registry_model_gemini" value="<?php echo esc_attr( $o['model_gemini'] ); ?>" class="regular-text">
		</td></tr>
		<tr><th scope="row"><label for="garage_registry_key_openai">OpenAI API key</label></th><td>
			<input type="password" name="garage_registry_key_openai" id="garage_registry_key_openai" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( $o['key_openai'] ? 'Saved. Leave blank to keep it.' : 'not set' ); ?>">
			<?php if ( $o['key_openai'] ) { ?><label><input type="checkbox" name="garage_registry_clear_openai" value="1"> clear</label><?php } ?>
		</td></tr>
		<tr><th scope="row"><label for="garage_registry_model_openai">OpenAI model</label></th><td>
			<input type="text" name="garage_registry_model_openai" id="garage_registry_model_openai" value="<?php echo esc_attr( $o['model_openai'] ); ?>" class="regular-text">
		</td></tr>
		<tr><th scope="row"><label for="garage_registry_model_pollinations">Pollinations model</label></th><td>
			<input type="text" name="garage_registry_model_pollinations" id="garage_registry_model_pollinations" value="<?php echo esc_attr( $o['model_pollinations'] ); ?>" class="regular-text">
			<p class="description">flux is the usual choice. No account or key needed.</p>
		</td></tr>
		<tr><th scope="row"><label for="garage_registry_token_pollinations">Pollinations token</label></th><td>
			<input type="password" name="garage_registry_token_pollinations" id="garage_registry_token_pollinations" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( $o['token_pollinations'] ? 'Saved. Leave blank to keep it.' : 'optional' ); ?>">
			<?php if ( $o['token_pollinations'] ) { ?><label><input type="checkbox" name="garage_registry_clear_pollinations" value="1"> clear</label><?php } ?>
			<p class="description">Only needed if you have signed up for a higher rate limit. Leave blank otherwise.</p>
		</td></tr>
		<tr><th scope="row"><label for="garage_registry_size">Image size</label></th><td>
			<input type="text" name="garage_registry_size" id="garage_registry_size" value="<?php echo esc_attr( $o['size'] ); ?>" class="regular-text">
			<p class="description">Used by OpenAI and Pollinations. Gemini picks its own.</p>
		</td></tr>
		<tr><th scope="row"><label for="garage_registry_prompt">Prompt</label></th><td>
			<textarea name="garage_registry_prompt" id="garage_registry_prompt" rows="5" class="large-text"><?php echo esc_textarea( $o['prompt'] ); ?></textarea>
			<p class="description">Placeholders: {year} {make} {model} {color}</p>
		</td></tr>
	</table>
	<?php submit_button( 'Save Settings', 'primary', 'garage_registry_save' ); ?>

	<hr>
	<h2>Generate one now</h2>
	<p>This is also the quickest way to check that your key works.</p>
	<p>
		<label for="garage_registry_img_vehicle">Vehicle</label>
		<select name="garage_registry_vehicle" id="garage_registry_img_vehicle">
		<?php foreach ( $vehicles as $v ) { echo '<option value="' . (int) $v->ID . '">' . esc_html( $v->post_title ) . ( has_post_thumbnail( $v->ID ) ? '' : '  (no image)' ) . '</option>'; } ?>
		</select>
		<label class="garage-registry-img-replace"><input type="checkbox" name="garage_registry_replace" value="1"> replace the existing image</label>
	</p>
	<p>
	<?php submit_button( 'Generate for this vehicle', 'primary', 'garage_registry_one', false ); ?>
	<?php submit_button( 'Test only (nothing saved)', 'secondary', 'garage_registry_test', false ); ?>
	</p>

	<?php if ( ! empty( $preview['src'] ) ) { ?>
		<div id="garage-registry-preview" class="garage-registry-img-preview">
			<p class="garage-registry-img-preview-head"><strong>Preview for <?php echo esc_html( get_the_title( $preview['vid'] ) ); ?></strong>
			&mdash; <?php echo esc_html( $preview['meta'] ); ?>. Not saved yet.</p>
			<img src="<?php echo esc_attr( $preview['src'] ); ?>" alt="Generated preview">
			<p class="garage-registry-img-preview-prompt"><?php echo esc_html( $preview['prompt'] ); ?></p>
			<?php submit_button( 'Keep this one', 'primary', 'garage_registry_keep', false ); ?>
			<?php submit_button( 'Try again', 'secondary', 'garage_registry_test', false ); ?>
		</div>
	<?php } ?>

	<hr>
	<h2>Vehicles with no featured image (<?php echo (int) count( $missing ); ?>)</h2>
	<?php if ( $missing ) { echo '<p>' . esc_html( implode( ', ', $missing ) ) . '</p>'; } else { echo '<p>None. Every published vehicle has an image.</p>'; } ?>
	<?php if ( $missing ) { submit_button( 'Queue all of them', 'secondary', 'garage_registry_all', false ); } ?>
	</form>
	</div>
	<?php
}

