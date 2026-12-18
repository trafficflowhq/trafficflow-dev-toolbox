<?php
/**
 * WP Mail SMTP sends its queue with every pre_wp_mail filter removed. While the mail log blocks, its own
 * «Do not send» stays on and its queue stays off, except for a mail the log forwards.
 *
 * @package TrafficFlowMailLog
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Whether WP Mail SMTP must not send right now.
 *
 * @return bool
 */
function trafficflow_mail_log_smtp_locked() {
	return 'block' === trafficflow_mail_log_mode() && empty( $GLOBALS['trafficflow_mail_log_forwarding'] );
}

/**
 * WP Mail SMTP's «Do not send» reads as on while the mail log blocks.
 *
 * @param mixed  $value Option value.
 * @param string $group Option group.
 * @param string $key   Option key.
 * @return mixed
 */
function trafficflow_mail_log_smtp_do_not_send( $value, $group, $key ) {
	if ( 'general' === $group && 'do_not_send' === $key && trafficflow_mail_log_smtp_locked() ) {
		return true;
	}

	return $value;
}

/**
 * WP Mail SMTP's queue stays off while the mail log blocks.
 *
 * @param bool $enabled Whether the queue is enabled.
 * @return bool
 */
function trafficflow_mail_log_smtp_queue( $enabled ) {
	return $enabled && 'block' !== trafficflow_mail_log_mode();
}

/**
 * WP Mail SMTP enqueues nothing while the mail log blocks.
 *
 * @param bool $enqueue Whether to enqueue the mail.
 * @return bool
 */
function trafficflow_mail_log_smtp_enqueue( $enqueue ) {
	return $enqueue && 'block' !== trafficflow_mail_log_mode();
}
