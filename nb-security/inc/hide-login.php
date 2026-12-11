<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Hide wp-login.php behind a custom slug.
 * Visits to /wp-login.php and /wp-admin (for non-logged-in users) get 404'd.
 * Visits to /{custom-slug} serve the login form.
 */

function nbsec_login_slug() {
	$slug = nbsec_get( 'hide_login_slug' );
	$slug = sanitize_title( $slug );
	return $slug ? $slug : 'secret-login';
}

function nbsec_hide_login_active() {
	return (bool) nbsec_get( 'hide_login_enabled' );
}

/**
 * Detect the request and route accordingly.
 */
add_action( 'init', 'nbsec_handle_login_routing', 1 );
function nbsec_handle_login_routing() {
	if ( ! nbsec_hide_login_active() ) {
		return;
	}
	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$request = wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
	$request = $request ? trim( $request, '/' ) : '';
	$slug    = nbsec_login_slug();

	// /{slug} -> serve login.
	if ( $request === $slug ) {
		$_SERVER['REQUEST_URI'] = '/wp-login.php' . ( ! empty( $_SERVER['QUERY_STRING'] ) ? '?' . $_SERVER['QUERY_STRING'] : '' );
		require ABSPATH . 'wp-login.php';
		exit;
	}

	// Block direct /wp-login.php access (except logout confirmation and POST submissions from the hidden slug).
	if ( strpos( $request, 'wp-login.php' ) !== false ) {
		// Allow legitimate logout, password reset confirmations, and form posts.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : '';
		if ( in_array( $action, array( 'logout', 'rp', 'resetpass', 'postpass' ), true ) ) {
			return;
		}
		// Allow form POST submissions (login form posting to wp-login.php).
		if ( ! empty( $_POST ) ) {
			return;
		}
		nbsec_block_login_access();
	}

	// Block /wp-admin for non-logged-in users.
	if ( strpos( $request, 'wp-admin' ) !== false && ! is_user_logged_in() ) {
		// Allow admin-ajax.php and admin-post.php (used by frontend forms).
		if ( strpos( $request, 'admin-ajax.php' ) !== false || strpos( $request, 'admin-post.php' ) !== false ) {
			return;
		}
		nbsec_block_login_access();
	}
}

function nbsec_block_login_access() {
	status_header( 404 );
	nocache_headers();
	wp_die( __( 'Page not found.', 'nb-security' ), 404, array( 'response' => 404 ) );
}

/**
 * Rewrite login URLs throughout WP to use the custom slug.
 */
add_filter( 'site_url', 'nbsec_filter_login_url', 10, 4 );
add_filter( 'network_site_url', 'nbsec_filter_login_url', 10, 3 );
add_filter( 'wp_redirect', 'nbsec_filter_login_url', 10, 2 );

function nbsec_filter_login_url( $url, $path = '', $scheme = null, $blog_id = null ) {
	if ( ! nbsec_hide_login_active() ) {
		return $url;
	}
	if ( strpos( $url, 'wp-login.php' ) !== false ) {
		$slug = nbsec_login_slug();
		$url  = str_replace( 'wp-login.php', $slug, $url );
	}
	return $url;
}
