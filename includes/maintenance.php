<?php
/**
 * Maintenance page.
 *
 * Lists the admin-only maintenance tools as links that carry a nonce, so a tool only runs from a click on this page
 * (or from a link made here), never from a bare typed or forwarded address.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', 'garage_registry_maintenance_menu', 70 );

/**
 * Register the Maintenance screen under The Garage.
 *
 * @return void
 */
function garage_registry_maintenance_menu() {
	add_submenu_page(
		'edit.php?post_type=vehicle',
		'Garage Maintenance',
		'Maintenance',
		'manage_options',
		'garage-registry-maintenance',
		'garage_registry_maintenance_page'
	);
}

/**
 * A nonce-protected link to one of the maintenance tools.
 *
 * @param string               $action The admin_post action (garage_registry_wx or garage_registry_retitle_media).
 * @param array<string,string> $args   Extra query arguments for the tool.
 * @return string URL with a nonce; escape it with esc_url() when printing.
 */
function garage_registry_maintenance_url( $action, $args = array() ) {
	$args['action'] = $action;

	return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'garage_registry_tools' );
}

/**
 * Print the Maintenance screen.
 *
 * @return void
 */
function garage_registry_maintenance_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	?>
	<div class="wrap">
	<h1>Garage Maintenance</h1>
	<p>These tools answer with plain data in a new tab. Each link carries a one-time security token, so reload this page to get fresh links if one says it has expired.</p>

	<h2>Media library titles</h2>
	<p>Re-titles existing media from the file name, in place of the camera's EXIF title. Start with the dry run: it changes nothing and shows what would be renamed.</p>
	<p>
		<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( garage_registry_maintenance_url( 'garage_registry_retitle_media' ) ); ?>">Dry run</a>
		<a class="button button-primary" target="_blank" rel="noopener" href="<?php echo esc_url( garage_registry_maintenance_url( 'garage_registry_retitle_media', array( 'garage_registry_go' => '1' ) ) ); ?>">Re-title the media</a>
	</p>

	<?php if ( function_exists( 'garage_registry_wx_tool' ) ) { ?>
	<h2>Timeslip weather</h2>
	<p>Fills the blank Temp and Density Altitude readings on timeslips from the weather lookup, 40 timeslips at a time (run it again for the next batch). Start with the dry run: it changes nothing and shows what would be filled.</p>
	<p>
		<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( garage_registry_maintenance_url( 'garage_registry_wx', array( 'garage_registry_tool' => 'fill' ) ) ); ?>">Dry run</a>
		<a class="button button-primary" target="_blank" rel="noopener" href="<?php echo esc_url( garage_registry_maintenance_url( 'garage_registry_wx', array( 'garage_registry_tool' => 'fill', 'garage_registry_go' => '1' ) ) ); ?>">Fill the blanks</a>
	</p>
	<p>The next link also rewrites readings that were typed in by hand, on every timeslip it fills. Use it only when you want the lookup to replace them.</p>
	<p>
		<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( garage_registry_maintenance_url( 'garage_registry_wx', array( 'garage_registry_tool' => 'fill', 'garage_registry_go' => '1', 'garage_registry_all' => '1' ) ) ); ?>">Fill and overwrite</a>
	</p>
	<p>To check the lookup against the readings you entered by hand, compare the first 25 timeslips. In the address of that link, <code>garage_registry_skip</code> and <code>garage_registry_limit</code> pick the batch.</p>
	<p>
		<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( garage_registry_maintenance_url( 'garage_registry_wx', array( 'garage_registry_tool' => 'compare' ) ) ); ?>">Compare with the lookup</a>
	</p>
	<?php } ?>
	</div>
	<?php
}
