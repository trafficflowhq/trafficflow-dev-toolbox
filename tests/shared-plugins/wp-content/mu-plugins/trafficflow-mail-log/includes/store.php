<?php
/**
 * Store, block and forward mails.
 *
 * @package TrafficFlowMailLog
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * The header lines of a mail as one string.
 *
 * @param string|string[] $headers Headers as wp_mail() gets them.
 * @return string
 */
function trafficflow_mail_log_headers_text( $headers ) {
	return is_array( $headers ) ? implode( "\n", $headers ) : (string) $headers;
}

/**
 * The post that stores one mail.
 *
 * @param array $atts wp_mail() arguments: to, subject, message, headers, attachments.
 * @return array Arguments for wp_insert_post().
 */
function trafficflow_mail_log_entry( array $atts ) {
	$attachments = array_map( 'basename', (array) ( $atts['attachments'] ?? [] ) );

	return [
		'post_type'    => TRAFFICFLOW_MAIL_LOG_POST_TYPE,
		'post_status'  => 'private',
		'post_title'   => wp_strip_all_tags( (string) ( $atts['subject'] ?? '' ) ),
		'post_content' => (string) ( $atts['message'] ?? '' ),
		'meta_input'   => [
			'_trafficflow_mail_log_to'          => implode( ', ', (array) ( $atts['to'] ?? [] ) ),
			'_trafficflow_mail_log_headers'     => trafficflow_mail_log_headers_text( $atts['headers'] ?? '' ),
			'_trafficflow_mail_log_attachments' => implode( ', ', $attachments ),
		],
	];
}

/**
 * The headers of a forwarded mail: without Cc and Bcc, so only the one inbox gets it.
 *
 * @param string|string[] $headers Headers as wp_mail() gets them.
 * @return string[]
 */
function trafficflow_mail_log_forward_headers( $headers ) {
	$lines = preg_split( "/\r\n|\n|\r/", trafficflow_mail_log_headers_text( $headers ) );

	return array_values(
		array_filter(
			(array) $lines,
			function ( $line ) {
				return '' !== trim( $line ) && ! preg_match( '/^\s*(cc|bcc)\s*:/i', $line );
			}
		)
	);
}

/**
 * The subject of a forwarded mail names the original recipients.
 *
 * @param string|string[] $to      Original recipients.
 * @param string          $subject Original subject.
 * @return string
 */
function trafficflow_mail_log_forward_subject( $to, $subject ) {
	return '[' . implode( ', ', (array) $to ) . '] ' . $subject;
}

/**
 * Store a mail in the log, keeping its HTML as it was sent.
 *
 * @param array $atts wp_mail() arguments.
 * @return int Post ID, 0 on failure.
 */
function trafficflow_mail_log_store( array $atts ) {
	$kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	kses_remove_filters();
	$id = wp_insert_post( trafficflow_mail_log_entry( $atts ) );
	if ( $kses ) {
		kses_init_filters();
	}

	return is_int( $id ) ? $id : 0;
}

/**
 * Handle every mail before wp_mail() sends it.
 *
 * Mode block: store the mail and report success without sending it, or forward it to the inbox of
 * TRAFFICFLOW_MAIL_LOG_REDIRECT_TO. Mode log: store a copy and let wp_mail() send it. Mode off: nothing.
 *
 * @param null|bool $pre  Short-circuit value from earlier filters.
 * @param array     $atts wp_mail() arguments.
 * @return null|bool
 */
function trafficflow_mail_log_intercept( $pre, $atts ) {
	$mode = trafficflow_mail_log_mode();
	if ( 'off' === $mode || ! empty( $GLOBALS['trafficflow_mail_log_forwarding'] ) ) {
		return $pre;
	}

	trafficflow_mail_log_store( (array) $atts );

	if ( 'log' === $mode ) {
		return $pre;
	}

	$inbox = trafficflow_mail_log_redirect_to();
	if ( '' === $inbox ) {
		return true;
	}

	return trafficflow_mail_log_forward(
		$inbox,
		trafficflow_mail_log_forward_subject( $atts['to'] ?? [], (string) ( $atts['subject'] ?? '' ) ),
		(string) ( $atts['message'] ?? '' ),
		trafficflow_mail_log_forward_headers( $atts['headers'] ?? '' ),
		$atts['attachments'] ?? []
	);
}

/**
 * Send one mail past the block, to the forwarding inbox.
 *
 * @param string          $to          Inbox.
 * @param string          $subject     Subject.
 * @param string          $message     Message body.
 * @param string[]        $headers     Headers.
 * @param string|string[] $attachments Attachment paths.
 * @return bool Whether wp_mail() sent the mail.
 */
function trafficflow_mail_log_forward( $to, $subject, $message, $headers, $attachments ) {
	$GLOBALS['trafficflow_mail_log_forwarding'] = true;
	$sent                                       = wp_mail( $to, $subject, $message, $headers, $attachments );
	$GLOBALS['trafficflow_mail_log_forwarding'] = false;

	return $sent;
}
