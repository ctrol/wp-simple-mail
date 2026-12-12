<?php
/**
 * Plugin Name: 邮擎
 * Description: 多通道邮件发送、OAuth 授权、邮件日志、失败重发与连接诊断。
 * Version:     1.5.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author:      老九
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-simple-mail
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPSM_VERSION', '1.5.0' );
define( 'WPSM_FILE', __FILE__ );
define( 'WPSM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPSM_URL', plugin_dir_url( __FILE__ ) );

require_once WPSM_DIR . 'includes/class-wpsm-crypto.php';
require_once WPSM_DIR . 'includes/class-wpsm-settings.php';
require_once WPSM_DIR . 'includes/class-wpsm-log-repository.php';
require_once WPSM_DIR . 'includes/class-wpsm-oauth.php';
require_once WPSM_DIR . 'includes/class-wpsm-templates.php';
require_once WPSM_DIR . 'includes/class-wpsm-mailer.php';
require_once WPSM_DIR . 'includes/class-wpsm-retry.php';
require_once WPSM_DIR . 'includes/class-wpsm-diagnostics.php';
require_once WPSM_DIR . 'includes/class-wpsm-dashboard.php';
require_once WPSM_DIR . 'includes/class-wpsm-admin.php';
require_once WPSM_DIR . 'includes/class-wpsm-plugin.php';

register_activation_hook( __FILE__, array( 'WPSM_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WPSM_Plugin', 'deactivate' ) );

/**
 * 返回插件单例。
 *
 * @return WPSM_Plugin
 */
function wpsm(): WPSM_Plugin {
	static $plugin = null;

	if ( ! $plugin instanceof WPSM_Plugin ) {
		$plugin = new WPSM_Plugin();
		$plugin->register_hooks();
	}

	return $plugin;
}

add_action( 'plugins_loaded', 'wpsm' );

add_action( 'init', 'wpsm_load_textdomain' );

/**
 * 加载插件翻译文件。
 */
function wpsm_load_textdomain(): void {
	load_plugin_textdomain( 'wp-simple-mail', false, dirname( plugin_basename( WPSM_FILE ) ) . '/languages' );
}
