<?php
/**
 * NB SMTP — admin settings page.
 *
 * @package NB_SMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the settings page under Settings.
 */
function nb_smtp_admin_menu() {
	add_options_page(
		__( 'NB SMTP', 'nb-smtp' ),
		__( 'NB SMTP', 'nb-smtp' ),
		'manage_options',
		'nb-smtp',
		'nb_smtp_render_page'
	);
}
add_action( 'admin_menu', 'nb_smtp_admin_menu' );

/**
 * Register the settings.
 */
function nb_smtp_register_settings() {
	register_setting(
		'nb_smtp_group',
		NB_SMTP_OPTION,
		array( 'sanitize_callback' => 'nb_smtp_sanitize' )
	);
}
add_action( 'admin_init', 'nb_smtp_register_settings' );

/**
 * Sanitize submitted settings.
 *
 * @param array $input Raw input.
 * @return array
 */
function nb_smtp_sanitize( $input ) {
	$out = array();
	$out['host']      = isset( $input['host'] ) ? sanitize_text_field( $input['host'] ) : '';
	$out['port']      = isset( $input['port'] ) ? (int) $input['port'] : 465;
	$out['secure']    = isset( $input['secure'] ) && in_array( $input['secure'], array( 'ssl', 'tls', '' ), true ) ? $input['secure'] : 'ssl';
	$out['user']      = isset( $input['user'] ) ? sanitize_text_field( $input['user'] ) : '';
	$out['from']      = isset( $input['from'] ) ? sanitize_email( $input['from'] ) : '';
	$out['from_name'] = isset( $input['from_name'] ) ? sanitize_text_field( $input['from_name'] ) : '';

	// Password: keep existing if the field was left blank (so it isn't wiped
	// when you save other changes).
	$existing = get_option( NB_SMTP_OPTION, array() );
	if ( isset( $input['pass'] ) && '' !== $input['pass'] ) {
		$out['pass'] = $input['pass']; // stored as-is; see notice on the page
	} else {
		$out['pass'] = isset( $existing['pass'] ) ? $existing['pass'] : '';
	}

	return $out;
}

/**
 * Handle the "send test email" action.
 */
