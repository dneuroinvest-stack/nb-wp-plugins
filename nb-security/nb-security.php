<?php
/**
 * Plugin Name:       NB Security
 * Plugin URI:        https://nbenveniste.gr
 * Description:       Lightweight security hardening: limit login attempts, hide login URL, disable XML-RPC, block user enumeration, remove comments and public registration. No third-party calls, no telemetry.
 * Version:           1.1.0
 * Author:            Nikolaos Benveniste
 * Author URI:        https://nbenveniste.gr
 * License:           GPL-2.0-or-later
 * Text Domain:       nb-security
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NBSEC_VERSION', '1.1.0' );
define( 'NBSEC_PATH', plugin_dir_path( __FILE__ ) );
define( 'NBSEC_URL', plugin_dir_url( __FILE__ ) );
define( 'NBSEC_OPTION', 'nbsec_settings' );

require_once NBSEC_PATH . 'inc/defaults.php';
require_once NBSEC_PATH . 'inc/login-limit.php';
require_once NBSEC_PATH . 'inc/hide-login.php';
require_once NBSEC_PATH . 'inc/hardening.php';
require_once NBSEC_PATH . 'inc/public.php';
require_once NBSEC_PATH . 'inc/admin.php';

register_activation_hook( __FILE__, 'nbsec_activate' );
register_deactivation_hook( __FILE__, 'nbsec_deactivate' );

function nbsec_activate() {
	$existing = get_option( NBSEC_OPTION );
	if ( ! $existing ) {
		add_option( NBSEC_OPTION, nbsec_default_settings() );
	}
	flush_rewrite_rules();
}

function nbsec_deactivate() {
	flush_rewrite_rules();
}
