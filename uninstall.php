<?php
/**
 * Clean up when the plugin is deleted.
 *
 * @package Approvara
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_metadata( 'user', 0, 'approvara_status', '', true );
delete_option( 'approvara_version' );
delete_option( 'approvara_settings' );
