<?php
/**
 * Garage Registry - Appearance.
 *
 * Two things live here:
 *   1. Colour controls for the garage panels (the --dr-* CSS variables).
 *   2. A one-click importer that reproduces the reference site's block
 *      templates, header, footer and menu on a fresh install.
 *
 * @package Garage_Registry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The palette baked into the Pod Templates. Anything matching these is
 * treated as "unchanged" and no override CSS is printed.
 *
 * @return array<string, string> Hex colour by palette key.
 */
function garage_registry_look_defaults() {
	return array(
		'red'   => '#e01b24',
		'bg'    => '#141416',
		'panel' => '#1c1c20',
		'line'  => '#2e2e34',
		'txt'   => '#e8e8ea',
		'dim'   => '#9a9aa2',
	);
}

/**
 * Field label for each palette key.
 *
 * @return array<string, string>
 */
function garage_registry_look_labels() {
	return array(
		'red'   => 'Accent (section headings, links and Best labels)',
		'bg'    => 'Section background',
		'panel' => 'Panel and table background',
		'line'  => 'Borders and rules',
		'txt'   => 'Main text',
		'dim'   => 'Secondary text',
	);
}

/**
 * The built-in palettes.
 *
 * @return array<string, array{label: string, colors: array<string, string>}>
 */
function garage_registry_look_presets() {
	return array(
		'dark'  => array(
			'label'  => 'Garage dark (default)',
			'colors' => garage_registry_look_defaults(),
		),
		'light' => array(
			'label'  => 'Garage light',
			'colors' => array(
				'red'   => '#c1121f',
				'bg'    => '#ffffff',
				'panel' => '#f4f4f6',
				'line'  => '#d7d7de',
				'txt'   => '#1b1b1f',
				'dim'   => '#65656e',
			),
		),
		'blue'  => array(
			'label'  => 'Midnight blue',
			'colors' => array(
				'red'   => '#3d7dff',
				'bg'    => '#0e1420',
				'panel' => '#161e2d',
				'line'  => '#26314a',
				'txt'   => '#e6ebf5',
				'dim'   => '#93a0bb',
			),
		),
		'green' => array(
			'label'  => 'British racing green',
			'colors' => array(
				'red'   => '#2fa36b',
				'bg'    => '#0e1512',
				'panel' => '#15201b',
				'line'  => '#24352c',
				'txt'   => '#e6efe9',
				'dim'   => '#8fa79a',
			),
		),
	);
}

/**
 * Saved palette, falling back to the defaults for anything unset or invalid.
 *
 * @return array<string, string>
 */
function garage_registry_look_colors() {
	$saved = get_option( 'garage_registry_look_colors', array() );
	$out   = garage_registry_look_defaults();

	if ( ! is_array( $saved ) ) {
		return $out;
	}

	foreach ( $out as $key => $unused ) {
		if ( empty( $saved[ $key ] ) ) {
			continue;
		}
		$hex = sanitize_hex_color( $saved[ $key ] );
		if ( $hex ) {
			$out[ $key ] = $hex;
		}
	}

	return $out;
}

/**
 * Add the override block to the page's styles.
 *
 * The Pod Templates declare the variables on .dr-* elements with an inline
 * style tag inside the body, so a plain .dr-vehicle rule in the head would
 * lose on document order. Prefixing with body raises the specificity, which
 * wins regardless of where the rule sits.
 */
add_action( 'wp_enqueue_scripts', 'garage_registry_look_inline_css', 99 );

/**
 * Is the whole-site recolour switched on?
 *
 * @return bool
 */
function garage_registry_look_theme_enabled() {
	return (bool) get_option( 'garage_registry_look_theme', 0 );
}

/**
 * Blend two hex colours. $pct is how much of $b to mix into $a.
 *
 * @param string $a   Hex colour, with or without the leading #.
 * @param string $b   Hex colour, with or without the leading #.
 * @param float  $pct Share of $b to mix in, 0 to 1.
 * @return string Hex colour with a leading #.
 */
