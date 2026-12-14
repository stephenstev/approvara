<?php
/**
 * Approve / reject actions shared by the Users screen, the Approvals page and the dashboard widget.
 *
 * @package Approvara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Secure handling of approve and reject requests.
 */
class Approvara_Actions {

	const ACTION = 'approvara_set_status';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_notices', array( __CLASS__, 'show_notice' ) );
	}

	/**
	 * Nonce-protected URL for approving or rejecting one user.
	 *
	 * @param string $action  approve|reject.
	 * @param int    $user_id User ID.
	 * @return string
	 */
	public static function url( $action, $user_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'do'     => $action,
					'user'   => (int) $user_id,
				),
				admin_url( 'admin-post.php' )
			),
			'approvara_' . $action . '_' . (int) $user_id
		);
	}

	/**
	 * Can the current user approve/reject this user?
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function can_manage( $user_id ) {
		return get_current_user_id() !== (int) $user_id && current_user_can( 'edit_user', $user_id );
	}

	/**
	 * Handle a single Approve / Reject click, then go back to the page it came from.
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce is checked below with check_admin_referer().
		$action  = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
		// phpcs:enable

		if ( ! in_array( $action, array( 'approve', 'reject' ), true ) || ! $user_id ) {
			wp_die( esc_html__( 'Invalid request.', 'approvara' ), 400 );
		}

		check_admin_referer( 'approvara_' . $action . '_' . $user_id );

		if ( ! self::can_manage( $user_id ) ) {
			wp_die( esc_html__( 'You are not allowed to change this user.', 'approvara' ), 403 );
		}

		$count    = self::apply( $action, array( $user_id ) );
		$redirect = wp_get_referer();
		$redirect = $redirect ? $redirect : admin_url( 'users.php?page=' . Approvara_Page::SLUG );
		$redirect = remove_query_arg( array( 'approvara_done', 'approvara_count', 'approvara_test' ), $redirect );

		wp_safe_redirect(
			add_query_arg(
				array(
					'approvara_done'  => $action,
					'approvara_count' => $count,
				),
				$redirect
			)
		);
		exit;
	}

	/**
	 * Approve or reject a list of users, checking permissions for each one.
	 *
	 * @param string $action   approve|reject.
	 * @param int[]  $user_ids User IDs.
	 * @return int Number of users changed.
	 */
	public static function apply( $action, array $user_ids ) {
		$status  = 'approve' === $action ? Approvara_Status::APPROVED : Approvara_Status::REJECTED;
		$changed = 0;

		foreach ( array_map( 'absint', $user_ids ) as $user_id ) {
			if ( ! $user_id || ! self::can_manage( $user_id ) ) {
				continue;
			}

			$user = get_userdata( $user_id );

			// Never reject an administrator.
			if ( ! $user || ( Approvara_Status::REJECTED === $status && Approvara_Auth::is_exempt( $user ) ) ) {
				continue;
			}

			if ( Approvara_Status::set( $user_id, $status ) ) {
				++$changed;
			}
		}

		return $changed;
	}

	/**
	 * Show a success message after an action or a test email.
	 */
	public static function show_notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only messages after redirect.
		if ( ! empty( $_GET['approvara_test'] ) ) {
			$sent = 'sent' === sanitize_key( wp_unslash( $_GET['approvara_test'] ) );
			printf(
				'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
				$sent ? 'success' : 'error',
				$sent
					? esc_html__( 'Test email sent. Check your inbox (and spam folder).', 'approvara' )
					: esc_html__( 'The test email could not be sent. Check your site\'s email setup (an SMTP plugin is recommended).', 'approvara' )
			);
			return;
		}

		if ( empty( $_GET['approvara_done'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_GET['approvara_done'] ) );
		$count  = isset( $_GET['approvara_count'] ) ? absint( $_GET['approvara_count'] ) : 0;
		// phpcs:enable

		if ( 'approve' === $action ) {
			/* translators: %s: Number of users. */
			$text = _n( '%s user approved.', '%s users approved.', $count, 'approvara' );
		} elseif ( 'reject' === $action ) {
			/* translators: %s: Number of users. */
			$text = _n( '%s user rejected.', '%s users rejected.', $count, 'approvara' );
		} else {
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html( sprintf( $text, number_format_i18n( $count ) ) )
		);
	}
}
