<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Remove comments from the public site and from wp-admin.
 * Stored comments stay in the database.
 */

add_action( 'init', 'nbsec_remove_comment_support', 99 );
function nbsec_remove_comment_support() {
	if ( ! nbsec_get( 'remove_comments' ) ) {
		return;
	}
	foreach ( get_post_types() as $type ) {
		remove_post_type_support( $type, 'comments' );
		remove_post_type_support( $type, 'trackbacks' );
	}
}

add_filter( 'pre_option_default_comment_status', 'nbsec_force_comments_closed' );
add_filter( 'pre_option_default_ping_status', 'nbsec_force_comments_closed' );
function nbsec_force_comments_closed( $value ) {
	return nbsec_get( 'remove_comments' ) ? 'closed' : $value;
}

add_filter( 'comments_open', 'nbsec_comments_are_closed', 20 );
add_filter( 'pings_open', 'nbsec_comments_are_closed', 20 );
function nbsec_comments_are_closed( $open ) {
	return nbsec_get( 'remove_comments' ) ? false : $open;
}

add_filter( 'comments_array', 'nbsec_hide_existing_comments', 20 );
function nbsec_hide_existing_comments( $comments ) {
	return nbsec_get( 'remove_comments' ) ? array() : $comments;
}

add_filter( 'get_comments_number', 'nbsec_zero_comment_number', 20 );
function nbsec_zero_comment_number( $count ) {
	return nbsec_get( 'remove_comments' ) ? 0 : $count;
}

add_filter( 'wp_count_comments', 'nbsec_zero_comment_counts' );
function nbsec_zero_comment_counts( $counts ) {
	if ( ! nbsec_get( 'remove_comments' ) || ! is_object( $counts ) ) {
		return $counts;
	}
	foreach ( get_object_vars( $counts ) as $key => $value ) {
		if ( is_numeric( $value ) ) {
			$counts->$key = 0;
		}
	}
	return $counts;
}

add_filter( 'comments_template', 'nbsec_empty_comments_template', 20 );
function nbsec_empty_comments_template( $template ) {
	if ( ! nbsec_get( 'remove_comments' ) ) {
		return $template;
	}
	return NBSEC_PATH . 'inc/empty-comments.php';
}

add_filter( 'feed_links_show_comments_feed', 'nbsec_hide_comments_feed' );
function nbsec_hide_comments_feed( $show ) {
	return nbsec_get( 'remove_comments' ) ? false : $show;
}

add_action( 'template_redirect', 'nbsec_block_comment_feed' );
function nbsec_block_comment_feed() {
	if ( nbsec_get( 'remove_comments' ) && is_comment_feed() ) {
		nbsec_comments_not_found();
	}
}

add_action( 'init', 'nbsec_block_comment_post', 1 );
function nbsec_block_comment_post() {
	if ( ! nbsec_get( 'remove_comments' ) ) {
		return;
	}
	$script = isset( $_SERVER['SCRIPT_NAME'] ) ? wp_unslash( $_SERVER['SCRIPT_NAME'] ) : '';
	$uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	if ( basename( $script ) === 'wp-comments-post.php' || strpos( $uri, 'wp-comments-post.php' ) !== false ) {
		nbsec_comments_not_found();
	}
}

add_filter( 'preprocess_comment', 'nbsec_reject_new_comment' );
function nbsec_reject_new_comment( $commentdata ) {
	if ( nbsec_get( 'remove_comments' ) ) {
		nbsec_comments_not_found();
	}
	return $commentdata;
}