function garage_registry_look_mix( $a, $b, $pct ) {
	$a = ltrim( (string) $a, '#' );
	$b = ltrim( (string) $b, '#' );

	if ( 6 !== strlen( $a ) || 6 !== strlen( $b ) ) {
		return '#' . $a;
	}

	$out = '#';
	for ( $i = 0; $i < 3; $i++ ) {
		$x = hexdec( substr( $a, $i * 2, 2 ) );
		$y = hexdec( substr( $b, $i * 2, 2 ) );
		$out .= str_pad( dechex( (int) round( $x + ( $y - $x ) * $pct ) ), 2, '0', STR_PAD_LEFT );
	}

	return $out;
}

/**
 * Map the garage palette onto the theme's preset colours.
 *
 * Twenty Twenty-Five names them base / contrast / accent-1..6, and the
 * reference site's palette lines up with the garage one almost exactly, so
 * the mapping is direct rather than clever. accent-6 is a translucent rule
 * colour and is left alone.
 *
 * @param array<string, string> $c Garage palette, as garage_registry_look_colors() returns it.
 * @return array<string, string> Theme colour slug to hex colour.
 */
function garage_registry_look_theme_map( $c ) {
	return array(
		'base'     => $c['bg'],
		'contrast' => $c['txt'],
		'accent-1' => $c['red'],
		'accent-2' => garage_registry_look_mix( $c['red'], '#000000', 0.2 ),
		'accent-3' => $c['dim'],
		'accent-4' => garage_registry_look_mix( $c['txt'], $c['dim'], 0.35 ),
		'accent-5' => $c['panel'],
	);
}

/**
 * Queue the palette as an inline style on the plugin's own stylesheet handle.
 *
 * Two selectors, on purpose. The Pod Templates declare the variables on
 * their own .dr-* wrapper with a style tag inside the body, so a rule in the
 * head at equal specificity loses on document order - hence the body prefix,
 * which raises specificity and wins wherever it sits. The :root:root copy
 * covers the bits that sit outside those wrappers, like breadcrumbs.
 *
 * The full palette is always printed, so var(--dr-*) resolves everywhere
 * even in markup that never declared it.
 *
 * @return void
 */
function garage_registry_look_inline_css() {
	$colors = garage_registry_look_colors();
	$vars   = '';

	foreach ( $colors as $key => $value ) {
		$vars .= '--dr-' . $key . ':' . $value . ';';
	}

	$css = ':root:root{' . $vars . '}';
	$css .= 'body [class^="dr-"],body [class*=" dr-"]{' . $vars . '}';

	if ( garage_registry_look_theme_enabled() ) {
		$theme = '';
		foreach ( garage_registry_look_theme_map( $colors ) as $slug => $value ) {
			$theme .= '--wp--preset--color--' . $slug . ':' . $value . ';';
		}
		$css .= ':root:root{' . $theme . '}';
	}

	// A handle with no file behind it: WordPress prints the CSS as a style tag with the id garage-registry-colors-inline-css.
	wp_register_style( 'garage-registry-colors', false, array(), GARAGE_REGISTRY_VERSION );
	wp_enqueue_style( 'garage-registry-colors' );
	wp_add_inline_style( 'garage-registry-colors', $css );
}

add_action( 'admin_menu', 'garage_registry_look_menu', 60 );

/**
 * Register the Appearance screen under The Garage.
 *
 * @return void
 */
function garage_registry_look_menu() {
	$hook = add_submenu_page(
		'edit.php?post_type=vehicle',
		'Garage Appearance',
		'Appearance',
		'manage_options',
		'garage-registry-look',
		'garage_registry_look_page'
	);

	if ( $hook ) {
		add_action( 'load-' . $hook, 'garage_registry_look_hook_assets' );
	}
}

/**
 * Queue the Appearance screen's assets; runs only while that screen loads.
 *
 * @return void
 */
function garage_registry_look_hook_assets() {
	add_action( 'admin_enqueue_scripts', 'garage_registry_look_assets' );
}

/**
 * Load the Appearance screen's styles and the script behind the colour boxes, the presets and the preview.
 *
 * @return void
 */
function garage_registry_look_assets() {
	garage_registry_enqueue_admin_style();
	garage_registry_enqueue_admin_script( 'appearance' );
}

/**
 * Find an existing block-editor post by slug, optionally scoped to a theme.
 *
 * @param string $type  Post type.
 * @param string $slug  Post name.
 * @param string $theme Theme stylesheet to scope the search to; empty for any.
 * @return WP_Post|null
 */
