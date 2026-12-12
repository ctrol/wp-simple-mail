<?php
/**
 * 文件 class-wpsm-retry.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Retry。
 */
final class WPSM_Retry {

	/**
	 * 属性 mailer。
	 *
	 * @var WPSM_Mailer
	 */
	private WPSM_Mailer $mailer;
	/**
	 * 属性 logs。
	 *
	 * @var WPSM_Log_Repository
	 */
	private WPSM_Log_Repository $logs;
	/**
	 * 属性 crypto。
	 *
	 * @var WPSM_Crypto
	 */
	private WPSM_Crypto $crypto;
	/**
	 * 属性 settings。
	 *
	 * @var WPSM_Settings
	 */
	private WPSM_Settings $settings;

	/**
	 * 方法 __construct。
	 *
	 * @param WPSM_Mailer         $mailer 参数.
	 * @param WPSM_Log_Repository $logs 参数.
	 * @param WPSM_Crypto         $crypto 参数.
	 * @param WPSM_Settings       $settings 参数.
	 * @return mixed
	 */
	public function __construct( WPSM_Mailer $mailer, WPSM_Log_Repository $logs, WPSM_Crypto $crypto, WPSM_Settings $settings ) {
		$this->mailer   = $mailer;
		$this->logs     = $logs;
		$this->crypto   = $crypto;
		$this->settings = $settings;
	}

	/**
	 * 方法 register_hooks。
	 */
	public function register_hooks(): void {
		add_action( 'wpsm_retry_email', array( $this, 'retry_scheduled' ) );
	}

	/**
	 * 方法 delay_for。
	 *
	 * @param int $auto_attempts 参数.
	 * @return int
	 */
	public static function delay_for( int $auto_attempts ): int {
		$delays = array( 5 * MINUTE_IN_SECONDS, 15 * MINUTE_IN_SECONDS, 30 * MINUTE_IN_SECONDS );

		return $delays[ $auto_attempts ] ?? $delays[2];
	}

	/**
	 * 方法 retry_scheduled。
	 *
	 * @param int $id 参数.
	 */
	public function retry_scheduled( int $id ): void {
		$this->retry( $id, true );
	}

	/**
	 * 方法 retry。
	 *
	 * @param int  $id 参数.
	 * @param bool $automatic 参数.
	 * @return mixed
	 */
	public function retry( int $id, bool $automatic = false ) {
		$log = $this->logs->get( $id );
		if ( ! $log ) {
			return new WP_Error( 'wpsm_log_missing', __( '邮件日志不存在或已被清理。', 'wp-simple-mail' ) );
		}
		if ( 'failed' !== $log['status'] ) {
			return new WP_Error( 'wpsm_log_status', __( '只有失败邮件可以重发，或该邮件正在由另一进程发送。', 'wp-simple-mail' ) );
		}
		if ( $automatic && ! $this->settings->get( 'auto_retry' ) ) {
			return new WP_Error( 'wpsm_retry_disabled', __( '自动重试已关闭。', 'wp-simple-mail' ) );
		}
		if ( $automatic && (int) $log['auto_attempts'] >= 3 ) {
			return new WP_Error( 'wpsm_retry_limit', __( '该邮件已达到自动重试上限。', 'wp-simple-mail' ) );
		}

		$json    = $this->crypto->decrypt( (string) $log['payload'] );
		$payload = '' !== $json ? json_decode( $json, true ) : null;
		if ( ! is_array( $payload ) || empty( $payload['to'] ) || ! array_key_exists( 'message', $payload ) ) {
			return new WP_Error( 'wpsm_payload_missing', __( '邮件正文不存在或无法解密，不能重发。', 'wp-simple-mail' ) );
		}

		$attachments = $payload['attachments'] ?? array();
		if ( ! is_array( $attachments ) ) {
			return new WP_Error( 'wpsm_attachments_invalid', __( '附件数据无效，不能重发。', 'wp-simple-mail' ) );
		}
		foreach ( $attachments as $path ) {
			if ( ! is_string( $path ) || ! is_readable( $path ) || ! is_file( $path ) ) {
				return new WP_Error( 'wpsm_attachment_missing', __( '原附件已不存在或不可读，请重新发送邮件。', 'wp-simple-mail' ) );
			}
		}

		if ( ! $this->logs->acquire_retry_lock( $id, $automatic ) ) {
			return new WP_Error( 'wpsm_retry_locked', __( '未能取得重发锁，请稍后检查邮件状态。', 'wp-simple-mail' ) );
		}

		wp_clear_scheduled_hook( 'wpsm_retry_email', array( $id ) );
		$this->mailer->begin_retry( $id );
		$sent = wp_mail(
			$payload['to'],
			(string) ( $payload['subject'] ?? '' ),
			(string) $payload['message'],
			$payload['headers'] ?? array(),
			$attachments
		);

		if ( ! $sent ) {
			$error = $this->mailer->get_last_error();

			return new WP_Error( 'wpsm_retry_failed', '' !== $error ? $error : __( '重发失败，请查看日志中的错误信息。', 'wp-simple-mail' ) );
		}

		return true;
	}
}
