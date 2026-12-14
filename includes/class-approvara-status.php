<?php
/**
 * Stores and reads each user's approval status.
 *
 * @package Approvara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Approval status helper.
 *
 * Users without a saved status (for example, users who existed before the
 * plugin was activated) are treated as approved, so nobody is locked out.
 */
class Approvara_Status {

	const META_KEY = 'approvara_status';

	const PENDING  = 'pending';
	const APPROVED = 'approved';
	const REJECTED = 'rejected';

	/**
	 * Get a user's status.
	 *
	 * @param int $user_id User ID.
	 * @return string One of the status constants.
	 */
	public static function get( $user_id ) {
		$status = get_user_meta( (int) $user_id, self::META_KEY, true );

		if ( in_array( $status, array( self::PENDING, self::REJECTED ), true ) ) {
			return $status;
		}

		return self::APPROVED;
	}

	/**
	 * Change a user's status and fire the `approvara_status_changed` action.
	 *
	 * @param int    $user_id User ID.
	 * @param string $status  New status.
	 * @return bool True if the status changed.
	 */
	public static function set( $user_id, $status ) {
		$user_id = (int) $user_id;

		if ( ! array_key_exists( $status, self::labels() ) ) {
			return false;
		}

		$old_status = get_user_meta( $user_id, self::META_KEY, true );
		$old_status = $old_status ? $old_status : '';

		if ( $old_status === $status ) {
			return false;
		}

		update_user_meta( $user_id, self::META_KEY, $status );

		// Log out a rejected user everywhere.
		if ( self::REJECTED === $status && class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $user_id )->destroy_all();
		}

		/**
		 * Fires after a user's approval status changes.
		 *
		 * @param int    $user_id    User ID.
		 * @param string $status     New status.
		 * @param string $old_status Previous status ('' if none was saved).
		 */
		do_action( 'approvara_status_changed', $user_id, $status, $old_status );

		return true;
	}

	/**
	 * Human-readable labels for each status.
	 *
	 * @return array<string,string>
	 */
	public static function labels() {
		return array(
			self::PENDING  => __( 'Pending', 'approvara' ),
			self::APPROVED => __( 'Approved', 'approvara' ),
			self::REJECTED => __( 'Rejected', 'approvara' ),
		);
	}

	/**
	 * Count users with a given status.
	 *
	 * @param string $status Status to count.
	 * @return int
	 */
	public static function count( $status ) {
		$query = new WP_User_Query(
			array(
				'meta_key'    => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $status, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'      => 'ID',
				'number'      => 1,
				'count_total' => true,
			)
		);

		return (int) $query->get_total();
	}

	/**
	 * Runs on plugin activation.
	 *
	 * Existing users have no saved status, so they are already treated as
	 * approved. We only store the version for future upgrades.
	 */
	public static function activate() {
		update_option( 'approvara_version', APPROVARA_VERSION );
	}
}
