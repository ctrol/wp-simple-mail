<?php
/**
 * 文件 class-wpsm-diagnostics.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Diagnostics。
 */
final class WPSM_Diagnostics {

	/**
	 * 属性 settings。
	 *
	 * @var WPSM_Settings
	 */
	private WPSM_Settings $settings;
	/**
	 * 属性 oauth。
	 *
	 * @var WPSM_OAuth
	 */
	private WPSM_OAuth $oauth;

	/**
	 * 方法 __construct。
	 *
	 * @param WPSM_Settings $settings 参数.
	 * @param WPSM_OAuth    $oauth 参数.
	 * @return mixed
	 */
	public function __construct( WPSM_Settings $settings, WPSM_OAuth $oauth ) {
		$this->settings = $settings;
		$this->oauth    = $oauth;
	}

	/**
	 * 方法 run。
	 *
	 * @param string $channel 参数.
	 * @return array
	 */
	public function run( string $channel ): array {
		$results = array();

		if ( 'php' === $channel ) {
			$enabled   = function_exists( 'mail' ) && ! in_array( 'mail', array_map( 'trim', explode( ',', (string) ini_get( 'disable_functions' ) ) ), true );
			$results[] = array(
				'success' => $enabled,
				'message' => $enabled ? __( 'PHP mail() 函数可用；实际投递能力请通过测试邮件验证。', 'wp-simple-mail' ) : __( 'PHP mail() 不可用或已被 disable_functions 禁用。', 'wp-simple-mail' ),
			);

			return $results;
		}

		if ( ! isset( WPSM_Settings::channels()[ $channel ] ) ) {
			return array(
				array(
					'success' => false,
					'message' => __( '无效的诊断通道。', 'wp-simple-mail' ),
				),
			);
		}

		if ( in_array( $channel, array( 'gmail', 'outlook' ), true ) ) {
			$client_id = (string) $this->settings->get( $channel . '_client_id', '' );
			$secret    = $this->settings->get_secret( $channel . '_client_secret' );
			$email     = (string) $this->settings->get( $channel . '_email', '' );
			$complete  = $client_id && $secret && is_email( $email );
			$results[] = array(
				'success' => (bool) $complete,
				'message' => $complete ? __( 'OAuth 基本配置完整。', 'wp-simple-mail' ) : __( '请填写 Client ID、Client Secret 和授权邮箱。', 'wp-simple-mail' ),
			);

			if ( $complete ) {
				$token     = $this->oauth->get_access_token( $channel );
				$results[] = array(
					'success' => ! is_wp_error( $token ),
					'message' => is_wp_error( $token ) ? __( 'OAuth 令牌不可用：', 'wp-simple-mail' ) . $token->get_error_message() : __( 'OAuth 授权有效，访问令牌可用。', 'wp-simple-mail' ),
				);
			}

			$host       = 'gmail' === $channel ? 'smtp.gmail.com' : 'smtp.office365.com';
			$port       = 'gmail' === $channel ? 465 : 587;
			$encryption = 'gmail' === $channel ? 'ssl' : 'tls';
			$results[]  = $this->check_smtp( $host, $port, $encryption );

			return $results;
		}

		$host       = '163' === $channel ? 'smtp.163.com' : (string) $this->settings->get( 'smtp_host', '' );
		$port       = (int) $this->settings->get( 'smtp_port', 465 );
		$encryption = (string) $this->settings->get( 'smtp_encryption', 'ssl' );
		$complete   = $host && $port >= 1 && $port <= 65535;

		if ( '163' === $channel || $this->settings->get( 'smtp_auth' ) ) {
			$complete = $complete && $this->settings->get( 'smtp_username' ) && $this->settings->has_secret( 'smtp_password' );
		}
		$results[] = array(
			'success' => (bool) $complete,
			'message' => $complete ? __( 'SMTP 基本配置完整。', 'wp-simple-mail' ) : __( 'SMTP 主机、端口或认证信息不完整。', 'wp-simple-mail' ),
		);

		if ( $host ) {
			$results[] = $this->check_smtp( $host, $port, $encryption );
		}

		$results[] = array(
			'success' => true,
			'message' => __( '连接诊断不执行密码认证；请发送测试邮件验证完整认证与投递。', 'wp-simple-mail' ),
		);

		return $results;
	}

