<?php
/**
 * Delete old entries: the log holds personal data.
 *
 * @package TrafficFlowMailLog
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Days an entry is kept.
 *
 * @return int
 */
function trafficflow_mail_log_retention_days() {
	/**
	 * Filters the number of days an entry is kept.
	 *
	 * @param int $days Days, at least 1.
	 */
	return max( 1, (int) apply_filters( 'trafficflow_mail_log_retention_days', 30 ) );
}

/**
 * Delete entries older than the retention period, in rounds of 100 and at most 1,000 per run.
 *
 * @return void
 */
function trafficflow_mail_log_purge() {
	for ( $round = 0; $round < 10; $round++ ) {
		$ids = get_posts(
			[
				'post_type'      => TRAFFICFLOW_MAIL_LOG_POST_TYPE,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 100,
				'date_query'     => [
					[ 'before' => trafficflow_mail_log_retention_days() . ' days ago' ],
				],
			]
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		if ( count( $ids ) < 100 ) {
			return;
		}
	}
}

/**
 * Schedule the daily purge while the mail log runs.
 *
 * @return void
 */
function trafficflow_mail_log_schedule_purge() {
	if ( 'off' !== trafficflow_mail_log_mode() && ! wp_next_scheduled( 'trafficflow_mail_log_purge' ) ) {
		wp_schedule_event( time(), 'daily', 'trafficflow_mail_log_purge' );
	}
}
