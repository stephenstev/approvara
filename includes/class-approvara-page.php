<?php
/**
 * Users > Approvals page: summary cards, pending / rejected lists and settings.
 *
 * @package Approvara
 */

defined( 'ABSPATH' ) || exit;

/**
 * The main admin page.
 */
class Approvara_Page {

	const SLUG     = 'approvara';
	const PER_PAGE = 20;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( APPROVARA_FILE ), array( __CLASS__, 'plugin_links' ) );
	}

	/**
	 * Add Users > Approvals.
	 */
	public static function add_menu() {
		$count = Approvara_Status::count( Approvara_Status::PENDING );
		$label = __( 'Approvals', 'approvara' );

		if ( $count ) {
			$label .= sprintf(
				' <span class="awaiting-mod count-%1$d"><span class="pending-count">%2$s</span></span>',
				$count,
				esc_html( number_format_i18n( $count ) )
			);
		}

		add_users_page(
			__( 'User Approvals', 'approvara' ),
			$label,
			'list_users',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function plugin_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( self::url( 'settings' ) ),
				esc_html__( 'Settings', 'approvara' )
			)
		);
		return $links;
	}

	/**
	 * Load admin styles on our screens only.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue_assets( $hook ) {
		if ( in_array( $hook, array( 'users_page_' . self::SLUG, 'users.php', 'index.php' ), true ) ) {
			wp_enqueue_style(
				'approvara-admin',
				plugins_url( 'assets/admin.css', APPROVARA_FILE ),
				array(),
				APPROVARA_VERSION
			);
		}
	}

	/**
	 * URL of a tab on this page.
	 *
	 * @param string $tab pending|rejected|settings.
	 * @return string
	 */
	public static function url( $tab = 'pending' ) {
		return add_query_arg(
			array(
				'page' => self::SLUG,
				'tab'  => $tab,
			),
			admin_url( 'users.php' )
		);
	}

	/**
	 * Render the page.
	 */
	public static function render() {
		if ( ! current_user_can( 'list_users' ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'approvara' ), 403 );
		}

		$tabs = array(
			'pending'  => __( 'Pending', 'approvara' ),
			'rejected' => __( 'Rejected', 'approvara' ),
		);

		if ( current_user_can( 'manage_options' ) ) {
			$tabs['settings'] = __( 'Settings', 'approvara' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'pending';
		$tab = array_key_exists( $tab, $tabs ) ? $tab : 'pending';

		$pending  = Approvara_Status::count( Approvara_Status::PENDING );
		$rejected = Approvara_Status::count( Approvara_Status::REJECTED );
		$counts   = count_users();
		$approved = max( 0, (int) $counts['total_users'] - $pending - $rejected );
		?>
		<div class="wrap apv-wrap">
			<h1 class="apv-title">
				<span class="dashicons dashicons-shield-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'User Approvals', 'approvara' ); ?>
			</h1>

			<div class="apv-stats">
				<a class="apv-stat apv-stat--pending" href="<?php echo esc_url( self::url( 'pending' ) ); ?>">
					<span class="apv-stat__num"><?php echo esc_html( number_format_i18n( $pending ) ); ?></span>
					<span class="apv-stat__label"><?php esc_html_e( 'Waiting for approval', 'approvara' ); ?></span>
				</a>
				<div class="apv-stat apv-stat--approved">
					<span class="apv-stat__num"><?php echo esc_html( number_format_i18n( $approved ) ); ?></span>
					<span class="apv-stat__label"><?php esc_html_e( 'Approved users', 'approvara' ); ?></span>
				</div>
				<a class="apv-stat apv-stat--rejected" href="<?php echo esc_url( self::url( 'rejected' ) ); ?>">
					<span class="apv-stat__num"><?php echo esc_html( number_format_i18n( $rejected ) ); ?></span>
					<span class="apv-stat__label"><?php esc_html_e( 'Rejected', 'approvara' ); ?></span>
				</a>
			</div>

			<nav class="nav-tab-wrapper apv-tabs" aria-label="<?php esc_attr_e( 'Approval sections', 'approvara' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( self::url( $key ) ); ?>" class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>"<?php echo $tab === $key ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $label ); ?>
						<?php if ( 'pending' === $key && $pending ) : ?>
							<span class="apv-tab-count"><?php echo esc_html( number_format_i18n( $pending ) ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( 'settings' === $tab ) {
				Approvara_Settings::render();
			} else {
				self::render_list( $tab );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Render the pending or rejected users table.
	 *
	 * @param string $status pending|rejected.
	 */
	private static function render_list( $status ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;

		$query = new WP_User_Query(
			array(
				'meta_key'    => Approvara_Status::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $status, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'      => self::PER_PAGE,
				'paged'       => $paged,
				'orderby'     => 'registered',
				'order'       => 'DESC',
				'count_total' => true,
			)
		);

		$users = $query->get_results();
		$total = (int) $query->get_total();

		if ( ! $users ) {
			?>
			<div class="apv-empty">
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<p>
					<?php
					echo 'pending' === $status
						? esc_html__( 'All caught up! No users are waiting for approval.', 'approvara' )
						: esc_html__( 'No rejected users.', 'approvara' );
					?>
				</p>
			</div>
			<?php
			return;
		}
		?>
		<table class="widefat striped apv-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'User', 'approvara' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Email', 'approvara' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Registered', 'approvara' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Role', 'approvara' ); ?></th>
					<th scope="col" class="apv-col-actions"><?php esc_html_e( 'Actions', 'approvara' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $users as $user ) : ?>
					<tr>
						<td class="apv-user">
							<span class="dashicons dashicons-admin-users apv-avatar" aria-hidden="true"></span>
							<span>
								<strong><?php echo esc_html( $user->display_name ); ?></strong><br>
								<span class="apv-muted">@<?php echo esc_html( $user->user_login ); ?></span>
							</span>
						</td>
						<td><a href="mailto:<?php echo esc_attr( $user->user_email ); ?>"><?php echo esc_html( $user->user_email ); ?></a></td>
						<td>
							<?php
							$registered = strtotime( $user->user_registered . ' UTC' );
							/* translators: %s: Human-readable time difference, e.g. "2 hours". */
							echo esc_html( sprintf( __( '%s ago', 'approvara' ), human_time_diff( $registered, time() ) ) );
							?>
						</td>
						<td><?php echo esc_html( self::role_names( $user ) ); ?></td>
						<td class="apv-col-actions">
							<?php self::action_buttons( $user, $status ); ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		$pages = (int) ceil( $total / self::PER_PAGE );

		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%', self::url( $status ) ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			);
			echo '</div></div>';
		}
	}

	/**
	 * Approve / Reject buttons for a user.
	 *
	 * @param WP_User $user   User.
	 * @param string  $status Current status.
	 */
	public static function action_buttons( WP_User $user, $status ) {
		if ( ! Approvara_Actions::can_manage( $user->ID ) ) {
			echo '<span class="apv-muted">&mdash;</span>';
			return;
		}

		printf(
			'<a class="button button-primary apv-btn-approve" href="%1$s">%2$s</a> ',
			esc_url( Approvara_Actions::url( 'approve', $user->ID ) ),
			esc_html__( 'Approve', 'approvara' )
		);

		if ( Approvara_Status::PENDING === $status ) {
			printf(
				'<a class="button apv-btn-reject" href="%1$s">%2$s</a>',
				esc_url( Approvara_Actions::url( 'reject', $user->ID ) ),
				esc_html__( 'Reject', 'approvara' )
			);
		}
	}

	/**
	 * Translated role names for a user.
	 *
	 * @param WP_User $user User.
	 * @return string
	 */
	private static function role_names( WP_User $user ) {
		$wp_roles = wp_roles();
		$names    = array();

		foreach ( $user->roles as $role ) {
			if ( isset( $wp_roles->role_names[ $role ] ) ) {
				$names[] = translate_user_role( $wp_roles->role_names[ $role ] );
			}
		}

		return $names ? implode( ', ', $names ) : '—';
	}
}
