<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', 'nbsec_register_menu' );
function nbsec_register_menu() {
	add_options_page(
		__( 'NB Security', 'nb-security' ),
		__( 'NB Security', 'nb-security' ),
		'manage_options',
		'nb-security',
		'nbsec_render_settings_page'
	);
}

add_action( 'admin_init', 'nbsec_register_settings' );
function nbsec_register_settings() {
	register_setting( 'nbsec_group', NBSEC_OPTION, 'nbsec_sanitize_settings' );
}

function nbsec_sanitize_settings( $input ) {
	$d = nbsec_default_settings();
	$o = array();

	$o['login_limit_enabled']   = ! empty( $input['login_limit_enabled'] ) ? 1 : 0;
	$o['login_max_attempts']    = max( 1, min( 20, intval( $input['login_max_attempts'] ?? $d['login_max_attempts'] ) ) );
	$o['login_lockout_minutes'] = max( 5, min( 1440, intval( $input['login_lockout_minutes'] ?? $d['login_lockout_minutes'] ) ) );

	$slug = sanitize_title( $input['hide_login_slug'] ?? $d['hide_login_slug'] );
	// Disallow reserved WP slugs.
	$reserved = array( 'wp-admin', 'wp-login', 'admin', 'login', 'wp-content', 'wp-includes', '' );
	if ( in_array( $slug, $reserved, true ) ) {
		add_settings_error( NBSEC_OPTION, 'bad_slug', __( 'The custom login slug cannot be a reserved WordPress path.', 'nb-security' ) );
		$slug = $d['hide_login_slug'];
	}
	$o['hide_login_slug']    = $slug;
	$o['hide_login_enabled'] = ! empty( $input['hide_login_enabled'] ) ? 1 : 0;

	$o['disable_xmlrpc']     = ! empty( $input['disable_xmlrpc'] ) ? 1 : 0;
	$o['disable_file_edit']  = ! empty( $input['disable_file_edit'] ) ? 1 : 0;
	$o['remove_wp_version']  = ! empty( $input['remove_wp_version'] ) ? 1 : 0;
	$o['block_user_enum']    = ! empty( $input['block_user_enum'] ) ? 1 : 0;
	$o['disable_rest_users'] = ! empty( $input['disable_rest_users'] ) ? 1 : 0;
	$o['remove_comments']     = ! empty( $input['remove_comments'] ) ? 1 : 0;
	$o['remove_registration'] = ! empty( $input['remove_registration'] ) ? 1 : 0;

	// If hide-login just got enabled, surface the new URL.
	if ( $o['hide_login_enabled'] ) {
		add_settings_error(
			NBSEC_OPTION,
			'new_login_url',
			sprintf(
				/* translators: %s: login URL */
				__( 'Your login URL is now: %s — bookmark it!', 'nb-security' ),
				'<code>' . esc_html( home_url( '/' . $o['hide_login_slug'] ) ) . '</code>'
			),
			'success'
		);
	}

	return $o;
}