function garage_registry_look_find( $type, $slug, $theme = '' ) {
	$query = array(
		'post_type'        => $type,
		'post_status'      => 'any',
		'numberposts'      => 1,
		'name'             => $slug,
		'suppress_filters' => false,
	);

	if ( $theme ) {
		$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- looks up one block-editor post by slug and theme; the query is limited to one post.
			array(
				'taxonomy' => 'wp_theme',
				'field'    => 'name',
				'terms'    => $theme,
			),
		);
	}

	$posts = get_posts( $query );

	return $posts ? $posts[0] : null;
}

/**
 * Import the packaged look.
 *
 * @param bool $set_front_page Also make the Garage page the site's front page.
 * @return string[]|WP_Error The log lines of what was applied, or the reason it could not be.
 */
function garage_registry_look_import( $set_front_page = false ) {
	$file = GARAGE_REGISTRY_DIR . 'data/look.json';

	if ( ! file_exists( $file ) ) {
		return new WP_Error( 'missing', 'data/look.json is missing from the plugin folder.' );
	}

	$data = json_decode( (string) file_get_contents( $file ), true );

	if ( ! is_array( $data ) ) {
		return new WP_Error( 'json', 'data/look.json could not be read.' );
	}

	$theme  = get_stylesheet();
	$home   = untrailingslashit( home_url() );
	$name   = get_bloginfo( 'name' );
	$backup = array(
		'when'  => current_time( 'mysql' ),
		'theme' => $theme,
		'items' => array(),
	);
	$log    = array();

	$swap = function ( $raw ) use ( $home, $name ) {
		$raw = str_replace( '{{HOME}}', $home, (string) $raw );
		$raw = str_replace( '{{SITENAME}}', $name, $raw );
		return $raw;
	};

	$save = function ( $type, $slug, $title, $content, $area = '' ) use ( $theme, &$backup ) {
		$existing = garage_registry_look_find( $type, $slug, $theme );
		$post     = array(
			'post_type'    => $type,
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
		);

		if ( $existing ) {
			$backup['items'][] = array(
				'id'      => $existing->ID,
				'content' => $existing->post_content,
			);
			$post['ID'] = $existing->ID;
			$id         = wp_update_post( wp_slash( $post ) );
		} else {
			$id = wp_insert_post( wp_slash( $post ) );

			// Nothing was there before, so undoing means deleting what was just made.
			if ( $id ) {
				$backup['items'][] = array(
					'id'      => (int) $id,
					'created' => true,
					'type'    => $type,
				);
			}
		}

		// Without the $wp_error argument both functions return 0 on failure, never a WP_Error.
		if ( ! $id ) {
			return 0;
		}

		wp_set_object_terms( $id, $theme, 'wp_theme' );

		if ( $area && 'wp_template_part' === $type ) {
			wp_set_object_terms( $id, $area, 'wp_template_part_area' );
		}

		return $id;
	};

	// The menu goes first so the header block can be pointed at it.
	$nav_id = 0;
	if ( ! empty( $data['navigation'] ) ) {
		$nav    = $data['navigation'][0];
		$nav_id = $save( 'wp_navigation', $nav['slug'], $nav['title'], $swap( $nav['content'] ) );
		if ( $nav_id ) {
			$log[] = 'Menu: ' . $nav['title'];
		}
	}

	foreach ( (array) $data['parts'] as $part ) {
		$content = $swap( $part['content'] );
		if ( $nav_id ) {
			$content = preg_replace( '/"ref":\s*\d+/', '"ref":' . (int) $nav_id, $content );
		}
		if ( $save( 'wp_template_part', $part['slug'], $part['title'], $content, $part['area'] ) ) {
			$log[] = 'Template part: ' . $part['title'];
		}
	}

	foreach ( (array) $data['templates'] as $tpl ) {
		if ( $save( 'wp_template', $tpl['slug'], $tpl['title'], $swap( $tpl['content'] ) ) ) {
			$log[] = 'Template: ' . $tpl['slug'];
		}
	}

	if ( ! empty( $data['global_styles'] ) ) {
		$found = get_posts(
			array(
				'post_type'        => 'wp_global_styles',
				'post_status'      => 'any',
				'numberposts'      => 1,
				'suppress_filters' => false,
				'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- looks up the one global styles post of a theme; the query is limited to one post.
					array(
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => $theme,
					),
				),
			)
		);

		$styles = $swap( $data['global_styles'] );

		if ( $found ) {
			$backup['items'][] = array(
				'id'      => $found[0]->ID,
				'content' => $found[0]->post_content,
			);
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $found[0]->ID,
						'post_content' => $styles,
					)
				)
			);
			$log[] = 'Global styles';
		} else {
			$id = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => 'wp_global_styles',
						'post_status'  => 'publish',
						'post_title'   => 'Custom Styles',
						'post_name'    => 'wp-global-styles-' . $theme,
						'post_content' => $styles,
					)
				)
			);
			if ( $id ) {
				$backup['items'][] = array(
					'id'      => (int) $id,
					'created' => true,
					'type'    => 'wp_global_styles',
				);
				wp_set_object_terms( $id, $theme, 'wp_theme' );
				$log[] = 'Global styles';
			}
		}
	}

	if ( $set_front_page ) {
		$garage = get_page_by_path( 'garage' );
		if ( $garage ) {
			$backup['front'] = array(
				'show_on_front' => get_option( 'show_on_front' ),
				'page_on_front' => get_option( 'page_on_front' ),
			);
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $garage->ID );
			$log[] = 'Front page set to the Garage page';
		} else {
			$log[] = 'Front page left alone, because no page with the slug garage was found';
		}
	}

	$backup = garage_registry_look_merge_backup( get_option( 'garage_registry_look_backup', array() ), $backup );

	update_option( 'garage_registry_look_backup', $backup, false );
	garage_registry_look_flush();

	return $log;
}

