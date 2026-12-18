<?php
/**
 * Which mode the mail log runs in.
 *
 * @package TrafficFlowMailLog
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * The mode for a configured value and an environment type.
 *
 * - block: store every mail and send none, or forward it to one inbox.
 * - log: send every mail as usual and store a copy.
 * - off: do nothing.
 *
 * A valid configured value wins. Without one, production is off and every other environment is blocked.
 *
 * @param string $configured  Value of TRAFFICFLOW_MAIL_LOG_MODE, empty when not set.
 * @param string $environment Result of wp_get_environment_type().
 * @return string block, log or off.
 */
function trafficflow_mail_log_resolve_mode( $configured, $environment ) {
	$configured = strtolower( trim( $configured ) );
	if ( in_array( $configured, [ 'block', 'log', 'off' ], true ) ) {
		return $configured;
	}

	return 'production' === $environment ? 'off' : 'block';
}

/**
 * The mode of this request, after the filter trafficflow_mail_log_mode.
 *
 * @return string block, log or off.
 */
function trafficflow_mail_log_mode() {
	$configured = defined( 'TRAFFICFLOW_MAIL_LOG_MODE' ) ? (string) TRAFFICFLOW_MAIL_LOG_MODE : '';
	$mode       = trafficflow_mail_log_resolve_mode( $configured, wp_get_environment_type() );

	/**
	 * Filters the mode of the mail log.
	 *
	 * @param string $mode block, log or off.
	 */
	$filtered = (string) apply_filters( 'trafficflow_mail_log_mode', $mode );

	return in_array( $filtered, [ 'block', 'log', 'off' ], true ) ? $filtered : 'block';
}

/**
 * The inbox that receives the mails of a blocked site, or an empty string.
 *
 * @return string
 */
function trafficflow_mail_log_redirect_to() {
	$address = defined( 'TRAFFICFLOW_MAIL_LOG_REDIRECT_TO' ) ? (string) TRAFFICFLOW_MAIL_LOG_REDIRECT_TO : '';

	/**
	 * Filters the inbox that receives the mails of a blocked site.
	 *
	 * @param string $address Email address, or an empty string to forward nothing.
	 */
	$address = (string) apply_filters( 'trafficflow_mail_log_redirect_to', $address );

	return is_email( $address ) ? $address : '';
}

/**
 * The capability that may read and delete the mail log.
 *
 * @return string
 */
function trafficflow_mail_log_capability() {
	$capability = class_exists( 'WooCommerce' ) ? 'manage_woocommerce' : 'manage_options';

	/**
	 * Filters the capability that may read and delete the mail log.
	 *
	 * @param string $capability Capability name.
	 */
	return (string) apply_filters( 'trafficflow_mail_log_capability', $capability );
}
