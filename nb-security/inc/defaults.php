<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function nbsec_default_settings() {
	return array(
		'login_limit_enabled'   => 1,
		'login_max_attempts'    => 5,
		'login_lockout_minutes' => 30,
		'hide_login_enabled'    => 0,
		'hide_login_slug'       => 'secret-login',
		'disable_xmlrpc'        => 1,
		'disable_file_edit'     => 1,
		'remove_wp_version'     => 1,
		'block_user_enum'       => 1,
		'disable_rest_users'    => 1,
		'remove_comments'       => 0,
		'remove_registration'   => 0,
	);
}

function nbsec_get_settings() {
	$saved = get_option( NBSEC_OPTION, array() );
	return wp_parse_args( $saved, nbsec_default_settings() );
}

function nbsec_get( $key ) {
	$s = nbsec_get_settings();
	return isset( $s[ $key ] ) ? $s[ $key ] : null;
}
