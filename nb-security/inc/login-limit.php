<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Get the real client IP, accounting for Hostinger's proxy/LiteSpeed setup.
 */
function nbsec_get_ip() {
	$keys = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' );
	foreach ( $keys as $k ) {
		if ( ! empty( $_SERVER[ $k ] ) ) {
			$ip = explode( ',', $_SERVER[ $k ] )[0];
			$ip = trim( $ip );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
	}
	return '0.0.0.0';
}

function nbsec_ip_key( $ip ) {
	return 'nbsec_login_' . md5( $ip );
}

function nbsec_lockout_key( $ip ) {
	return 'nbsec_lock_' . md5( $ip );
}

/**
 * Block login attempt if IP is locked out.
 */
add_filter( 'authenticate', 'nbsec_check_lockout', 30, 3 );
function nbsec_check_lockout( $user, $username, $password ) {
	if ( ! nbsec_get( 'login_limit_enabled' ) ) {
		return $user;
	}
	if ( empty( $username ) ) {
		return $user;
	}

	$ip = nbsec_get_ip();
	if ( get_transient( nbsec_lockout_key( $ip ) ) ) {
		$minutes = intval( nbsec_get( 'login_lockout_minutes' ) );
		return new WP_Error(
			'nbsec_locked',
			sprintf(
				/* translators: %d: minutes */
				__( '<strong>Too many failed login attempts.</strong> Please try again in %d minutes.', 'nb-security' ),
				$minutes
			)
		);
	}
	return $user;
}

/**
 * Count failed attempts.
 */
add_action( 'wp_login_failed', 'nbsec_record_failed_login' );
function nbsec_record_failed_login( $username ) {
	if ( ! nbsec_get( 'login_limit_enabled' ) ) {
		return;
	}

	$ip      = nbsec_get_ip();
	$key     = nbsec_ip_key( $ip );
	$max     = intval( nbsec_get( 'login_max_attempts' ) );
	$minutes = intval( nbsec_get( 'login_lockout_minutes' ) );
	$count   = (int) get_transient( $key );
	$count++;

	set_transient( $key, $count, $minutes * MINUTE_IN_SECONDS );

	if ( $count >= $max ) {
		set_transient( nbsec_lockout_key( $ip ), 1, $minutes * MINUTE_IN_SECONDS );
		delete_transient( $key );

		// Log it for the admin dashboard.
		nbsec_log_lockout( $ip, $username );
	}
}

/**
 * Clear counters on successful login.
 */
add_action( 'wp_login', 'nbsec_clear_attempts', 10, 2 );
function nbsec_clear_attempts( $user_login, $user ) {
	$ip = nbsec_get_ip();
	delete_transient( nbsec_ip_key( $ip ) );
	delete_transient( nbsec_lockout_key( $ip ) );
}

/**
 * Keep a small rolling log of lockouts (last 20).
 */
function nbsec_log_lockout( $ip, $username ) {
	$log   = get_option( 'nbsec_lockout_log', array() );
	$log[] = array(
		'time'     => time(),
		'ip'       => $ip,
		'username' => substr( $username, 0, 60 ),
	);
	if ( count( $log ) > 20 ) {
		$log = array_slice( $log, -20 );
	}
	update_option( 'nbsec_lockout_log', $log, false );
}
