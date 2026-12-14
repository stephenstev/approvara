<?php
/**
 * Plugin Name:       Approvara – New User Approval
 * Description:       New users must be approved by an administrator before they can log in. Includes an Approvals page, dashboard widget, editable email templates and notification settings.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Stephenraj M
 * Author URI:        https://github.com/stephenstev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       approvara
 *
 * @package Approvara
 */

defined( 'ABSPATH' ) || exit;

define( 'APPROVARA_VERSION', '1.0.0' );
define( 'APPROVARA_FILE', __FILE__ );
define( 'APPROVARA_DIR', plugin_dir_path( __FILE__ ) );

require_once APPROVARA_DIR . 'includes/class-approvara-status.php';
require_once APPROVARA_DIR . 'includes/class-approvara-auth.php';
require_once APPROVARA_DIR . 'includes/class-approvara-emails.php';
require_once APPROVARA_DIR . 'includes/class-approvara-settings.php';
require_once APPROVARA_DIR . 'includes/class-approvara-actions.php';
require_once APPROVARA_DIR . 'includes/class-approvara-admin.php';
require_once APPROVARA_DIR . 'includes/class-approvara-page.php';
require_once APPROVARA_DIR . 'includes/class-approvara-dashboard.php';

register_activation_hook( __FILE__, array( 'Approvara_Status', 'activate' ) );

add_action(
	'plugins_loaded',
	static function () {
		Approvara_Auth::init();
		Approvara_Emails::init();

		if ( is_admin() ) {
			Approvara_Settings::init();
			Approvara_Actions::init();
			Approvara_Admin::init();
			Approvara_Page::init();
			Approvara_Dashboard::init();
		}
	}
);