/**
 * Fold a new backup into the one a previous run left behind.
 *
 * Applying twice must still undo back to how the site was before the first run. So anything the older backup already
 * holds keeps its older entry, which is the true original, and the newer run only adds what is new.
 *
 * @param mixed                $old The backup option as stored; anything that is not a backup with items is ignored.
 * @param array<string, mixed> $new The backup the latest run built.
 * @return array<string, mixed> The new backup, with the older entries carried over.
 */
function garage_registry_look_merge_backup( $old, $new ) {
	if ( ! is_array( $old ) || empty( $old['items'] ) || ! is_array( $old['items'] ) ) {
		return $new;
	}

	$items = array();
	foreach ( $old['items'] as $item ) {
		if ( ! empty( $item['id'] ) ) {
			$items[ (int) $item['id'] ] = $item;
		}
	}
	foreach ( $new['items'] as $item ) {
		if ( ! empty( $item['id'] ) && ! isset( $items[ (int) $item['id'] ] ) ) {
			$items[ (int) $item['id'] ] = $item;
		}
	}

	$new['items'] = array_values( $items );
	if ( ! isset( $new['front'] ) && isset( $old['front'] ) ) {
		$new['front'] = $old['front'];
	}

	return $new;
}

/**
 * Put back the posts a backup lists: restore what was overwritten, delete what was created.
 *
 * @param array<int, array<string, mixed>> $items Backup entries. An entry with created set names a post the run made, and
 *                                                is deleted for good if it is still the post type that was recorded.
 * @return int How many entries were handled.
 */
function garage_registry_look_restore_items( $items ) {
	$count = 0;

	foreach ( $items as $item ) {
		if ( empty( $item['id'] ) ) {
			continue;
		}

		$id = (int) $item['id'];

		if ( ! empty( $item['created'] ) ) {
			if ( isset( $item['type'] ) && get_post_type( $id ) === $item['type'] ) {
				wp_delete_post( $id, true );
				$count++;
			}
			continue;
		}

		wp_update_post(
			wp_slash(
				array(
					'ID'           => $id,
					'post_content' => (string) $item['content'],
				)
			)
		);
		$count++;
	}

	return $count;
}

/**
 * Restore whatever the importer overwrote, and remove what it added.
 *
 * @return int|WP_Error How many items were restored or removed, or why there was nothing to undo.
 */
