<?php
/**
 * Marks new users as pending and blocks login until they are approved.
 *
 * @package Approvara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registration and login checks.
 */
class Approvara_Auth {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'user_register', array( __CLASS__, 'on_register' ) );
		add_filter( 'authenticate', array( __CLASS__, 'check_status' ), 30 );
		add_filter( 'wp_login_errors', array( __CLASS__, 'registration_message' ) );

		// Block application passwords (REST API / XML-RPC) for pending and rejected users.
		add_action( 'wp_authenticate_application_password_errors', array( __CLASS__, 'check_application_password' ), 10, 2 );

		// Log out any pending or rejected user that another plugin logged in.
		add_action( 'init', array( __CLASS__, 'logout_blocked_users' ), 1 );

		// WooCommerce logs customers in right after "My Account" registration. Stop that for pending users.
		add_filter( 'woocommerce_registration_auth_new_customer', array( __CLASS__, 'block_woocommerce_auto_login' ), 10, 2 );
	}

	/**
	 * Do not auto-login pending customers after WooCommerce registration.
	 *
	 * @param bool $auth        Whether WooCommerce should log the customer in.
	 * @param int  $customer_id New customer ID.
	 * @return bool
	 */
	public static function block_woocommerce_auto_login( $auth, $customer_id ) {
		if ( Approvara_Status::PENDING === Approvara_Status::get( $customer_id ) ) {
			if ( function_exists( 'wc_add_notice' ) ) {
				wc_add_notice( __( 'Thanks for registering! An administrator must approve your account before you can log in. We will email you once it is approved.', 'approvara' ), 'notice' );
			}
			return false;
		}

		return $auth;
	}

	/**
	 * New users start as pending.
	 *
	 * Users created by an administrator from the dashboard are approved
	 * automatically, because an admin already trusts them.
	 *
	 * @param int $user_id New user ID.
	 */
	public static function on_register( $user_id ) {
		if ( is_admin() && current_user_can( 'create_users' ) ) {
			Approvara_Status::set( $user_id, Approvara_Status::APPROVED );
			return;
		}

		Approvara_Status::set( $user_id, Approvara_Status::PENDING );
	}

	/**
	 * Stop pending and rejected users from logging in.
	 *
	 * Runs after WordPress has checked the username and password.
	 *
	 * @param WP_User|WP_Error|null $user Result of earlier authentication.
	 * @return WP_User|WP_Error|null
	 */
	public static function check_status( $user ) {
		if ( ! $user instanceof WP_User ) {
			return $user;
		}

		if ( self::is_exempt( $user ) ) {
			return $user;
		}

		$status = Approvara_Status::get( $user->ID );

		if ( Approvara_Status::PENDING === $status ) {
			return new WP_Error(
				'approvara_pending',
				__( '<strong>Error:</strong> Your account is waiting for approval. You will get an email when an administrator approves it.', 'approvara' )
			);
		}

		if ( Approvara_Status::REJECTED === $status ) {
			return new WP_Error(
				'approvara_rejected',
				__( '<strong>Error:</strong> Your account request was not approved. Please contact the site administrator.', 'approvara' )
			);
		}

		return $user;
	}

	/**
	 * Administrators (and multisite super admins) are never blocked.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function is_exempt( WP_User $user ) {
		return user_can( $user, 'manage_options' ) || ( is_multisite() && is_super_admin( $user->ID ) );
	}

	/**
	 * Is this user blocked from logging in?
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function is_blocked( WP_User $user ) {
		if ( self::is_exempt( $user ) ) {
			return false;
		}

		return Approvara_Status::APPROVED !== Approvara_Status::get( $user->ID );
	}

	/**
	 * Stop pending and rejected users from using application passwords.
	 *
	 * @param WP_Error $error Errors collected so far.
	 * @param WP_User  $user  User trying to authenticate.
	 */
	public static function check_application_password( $error, $user ) {
		if ( $user instanceof WP_User && self::is_blocked( $user ) ) {
			$error->add(
				'approvara_not_approved',
				__( 'This account has not been approved by an administrator.', 'approvara' )
			);
		}
	}

	/**
	 * If a pending or rejected user is somehow logged in, log them out.
	 *
	 * This protects against other plugins that log users in automatically
	 * after registration.
	 */
	public static function logout_blocked_users() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$user = wp_get_current_user();

		if ( ! self::is_blocked( $user ) ) {
			return;
		}

		wp_destroy_current_session();
		wp_clear_auth_cookie();
		wp_set_current_user( 0 );
	}

	/**
	 * Tell new users about the approval step after they register.
	 *
	 * @param WP_Error $errors Login screen messages.
	 * @return WP_Error
	 */
	public static function registration_message( $errors ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display flag set by WordPress core.
		if ( isset( $_GET['checkemail'] ) && 'registered' === sanitize_key( wp_unslash( $_GET['checkemail'] ) ) ) {
			$errors->add(
				'approvara_registered',
				__( 'An administrator must approve your account before you can log in. We will email you once it is approved.', 'approvara' ),
				'message'
			);
		}

		return $errors;
	}
}
