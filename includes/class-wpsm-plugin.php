<?php
/**
 * 文件 class-wpsm-plugin.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Plugin。
 */
final class WPSM_Plugin {

	/**
	 * 属性 settings。
	 *
	 * @var WPSM_Settings
	 */
	private WPSM_Settings $settings;
	/**
	 * 属性 logs。
	 *
	 * @var WPSM_Log_Repository
	 */
	private WPSM_Log_Repository $logs;
	/**
	 * 属性 retry。
	 *
	 * @var WPSM_Retry
	 */
	private WPSM_Retry $retry;

	/**
	 * 方法 __construct。
	 *
	 * @return mixed
	 */
	public function __construct() {
		$crypto         = new WPSM_Crypto();
		$this->settings = new WPSM_Settings();
		$this->logs     = new WPSM_Log_Repository();
		$oauth          = new WPSM_OAuth( $this->settings, $crypto );
		$templates      = new WPSM_Templates( $this->settings );
		$mailer         = new WPSM_Mailer( $this->settings, $this->logs, $oauth, $crypto );
		$this->retry    = new WPSM_Retry( $mailer, $this->logs, $crypto, $this->settings );
		$diagnostics    = new WPSM_Diagnostics( $this->settings, $oauth );

		$this->settings->register_hooks();
		$mailer->register_hooks();
		$oauth->register_hooks();
		$templates->register_hooks();
		$this->retry->register_hooks();

		if ( is_admin() ) {
			$admin = new WPSM_Admin( $this->settings, $this->logs, $oauth, $mailer, $this->retry, $diagnostics, $crypto );
			$admin->register_hooks();
		}
	}

	/**
	 * 方法 register_hooks。
	 */
	public function register_hooks(): void {
		add_action( 'wpsm_cleanup_logs', array( $this, 'cleanup_logs' ) );
	}

	/**
	 * 方法 cleanup_logs。
	 */
	public function cleanup_logs(): void {
		$this->logs->delete_expired( (int) $this->settings->get( 'retention_days', 30 ) );
		update_option( 'wpsm_last_cleanup', time(), false );
	}

	/**
	 * 方法 activate。
	 */
	public static function activate(): void {
		add_option( WPSM_Settings::OPTION, WPSM_Settings::defaults(), '', false );
		$logs = new WPSM_Log_Repository();
		$logs->create_table();

		if ( ! wp_next_scheduled( 'wpsm_cleanup_logs' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wpsm_cleanup_logs' );
		}
	}

	/**
	 * 方法 deactivate。
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'wpsm_cleanup_logs' );
		wp_clear_scheduled_hook( 'wpsm_retry_email' );
		wp_clear_scheduled_hook( 'wpsm_send_queued_email' );
	}
}
