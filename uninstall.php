<?php
/**
 * 插件卸载清理逻辑。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

wp_clear_scheduled_hook( 'wpsm_cleanup_logs' );
wp_clear_scheduled_hook( 'wpsm_retry_email' );
delete_option( 'wpsm_settings' );
delete_option( 'wpsm_gmail_tokens' );
delete_option( 'wpsm_outlook_tokens' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- 卸载时需要删除插件自建数据表。
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wpsm_logs" );
