<?php
/**
 * Plugin Name:       Smarfle Before & After
 * Plugin URI:        https://www.smarfle.com/features/integrations
 * Description:       Before and after photos from your real jobs on your website, filtered by service and city. You choose each photo in Smarfle; customer names and addresses are never shown. For US home service and local businesses with a Smarfle account.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Smarfle
 * Author URI:        https://www.smarfle.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smarfle-before-after
 *
 * @package Smarfle_Before_After
 */

defined( 'ABSPATH' ) || exit;

define( 'SMARFLE_BEFORE_AFTER_VERSION', '1.0.0' );
define( 'SMARFLE_BEFORE_AFTER_FILE', __FILE__ );
define( 'SMARFLE_BEFORE_AFTER_DIR', __DIR__ );

// The shared Smarfle core (one connection for every Smarfle plugin on the site; the newest copy loads).
require_once __DIR__ . '/includes/core/loader.php';
smarfle_core_register( '1.3.4', __DIR__ . '/includes/core', plugins_url( 'includes/core', __FILE__ ) );

require_once __DIR__ . '/includes/class-smarfle-before-after.php';
add_action( 'plugins_loaded', array( 'Smarfle_Before_After', 'init' ) );

/**
 * Deactivated and no other Smarfle plugin left active: stop the shared background jobs (the connection is kept, so
 * turning a Smarfle plugin back on needs no new connection).
 */
function smarfle_before_after_deactivate() {
	foreach ( (array) get_option( 'active_plugins', array() ) as $smarfle_plugin ) {
		if ( 0 === strpos( (string) $smarfle_plugin, 'smarfle-' ) && plugin_basename( __FILE__ ) !== $smarfle_plugin ) {
			return;
		}
	}
	wp_clear_scheduled_hook( 'smarfle_weekly_refresh' );
	wp_clear_scheduled_hook( 'smarfle_retry_queue' );
}
register_deactivation_hook( __FILE__, 'smarfle_before_after_deactivate' );
