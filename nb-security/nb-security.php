<?php
/**
 * Plugin Name:       NB Security
 * Plugin URI:        https://github.com/dneuroinvest-stack/nb-wp-plugins
 * Description:       Lightweight security hardening: login attempt limiting, XML-RPC off, user enumeration blocked, security headers, generator removed. No third-party calls, no telemetry.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Nikolaos Benveniste
 * Author URI:        https://nbenveniste.gr/
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       nb-security
 */

defined( 'ABSPATH' ) || exit;

define( 'NB_SEC_VERSION', '1.1.0' );
define( 'NB_SEC_OPTION', 'nb_security_settings' );

/**
 * Default settings.
 *
 * @return array
 */
function nb_sec_defaults() {
	return array(
		'limit_login'       => 1,
		'max_attempts'      => 5,
		'lockout_minutes'   => 15,
		'disable_xmlrpc'    => 1,
		'block_enumeration' => 1,
		'security_headers'  => 1,
		'remove_generator'  => 1,
	);
}

/**
 * Current settings.
 *
 * @return array
 */
function nb_sec_settings() {
	$saved = get_option( NB_SEC_OPTION, array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), nb_sec_defaults() );
}

/**
 * Visitor IP address.
 *
 * @return string
 */
function nb_sec_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}

/**
 * Transient key for the current visitor.
 *
 * @return string
 */
function nb_sec_fail_key() {
	return 'nb_sec_fail_' . md5( nb_sec_client_ip() );
}

/**
 * Block authentication while the visitor is locked out.
 *
 * @param null|WP_User|WP_Error $user     User or error.
 * @param string                $username Username.
 * @param string                $password Password.
 * @return null|WP_User|WP_Error
 */
function nb_sec_check_lockout( $user, $username, $password ) {
	$settings = nb_sec_settings();

	if ( empty( $settings['limit_login'] ) || '' === (string) $username ) {
		return $user;
	}

	$data = get_transient( nb_sec_fail_key() );

	if ( is_array( $data ) && ! empty( $data['count'] ) && (int) $data['count'] >= (int) $settings['max_attempts'] ) {
		return new WP_Error(
			'nb_sec_locked',
			sprintf(
				/* translators: %d: minutes */
				__( 'Πολλές αποτυχημένες προσπάθειες. Δοκίμασε ξανά σε %d λεπτά.', 'nb-security' ),
				(int) $settings['lockout_minutes']
			)
		);
	}

	return $user;
}
add_filter( 'authenticate', 'nb_sec_check_lockout', 30, 3 );

/**
 * Count a failed login.
 *
 * @param string $username Attempted username.
 */
function nb_sec_record_failure( $username ) {
	$settings = nb_sec_settings();

	if ( empty( $settings['limit_login'] ) ) {
		return;
	}

	$key   = nb_sec_fail_key();
	$data  = get_transient( $key );
	$count = is_array( $data ) && isset( $data['count'] ) ? (int) $data['count'] : 0;

	set_transient(
		$key,
		array(
			'count' => $count + 1,
			'last'  => time(),
		),
		(int) $settings['lockout_minutes'] * MINUTE_IN_SECONDS
	);
}
add_action( 'wp_login_failed', 'nb_sec_record_failure' );

/**
 * Clear the counter after a successful login.
 */
function nb_sec_clear_failures() {
	delete_transient( nb_sec_fail_key() );
}
add_action( 'wp_login', 'nb_sec_clear_failures' );

/**
 * Disable XML-RPC and the pingback header.
 */
function nb_sec_disable_xmlrpc() {
	$settings = nb_sec_settings();

	if ( empty( $settings['disable_xmlrpc'] ) ) {
		return;
	}

	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter(
		'wp_headers',
		function ( $headers ) {
			unset( $headers['X-Pingback'] );
			return $headers;
		}
	);
}
add_action( 'init', 'nb_sec_disable_xmlrpc' );

/**
 * Block ?author=N enumeration for guests.
 */
function nb_sec_block_author_scan() {
	$settings = nb_sec_settings();

	if ( empty( $settings['block_enumeration'] ) || is_admin() || is_user_logged_in() ) {
		return;
	}

	if ( isset( $_GET['author'] ) && '' !== (string) $_GET['author'] ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'nb_sec_block_author_scan' );

/**
 * Remove the users endpoints from the public REST API.
 *
 * @param array $endpoints REST endpoints.
 * @return array
 */
function nb_sec_block_rest_users( $endpoints ) {
	$settings = nb_sec_settings();

	if ( empty( $settings['block_enumeration'] ) || is_user_logged_in() ) {
		return $endpoints;
	}

	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
			unset( $endpoints[ $route ] );
		}
	}

	return $endpoints;
}
add_filter( 'rest_endpoints', 'nb_sec_block_rest_users' );