function garage_registry_look_undo() {
	$backup = get_option( 'garage_registry_look_backup', array() );

	if ( empty( $backup['items'] ) ) {
		return new WP_Error( 'nothing', 'There is nothing to undo.' );
	}

	$count = garage_registry_look_restore_items( $backup['items'] );

	if ( ! empty( $backup['front'] ) ) {
		update_option( 'show_on_front', $backup['front']['show_on_front'] );
		update_option( 'page_on_front', $backup['front']['page_on_front'] );
	}

	delete_option( 'garage_registry_look_backup' );
	garage_registry_look_flush();

	return $count;
}

/**
 * Clear the caches that hold block themes and global styles.
 *
 * @return void
 */
function garage_registry_look_flush() {
	wp_clean_themes_cache();

	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}

	delete_transient( 'global_styles_' . get_stylesheet() );

	if ( has_action( 'litespeed_purge_all' ) ) {
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook, run only when that plugin is active.
	}
}

/**
 * Re-apply the display templates and the two plugin pages from the files
 * shipped with this version.
 *
 * The activation import is skipped when a vehicle pod already exists, which
 * is right - it stops an upgrade trampling a working site - but it also means
 * template fixes never reach anyone who installed an earlier version. This is
 * the deliberate way to pull them in.
 *
 * @return array{updated: int, added: int, pages: int, same: int}|WP_Error Counts of what changed, or the reason nothing could.
 */
function garage_registry_look_refresh_templates() {
	$file = GARAGE_REGISTRY_DIR . 'data/garage-package.json';

	if ( ! file_exists( $file ) ) {
		return new WP_Error( 'missing', 'data/garage-package.json is missing from the plugin folder.' );
	}

	$pkg = json_decode( (string) file_get_contents( $file ), true );

	if ( empty( $pkg['templates'] ) ) {
		return new WP_Error( 'json', 'No display templates were found in the package file.' );
	}

	$out    = array( 'updated' => 0, 'added' => 0, 'pages' => 0, 'same' => 0 );
	$backup = array( 'when' => current_time( 'mysql' ), 'items' => array() );

	foreach ( $pkg['templates'] as $tpl ) {
		if ( empty( $tpl['name'] ) ) {
			continue;
		}

		$code  = isset( $tpl['code'] ) ? (string) $tpl['code'] : '';
		$found = get_posts(
			array(
				'post_type'        => '_pods_template',
				'post_status'      => 'any',
				'numberposts'      => 1,
				'title'            => $tpl['name'],
				'suppress_filters' => false,
			)
		);

		if ( $found ) {
			if ( $found[0]->post_content === $code ) {
				$out['same']++;
				continue;
			}

			$backup['items'][] = array(
				'id'      => $found[0]->ID,
				'content' => $found[0]->post_content,
			);

			wp_update_post( wp_slash( array( 'ID' => $found[0]->ID, 'post_content' => $code ) ) );
			$out['updated']++;
		} else {
			$new_id = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => '_pods_template',
						'post_status'  => 'publish',
						'post_title'   => $tpl['name'],
						'post_content' => $code,
					)
				)
			);

			// Undo has to delete a template this run added, not leave it behind.
			if ( $new_id ) {
				$backup['items'][] = array(
					'id'      => (int) $new_id,
					'created' => true,
					'type'    => '_pods_template',
				);
			}

			$out['added']++;
		}
	}

	$pages_file = GARAGE_REGISTRY_DIR . 'data/pages.json';

	if ( file_exists( $pages_file ) ) {
		$pages = json_decode( (string) file_get_contents( $pages_file ), true );

		foreach ( (array) $pages as $page ) {
			if ( empty( $page['slug'] ) ) {
				continue;
			}

			$existing = get_page_by_path( $page['slug'] );

			if ( ! $existing || $existing->post_content === $page['content'] ) {
				continue;
			}

			$backup['items'][] = array(
				'id'      => $existing->ID,
				'content' => $existing->post_content,
			);

			wp_update_post( wp_slash( array( 'ID' => $existing->ID, 'post_content' => $page['content'] ) ) );
			$out['pages']++;
		}
	}

	if ( $backup['items'] ) {
		$backup = garage_registry_look_merge_backup( get_option( 'garage_registry_look_tpl_backup', array() ), $backup );
		update_option( 'garage_registry_look_tpl_backup', $backup, false );
	}

	if ( function_exists( 'pods_transient_clear' ) ) {
		pods_transient_clear( 'pods_templates' );
	}

	garage_registry_look_flush();

	return $out;
}

