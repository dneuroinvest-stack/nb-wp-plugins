<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Disable XML-RPC entirely, including pingbacks.
 * xmlrpc_enabled alone leaves xmlrpc.php and pingbacks alive.
 */
add_filter( 'xmlrpc_enabled', 'nbsec_xmlrpc_filter' );
function nbsec_xmlrpc_filter( $enabled ) {
	return nbsec_get( 'disable_xmlrpc' ) ? false : $enabled;
}

add_filter( 'xmlrpc_methods', 'nbsec_strip_xmlrpc_methods' );
function nbsec_strip_xmlrpc_methods( $methods ) {
	return nbsec_get( 'disable_xmlrpc' ) ? array() : $methods;
}

add_action( 'init', 'nbsec_block_xmlrpc_request', 0 );
function nbsec_block_xmlrpc_request() {
	if ( ! nbsec_get( 'disable_xmlrpc' ) ) {
		return;
	}
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
		status_header( 403 );
		nocache_headers();
		exit;
	}
}

add_filter( 'wp_headers', 'nbsec_remove_xmlrpc_header' );
function nbsec_remove_xmlrpc_header( $headers ) {
	if ( nbsec_get( 'disable_xmlrpc' ) && isset( $headers['X-Pingback'] ) ) {
		unset( $headers['X-Pingback'] );
	}
	return $headers;
}

/**
 * Disable plugin/theme file editing from admin.
 * (We can't define() if already defined; we use a hook to enforce.)
 */
add_action( 'init', 'nbsec_disable_file_edit' );
function nbsec_disable_file_edit() {
	if ( nbsec_get( 'disable_file_edit' ) && ! defined( 'DISALLOW_FILE_EDIT' ) ) {
		define( 'DISALLOW_FILE_EDIT', true );
	}
}

/**
 * Remove WP version from frontend (generator meta, RSS, scripts).
 */
add_action( 'init', 'nbsec_remove_version' );
function nbsec_remove_version() {
	if ( ! nbsec_get( 'remove_wp_version' ) ) {
		return;
	}
	remove_action( 'wp_head', 'wp_generator' );
	add_filter( 'the_generator', '__return_empty_string' );
}

/**
 * Block ?author=N, ?author_name= and /author/username/ for visitors.
 */
add_action( 'template_redirect', 'nbsec_block_author_enum' );
function nbsec_block_author_enum() {
	if ( ! nbsec_get( 'block_user_enum' ) ) {
		return;
	}
	if ( is_admin() || is_user_logged_in() ) {
		return;
	}

	$author_query = isset( $_GET['author'] ) || isset( $_GET['author_name'] );
	$author_num   = isset( $_REQUEST['author'] ) && is_numeric( wp_unslash( $_REQUEST['author'] ) );
	if ( $author_query || $author_num || is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}

/**
 * Block REST API /wp/v2/users endpoint for non-logged-in users
 * (prevents the modern equivalent of author enumeration).
 */
add_filter( 'rest_endpoints', 'nbsec_restrict_rest_users' );
function nbsec_restrict_rest_users( $endpoints ) {
	if ( ! nbsec_get( 'disable_rest_users' ) || is_user_logged_in() ) {
		return $endpoints;
	}
	if ( isset( $endpoints['/wp/v2/users'] ) ) {
		unset( $endpoints['/wp/v2/users'] );
	}
	if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) ) {
		unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
}