function nbsec_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s   = nbsec_get_settings();
	$log = get_option( 'nbsec_lockout_log', array() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'NB Security', 'nb-security' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Lightweight hardening. No third-party calls, no telemetry.', 'nb-security' ); ?></p>

		<?php settings_errors( NBSEC_OPTION ); ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'nbsec_group' ); ?>

			<h2><?php esc_html_e( 'Login Protection', 'nb-security' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Limit login attempts', 'nb-security' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[login_limit_enabled]" value="1" <?php checked( $s['login_limit_enabled'], 1 ); ?>>
							<?php esc_html_e( 'Lock out IPs after too many failures', 'nb-security' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="nbsec_max"><?php esc_html_e( 'Max attempts', 'nb-security' ); ?></label></th>
					<td><input id="nbsec_max" type="number" min="1" max="20" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[login_max_attempts]" value="<?php echo esc_attr( $s['login_max_attempts'] ); ?>" class="small-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="nbsec_minutes"><?php esc_html_e( 'Lockout duration (minutes)', 'nb-security' ); ?></label></th>
					<td><input id="nbsec_minutes" type="number" min="5" max="1440" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[login_lockout_minutes]" value="<?php echo esc_attr( $s['login_lockout_minutes'] ); ?>" class="small-text"></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Hide Login URL', 'nb-security' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Hide wp-login.php', 'nb-security' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[hide_login_enabled]" value="1" <?php checked( $s['hide_login_enabled'], 1 ); ?>>
							<?php esc_html_e( 'Move login behind a custom URL (404 the defaults)', 'nb-security' ); ?>
						</label>
						<p class="description" style="color:#b32d2e;">
							<strong><?php esc_html_e( 'Warning:', 'nb-security' ); ?></strong>
							<?php esc_html_e( 'Bookmark the new URL before logging out. If you lose it, deactivate this plugin via FTP or Hostinger File Manager to restore /wp-login.php.', 'nb-security' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="nbsec_slug"><?php esc_html_e( 'Login slug', 'nb-security' ); ?></label></th>
					<td>
						<code><?php echo esc_html( home_url( '/' ) ); ?></code>
						<input id="nbsec_slug" type="text" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[hide_login_slug]" value="<?php echo esc_attr( $s['hide_login_slug'] ); ?>" class="regular-text" pattern="[a-z0-9\-]+">
						<p class="description"><?php esc_html_e( 'Lowercase letters, numbers and hyphens only. Avoid obvious slugs like "login" or "admin".', 'nb-security' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Hardening', 'nb-security' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Disable XML-RPC', 'nb-security' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[disable_xmlrpc]" value="1" <?php checked( $s['disable_xmlrpc'], 1 ); ?>>
						<?php esc_html_e( 'Blocks xmlrpc.php itself, including pingbacks. Turn off only if you use Jetpack or the WordPress mobile app.', 'nb-security' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Disable file editor', 'nb-security' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[disable_file_edit]" value="1" <?php checked( $s['disable_file_edit'], 1 ); ?>>
						<?php esc_html_e( 'Prevents editing theme/plugin files from Appearance > Theme File Editor.', 'nb-security' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Remove WP version', 'nb-security' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[remove_wp_version]" value="1" <?php checked( $s['remove_wp_version'], 1 ); ?>>
						<?php esc_html_e( 'Hides the WordPress version from page source and feeds.', 'nb-security' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Block user enumeration', 'nb-security' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[block_user_enum]" value="1" <?php checked( $s['block_user_enum'], 1 ); ?>>
						<?php esc_html_e( 'Sends ?author= probes and /author/username/ visitors to the homepage. Logged-in users can still open those pages.', 'nb-security' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Disable REST users endpoint', 'nb-security' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[disable_rest_users]" value="1" <?php checked( $s['disable_rest_users'], 1 ); ?>>
						<?php esc_html_e( 'Blocks /wp-json/wp/v2/users for non-logged-in visitors.', 'nb-security' ); ?></label>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Comments and registration', 'nb-security' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Remove comments', 'nb-security' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[remove_comments]" value="1" <?php checked( $s['remove_comments'], 1 ); ?>>
							<?php esc_html_e( 'Close comments and pingbacks, hide existing ones, and remove the form, feed, admin screen and REST route.', 'nb-security' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Stored comments stay in the database. Turning this off brings them back.', 'nb-security' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Remove public registration', 'nb-security' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( NBSEC_OPTION ); ?>[remove_registration]" value="1" <?php checked( $s['remove_registration'], 1 ); ?>>
							<?php esc_html_e( 'Close self-registration, including WooCommerce customer signup.', 'nb-security' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Users → Add New and password reset stay available. Leave this off on a shop that needs customer accounts.', 'nb-security' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>

		<?php if ( ! empty( $log ) ) : ?>
			<h2><?php esc_html_e( 'Recent Lockouts', 'nb-security' ); ?></h2>
			<table class="widefat striped" style="max-width:700px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'When', 'nb-security' ); ?></th>
						<th><?php esc_html_e( 'IP', 'nb-security' ); ?></th>
						<th><?php esc_html_e( 'Attempted username', 'nb-security' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( array_reverse( $log ) as $row ) : ?>
					<tr>
						<td><?php echo esc_html( wp_date( 'Y-m-d H:i', $row['time'] ) ); ?></td>
						<td><code><?php echo esc_html( $row['ip'] ); ?></code></td>
						<td><?php echo esc_html( $row['username'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
