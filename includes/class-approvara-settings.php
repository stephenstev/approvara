<?php
/**
 * Settings: email recipients, sender and email templates.
 *
 * @package Approvara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores, sanitizes and renders plugin settings.
 */
class Approvara_Settings {

	const OPTION = 'approvara_settings';
	const GROUP  = 'approvara';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_approvara_test_email', array( __CLASS__, 'send_test_email' ) );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'admin_recipients' => '',
			'from_name'        => '',
			'from_email'       => '',
			'format'           => 'plain',
			'emails'           => array(
				'admin_pending' => array(
					'enabled' => 1,
					'subject' => __( '[{site_name}] New user waiting for approval', 'approvara' ),
					'body'    => __( "A new user has registered and is waiting for approval.\n\nUsername: {user_login}\nEmail: {user_email}\n\nReview pending users:\n{review_url}", 'approvara' ),
				),
				'user_pending'  => array(
					'enabled' => 1,
					'subject' => __( '[{site_name}] We received your registration', 'approvara' ),
					'body'    => __( "Hi {display_name},\n\nThanks for registering on {site_name}. An administrator will review your account soon. We will email you as soon as it is approved.", 'approvara' ),
				),
				'user_approved' => array(
					'enabled' => 1,
					'subject' => __( '[{site_name}] Your account has been approved', 'approvara' ),
					'body'    => __( "Hi {display_name},\n\nGood news! Your account on {site_name} has been approved. You can now log in here:\n{login_url}", 'approvara' ),
				),
				'user_rejected' => array(
					'enabled' => 1,
					'subject' => __( '[{site_name}] Your account request', 'approvara' ),
					'body'    => __( "Hi {display_name},\n\nSorry, your account request on {site_name} was not approved. If you think this is a mistake, please contact the site administrator.", 'approvara' ),
				),
			),
		);
	}

	/**
	 * Email types with labels and descriptions.
	 *
	 * @return array<string,array{label:string,description:string}>
	 */
	public static function email_types() {
		return array(
			'admin_pending' => array(
				'label'       => __( 'New user waiting (to admin)', 'approvara' ),
				'description' => __( 'Sent to the admin recipients when someone registers.', 'approvara' ),
			),
			'user_pending'  => array(
				'label'       => __( 'Registration received (to user)', 'approvara' ),
				'description' => __( 'Sent to the user right after they register.', 'approvara' ),
			),
			'user_approved' => array(
				'label'       => __( 'Account approved (to user)', 'approvara' ),
				'description' => __( 'Sent to the user when an admin approves them.', 'approvara' ),
			),
			'user_rejected' => array(
				'label'       => __( 'Account rejected (to user)', 'approvara' ),
				'description' => __( 'Sent to the user when an admin rejects them.', 'approvara' ),
			),
		);
	}

	/**
	 * Placeholders that can be used in subjects and bodies.
	 *
	 * @return array<string,string>
	 */
	public static function placeholders() {
		return array(
			'{site_name}'    => __( 'Site name', 'approvara' ),
			'{site_url}'     => __( 'Site address', 'approvara' ),
			'{display_name}' => __( "User's name", 'approvara' ),
			'{user_login}'   => __( 'Username', 'approvara' ),
			'{user_email}'   => __( "User's email", 'approvara' ),
			'{login_url}'    => __( 'Login page link', 'approvara' ),
			'{review_url}'   => __( 'Approvals page link (admin emails)', 'approvara' ),
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$defaults = self::defaults();
		$saved    = get_option( self::OPTION, array() );
		$saved    = is_array( $saved ) ? $saved : array();

		$settings = array_merge( $defaults, array_intersect_key( $saved, $defaults ) );
		$emails   = isset( $saved['emails'] ) && is_array( $saved['emails'] ) ? $saved['emails'] : array();

		foreach ( $defaults['emails'] as $type => $template ) {
			$settings['emails'][ $type ] = isset( $emails[ $type ] ) && is_array( $emails[ $type ] )
				? array_merge( $template, $emails[ $type ] )
				: $template;
		}

		return $settings;
	}

	/**
	 * Admin email recipients. Falls back to the site admin email.
	 *
	 * @return string[]
	 */
	public static function admin_recipients() {
		$list = self::parse_emails( self::get()['admin_recipients'] );

		return $list ? $list : array( get_option( 'admin_email' ) );
	}

	/**
	 * Turn a comma or line separated string into valid email addresses.
	 *
	 * @param string $value Raw value.
	 * @return string[]
	 */
	private static function parse_emails( $value ) {
		$emails = array();

		foreach ( preg_split( '/[\s,;]+/', (string) $value ) as $email ) {
			$email = sanitize_email( $email );
			if ( $email && is_email( $email ) ) {
				$emails[] = $email;
			}
		}

		return array_values( array_unique( $emails ) );
	}

	/**
	 * Register the setting with the Settings API.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Clean all submitted values before saving.
	 *
	 * @param mixed $input Submitted values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();

		$clean = array(
			'admin_recipients' => implode( ', ', self::parse_emails( isset( $input['admin_recipients'] ) ? $input['admin_recipients'] : '' ) ),
			'from_name'        => isset( $input['from_name'] ) ? sanitize_text_field( $input['from_name'] ) : '',
			'from_email'       => '',
			'format'           => ( isset( $input['format'] ) && 'html' === $input['format'] ) ? 'html' : 'plain',
			'emails'           => array(),
		);

		if ( ! empty( $input['from_email'] ) && is_email( sanitize_email( $input['from_email'] ) ) ) {
			$clean['from_email'] = sanitize_email( $input['from_email'] );
		}

		foreach ( $defaults['emails'] as $type => $template ) {
			$raw = isset( $input['emails'][ $type ] ) && is_array( $input['emails'][ $type ] ) ? $input['emails'][ $type ] : array();

			$subject = isset( $raw['subject'] ) ? sanitize_text_field( $raw['subject'] ) : '';
			$body    = isset( $raw['body'] ) ? wp_kses_post( $raw['body'] ) : '';

			$clean['emails'][ $type ] = array(
				'enabled' => empty( $raw['enabled'] ) ? 0 : 1,
				'subject' => '' !== $subject ? $subject : $template['subject'],
				'body'    => '' !== trim( $body ) ? $body : $template['body'],
			);
		}

		return $clean;
	}

	/**
	 * Render the settings form.
	 */
	public static function render() {
		$settings = self::get();
		$name     = self::OPTION;
		?>
		<form method="post" action="options.php" class="apv-settings">
			<?php settings_fields( self::GROUP ); ?>

			<div class="apv-card">
				<h2><?php esc_html_e( 'Recipients and sender', 'approvara' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="apv-admin-recipients"><?php esc_html_e( 'Admin notification emails', 'approvara' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="apv-admin-recipients" name="<?php echo esc_attr( $name ); ?>[admin_recipients]" value="<?php echo esc_attr( $settings['admin_recipients'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Who gets the "new user waiting" email. Separate several addresses with commas. Leave empty to use the site admin email.', 'approvara' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="apv-from-name"><?php esc_html_e( 'From name', 'approvara' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="apv-from-name" name="<?php echo esc_attr( $name ); ?>[from_name]" value="<?php echo esc_attr( $settings['from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="apv-from-email"><?php esc_html_e( 'From email', 'approvara' ); ?></label></th>
						<td>
							<input type="email" class="regular-text" id="apv-from-email" name="<?php echo esc_attr( $name ); ?>[from_email]" value="<?php echo esc_attr( $settings['from_email'] ); ?>">
							<p class="description"><?php esc_html_e( 'Optional. Use an address on your own domain so emails do not land in spam. Leave empty to use the WordPress default.', 'approvara' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Email format', 'approvara' ); ?></th>
						<td>
							<fieldset>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[format]" value="plain" <?php checked( $settings['format'], 'plain' ); ?>> <?php esc_html_e( 'Plain text', 'approvara' ); ?></label><br>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[format]" value="html" <?php checked( $settings['format'], 'html' ); ?>> <?php esc_html_e( 'HTML (line breaks become paragraphs; basic tags like <strong> and <a> allowed)', 'approvara' ); ?></label>
							</fieldset>
						</td>
					</tr>
				</table>
			</div>

			<div class="apv-card">
				<h2><?php esc_html_e( 'Email templates', 'approvara' ); ?></h2>
				<p><?php esc_html_e( 'You can use these placeholders in any subject or message:', 'approvara' ); ?></p>
				<p class="apv-placeholders">
					<?php foreach ( self::placeholders() as $tag => $label ) : ?>
						<span class="apv-chip" title="<?php echo esc_attr( $label ); ?>"><code><?php echo esc_html( $tag ); ?></code> <?php echo esc_html( $label ); ?></span>
					<?php endforeach; ?>
				</p>

				<?php foreach ( self::email_types() as $type => $info ) : ?>
					<?php
					$tpl  = $settings['emails'][ $type ];
					$base = $name . '[emails][' . $type . ']';
					$id   = 'apv-' . str_replace( '_', '-', $type );
					?>
					<div class="apv-template">
						<div class="apv-template__head">
							<label class="apv-switch">
								<input type="checkbox" name="<?php echo esc_attr( $base ); ?>[enabled]" value="1" <?php checked( ! empty( $tpl['enabled'] ) ); ?>>
								<strong><?php echo esc_html( $info['label'] ); ?></strong>
							</label>
							<span class="description"><?php echo esc_html( $info['description'] ); ?></span>
						</div>
						<p>
							<label for="<?php echo esc_attr( $id ); ?>-subject"><?php esc_html_e( 'Subject', 'approvara' ); ?></label>
							<input type="text" class="large-text" id="<?php echo esc_attr( $id ); ?>-subject" name="<?php echo esc_attr( $base ); ?>[subject]" value="<?php echo esc_attr( $tpl['subject'] ); ?>">
						</p>
						<p>
							<label for="<?php echo esc_attr( $id ); ?>-body"><?php esc_html_e( 'Message', 'approvara' ); ?></label>
							<textarea class="large-text code" rows="6" id="<?php echo esc_attr( $id ); ?>-body" name="<?php echo esc_attr( $base ); ?>[body]"><?php echo esc_textarea( $tpl['body'] ); ?></textarea>
						</p>
					</div>
				<?php endforeach; ?>
			</div>

			<?php submit_button( __( 'Save settings', 'approvara' ) ); ?>
		</form>

		<div class="apv-card">
			<h2><?php esc_html_e( 'Send a test email', 'approvara' ); ?></h2>
			<p><?php esc_html_e( 'Save your changes first. The test uses your own account details and is sent to your email address.', 'approvara' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="apv-inline-form">
				<input type="hidden" name="action" value="approvara_test_email">
				<?php wp_nonce_field( 'approvara_test_email' ); ?>
				<label class="screen-reader-text" for="apv-test-type"><?php esc_html_e( 'Template', 'approvara' ); ?></label>
				<select id="apv-test-type" name="type">
					<?php foreach ( self::email_types() as $type => $info ) : ?>
						<option value="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $info['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php submit_button( __( 'Send test email', 'approvara' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Send a test email to the current admin.
	 */
	public static function send_test_email() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'approvara' ), 403 );
		}

		check_admin_referer( 'approvara_test_email' );

		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$user = wp_get_current_user();
		$sent = false;

		if ( array_key_exists( $type, self::email_types() ) ) {
			$sent = Approvara_Emails::send_type( $type, $user, $user->user_email );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                   => Approvara_Page::SLUG,
					'tab'                    => 'settings',
					'approvara_test' => $sent ? 'sent' : 'failed',
				),
				admin_url( 'users.php' )
			)
		);
		exit;
	}
}