/**
 * Send basic security headers on the front end.
 */
function nb_sec_send_headers() {
	$settings = nb_sec_settings();

	if ( empty( $settings['security_headers'] ) || is_admin() || headers_sent() ) {
		return;
	}

	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: geolocation=(), microphone=(), camera=()' );
}
add_action( 'send_headers', 'nb_sec_send_headers' );

/**
 * Remove the WordPress version from the head and feeds.
 */
function nb_sec_remove_generator() {
	$settings = nb_sec_settings();

	if ( empty( $settings['remove_generator'] ) ) {
		return;
	}

	remove_action( 'wp_head', 'wp_generator' );
	add_filter( 'the_generator', '__return_empty_string' );
}
add_action( 'init', 'nb_sec_remove_generator' );

/**
 * Sanitize settings.
 *
 * @param array $input Raw input.
 * @return array
 */
function nb_sec_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = nb_sec_defaults();

	foreach ( array( 'limit_login', 'disable_xmlrpc', 'block_enumeration', 'security_headers', 'remove_generator' ) as $flag ) {
		$out[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
	}

	$out['max_attempts']    = max( 3, min( 20, absint( $input['max_attempts'] ?? 5 ) ) );
	$out['lockout_minutes'] = max( 5, min( 1440, absint( $input['lockout_minutes'] ?? 15 ) ) );

	return $out;
}

/**
 * Admin page.
 */
function nb_sec_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$saved = false;

	if ( isset( $_POST['nb_sec_save'] ) ) {
		check_admin_referer( 'nb_sec_save' );
		update_option( NB_SEC_OPTION, nb_sec_sanitize( wp_unslash( $_POST['nb_sec'] ?? array() ) ) );
		$saved = true;
	}

	$s = nb_sec_settings();
	?>
	<div class="wrap">
		<h1>NB Security</h1>

		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p>Οι ρυθμίσεις αποθηκεύτηκαν.</p></div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'nb_sec_save' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Προστασία σύνδεσης</th>
					<td>
						<label><input type="checkbox" name="nb_sec[limit_login]" value="1" <?php checked( 1, (int) $s['limit_login'] ); ?>> Κλείδωμα μετά από επαναλαμβανόμενες αποτυχίες</label>
						<p>
							<label>Μέγιστες προσπάθειες: <input class="small-text" type="number" name="nb_sec[max_attempts]" value="<?php echo esc_attr( (int) $s['max_attempts'] ); ?>" min="3" max="20"></label>
							&nbsp;
							<label>Κλείδωμα (λεπτά): <input class="small-text" type="number" name="nb_sec[lockout_minutes]" value="<?php echo esc_attr( (int) $s['lockout_minutes'] ); ?>" min="5" max="1440"></label>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">XML-RPC</th>
					<td><label><input type="checkbox" name="nb_sec[disable_xmlrpc]" value="1" <?php checked( 1, (int) $s['disable_xmlrpc'] ); ?>> Απενεργοποίηση XML-RPC και pingback</label></td>
				</tr>
				<tr>
					<th scope="row">Απαρίθμηση χρηστών</th>
					<td><label><input type="checkbox" name="nb_sec[block_enumeration]" value="1" <?php checked( 1, (int) $s['block_enumeration'] ); ?>> Απόκρυψη <code>?author=N</code> και της δημόσιας λίστας χρηστών στο REST API</label></td>
				</tr>
				<tr>
					<th scope="row">Κεφαλίδες ασφαλείας</th>
					<td><label><input type="checkbox" name="nb_sec[security_headers]" value="1" <?php checked( 1, (int) $s['security_headers'] ); ?>> X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy</label></td>
				</tr>
				<tr>
					<th scope="row">Έκδοση WordPress</th>
					<td><label><input type="checkbox" name="nb_sec[remove_generator]" value="1" <?php checked( 1, (int) $s['remove_generator'] ); ?>> Αφαίρεση της έκδοσης από το <code>&lt;head&gt;</code> και τα feeds</label></td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" name="nb_sec_save" class="button button-primary">Αποθήκευση</button>
			</p>
		</form>

		<p class="description">Το κλείδωμα μετράει ανά IP· πίσω από CDN ή reverse proxy χρειάζεται σωστή ρύθμιση της πραγματικής IP.</p>
	</div>
	<?php
}

add_action( 'admin_menu', function () {
	add_options_page( 'NB Security', 'NB Security', 'manage_options', 'nb-security', 'nb_sec_render_page' );
} );
