<?php
/**
 * Dashboard widget with pending users and Approve / Reject buttons.
 *
 * @package Approvara
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Users waiting for approval" dashboard widget.
 */
class Approvara_Dashboard {

	const LIMIT = 5;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register' ) );
	}

	/**
	 * Add the widget for users who can see the users list.
	 */
	public static function register() {
		if ( ! current_user_can( 'list_users' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'approvara_pending',
			__( 'Users waiting for approval', 'approvara' ),
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Render the widget.
	 */
	public static function render() {
		$query = new WP_User_Query(
			array(
				'meta_key'    => Approvara_Status::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => Approvara_Status::PENDING, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'      => self::LIMIT,
				'orderby'     => 'registered',
				'order'       => 'DESC',
				'count_total' => true,
			)
		);

		$users = $query->get_results();
		$total = (int) $query->get_total();

		if ( ! $users ) {
			?>
			<div class="apv-widget-empty">
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'All caught up! No users are waiting.', 'approvara' ); ?>
			</div>
			<?php
			return;
		}
		?>
		<ul class="apv-widget-list">
			<?php foreach ( $users as $user ) : ?>
				<li class="apv-widget-item">
					<span class="dashicons dashicons-admin-users apv-avatar" aria-hidden="true"></span>
					<div class="apv-widget-info">
						<strong><?php echo esc_html( $user->display_name ); ?></strong>
						<span class="apv-muted"><?php echo esc_html( $user->user_email ); ?></span>
						<span class="apv-muted">
							<?php
							$registered = strtotime( $user->user_registered . ' UTC' );
							/* translators: %s: Human-readable time difference, e.g. "2 hours". */
							echo esc_html( sprintf( __( 'Registered %s ago', 'approvara' ), human_time_diff( $registered, time() ) ) );
							?>
						</span>
					</div>
					<div class="apv-widget-actions">
						<?php Approvara_Page::action_buttons( $user, Approvara_Status::PENDING ); ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="apv-widget-footer">
			<a href="<?php echo esc_url( Approvara_Page::url( 'pending' ) ); ?>">
				<?php
				/* translators: %s: Number of pending users. */
				echo esc_html( sprintf( __( 'View all pending users (%s)', 'approvara' ), number_format_i18n( $total ) ) );
				?>
			</a>
		</p>
		<?php
	}
}
