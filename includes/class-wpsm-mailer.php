<?php
/**
 * 文件 class-wpsm-mailer.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Mailer。
 */
final class WPSM_Mailer {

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
	 * 属性 oauth。
	 *
	 * @var WPSM_OAuth
	 */
	private WPSM_OAuth $oauth;
	/**
	 * 属性 crypto。
	 *
	 * @var WPSM_Crypto
	 */
	private WPSM_Crypto $crypto;
	/**
	 * 属性 current_atts。
	 *
	 * @var ?array
	 */
	private ?array $current_atts = null;
	/**
	 * 属性 current_log_id。
	 *
	 * @var int
	 */
	private int $current_log_id = 0;
	/**
	 * 属性 current_channel。
	 *
	 * @var string
	 */
	private string $current_channel = '';
	/**
	 * 属性 current_is_test。
	 *
	 * @var bool
	 */
	private bool $current_is_test = false;
	/**
	 * 属性 retry_log_id。
	 *
	 * @var int
	 */
	private int $retry_log_id = 0;
	/**
	 * 属性 test_mode。
	 *
	 * @var bool
	 */
	private bool $test_mode = false;
	/**
	 * 属性 last_error。
	 *
	 * @var string
	 */
	private string $last_error = '';

	/**
	 * 方法 __construct。
	 *
	 * @param WPSM_Settings       $settings 参数.
	 * @param WPSM_Log_Repository $logs 参数.
	 * @param WPSM_OAuth          $oauth 参数.
	 * @param WPSM_Crypto         $crypto 参数.
	 * @return mixed
	 */
	public function __construct( WPSM_Settings $settings, WPSM_Log_Repository $logs, WPSM_OAuth $oauth, WPSM_Crypto $crypto ) {
		$this->settings = $settings;
		$this->logs     = $logs;
		$this->oauth    = $oauth;
		$this->crypto   = $crypto;
	}

	/**
	 * 方法 register_hooks。
	 */
	public function register_hooks(): void {
		add_filter( 'wp_mail', array( $this, 'capture_mail' ), 999 );
		add_filter( 'pre_wp_mail', array( $this, 'maybe_delay' ), 999, 2 );
		add_action( 'wpsm_send_queued_email', array( $this, 'send_queued_email' ) );
		add_filter( 'wp_mail_from', array( $this, 'filter_from_email' ), 999 );
		add_filter( 'wp_mail_from_name', array( $this, 'filter_from_name' ), 999 );
		add_action( 'phpmailer_init', array( $this, 'configure' ), 999 );
		add_action( 'wp_mail_succeeded', array( $this, 'mail_succeeded' ) );
		add_action( 'wp_mail_failed', array( $this, 'mail_failed' ) );
	}

	/**
	 * 方法 capture_mail。
	 *
	 * @param array $atts 参数.
	 * @return array
	 */
	public function capture_mail( array $atts ): array {
		$this->current_atts    = $atts;
		$this->current_is_test = $this->test_mode;
		$this->current_channel = $this->settings->get( 'enabled' ) || $this->test_mode
			? (string) $this->settings->get( 'channel', 'php' )
			: 'default';
		$this->last_error      = '';

		if ( $this->retry_log_id > 0 ) {
			$this->current_log_id = $this->retry_log_id;
		} elseif ( $this->settings->get( 'enabled' ) || $this->current_is_test ) {
			$this->current_log_id = $this->logs->start( $atts, $this->current_channel, $this->current_is_test );
		} else {
			$this->current_log_id = 0;
		}

		return $atts;
	}

