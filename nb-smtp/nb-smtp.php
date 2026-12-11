<?php
/**
 * Plugin Name:       NB SMTP
 * Plugin URI:        https://github.com/dneuroinvest-stack/nb-wp-plugins
 * Description:       Routes wp_mail() through your SMTP server using WordPress's bundled PHPMailer. No third-party libraries, no telemetry.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Nikolaos Benveniste
 * Author URI:        https://nbenveniste.gr/
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       nb-smtp
 */

defined( 'ABSPATH' ) || exit;

define( 'NB_SMTP_VERSION', '1.1.0' );
define( 'NB_SMTP_OPTION', 'nb_smtp_settings' );

/**
 * Default settings.
 *
 * @return array
 */
function nb_smtp_defaults() {
	return array(
		'enabled'    => 1,
		'host'       => '',
		'port'       => 465,
		'encryption' => 'ssl',
		'username'   => '',
		'password'   => '',
		'from_email' => '',
		'from_name'  => '',
		'timeout'    => 15,
	);
}

/**
 * Current settings, with wp-config constants taking precedence.
 *
 * @return array
 */
function nb_smtp_get_settings() {
	$saved    = get_option( NB_SMTP_OPTION, array() );
	$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), nb_smtp_defaults() );

	$constants = array(
		'host'       => 'NB_SMTP_HOST',
		'port'       => 'NB_SMTP_PORT',
		'encryption' => 'NB_SMTP_ENCRYPTION',
		'username'   => 'NB_SMTP_USER',
		'password'   => 'NB_SMTP_PASS',
		'from_email' => 'NB_SMTP_FROM',
		'from_name'  => 'NB_SMTP_FROM_NAME',
	);

	foreach ( $constants as $key => $constant ) {
		if ( defined( $constant ) && '' !== constant( $constant ) ) {
			$settings[ $key ] = constant( $constant );
		}
	}

	if ( defined( 'NB_SMTP_ENABLED' ) ) {
		$settings['enabled'] = NB_SMTP_ENABLED ? 1 : 0;
	}

	return $settings;
}

/**
 * Key used to encrypt the stored password.
 *
 * @return string
 */
function nb_smtp_key() {
	if ( defined( 'NB_SMTP_KEY' ) && NB_SMTP_KEY ) {
		return (string) NB_SMTP_KEY;
	}
	if ( defined( 'AUTH_KEY' ) && AUTH_KEY ) {
		return (string) AUTH_KEY;
	}
	return 'nb-smtp-default-key-change-me';
}

/**
 * Encrypt a password for storage.
 *
 * @param string $plain Plain password.
 * @return string
 */
function nb_smtp_encrypt( $plain ) {
	$plain = (string) $plain;
	if ( '' === $plain ) {
		return '';
	}
	if ( ! function_exists( 'openssl_encrypt' ) ) {
		return 'plain:' . $plain;
	}

	$key    = hash( 'sha256', nb_smtp_key(), true );
	$iv     = random_bytes( 16 );
	$cipher = openssl_encrypt( $plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );

	if ( false === $cipher ) {
		return 'plain:' . $plain;
	}

	return 'enc:' . base64_encode( $iv . $cipher );
}

/**
 * Decrypt a stored password.
 *
 * @param string $stored Stored value.
 * @return string
 */
function nb_smtp_decrypt( $stored ) {
	$stored = (string) $stored;
	if ( '' === $stored ) {
		return '';
	}
	if ( 0 === strpos( $stored, 'plain:' ) ) {
		return substr( $stored, 6 );
	}
	if ( 0 !== strpos( $stored, 'enc:' ) || ! function_exists( 'openssl_decrypt' ) ) {
		return '';
	}

	$raw = base64_decode( substr( $stored, 4 ), true );
	if ( false === $raw || strlen( $raw ) <= 16 ) {
		return '';
	}

	$key  = hash( 'sha256', nb_smtp_key(), true );
	$iv   = substr( $raw, 0, 16 );
	$body = substr( $raw, 16 );
	$out  = openssl_decrypt( $body, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );

	return false === $out ? '' : $out;
}

