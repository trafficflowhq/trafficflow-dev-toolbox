<?php
/**
 * The mail log in wp-admin: Tools → Mail Log.
 *
 * @package TrafficFlowMailLog
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Register the post type that holds the log, while the mail log runs. Nobody creates entries by hand.
 *
 * @return void
 */
function trafficflow_mail_log_register_post_type() {
	if ( 'off' === trafficflow_mail_log_mode() ) {
		return;
	}

	$capability = trafficflow_mail_log_capability();
	register_post_type(
		TRAFFICFLOW_MAIL_LOG_POST_TYPE,
		[
			'labels'       => [
				'name'          => __( 'Mail Log', 'trafficflow-mail-log' ),
				'singular_name' => __( 'Mail', 'trafficflow-mail-log' ),
				'edit_item'     => __( 'Mail', 'trafficflow-mail-log' ),
				'search_items'  => __( 'Search mails', 'trafficflow-mail-log' ),
				'not_found'     => __( 'No mails logged.', 'trafficflow-mail-log' ),
			],
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => 'tools.php',
			'supports'     => [ 'title' ],
			'map_meta_cap' => true,
			'capabilities' => [
				'create_posts'         => 'do_not_allow',
				'edit_posts'           => $capability,
				'edit_others_posts'    => $capability,
				'edit_private_posts'   => $capability,
				'read_private_posts'   => $capability,
				'delete_posts'         => $capability,
				'delete_others_posts'  => $capability,
				'delete_private_posts' => $capability,
			],
		]
	);
}

/**
 * List columns: subject, recipients and date.
 *
 * @param array $columns Columns.
 * @return array
 */
function trafficflow_mail_log_columns( $columns ) {
	return [
		'cb'                  => $columns['cb'] ?? '',
		'title'               => __( 'Subject', 'trafficflow-mail-log' ),
		'trafficflow_mail_to' => __( 'Recipients', 'trafficflow-mail-log' ),
		'date'                => __( 'Date', 'trafficflow-mail-log' ),
	];
}

/**
 * List column with the recipients.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 * @return void
 */
function trafficflow_mail_log_column( $column, $post_id ) {
	if ( 'trafficflow_mail_to' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, '_trafficflow_mail_log_to', true ) );
	}
}

/**
 * Edit screen: no publish box, the mail in a meta box instead.
 *
 * @return void
 */
function trafficflow_mail_log_meta_boxes() {
	remove_meta_box( 'submitdiv', TRAFFICFLOW_MAIL_LOG_POST_TYPE, 'side' );
	add_meta_box(
		'trafficflow_mail_log_preview',
		__( 'Content', 'trafficflow-mail-log' ),
		'trafficflow_mail_log_preview',
		TRAFFICFLOW_MAIL_LOG_POST_TYPE,
		'normal'
	);
}

/**
 * The body to show: HTML as sent, plain text with line breaks.
 *
 * @param string $content Stored message.
 * @return string
 */
function trafficflow_mail_log_preview_body( $content ) {
	return false !== strpos( $content, '<' ) ? $content : nl2br( esc_html( $content ) );
}

/**
 * Meta box: recipients, headers, attachments, and the mail in a sandboxed iframe (no scripts, no forms).
 *
 * @param WP_Post $post Log entry.
 * @return void
 */
function trafficflow_mail_log_preview( $post ) {
	$attachments = (string) get_post_meta( $post->ID, '_trafficflow_mail_log_attachments', true );
	printf(
		'<p><strong>%1$s</strong> %2$s</p><p><strong>%3$s</strong></p><pre style="white-space:pre-wrap">%4$s</pre><p><strong>%5$s</strong> %6$s</p>',
		esc_html__( 'To:', 'trafficflow-mail-log' ),
		esc_html( (string) get_post_meta( $post->ID, '_trafficflow_mail_log_to', true ) ),
		esc_html__( 'Headers:', 'trafficflow-mail-log' ),
		esc_html( (string) get_post_meta( $post->ID, '_trafficflow_mail_log_headers', true ) ),
		esc_html__( 'Attachments:', 'trafficflow-mail-log' ),
		esc_html( '' !== $attachments ? $attachments : '–' )
	);
	printf(
		'<iframe sandbox title="%1$s" style="width:100%%;height:70vh;border:1px solid #ccd0d4;background:#fff" srcdoc="%2$s"></iframe>',
		esc_attr__( 'Mail preview', 'trafficflow-mail-log' ),
		esc_attr( trafficflow_mail_log_preview_body( $post->post_content ) )
	);
}