add_filter( 'rest_endpoints', 'nbsec_remove_comment_routes' );
function nbsec_remove_comment_routes( $endpoints ) {
	if ( ! nbsec_get( 'remove_comments' ) ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( strpos( $route, '/wp/v2/comments' ) === 0 ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
}

add_filter( 'rest_pre_insert_comment', 'nbsec_block_rest_comment' );
function nbsec_block_rest_comment( $prepared ) {
	if ( nbsec_get( 'remove_comments' ) ) {
		return new WP_Error(
			'nbsec_comments_disabled',
			__( 'Comments are closed.', 'nb-security' ),
			array( 'status' => 404 )
		);
	}
	return $prepared;
}

add_action( 'wp_enqueue_scripts', 'nbsec_dequeue_comment_reply', 100 );
function nbsec_dequeue_comment_reply() {
	if ( nbsec_get( 'remove_comments' ) ) {
		wp_dequeue_script( 'comment-reply' );
	}
}

add_action( 'admin_menu', 'nbsec_hide_comments_menu', 999 );
function nbsec_hide_comments_menu() {
	if ( nbsec_get( 'remove_comments' ) ) {
		remove_menu_page( 'edit-comments.php' );
	}
}

add_action( 'admin_init', 'nbsec_block_comments_screen' );
function nbsec_block_comments_screen() {
	if ( ! nbsec_get( 'remove_comments' ) ) {
		return;
	}
	global $pagenow;
	if ( in_array( $pagenow, array( 'edit-comments.php', 'comment.php' ), true ) ) {
		wp_safe_redirect( admin_url() );
		exit;
	}
}

add_action( 'wp_dashboard_setup', 'nbsec_remove_comments_widget' );
function nbsec_remove_comments_widget() {
	if ( nbsec_get( 'remove_comments' ) ) {
		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
	}
}

add_action( 'admin_bar_menu', 'nbsec_remove_comments_admin_bar', 999 );
function nbsec_remove_comments_admin_bar( $bar ) {
	if ( nbsec_get( 'remove_comments' ) ) {
		$bar->remove_node( 'comments' );
	}
}

add_action( 'add_meta_boxes', 'nbsec_remove_comment_metaboxes', 99 );
function nbsec_remove_comment_metaboxes() {
	if ( ! nbsec_get( 'remove_comments' ) ) {
		return;
	}
	foreach ( get_post_types() as $type ) {
		remove_meta_box( 'commentstatusdiv', $type, 'normal' );
		remove_meta_box( 'commentsdiv', $type, 'normal' );
		remove_meta_box( 'trackbacksdiv', $type, 'normal' );
	}
}

function nbsec_comments_not_found() {
	status_header( 404 );
	nocache_headers();
	wp_die( esc_html__( 'Comments are closed.', 'nb-security' ), '', array( 'response' => 404 ) );
}

/**
 * Close public self-registration. wp-admin user creation and password reset stay.
 */

add_filter( 'pre_option_users_can_register', 'nbsec_force_registration_off' );
function nbsec_force_registration_off( $value ) {
	return nbsec_get( 'remove_registration' ) ? '0' : $value;
}

add_filter( 'pre_option_woocommerce_enable_myaccount_registration', 'nbsec_force_woo_registration_off' );
add_filter( 'pre_option_woocommerce_enable_signup_and_login_from_checkout', 'nbsec_force_woo_registration_off' );
function nbsec_force_woo_registration_off( $value ) {
	return nbsec_get( 'remove_registration' ) ? 'no' : $value;
}

add_filter( 'woocommerce_checkout_registration_enabled', 'nbsec_disable_woo_checkout_registration' );
function nbsec_disable_woo_checkout_registration( $enabled ) {
	return nbsec_get( 'remove_registration' ) ? false : $enabled;
}

add_action( 'login_init', 'nbsec_block_register_action' );
function nbsec_block_register_action() {
	if ( ! nbsec_get( 'remove_registration' ) ) {
		return;
	}
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
	if ( 'register' === $action ) {
		status_header( 404 );
		nocache_headers();
		wp_die( esc_html__( 'Page not found.', 'nb-security' ), '', array( 'response' => 404 ) );
	}
}

add_filter( 'register', 'nbsec_hide_register_link' );
function nbsec_hide_register_link( $link ) {
	return nbsec_get( 'remove_registration' ) ? '' : $link;
}

add_filter( 'rest_pre_insert_user', 'nbsec_block_public_rest_registration' );
function nbsec_block_public_rest_registration( $prepared ) {
	if ( ! nbsec_get( 'remove_registration' ) ) {
		return $prepared;
	}
	if ( current_user_can( 'create_users' ) ) {
		return $prepared;
	}
	return new WP_Error(
		'nbsec_registration_disabled',
		__( 'Registration is closed.', 'nb-security' ),
		array( 'status' => 404 )
	);
}