/**
 * Plain password for the current request.
 *
 * @param array $settings Settings array.
 * @return string
 */
function nb_smtp_plain_password( $settings ) {
	if ( defined( 'NB_SMTP_PASS' ) && NB_SMTP_PASS ) {
		return (string) NB_SMTP_PASS;
	}
	return nb_smtp_decrypt( $settings['password'] );
}

/**
 * Send mail through the configured SMTP server.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Mailer instance.
 */
function nb_smtp_configure_phpmailer( $phpmailer ) {
	$settings = nb_smtp_get_settings();

	if ( empty( $settings['enabled'] ) || empty( $settings['host'] ) ) {
		return;
	}

	$phpmailer->isSMTP();
	$phpmailer->Host    = $settings['host'];
	$phpmailer->Port    = (int) $settings['port'];
	$phpmailer->Timeout = (int) $settings['timeout'];

	$encryption = $settings['encryption'];
	$phpmailer->SMTPSecure  = in_array( $encryption, array( 'ssl', 'tls' ), true ) ? $encryption : '';
	$phpmailer->SMTPAutoTLS = 'none' === $encryption ? false : true;

	$username = (string) $settings['username'];
	$password = nb_smtp_plain_password( $settings );

	$phpmailer->SMTPAuth = ( '' !== $username );
	if ( $phpmailer->SMTPAuth ) {
		$phpmailer->Username = $username;
		$phpmailer->Password = $password;
	}

	if ( ! empty( $settings['from_email'] ) && is_email( $settings['from_email'] ) ) {
		$phpmailer->setFrom( $settings['from_email'], (string) $settings['from_name'] );
	}
}
add_action( 'phpmailer_init', 'nb_smtp_configure_phpmailer' );

/**
 * Sanitize settings before saving.
 *
 * @param array $input Raw input.
 * @return array
 */
function nb_smtp_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$old   = nb_smtp_get_settings();
	$out   = nb_smtp_defaults();

	$out['enabled']    = empty( $input['enabled'] ) ? 0 : 1;
	$out['host']       = sanitize_text_field( $input['host'] ?? '' );
	$out['port']       = max( 1, min( 65535, absint( $input['port'] ?? 465 ) ) );
	$out['encryption'] = in_array( $input['encryption'] ?? '', array( 'ssl', 'tls', 'none' ), true )
		? $input['encryption']
		: 'ssl';
	$out['username']   = sanitize_text_field( $input['username'] ?? '' );
	$out['from_email'] = sanitize_email( $input['from_email'] ?? '' );
	$out['from_name']  = sanitize_text_field( $input['from_name'] ?? '' );
	$out['timeout']    = max( 5, min( 120, absint( $input['timeout'] ?? 15 ) ) );

	$password = (string) ( $input['password'] ?? '' );
	$out['password'] = '' !== $password ? nb_smtp_encrypt( $password ) : (string) $old['password'];

	return $out;
}

/**
 * Admin page.
 */
