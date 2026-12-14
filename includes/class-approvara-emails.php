<?php
/**
 * Email notifications for approval status changes.
 *
 * @package Approvara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds and sends emails from the templates in Settings.
 */
class Approvara_Emails {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'approvara_status_changed', array( __CLASS__, 'on_status_changed' ), 10, 3 );
	}

	/**
	 * Send the right emails for a status change.
	 *
	 * @param int    $user_id    User ID.
	 * @param string $status     New status.
	 * @param string $old_status Previous status.
	 */
	public static function on_status_changed( $user_id, $status, $old_status ) {
		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return;
		}

		switch ( $status ) {
			case Approvara_Status::PENDING:
				self::send_type( 'admin_pending', $user );
				self::send_type( 'user_pending', $user );
				break;

			case Approvara_Status::APPROVED:
				// Only email users who were waiting or rejected, not new admin-created users.
				if ( in_array( $old_status, array( Approvara_Status::PENDING, Approvara_Status::REJECTED ), true ) ) {
					self::send_type( 'user_approved', $user );
				}
				break;

			case Approvara_Status::REJECTED:
				self::send_type( 'user_rejected', $user );
				break;
		}
	}

	/**
	 * Build and send one email type.
	 *
	 * @param string      $type       admin_pending | user_pending | user_approved | user_rejected.
	 * @param WP_User     $user       User the email is about.
	 * @param string|null $send_to    Optional address (used for test emails; ignores the enabled switch).
	 * @return bool Whether the email was sent.
	 */
	public static function send_type( $type, WP_User $user, $send_to = null ) {
		$settings = Approvara_Settings::get();

		if ( empty( $settings['emails'][ $type ] ) ) {
			return false;
		}

		$template = $settings['emails'][ $type ];

		if ( null === $send_to && empty( $template['enabled'] ) ) {
			return false;
		}

		if ( null !== $send_to ) {
			$to = array( $send_to );
		} elseif ( 'admin_pending' === $type ) {
			$to = Approvara_Settings::admin_recipients();
		} else {
			$to = array( $user->user_email );
		}

		$is_html = 'html' === $settings['format'];
		$vars    = self::placeholder_values( $user );

		$subject = strtr( $template['subject'], $vars );

		if ( $is_html ) {
			$message = wpautop( make_clickable( strtr( $template['body'], array_map( 'esc_html', $vars ) ) ) );
		} else {
			$message = wp_strip_all_tags( strtr( $template['body'], $vars ) );
		}

		$headers = array();

		if ( $is_html ) {
			$headers[] = 'Content-Type: text/html; charset=UTF-8';
		}

		if ( ! empty( $settings['from_email'] ) ) {
			$from_name = '' !== $settings['from_name'] ? $settings['from_name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
			$headers[] = sprintf( 'From: %s <%s>', str_replace( array( "\r", "\n", '<', '>' ), '', $from_name ), $settings['from_email'] );
		}

		/**
		 * Filter an email before it is sent. Return false to cancel it.
		 *
		 * @param array|false $email { to, subject, message, headers }.
		 * @param string      $type  Email type.
		 * @param WP_User     $user  User the email is about.
		 */
		$email = apply_filters(
			'approvara_email',
			array(
				'to'      => $to,
				'subject' => $subject,
				'message' => $message,
				'headers' => $headers,
			),
			$type,
			$user
		);

		if ( empty( $email ) || empty( $email['to'] ) ) {
			return false;
		}

		return (bool) wp_mail(
			$email['to'],
			$email['subject'],
			$email['message'],
			isset( $email['headers'] ) ? $email['headers'] : array()
		);
	}

	/**
	 * Values for each placeholder.
	 *
	 * @param WP_User $user User.
	 * @return array<string,string>
	 */
	public static function placeholder_values( WP_User $user ) {
		return array(
			'{site_name}'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'{site_url}'     => home_url( '/' ),
			'{display_name}' => $user->display_name,
			'{user_login}'   => $user->user_login,
			'{user_email}'   => $user->user_email,
			'{login_url}'    => wp_login_url(),
			'{review_url}'   => admin_url( 'users.php?page=approvara' ),
		);
	}
}