	/**
	 * 将自动触发的邮件加入延迟发送队列。
	 *
	 * @param mixed $preempt 参数.
	 * @param mixed $atts 参数.
	 * @return mixed
	 */
	public function maybe_delay( $preempt, $atts ) {
		if ( null !== $preempt || ! is_array( $atts ) || ! $this->should_delay() ) {
			return $preempt;
		}

		$delay = $this->random_delay();
		if ( $delay < 1 ) {
			return $preempt;
		}

		try {
			$json = wp_json_encode(
				array(
					'to'          => $atts['to'] ?? '',
					'subject'     => $atts['subject'] ?? '',
					'message'     => $atts['message'] ?? '',
					'headers'     => $this->safe_headers( $atts['headers'] ?? array() ),
					'attachments' => $this->safe_attachments( $atts['attachments'] ?? array() ),
				)
			);
			if ( ! is_string( $json ) ) {
				return $preempt;
			}
			$payload = $this->crypto->encrypt( $json );
		} catch ( RuntimeException $exception ) {
			return $preempt;
		}

		$scheduled = wp_schedule_single_event( time() + $delay, 'wpsm_send_queued_email', array( $this->current_log_id ) );
		if ( ! $scheduled || is_wp_error( $scheduled ) ) {
			return $preempt;
		}

		$this->logs->mark_queued( $this->current_log_id, $payload );
		$this->reset_context();

		return true;
	}

	/**
	 * 发送延迟队列中的邮件。
	 *
	 * @param int $log_id 参数.
	 */
	public function send_queued_email( int $log_id ): void {
		$log = $this->logs->get( $log_id );
		if ( ! $log || 'pending' !== (string) $log['status'] || '' === (string) ( $log['payload'] ?? '' ) ) {
			return;
		}

		$channel = (string) ( $log['channel'] ?? '' );
		if ( ! $this->settings->get( 'enabled' ) ) {
			$this->logs->mark_failed( $log_id, $channel, __( '插件通道未启用，延迟邮件未发送。', 'wp-simple-mail' ), (string) $log['payload'], null );
			return;
		}

		$json    = $this->crypto->decrypt( (string) $log['payload'] );
		$payload = '' !== $json ? json_decode( $json, true ) : null;
		if ( ! is_array( $payload ) || empty( $payload['to'] ) || ! array_key_exists( 'message', $payload ) ) {
			$this->logs->mark_failed( $log_id, $channel, __( '延迟邮件内容无法解密或已失效，邮件未发送。', 'wp-simple-mail' ), '', null );
			return;
		}

		$attachments = $payload['attachments'] ?? array();
		if ( ! is_array( $attachments ) ) {
			$attachments = array();
		}
		foreach ( $attachments as $path ) {
			if ( ! is_string( $path ) || ! is_readable( $path ) || ! is_file( $path ) ) {
				$this->logs->mark_failed( $log_id, $channel, __( '原附件已不存在或不可读，延迟邮件未发送。', 'wp-simple-mail' ), (string) $log['payload'], null );
				return;
			}
		}

		if ( ! $this->logs->acquire_queue_lock( $log_id ) ) {
			return;
		}

		$this->begin_queued_send( $log_id );
		$sent = wp_mail(
			$payload['to'],
			(string) ( $payload['subject'] ?? '' ),
			(string) $payload['message'],
			$payload['headers'] ?? array(),
			$attachments
		);

		if ( ! $sent && null !== $this->current_atts ) {
			$error = '' !== $this->last_error ? $this->last_error : __( '延迟邮件发送失败。', 'wp-simple-mail' );
			$this->logs->mark_failed( $log_id, $this->current_channel, $error, (string) $log['payload'], null );
			$this->reset_context();
		}
	}

	/**
	 * 方法 configure。
	 *
	 * @param mixed $phpmailer 参数.
	 */
	public function configure( $phpmailer ): void {
		if ( null === $this->current_atts || ( ! $this->settings->get( 'enabled' ) && ! $this->current_is_test ) ) {
			return;
		}

		$channel = $this->current_channel;
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer 的公有属性名为 PascalCase。
		$phpmailer->Timeout = 20;

		if ( 'php' === $channel ) {
			$phpmailer->isMail();
		} elseif ( in_array( $channel, array( '163', 'smtp' ), true ) ) {
			$this->configure_smtp( $phpmailer, $channel );
		} elseif ( in_array( $channel, array( 'gmail', 'outlook' ), true ) ) {
			$this->configure_oauth( $phpmailer, $channel );
		}

		$from_email = (string) $this->settings->get( 'from_email', '' );
		if ( $from_email && $this->settings->get( 'force_from' ) ) {
			$phpmailer->setFrom( $from_email, (string) $this->settings->get( 'from_name', '' ), false );
		}

		$reply_to = (string) $this->settings->get( 'reply_to', '' );
		if ( $reply_to && ( $this->settings->get( 'force_from' ) || ! $phpmailer->getReplyToAddresses() ) ) {
			$phpmailer->clearReplyTos();
			$phpmailer->addReplyTo( $reply_to );
		}
	}

