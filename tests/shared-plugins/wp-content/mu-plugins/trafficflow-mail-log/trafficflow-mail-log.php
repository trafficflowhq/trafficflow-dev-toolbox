<?php
/**
 * Plugin Name: TrafficFlow Mail Log
 * Description: Keeps test sites from mailing real people: outside production every mail is stored in Tools → Mail Log instead of being sent, and can be forwarded to one inbox. On production it can keep a copy of every mail sent.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: TrafficFlow
 * Author URI: https://trafficflow.ch/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: trafficflow-mail-log
 * Domain Path: /languages
 * Update URI: false
 *
 * @package TrafficFlowMailLog
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

if ( defined( 'TRAFFICFLOW_MAIL_LOG_VERSION' ) ) {
	return;
}

define( 'TRAFFICFLOW_MAIL_LOG_VERSION', '1.0.0' );
define( 'TRAFFICFLOW_MAIL_LOG_POST_TYPE', 'trafficflow_mail_log' );

require_once __DIR__ . '/includes/mode.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/smtp.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/purge.php';

add_action( 'init', 'trafficflow_mail_log_load_textdomain', 0 );
add_action( 'init', 'trafficflow_mail_log_register_post_type' );
add_action( 'init', 'trafficflow_mail_log_schedule_purge' );
add_action( 'trafficflow_mail_log_purge', 'trafficflow_mail_log_purge' );
add_filter( 'pre_wp_mail', 'trafficflow_mail_log_intercept', 1, 2 );
add_filter( 'wp_mail_smtp_options_get', 'trafficflow_mail_log_smtp_do_not_send', PHP_INT_MAX, 3 );
add_filter( 'wp_mail_smtp_queue_is_enabled', 'trafficflow_mail_log_smtp_queue', PHP_INT_MAX );
add_filter( 'wp_mail_smtp_mail_catcher_send_enqueue_email', 'trafficflow_mail_log_smtp_enqueue', PHP_INT_MAX );
add_filter( 'manage_' . TRAFFICFLOW_MAIL_LOG_POST_TYPE . '_posts_columns', 'trafficflow_mail_log_columns' );
add_action( 'manage_' . TRAFFICFLOW_MAIL_LOG_POST_TYPE . '_posts_custom_column', 'trafficflow_mail_log_column', 10, 2 );
add_action( 'add_meta_boxes_' . TRAFFICFLOW_MAIL_LOG_POST_TYPE, 'trafficflow_mail_log_meta_boxes' );

/**
 * Load the bundled translations, whether the plugin runs as a normal or a must-use plugin.
 *
 * @return void
 */
function trafficflow_mail_log_load_textdomain() {
	load_textdomain(
		'trafficflow-mail-log',
		__DIR__ . '/languages/trafficflow-mail-log-' . determine_locale() . '.mo'
	);
}