	/**
	 * 方法 check_smtp。
	 *
	 * @param string $host 参数.
	 * @param int    $port 参数.
	 * @param string $encryption 参数.
	 * @return array
	 */
	private function check_smtp( string $host, int $port, string $encryption ): array {
		$exception_file = ABSPATH . WPINC . '/PHPMailer/Exception.php';
		$smtp_file      = ABSPATH . WPINC . '/PHPMailer/SMTP.php';
		if ( ! class_exists( 'PHPMailer\\PHPMailer\\Exception' ) && is_readable( $exception_file ) ) {
			require_once $exception_file;
		}
		if ( ! class_exists( 'PHPMailer\\PHPMailer\\SMTP' ) && is_readable( $smtp_file ) ) {
			require_once $smtp_file;
		}
		if ( ! class_exists( 'PHPMailer\\PHPMailer\\SMTP' ) ) {
			return array(
				'success' => false,
				'message' => __( '无法加载 WordPress 自带的 PHPMailer SMTP 组件。', 'wp-simple-mail' ),
			);
		}

		$smtp   = new PHPMailer\PHPMailer\SMTP();
		$remote = ( 'ssl' === $encryption ? 'ssl://' : '' ) . $host;

		try {
			if ( ! $smtp->connect( $remote, $port, 15 ) ) {
				return array(
					'success' => false,
					'message' => __( '无法连接 SMTP 服务器：', 'wp-simple-mail' ) . $this->smtp_error( $smtp ),
				);
			}
			if ( ! $smtp->hello( $this->helo_hostname() ) ) {
				$smtp->close();
				return array(
					'success' => false,
					'message' => __( 'SMTP EHLO/HELO 失败：', 'wp-simple-mail' ) . $this->smtp_error( $smtp ),
				);
			}
			if ( 'tls' === $encryption && ! $smtp->startTLS() ) {
				$smtp->close();
				return array(
					'success' => false,
					'message' => __( 'SMTP STARTTLS 失败：', 'wp-simple-mail' ) . $this->smtp_error( $smtp ),
				);
			}
			$smtp->close();
		} catch ( Throwable $throwable ) {
			$smtp->close();

			return array(
				'success' => false,
				'message' => __( 'SMTP 诊断异常：', 'wp-simple-mail' ) . sanitize_text_field( $throwable->getMessage() ),
			);
		}

		return array(
			'success' => true,
			/* translators: %s: 加密方式（STARTTLS、SSL 或无加密） */
			'message' => sprintf( __( 'SMTP 连接与 %1$s 检查通过（未发送邮件）。', 'wp-simple-mail' ), 'tls' === $encryption ? 'STARTTLS' : ( 'ssl' === $encryption ? 'SSL' : __( '无加密', 'wp-simple-mail' ) ) ),
		);
	}

	/**
	 * 生成用于 EHLO/HELO 的合法主机名。
	 *
	 * 服务器会拒收参数为空或格式非法的 EHLO/HELO，因此依次尝试站点域名、服务器名与本机主机名。
	 *
	 * @return string
	 */
	private function helo_hostname(): string {
		$candidates = array( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		if ( isset( $_SERVER['SERVER_NAME'] ) ) {
			$candidates[] = sanitize_text_field( wp_unslash( (string) $_SERVER['SERVER_NAME'] ) );
		}

		if ( function_exists( 'gethostname' ) ) {
			$name = gethostname();
			if ( is_string( $name ) ) {
				$candidates[] = $name;
			}
		}

		foreach ( $candidates as $candidate ) {
			$candidate = strtolower( trim( (string) $candidate, " \t\n\r\0\x0B." ) );

			if ( false !== filter_var( $candidate, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
				return '[' . $candidate . ']';
			}

			if ( preg_match( '/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$/', $candidate ) ) {
				return $candidate;
			}
		}

		return 'localhost.localdomain';
	}

	/**
	 * 方法 smtp_error。
	 *
	 * @param mixed $smtp 参数.
	 * @return string
	 */
	private function smtp_error( $smtp ): string {
		$error   = $smtp->getError();
		$message = trim( (string) ( $error['error'] ?? '' ) . ' ' . (string) ( $error['detail'] ?? '' ) );

		return '' !== $message ? sanitize_text_field( $message ) : __( '服务器未返回详细错误。', 'wp-simple-mail' );
	}
}