	/**
	 * 方法 filter_from_email。
	 *
	 * @param string $email 参数.
	 * @return string
	 */
	public function filter_from_email( string $email ): string {
		if ( ! $this->should_filter_sender() ) {
			return $email;
		}

		$configured = (string) $this->settings->get( 'from_email', '' );
		$is_default = '' === $email || str_starts_with( $email, 'wordpress@' );
		if ( '' === $configured && $is_default && ! $this->settings->get( 'force_from' ) ) {
			if ( in_array( $this->current_channel, array( 'gmail', 'outlook' ), true ) ) {
				$configured = (string) $this->settings->get( $this->current_channel . '_email', '' );
			} elseif ( '163' === $this->current_channel ) {
				$configured = (string) $this->settings->get( 'smtp_username', '' );
			}
		}
		if ( $configured && is_email( $configured ) && ( $this->settings->get( 'force_from' ) || $is_default ) ) {
			return $configured;
		}

		return $email;
	}

	/**
	 * 方法 filter_from_name。
	 *
	 * @param string $name 参数.
	 * @return string
	 */
	public function filter_from_name( string $name ): string {
		if ( ! $this->should_filter_sender() ) {
			return $name;
		}

		$configured = (string) $this->settings->get( 'from_name', '' );
		if ( $configured && ( $this->settings->get( 'force_from' ) || '' === $name || 'WordPress' === $name ) ) {
			return $configured;
		}

		return $name;
	}

	// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter.Found -- wp_mail_succeeded 钩子签名要求保留该参数。
	/**
	 * 方法 mail_succeeded。
	 *
	 * @param mixed $mail_data 参数.
	 */
	public function mail_succeeded( $mail_data ): void {
		if ( null === $this->current_atts || $this->current_log_id < 1 ) {
			$this->reset_context();
			return;
		}

		$this->logs->mark_sent( $this->current_log_id, $this->current_channel );
		wp_clear_scheduled_hook( 'wpsm_retry_email', array( $this->current_log_id ) );
		$this->reset_context();
	}
	// phpcs:enable Generic.CodeAnalysis.UnusedFunctionParameter.Found

	/**
	 * 方法 mail_failed。
	 *
	 * @param WP_Error $error 参数.
	 */
	public function mail_failed( WP_Error $error ): void {
		if ( null === $this->current_atts || $this->current_log_id < 1 ) {
			$this->reset_context();
			return;
		}

		$message = $this->sanitize_error( $error->get_error_message() );
		$payload = '';

		try {
			$json = wp_json_encode(
				array(
					'to'          => $this->current_atts['to'] ?? '',
					'subject'     => $this->current_atts['subject'] ?? '',
					'message'     => $this->current_atts['message'] ?? '',
					'headers'     => $this->safe_headers( $this->current_atts['headers'] ?? array() ),
					'attachments' => $this->safe_attachments( $this->current_atts['attachments'] ?? array() ),
				)
			);
			if ( is_string( $json ) ) {
				$payload = $this->crypto->encrypt( $json );
			}
		} catch ( RuntimeException $exception ) {
			/* translators: %s: 加密异常信息 */
			$message .= sprintf( __( '；正文未保存：%s', 'wp-simple-mail' ), $exception->getMessage() );
		}

		$row           = $this->logs->get( $this->current_log_id );
		$auto_attempts = (int) ( $row['auto_attempts'] ?? 0 );
		$next_retry    = null;

		if ( '' !== $payload && $this->settings->get( 'auto_retry' ) && $auto_attempts < 3 ) {
			$next_retry = time() + WPSM_Retry::delay_for( $auto_attempts );
		}

		$this->logs->mark_failed( $this->current_log_id, $this->current_channel, $message, $payload, $next_retry );
		$this->last_error = $message;

		if ( $next_retry && ! wp_next_scheduled( 'wpsm_retry_email', array( $this->current_log_id ) ) ) {
			wp_schedule_single_event( $next_retry, 'wpsm_retry_email', array( $this->current_log_id ) );
		}

		$this->reset_context();
	}