function nb_smtp_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';

	if ( isset( $_POST['nb_smtp_save'] ) ) {
		check_admin_referer( 'nb_smtp_save' );
		update_option( NB_SMTP_OPTION, nb_smtp_sanitize( wp_unslash( $_POST['nb_smtp'] ?? array() ) ) );
		$notice = 'saved';
	} elseif ( isset( $_POST['nb_smtp_test'] ) ) {
		check_admin_referer( 'nb_smtp_save' );
		$sent   = wp_mail(
			get_option( 'admin_email' ),
			'[NB SMTP] Δοκιμαστικό email',
			'Αν βλέπεις αυτό το μήνυμα, το SMTP δουλεύει.'
		);
		$notice = $sent ? 'sent' : 'failed';
	}

	$s        = nb_smtp_get_settings();
	$has_pass = '' !== (string) $s['password'] || ( defined( 'NB_SMTP_PASS' ) && NB_SMTP_PASS );
	?>
	<div class="wrap">
		<h1>NB SMTP</h1>

		<?php if ( 'saved' === $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p>Οι ρυθμίσεις αποθηκεύτηκαν.</p></div>
		<?php elseif ( 'sent' === $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p>Το δοκιμαστικό email στάλθηκε στο <?php echo esc_html( get_option( 'admin_email' ) ); ?>.</p></div>
		<?php elseif ( 'failed' === $notice ) : ?>
			<div class="notice notice-error is-dismissible"><p>Η αποστολή απέτυχε. Έλεγξε host, port, κρυπτογράφηση και διαπιστευτήρια.</p></div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'nb_smtp_save' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Ενεργό</th>
					<td><label><input type="checkbox" name="nb_smtp[enabled]" value="1" <?php checked( 1, (int) $s['enabled'] ); ?>> Δρομολόγηση του <code>wp_mail()</code> μέσω SMTP</label></td>
				</tr>
				<tr>
					<th scope="row"><label for="nb-smtp-host">Host</label></th>
					<td><input id="nb-smtp-host" class="regular-text" type="text" name="nb_smtp[host]" value="<?php echo esc_attr( $s['host'] ); ?>" placeholder="smtp.example.com"></td>
				</tr>
				<tr>
					<th scope="row"><label for="nb-smtp-port">Port</label></th>
					<td><input id="nb-smtp-port" class="small-text" type="number" name="nb_smtp[port]" value="<?php echo esc_attr( (int) $s['port'] ); ?>" min="1" max="65535"></td>
				</tr>
				<tr>
					<th scope="row"><label for="nb-smtp-encryption">Κρυπτογράφηση</label></th>
					<td>
						<select id="nb-smtp-encryption" name="nb_smtp[encryption]">
							<option value="ssl" <?php selected( 'ssl', $s['encryption'] ); ?>>SSL (συνήθως 465)</option>
							<option value="tls" <?php selected( 'tls', $s['encryption'] ); ?>>TLS / STARTTLS (συνήθως 587)</option>
							<option value="none" <?php selected( 'none', $s['encryption'] ); ?>>Καμία</option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="nb-smtp-username">Username</label></th>
					<td><input id="nb-smtp-username" class="regular-text" type="text" name="nb_smtp[username]" value="<?php echo esc_attr( $s['username'] ); ?>" autocomplete="off"></td>
				</tr>
				<tr>
					<th scope="row"><label for="nb-smtp-password">Password</label></th>
					<td>
						<input id="nb-smtp-password" class="regular-text" type="password" name="nb_smtp[password]" value="" autocomplete="new-password" placeholder="<?php echo $has_pass ? '•••••••• (άφησέ το κενό για να μείνει το ίδιο)' : ''; ?>">
						<p class="description">Αποθηκεύεται κρυπτογραφημένο. Για μεγαλύτερη ασφάλεια βάλε <code>NB_SMTP_PASS</code> στο <code>wp-config.php</code>.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="nb-smtp-from">From email</label></th>
					<td><input id="nb-smtp-from" class="regular-text" type="email" name="nb_smtp[from_email]" value="<?php echo esc_attr( $s['from_email'] ); ?>" placeholder="info@example.com"></td>
				</tr>
				<tr>
					<th scope="row"><label for="nb-smtp-from-name">From name</label></th>
					<td><input id="nb-smtp-from-name" class="regular-text" type="text" name="nb_smtp[from_name]" value="<?php echo esc_attr( $s['from_name'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="nb-smtp-timeout">Timeout (s)</label></th>
					<td><input id="nb-smtp-timeout" class="small-text" type="number" name="nb_smtp[timeout]" value="<?php echo esc_attr( (int) $s['timeout'] ); ?>" min="5" max="120"></td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" name="nb_smtp_save" class="button button-primary">Αποθήκευση</button>
				<button type="submit" name="nb_smtp_test" class="button">Αποστολή δοκιμαστικού email</button>
			</p>
		</form>
	</div>
	<?php
}

add_action( 'admin_menu', function () {
	add_options_page( 'NB SMTP', 'NB SMTP', 'manage_options', 'nb-smtp', 'nb_smtp_render_page' );
} );