function nb_smtp_handle_test() {
	if ( ! isset( $_POST['nb_smtp_test_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nb_smtp_test_nonce'] ), 'nb_smtp_test' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$to = isset( $_POST['nb_smtp_test_to'] ) ? sanitize_email( wp_unslash( $_POST['nb_smtp_test_to'] ) ) : '';
	if ( ! is_email( $to ) ) {
		add_settings_error( 'nb_smtp', 'bad_email', __( 'Please enter a valid test recipient address.', 'nb-smtp' ), 'error' );
		return;
	}

	// Capture any PHPMailer error.
	$error = '';
	add_action( 'wp_mail_failed', function ( $wp_error ) use ( &$error ) {
		$error = $wp_error->get_error_message();
	} );

	$sent = wp_mail(
		$to,
		__( 'NB SMTP test email', 'nb-smtp' ),
		__( 'Success — your SMTP configuration is working. Sent by the NB SMTP plugin.', 'nb-smtp' )
	);

	if ( $sent ) {
		add_settings_error( 'nb_smtp', 'sent', sprintf( /* translators: %s: email */ __( 'Test email sent to %s. Check the inbox (and spam).', 'nb-smtp' ), $to ), 'success' );
	} else {
		add_settings_error( 'nb_smtp', 'failed', __( 'Send failed. ', 'nb-smtp' ) . ( $error ? esc_html( $error ) : __( 'Check host, port, credentials.', 'nb-smtp' ) ), 'error' );
	}
}
add_action( 'admin_init', 'nb_smtp_handle_test' );

/**
 * Render the settings page.
 */
function nb_smtp_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o = get_option( NB_SMTP_OPTION, array() );
	$val = function ( $k, $d = '' ) use ( $o ) {
		// Show the constant value (read-only) if defined, else the stored value.
		if ( nb_smtp_is_const( $k ) ) {
			return constant( 'NB_SMTP_' . strtoupper( $k ) );
		}
		return isset( $o[ $k ] ) ? $o[ $k ] : $d;
	};
	$locked = function ( $k ) {
		return nb_smtp_is_const( $k ) ? 'readonly disabled' : '';
	};
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'NB SMTP', 'nb-smtp' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Routes all WordPress email through your SMTP server using the mailer built into WordPress core. No extra libraries.', 'nb-smtp' ); ?></p>

		<?php settings_errors( 'nb_smtp' ); ?>

		<?php if ( nb_smtp_is_const( 'host' ) ) : ?>
			<div class="notice notice-info inline"><p>
				<?php esc_html_e( 'Some values are defined in wp-config.php and are shown locked here. Constants always take priority over this page (recommended for production).', 'nb-smtp' ); ?>
			</p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'nb_smtp_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="nb_host"><?php esc_html_e( 'SMTP Host', 'nb-smtp' ); ?></label></th>
					<td><input name="<?php echo esc_attr( NB_SMTP_OPTION ); ?>[host]" id="nb_host" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'host' ) ); ?>" placeholder="smtp.hostinger.com" <?php echo esc_attr( $locked( 'host' ) ); ?>></td>
				</tr>
				<tr>
					<th scope="row"><label for="nb_port"><?php esc_html_e( 'Port', 'nb-smtp' ); ?></label></th>
					<td>
						<input name="<?php echo esc_attr( NB_SMTP_OPTION ); ?>[port]" id="nb_port" type="number" class="small-text" value="<?php echo esc_attr( $val( 'port', 465 ) ); ?>" <?php echo esc_attr( $locked( 'port' ) ); ?>>
						<p class="description"><?php esc_html_e( '465 for SSL, 587 for TLS.', 'nb-smtp' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="nb_secure"><?php esc_html_e( 'Encryption', 'nb-smtp' ); ?></label></th>
					<td>
						<select name="<?php echo esc_attr( NB_SMTP_OPTION ); ?>[secure]" id="nb_secure" <?php echo esc_attr( $locked( 'secure' ) ); ?>>
							<?php $sec = $val( 'secure', 'ssl' ); ?>
							<option value="ssl" <?php selected( $sec, 'ssl' ); ?>>SSL</option>
							<option value="tls" <?php selected( $sec, 'tls' ); ?>>TLS</option>
							<option value="" <?php selected( $sec, '' ); ?>><?php esc_html_e( 'None', 'nb-smtp' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="nb_user"><?php esc_html_e( 'Username', 'nb-smtp' ); ?></label></th>
					<td><input name="<?php echo esc_attr( NB_SMTP_OPTION ); ?>[user]" id="nb_user" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'user' ) ); ?>" placeholder="info@yourdomain.com" autocomplete="off" <?php echo esc_attr( $locked( 'user' ) ); ?>>
					<p class="description"><?php esc_html_e( 'Usually your full email address.', 'nb-smtp' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="nb_pass"><?php esc_html_e( 'Password', 'nb-smtp' ); ?></label></th>
					<td>
						<?php if ( nb_smtp_is_const( 'pass' ) ) : ?>
							<input type="password" class="regular-text" value="********" readonly disabled>
							<p class="description"><?php esc_html_e( 'Defined in wp-config.php.', 'nb-smtp' ); ?></p>
						<?php else : ?>
							<input name="<?php echo esc_attr( NB_SMTP_OPTION ); ?>[pass]" id="nb_pass" type="password" class="regular-text" value="" placeholder="<?php echo isset( $o['pass'] ) && $o['pass'] ? esc_attr__( '•••••••• (saved — leave blank to keep)', 'nb-smtp' ) : ''; ?>" autocomplete="new-password">
							<p class="description"><?php esc_html_e( 'The mailbox password (not your hosting login). Leave blank to keep the saved one.', 'nb-smtp' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="nb_from"><?php esc_html_e( 'From email', 'nb-smtp' ); ?></label></th>
					<td><input name="<?php echo esc_attr( NB_SMTP_OPTION ); ?>[from]" id="nb_from" type="email" class="regular-text" value="<?php echo esc_attr( $val( 'from' ) ); ?>" placeholder="info@yourdomain.com" <?php echo esc_attr( $locked( 'from' ) ); ?>>
					<p class="description"><?php esc_html_e( 'Should match the mailbox above for best deliverability.', 'nb-smtp' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="nb_from_name"><?php esc_html_e( 'From name', 'nb-smtp' ); ?></label></th>
					<td><input name="<?php echo esc_attr( NB_SMTP_OPTION ); ?>[from_name]" id="nb_from_name" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'from_name', get_bloginfo( 'name' ) ) ); ?>" <?php echo esc_attr( $locked( 'from_name' ) ); ?>></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<hr>

		<h2><?php esc_html_e( 'Send a test email', 'nb-smtp' ); ?></h2>
		<form method="post" action="">
			<?php wp_nonce_field( 'nb_smtp_test', 'nb_smtp_test_nonce' ); ?>
			<input type="email" name="nb_smtp_test_to" class="regular-text" placeholder="you@example.com" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" required>
			<?php submit_button( __( 'Send test', 'nb-smtp' ), 'secondary', 'submit', false ); ?>
		</form>

		<hr>

		<h2><?php esc_html_e( 'Lock credentials in wp-config.php (recommended for production)', 'nb-smtp' ); ?></h2>
		<p class="description"><?php esc_html_e( 'For maximum security, define these constants in wp-config.php above the "stop editing" line. When present, they override and lock the fields above, and the password never touches the database.', 'nb-smtp' ); ?></p>
<pre style="background:#fff;border:1px solid #ccd0d4;padding:14px;overflow:auto;">define( 'NB_SMTP_HOST',      'smtp.hostinger.com' );
define( 'NB_SMTP_PORT',      465 );
define( 'NB_SMTP_SECURE',    'ssl' );  // 'ssl' for 465, 'tls' for 587
define( 'NB_SMTP_USER',      'info@yourdomain.com' );
define( 'NB_SMTP_PASS',      'your-mailbox-password' );
define( 'NB_SMTP_FROM',      'info@yourdomain.com' );
define( 'NB_SMTP_FROM_NAME', 'Your Brand' );</pre>
	</div>
	<?php
}