	/**
	 * 方法 begin_retry。
	 *
	 * @param int $id 参数.
	 */
	public function begin_retry( int $id ): void {
		$this->retry_log_id = $id;
		$this->test_mode    = false;
	}

	/**
	 * 开始发送延迟队列中的邮件，复用原日志且不再次进入延迟队列。
	 *
	 * @param int $id 参数.
	 */
	public function begin_queued_send( int $id ): void {
		$this->retry_log_id = $id;
		$this->test_mode    = false;
	}

	/**
	 * 方法 send_test。
	 *
	 * @param string $recipient 参数.
	 * @return bool
	 */
	public function send_test( string $recipient ): bool {
		$this->test_mode  = true;
		$this->last_error = '';
		$channel          = (string) $this->settings->get( 'channel', 'php' );
		$channels         = WPSM_Settings::channels();
		$label            = $channels[ $channel ] ?? $channel;
		$sent             = wp_mail(
			$recipient,
			__( '邮擎测试邮件', 'wp-simple-mail' ),
			sprintf(
				/* translators: 1: 站点地址，2: 邮件通道名称，3: 当前时间 */
				__( "这是一封邮擎测试邮件。\n\n站点：%1\$s\n通道：%2\$s\n时间：%3\$s UTC", 'wp-simple-mail' ),
				home_url(),
				$label,
				gmdate( 'Y-m-d H:i:s' )
			)
		);
		$this->test_mode = false;

		if ( ! $sent && '' === $this->last_error ) {
			$this->last_error = __( 'wp_mail() 返回失败，请检查通道配置和日志。', 'wp-simple-mail' );
		}

		return $sent;
	}

	/**
	 * 方法 get_last_error。
	 *
	 * @return string
	 */
	public function get_last_error(): string {
		return $this->last_error;
	}

