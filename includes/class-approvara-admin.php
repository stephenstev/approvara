<?php
/**
 * Users screen: status column, approve/reject links, bulk actions, filters and menu badge.
 *
 * @package Approvara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Changes to Users > All Users.
 */
class Approvara_Admin {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'manage_users_columns', array( __CLASS__, 'add_column' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'render_column' ), 10, 3 );
		add_filter( 'user_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'bulk_actions-users', array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-users', array( __CLASS__, 'handle_bulk_actions' ), 10, 3 );
		add_filter( 'views_users', array( __CLASS__, 'add_views' ) );
		add_action( 'pre_get_users', array( __CLASS__, 'filter_users_list' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu_badge' ), 99 );
	}

	/**
	 * Add the "Approval" column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function add_column( $columns ) {
		$columns['approvara_status'] = __( 'Approval', 'approvara' );
		return $columns;
	}

	/**
	 * Show the status badge.
	 *
	 * @param string $output      Column output.
	 * @param string $column_name Column key.
	 * @param int    $user_id     User ID.
	 * @return string
	 */
	public static function render_column( $output, $column_name, $user_id ) {
		if ( 'approvara_status' !== $column_name ) {
			return $output;
		}

		$status = Approvara_Status::get( $user_id );
		$labels = Approvara_Status::labels();

		return sprintf(
			'<span class="apv-badge apv-badge--%1$s">%2$s</span>',
			esc_attr( $status ),
			esc_html( $labels[ $status ] )
		);
	}

	/**
	 * Add Approve / Reject links under each username.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_User $user    User.
	 * @return array
	 */
	public static function row_actions( $actions, $user ) {
		if ( ! Approvara_Actions::can_manage( $user->ID ) ) {
			return $actions;
		}

		$status = Approvara_Status::get( $user->ID );

		if ( Approvara_Status::APPROVED !== $status ) {
			$actions['approvara_approve'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( Approvara_Actions::url( 'approve', $user->ID ) ),
				esc_html__( 'Approve', 'approvara' )
			);
		}

		if ( Approvara_Status::REJECTED !== $status && ! Approvara_Auth::is_exempt( $user ) ) {
			$actions['approvara_reject'] = sprintf(
				'<a href="%s" class="apv-reject-link">%s</a>',
				esc_url( Approvara_Actions::url( 'reject', $user->ID ) ),
				esc_html__( 'Reject', 'approvara' )
			);
		}

		return $actions;
	}

	/**
	 * Add bulk actions.
	 *
	 * @param array $actions Bulk actions.
	 * @return array
	 */
	public static function bulk_actions( $actions ) {
		$actions['approvara_approve'] = __( 'Approve', 'approvara' );
		$actions['approvara_reject']  = __( 'Reject', 'approvara' );
		return $actions;
	}

	/**
	 * Handle bulk actions. WordPress has already checked the bulk-users nonce.
	 *
	 * @param string $redirect_to Redirect URL.
	 * @param string $doaction    Action.
	 * @param int[]  $user_ids    Selected users.
	 * @return string
	 */
	public static function handle_bulk_actions( $redirect_to, $doaction, $user_ids ) {
		if ( ! in_array( $doaction, array( 'approvara_approve', 'approvara_reject' ), true ) ) {
			return $redirect_to;
		}

		$action = 'approvara_approve' === $doaction ? 'approve' : 'reject';
		$count  = Approvara_Actions::apply( $action, (array) $user_ids );

		return add_query_arg(
			array(
				'approvara_done'  => $action,
				'approvara_count' => $count,
			),
			$redirect_to
		);
	}

	/**
	 * Add "Pending" and "Rejected" links above the users list.
	 *
	 * @param array $views Views.
	 * @return array
	 */
	public static function add_views( $views ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		$current = isset( $_GET['approvara_status'] ) ? sanitize_key( wp_unslash( $_GET['approvara_status'] ) ) : '';
		$labels  = Approvara_Status::labels();

		foreach ( array( Approvara_Status::PENDING, Approvara_Status::REJECTED ) as $status ) {
			$views[ 'approvara_' . $status ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( add_query_arg( 'approvara_status', $status, admin_url( 'users.php' ) ) ),
				$current === $status ? ' class="current" aria-current="page"' : '',
				esc_html( $labels[ $status ] ),
				esc_html( number_format_i18n( Approvara_Status::count( $status ) ) )
			);
		}

		return $views;
	}

	/**
	 * Filter the users list by status.
	 *
	 * @param WP_User_Query $query Query.
	 */
	public static function filter_users_list( $query ) {
		global $pagenow;

		if ( 'users.php' !== $pagenow || ! empty( $query->query_vars['meta_key'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		$status = isset( $_GET['approvara_status'] ) ? sanitize_key( wp_unslash( $_GET['approvara_status'] ) ) : '';

		if ( in_array( $status, array( Approvara_Status::PENDING, Approvara_Status::REJECTED ), true ) ) {
			$query->set( 'meta_key', Approvara_Status::META_KEY ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$query->set( 'meta_value', $status ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		}
	}

	/**
	 * Show the pending count as a bubble on the Users menu.
	 */
	public static function menu_badge() {
		global $menu;

		if ( ! current_user_can( 'list_users' ) || ! is_array( $menu ) ) {
			return;
		}

		$count = Approvara_Status::count( Approvara_Status::PENDING );

		if ( ! $count ) {
			return;
		}

		foreach ( $menu as $key => $item ) {
			if ( isset( $item[2] ) && 'users.php' === $item[2] ) {
				$menu[ $key ][0] .= sprintf( // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
					' <span class="awaiting-mod count-%1$d"><span class="pending-count">%2$s</span></span>',
					$count,
					esc_html( number_format_i18n( $count ) )
				);
				break;
			}
		}
	}
}