/**
 * Restore the templates and pages the last refresh overwrote.
 *
 * @return int|WP_Error How many were restored, or why there was nothing to restore.
 */
function garage_registry_look_refresh_undo() {
	$backup = get_option( 'garage_registry_look_tpl_backup', array() );

	if ( empty( $backup['items'] ) ) {
		return new WP_Error( 'nothing', 'There is nothing to undo.' );
	}

	$count = garage_registry_look_restore_items( $backup['items'] );

	delete_option( 'garage_registry_look_tpl_backup' );

	if ( function_exists( 'pods_transient_clear' ) ) {
		pods_transient_clear( 'pods_templates' );
	}

	garage_registry_look_flush();

	return $count;
}

/**
 * Settings screen.
 *
 * @return void
 */
function garage_registry_look_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';
	$log    = array();

	if ( isset( $_POST['garage_registry_look_colors_save'] ) && check_admin_referer( 'garage_registry_look' ) ) {
		$raw = isset( $_POST['garage_registry_color'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['garage_registry_color'] ) ) : array();
		$out = array();

		foreach ( array_keys( garage_registry_look_defaults() ) as $key ) {
			$hex = isset( $raw[ $key ] ) ? sanitize_hex_color( $raw[ $key ] ) : '';
			if ( $hex ) {
				$out[ $key ] = $hex;
			}
		}

		update_option( 'garage_registry_look_colors', $out, false );
		update_option( 'garage_registry_look_theme', empty( $_POST['garage_registry_look_theme_on'] ) ? 0 : 1, false );
		garage_registry_look_flush();
		$notice = 'Colours saved.';
	}

	if ( isset( $_POST['garage_registry_look_colors_reset'] ) && check_admin_referer( 'garage_registry_look' ) ) {
		delete_option( 'garage_registry_look_colors' );
		delete_option( 'garage_registry_look_theme' );
		garage_registry_look_flush();
		$notice = 'Colours reset to the defaults.';
	}

	if ( isset( $_POST['garage_registry_look_apply'] ) && check_admin_referer( 'garage_registry_look' ) ) {
		$result = garage_registry_look_import( ! empty( $_POST['garage_registry_look_front'] ) );

		if ( is_wp_error( $result ) ) {
			$notice = 'Could not apply the look: ' . $result->get_error_message();
		} else {
			$log    = $result;
			$notice = 'The Garage look has been applied.';
		}
	}

	if ( isset( $_POST['garage_registry_look_undo'] ) && check_admin_referer( 'garage_registry_look' ) ) {
		$result = garage_registry_look_undo();
		$notice = is_wp_error( $result )
			? $result->get_error_message()
			: sprintf( 'Restored %d item(s) to how they were before.', (int) $result );
	}

	if ( isset( $_POST['garage_registry_look_structure'] ) && check_admin_referer( 'garage_registry_look' ) ) {
		$result = garage_registry_update_structure();

		if ( is_wp_error( $result ) ) {
			$notice = 'Could not update the structure: ' . $result->get_error_message();
		} else {
			// Refresh the display templates too - a new field is no use if the
			// templates still read the old one.
			garage_registry_look_refresh_templates();

			$added   = $result['added'] ? ' Added: ' . implode( ', ', $result['added'] ) . '.' : '';
			$notice  = 'Content structure updated for ' . (int) $result['pods'] . ' content types, and the display templates were refreshed too.' . $added;
			$notice .= ' Reload this page once to finish moving any data across.';
		}
	}

	if ( isset( $_POST['garage_registry_look_refresh'] ) && check_admin_referer( 'garage_registry_look' ) ) {
		$result = garage_registry_look_refresh_templates();

		if ( is_wp_error( $result ) ) {
			$notice = 'Could not refresh: ' . $result->get_error_message();
		} else {
			$notice = sprintf(
				'Display templates refreshed - %d updated, %d added, %d already current, %d page(s) rewritten.',
				$result['updated'],
				$result['added'],
				$result['same'],
				$result['pages']
			);
		}
	}

	if ( isset( $_POST['garage_registry_look_refresh_undo'] ) && check_admin_referer( 'garage_registry_look' ) ) {
		$result = garage_registry_look_refresh_undo();
		$notice = is_wp_error( $result )
			? $result->get_error_message()
			: sprintf( 'Restored %d template(s) and page(s).', (int) $result );
	}

	$colors   = garage_registry_look_colors();
	$labels   = garage_registry_look_labels();
	$presets  = garage_registry_look_presets();
	$backup   = get_option( 'garage_registry_look_backup', array() );
	$file     = GARAGE_REGISTRY_DIR . 'data/look.json';
	$packaged = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
	$theme    = get_stylesheet();
	$expects  = is_array( $packaged ) && ! empty( $packaged['theme'] ) ? $packaged['theme'] : 'twentytwentyfive';

	echo '<div class="wrap garage-registry-look"><h1>Garage Appearance</h1>';

	if ( $notice ) {
		echo '<div class="notice notice-success"><p>' . esc_html( $notice ) . '</p></div>';
	}

	if ( $log ) {
		echo '<div class="notice notice-info"><p><strong>Changed:</strong></p><ul class="garage-registry-look-log">';
		foreach ( $log as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul></div>';
	}

	echo '<form method="post">';
	wp_nonce_field( 'garage_registry_look' );

	// ---------------------------------------------------------------- colours
	echo '<h2>Colours</h2>';
	echo '<p>These control the garage panels: the vehicle pages, timeslips, mods and tables. They do not touch the rest of the site; for the header, footer and page background use <a href="' . esc_url( admin_url( 'site-editor.php' ) ) . '">Appearance &rarr; Editor &rarr; Styles</a>.</p>';

	echo '<p><label for="garage-registry-preset"><strong>Start from a preset:</strong></label> <select id="garage-registry-preset"><option value="">- choose -</option>';
	foreach ( $presets as $key => $preset ) {
		echo '<option value="' . esc_attr( wp_json_encode( $preset['colors'] ) ) . '">' . esc_html( $preset['label'] ) . '</option>';
	}
	echo '</select> <span class="description">Picking one fills the boxes below. Nothing is saved until you press Save colours.</span></p>';

	echo '<table class="form-table"><tbody>';
	foreach ( $colors as $key => $value ) {
		echo '<tr><th scope="row"><label for="garage-registry-c-' . esc_attr( $key ) . '">' . esc_html( $labels[ $key ] ) . '</label></th><td>';
		echo '<input type="color" id="garage-registry-c-' . esc_attr( $key ) . '" class="garage-registry-color" data-key="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
		echo ' <input type="text" name="garage_registry_color[' . esc_attr( $key ) . ']" class="garage-registry-hex" data-key="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" spellcheck="false">';
		echo ' <code>--dr-' . esc_html( $key ) . '</code>';
		echo '</td></tr>';
	}
	echo '</tbody></table>';

	echo '<p><label><input type="checkbox" name="garage_registry_look_theme_on" value="1" ' . checked( garage_registry_look_theme_enabled(), true, false ) . '> <strong>Use these colours for the whole site</strong>, including the header, footer, page background and links, not just the garage panels.</label><br><span class="description">This overrides the theme palette in Appearance &rarr; Editor &rarr; Styles while it is ticked. Untick it to hand control back to the theme.</span></p>';

	echo '<h3>Preview</h3>';
	echo '<div id="garage-registry-look-preview" class="garage-registry-look-preview">';
	echo '<div class="garage-registry-p-wrap">';
	echo '<h4 class="garage-registry-p-h">Best runs</h4>';
	echo '<table class="garage-registry-p-t">';
	echo '<tr><th class="garage-registry-p-lbl">Best 1/4 ET</th><td class="garage-registry-p-td">12.480</td><td class="garage-registry-p-dim">Bandimere</td></tr>';
	echo '<tr><th class="garage-registry-p-lbl">Best 60 ft</th><td class="garage-registry-p-td">1.842</td><td class="garage-registry-p-dim">Bandimere</td></tr>';
	echo '</table></div></div>';

	echo '<p class="submit"><button type="submit" name="garage_registry_look_colors_save" class="button button-primary">Save colours</button> ';
	echo '<button type="submit" name="garage_registry_look_colors_reset" class="button">Reset to defaults</button></p>';

	// ------------------------------------------------------------- site look
	echo '<hr><h2>Match the reference site</h2>';

	if ( ! is_array( $packaged ) ) {
		echo '<div class="notice notice-warning inline"><p>The packaged layout (<code>data/look.json</code>) is missing, so there is nothing to apply.</p></div>';
	} else {
		echo '<p>This copies the block templates, header, footer, menu and Global Styles from the reference site so a fresh install looks the same. Links are rewritten to point at this site, and the footer credit uses this site\'s name.</p>';

		if ( $theme !== $expects ) {
			echo '<div class="notice notice-warning inline"><p>Your active theme is <code>' . esc_html( $theme ) . '</code> but the packaged layout was built on <code>' . esc_html( $expects ) . '</code>. It will still import, but switch themes first if you want an exact match.</p></div>';
		}

		echo '<p><strong>What gets replaced:</strong> ' . count( (array) $packaged['templates'] ) . ' templates, ' . count( (array) $packaged['parts'] ) . ' template parts, the navigation menu and your Global Styles. Anything replaced is backed up so you can undo it.</p>';

		echo '<p><label><input type="checkbox" name="garage_registry_look_front" value="1"> Also make the Garage page the site front page</label></p>';

		echo '<p class="submit"><button type="submit" name="garage_registry_look_apply" class="button button-primary" data-garage-registry-confirm="' . esc_attr( 'This overwrites your templates, header, footer and menu. Continue?' ) . '">Apply the Garage look</button>';

		if ( ! empty( $backup['items'] ) ) {
			echo ' <button type="submit" name="garage_registry_look_undo" class="button">Undo (from ' . esc_html( $backup['when'] ) . ')</button>';
		}

		echo '</p>';
	}

	// --------------------------------------------------------- maintenance
	// --------------------------------------------------- content structure
	echo '<hr><h2>Content structure</h2>';
	echo '<p>The fields themselves, meaning what a vehicle or a modification can hold, are installed once when the plugin is first activated, and an upgrade deliberately leaves them alone so it cannot trample a site in use. When a new version adds or changes a field, press this to bring yours up to date.</p>';

	$structure_version = get_option( 'garage_registry_structure_version' );

	if ( GARAGE_REGISTRY_VERSION === $structure_version ) {
		echo '<p><span class="dashicons dashicons-yes garage-registry-look-ok"></span> Your fields match version ' . esc_html( GARAGE_REGISTRY_VERSION ) . '.</p>';
	} else {
		echo '<div class="notice notice-warning inline"><p>Your fields were installed by ' . ( $structure_version ? 'version ' . esc_html( $structure_version ) : 'an earlier version' ) . ', and this plugin is ' . esc_html( GARAGE_REGISTRY_VERSION ) . '.</p></div>';
	}

	echo '<p class="submit"><button type="submit" name="garage_registry_look_structure" class="button button-primary">Update content structure</button></p>';
	echo '<p class="description">Adds and corrects fields; it never deletes your content. Retired fields are removed only after anything stored in them has been moved across.</p>';

	echo '<hr><h2>Display templates</h2>';
	echo '<p>The tables, grids and panels on the front end are drawn by Pod Templates, which are installed once when the plugin is first activated. Upgrading the plugin deliberately leaves them alone, so if a new version fixes or improves one, press this to pull the current versions in.</p>';

	$tpl_backup = get_option( 'garage_registry_look_tpl_backup', array() );

	echo '<p class="submit"><button type="submit" name="garage_registry_look_refresh" class="button button-primary">Update display templates</button>';

	if ( ! empty( $tpl_backup['items'] ) ) {
		echo ' <button type="submit" name="garage_registry_look_refresh_undo" class="button">Undo (from ' . esc_html( $tpl_backup['when'] ) . ')</button>';
	}

	echo '</p>';
	echo '<p class="description">Templates you have edited yourself will be overwritten. Anything changed is backed up first.</p>';

	echo '</form>';

	echo '</div>';
}