	/**
	 * 方法 configure_smtp。
	 *
	 * @param mixed  $phpmailer 参数.
	 * @param string $channel 参数.
	 */
	private function configure_smtp( $phpmailer, string $channel ): void {
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer 公有属性。
		$phpmailer->isSMTP();
		$phpmailer->Host     = '163' === $channel ? 'smtp.163.com' : (string) $this->settings->get( 'smtp_host', '' );
		$phpmailer->Port     = (int) $this->settings->get( 'smtp_port', 465 );
		$phpmailer->SMTPAuth = '163' === $channel ? true : (bool) $this->settings->get( 'smtp_auth', 1 );
		$phpmailer->Username = (string) $this->settings->get( 'smtp_username', '' );
		$phpmailer->Password = $this->settings->get_secret( 'smtp_password' );
		$encryption          = (string) $this->settings->get( 'smtp_encryption', 'ssl' );

		if ( in_array( $encryption, array( 'ssl', 'tls' ), true ) ) {
			$phpmailer->SMTPSecure  = $encryption;
			$phpmailer->SMTPAutoTLS = true;
		} else {
			$phpmailer->SMTPSecure  = '';
			$phpmailer->SMTPAutoTLS = false;
		}
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	/**
	 * 方法 configure_oauth。
	 *
	 * @param mixed  $phpmailer 参数.
	 * @param string $channel 参数.
	 */
	private function configure_oauth( $phpmailer, string $channel ): void {
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer 公有属性。
		$email = (string) $this->settings->get( $channel . '_email', '' );
		$phpmailer->isSMTP();
		$phpmailer->Host       = 'gmail' === $channel ? 'smtp.gmail.com' : 'smtp.office365.com';
		$phpmailer->Port       = 'gmail' === $channel ? 465 : 587;
		$phpmailer->SMTPSecure = 'gmail' === $channel ? 'ssl' : 'tls';
		$phpmailer->SMTPAuth   = true;
		$phpmailer->AuthType   = 'XOAUTH2';
		$phpmailer->Username   = $email;

		$provider_file = ABSPATH . WPINC . '/PHPMailer/OAuthTokenProvider.php';
		if ( ! interface_exists( 'PHPMailer\\PHPMailer\\OAuthTokenProvider' ) && is_readable( $provider_file ) ) {
			require_once $provider_file;
		}
		require_once WPSM_DIR . 'includes/class-wpsm-oauth-token-provider.php';

		if ( class_exists( 'WPSM_OAuth_Token_Provider' ) ) {
			$phpmailer->setOAuth( new WPSM_OAuth_Token_Provider( $this->oauth, $channel, $email ) );
		}
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	/**
	 * 方法 should_filter_sender。
	 *
	 * @return bool
	 */
	private function should_filter_sender(): bool {
		return null !== $this->current_atts && ( $this->settings->get( 'enabled' ) || $this->current_is_test );
	}

	/**
	 * 当前邮件是否应进入延迟发送队列。
	 *
	 * @return bool
	 */
	private function should_delay(): bool {
		if ( $this->test_mode || $this->retry_log_id > 0 ) {
			return false;
		}
		if ( ! $this->settings->get( 'enabled' ) || ! $this->settings->get( 'delay_enabled', 1 ) ) {
			return false;
		}

		return null !== $this->current_atts && $this->current_log_id > 0;
	}

	/**
	 * 计算当前邮件的随机延迟秒数。
	 *
	 * @return int
	 */
	private function random_delay(): int {
		$min = max( 1, (int) $this->settings->get( 'delay_min', 5 ) );
		$max = max( $min, (int) $this->settings->get( 'delay_max', 60 ) );

		return (int) wp_rand( $min, $max );
	}

	/**
	 * 方法 safe_headers。
	 *
	 * @param mixed $headers 参数.
	 * @return array
	 */
	private function safe_headers( $headers ): array {
		if ( is_string( $headers ) ) {
			$parts   = preg_split( '/\r\n|\n|\r/', $headers );
			$headers = is_array( $parts ) ? $parts : array();
		}
		if ( ! is_array( $headers ) ) {
			return array();
		}

		$safe = array();
		foreach ( $headers as $key => $value ) {
			$name = is_string( $key ) ? $key : '';
			if ( is_string( $value ) && preg_match( '/^(?:authorization|proxy-authorization)\s*:/i', ltrim( $value ) ) ) {
				continue;
			}
			if ( $name && in_array( strtolower( $name ), array( 'authorization', 'proxy-authorization' ), true ) ) {
				continue;
			}
			$safe[ $key ] = $value;
		}

		return $safe;
	}

	/**
	 * 方法 safe_attachments。
	 *
	 * @param mixed $attachments 参数.
	 * @return array
	 */
	private function safe_attachments( $attachments ): array {
		if ( is_string( $attachments ) ) {
			$attachments = explode( "\n", str_replace( "\r\n", "\n", $attachments ) );
		}
		if ( ! is_array( $attachments ) ) {
			return array();
		}

		return array_values(
			array_filter(
				$attachments,
				static function ( $path ): bool {
					return is_string( $path ) && '' !== $path;
				}
			)
		);
	}

	/**
	 * 方法 sanitize_error。
	 *
	 * @param string $message 参数.
	 * @return string
	 */
	private function sanitize_error( string $message ): string {
		$message = sanitize_text_field( $message );
		$secrets = array(
			$this->settings->get_secret( 'smtp_password' ),
			$this->settings->get_secret( 'gmail_client_secret' ),
			$this->settings->get_secret( 'outlook_client_secret' ),
			(string) $this->settings->get( 'smtp_username', '' ),
		);
		$secrets = array_filter( $secrets, static fn( $secret ): bool => '' !== $secret );
		if ( $secrets ) {
			$message = str_replace( $secrets, __( '[已隐藏]', 'wp-simple-mail' ), $message );
		}

		return function_exists( 'mb_substr' ) ? mb_substr( $message, 0, 2000 ) : substr( $message, 0, 2000 );
	}

	/**
	 * 方法 reset_context。
	 */
	private function reset_context(): void {
		$this->current_atts    = null;
		$this->current_log_id  = 0;
		$this->current_channel = '';
		$this->current_is_test = false;
		$this->retry_log_id    = 0;
		$this->test_mode       = false;
	}
}
