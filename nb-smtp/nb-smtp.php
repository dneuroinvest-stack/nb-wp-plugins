<?php
/**
 * Plugin Name:       NB SMTP
 * Plugin URI:        https://nbenveniste.gr
 * Description:       Lightweight SMTP for WordPress. Routes wp_mail() through your SMTP server using WordPress's bundled PHPMailer — no third-party libraries, minimal overhead. Configure via a settings page or via wp-config constants.
 * Version:           1.0.0
 * Author:            Nikolaos Benveniste
 * Author URI:        https://nbenveniste.gr
 * License:           GPL-2.0-or-later
 * Text Domain:       nb-smtp
 *
 * @package NB_SMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NB_SMTP_PLUGIN_VERSION', '1.0.0' );
define( 'NB_SMTP_OPTION', 'nb_smtp_settings' );

/**
 * Resolve a setting: wp-config constant wins over the DB option.
 *
 * Constant names: NB_SMTP_HOST, NB_SMTP_PORT, NB_SMTP_SECURE, NB_SMTP_USER,
 * NB_SMTP_PASS, NB_SMTP_FROM, NB_SMTP_FROM_NAME.
 *
 * @param string $key   Setting key (host, port, secure, user, pass, from, from_name).
 * @param mixed  $default Fallback.
 * @return mixed
 */
function nb_smtp_get( $key, $default = '' ) {
	$const = 'NB_SMTP_' . strtoupper( $key );
	if ( defined( $const ) ) {
		return constant( $const );
	}
	$opts = get_option( NB_SMTP_OPTION, array() );
	return isset( $opts[ $key ] ) && '' !== $opts[ $key ] ? $opts[ $key ] : $default;
}

/**
 * Is a given key locked by a wp-config constant?
 *
 * @param string $key Setting key.
 * @return bool
 */
function nb_smtp_is_const( $key ) {
	return defined( 'NB_SMTP_' . strtoupper( $key ) );
}

/**
 * Configure WordPress's PHPMailer to send via SMTP.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer The mailer (by reference).
 */
function nb_smtp_configure( $phpmailer ) {
	$host = nb_smtp_get( 'host' );
	$user = nb_smtp_get( 'user' );
	$pass = nb_smtp_get( 'pass' );

	// Nothing configured — leave WordPress on its default mailer.
	if ( ! $host || ! $user || ! $pass ) {
		return;
	}

	$phpmailer->isSMTP();
	$phpmailer->Host       = $host;
	$phpmailer->SMTPAuth   = true;
	$phpmailer->Username   = $user;
	$phpmailer->Password   = $pass;
	$phpmailer->Port       = (int) nb_smtp_get( 'port', 465 );
	$phpmailer->SMTPSecure = nb_smtp_get( 'secure', 'ssl' );

	$from = nb_smtp_get( 'from' );
	if ( $from ) {
		$from_name = nb_smtp_get( 'from_name', get_bloginfo( 'name' ) );
		$phpmailer->setFrom( $from, $from_name );
	}
}
add_action( 'phpmailer_init', 'nb_smtp_configure' );

/**
 * Align the From address/name with the authenticated mailbox (deliverability).
 */
add_filter( 'wp_mail_from', function ( $email ) {
	$from = nb_smtp_get( 'from' );
	return $from ? $from : $email;
} );
add_filter( 'wp_mail_from_name', function ( $name ) {
	$from_name = nb_smtp_get( 'from_name' );
	return $from_name ? $from_name : $name;
} );

require_once plugin_dir_path( __FILE__ ) . 'admin-page.php';
