<?php
/**
 * 文件 class-wpsm-settings.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Settings。
 */
final class WPSM_Settings {

	public const OPTION = 'wpsm_settings';

	/**
	 * 属性 crypto。
	 *
	 * @var WPSM_Crypto
	 */
	private WPSM_Crypto $crypto;

	/**
	 * 方法 __construct。
	 *
	 * @return mixed
	 */
	public function __construct() {
		$this->crypto = new WPSM_Crypto();
	}

	/**
	 * 方法 defaults。
	 *
	 * @return array
	 */
	public static function defaults(): array {
		return array(
			'enabled'               => 0,
			'channel'               => 'php',
			'from_email'            => '',
			'from_name'             => '',
			'reply_to'              => '',
			'force_from'            => 0,
			'smtp_preset'           => '',
			'smtp_host'             => '',
			'smtp_port'             => 465,
			'smtp_encryption'       => 'ssl',
			'smtp_auth'             => 1,
			'smtp_username'         => '',
			'smtp_password'         => '',
			'gmail_client_id'       => '',
			'gmail_client_secret'   => '',
			'gmail_email'           => '',
			'outlook_client_id'     => '',
			'outlook_client_secret' => '',
			'outlook_email'         => '',
			'outlook_tenant'        => 'common',
			'auto_retry'            => 0,
			'retention_days'        => 30,
			'delay_enabled'         => 1,
			'delay_min'             => 5,
			'delay_max'             => 60,
			'templates'             => array(),
			'wrapper'               => array(
				'enabled'        => 0,
				'header_enabled' => 1,
				'footer_enabled' => 1,
				'header'         => '',
				'footer'         => '',
			),
		);
	}

	/**
	 * 方法 channels。
	 *
	 * @return array
	 */
	public static function channels(): array {
		return array(
			'php'     => 'PHP mail()',
			'gmail'   => 'Gmail OAuth 2.0',
			'outlook' => 'Outlook OAuth 2.0',
			'smtp'    => __( 'SMTP（含服务商预设）', 'wp-simple-mail' ),
		);
	}

	/**
	 * 常用 SMTP 服务商预设。
	 *
	 * @return array
	 */
	public static function smtp_presets(): array {
		return array(
			'qq'             => array(
				'label'      => 'QQ 邮箱',
				'host'       => 'smtp.qq.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'note'       => __( '密码处填写 QQ 邮箱「设置 - 账户」中开启 SMTP 后生成的授权码。', 'wp-simple-mail' ),
			),
			'126'            => array(
				'label'      => '126 邮箱',
				'host'       => 'smtp.126.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'note'       => __( '密码处填写 126 邮箱客户端授权码。', 'wp-simple-mail' ),
			),
			'163'            => array(
				'label'      => '163 邮箱',
				'host'       => 'smtp.163.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'note'       => __( '密码处填写 163 邮箱客户端授权码，而非网页登录密码。', 'wp-simple-mail' ),
			),
			'tencent_exmail' => array(
				'label'      => __( '腾讯企业邮', 'wp-simple-mail' ),
				'host'       => 'smtp.exmail.qq.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'note'       => __( '使用企业邮箱地址作为用户名；部分域名需先在管理后台开启 SMTP。', 'wp-simple-mail' ),
			),
			'aliyun_exmail'  => array(
				'label'      => __( '阿里企业邮', 'wp-simple-mail' ),
				'host'       => 'smtp.qiye.aliyun.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'note'       => __( '用户名填写完整邮箱地址，密码为邮箱密码或客户端专用密码。', 'wp-simple-mail' ),
			),
			'netease_exmail' => array(
				'label'      => __( '网易企业邮', 'wp-simple-mail' ),
				'host'       => 'smtp.qiye.163.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'note'       => __( '用户名填写完整邮箱地址，密码为邮箱密码或客户端授权码。', 'wp-simple-mail' ),
			),
			'sendgrid'       => array(
				'label'      => 'SendGrid',
				'host'       => 'smtp.sendgrid.net',
				'port'       => 587,
				'encryption' => 'tls',
				'note'       => __( '用户名固定填写 apikey，密码填写 SendGrid API Key。', 'wp-simple-mail' ),
			),
			'mailgun'        => array(
				'label'      => 'Mailgun',
				'host'       => 'smtp.mailgun.org',
				'port'       => 587,
				'encryption' => 'tls',
				'note'       => __( '用户名与密码使用 Mailgun 域名设置中的 SMTP 凭据。', 'wp-simple-mail' ),
			),
			'brevo'          => array(
				'label'      => 'Brevo',
				'host'       => 'smtp-relay.brevo.com',
				'port'       => 587,
				'encryption' => 'tls',
				'note'       => __( '用户名与密码使用 Brevo 后台的 SMTP 登录信息。', 'wp-simple-mail' ),
			),
			'ses'            => array(
				'label'      => 'Amazon SES',
				'host'       => 'email-smtp.us-east-1.amazonaws.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'note'       => __( '主机中的区域需替换为实际区域；用户名是 SMTP 凭据的 Access Key ID，密码是 Secret。', 'wp-simple-mail' ),
			),
			'postmark'       => array(
				'label'      => 'Postmark',
				'host'       => 'smtp.postmarkapp.com',
				'port'       => 587,
				'encryption' => 'tls',
				'note'       => __( '用户名与密码均填写 Postmark 的 Server API Token。', 'wp-simple-mail' ),
			),
			'resend'         => array(
				'label'      => 'Resend',
				'host'       => 'smtp.resend.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'note'       => __( '用户名固定填写 resend，密码填写 Resend API Key。', 'wp-simple-mail' ),
			),
			'zoho'           => array(
				'label'      => 'Zoho Mail',
				'host'       => 'smtp.zoho.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'note'       => __( '用户名填写完整邮箱地址，密码建议使用应用专用密码。', 'wp-simple-mail' ),
			),
		);
	}

	/**
	 * 方法 register_hooks。
	 */
	public function register_hooks(): void {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'init', array( $this, 'maybe_migrate' ) );
	}

	/**
	 * 将旧版独立的 163 通道迁移为 SMTP 通道 + 163 预设。
	 */
	public function maybe_migrate(): void {
		if ( get_option( 'wpsm_migrated_163_channel' ) ) {
			return;
		}

		$settings = get_option( self::OPTION, array() );
		if ( is_array( $settings ) && isset( $settings['channel'] ) && '163' === $settings['channel'] ) {
			$settings['channel']     = 'smtp';
			$settings['smtp_preset'] = '163';

			if ( empty( $settings['smtp_host'] ) ) {
				$settings['smtp_host'] = 'smtp.163.com';
			}
			if ( empty( $settings['smtp_port'] ) ) {
				$settings['smtp_port'] = 465;
			}
			if ( empty( $settings['smtp_encryption'] ) ) {
				$settings['smtp_encryption'] = 'ssl';
			}

			update_option( self::OPTION, $settings );
		}

		update_option( 'wpsm_migrated_163_channel', 1, false );
	}

	/**
	 * 方法 register_settings。
	 */
	public function register_settings(): void {
		register_setting(
			'wpsm_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * 方法 get_all。
	 *
	 * @return array
	 */
	public function get_all(): array {
		$settings = get_option( self::OPTION, array() );

		return array_merge( self::defaults(), is_array( $settings ) ? $settings : array() );
	}

	/**
	 * 方法 get。
	 *
	 * @param string $key      参数.
	 * @param mixed  $fallback 参数.
	 * @return mixed
	 */
	public function get( string $key, $fallback = null ) {
		$settings = $this->get_all();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $fallback;
	}

	/**
	 * 方法 get_secret。
	 *
	 * @param string $key 参数.
	 * @return string
	 */
	public function get_secret( string $key ): string {
		return $this->crypto->decrypt( (string) $this->get( $key, '' ) );
	}

	/**
	 * 方法 has_secret。
	 *
	 * @param string $key 参数.
	 * @return bool
	 */
	public function has_secret( string $key ): bool {
		return '' !== $this->get_secret( $key );
	}

	/**
	 * 方法 sanitize。
	 *
	 * @param mixed $input 参数.
	 * @return array
	 */
	public function sanitize( $input ): array {
		$current = $this->get_all();
		$clean   = $current;
		$input   = is_array( $input ) ? wp_unslash( $input ) : array();
		$form    = isset( $input['form'] ) ? sanitize_key( (string) $input['form'] ) : 'settings';

		if ( 'templates' === $form ) {
			$clean['templates'] = $this->sanitize_templates( $input['templates'] ?? array() );
			$clean['wrapper']   = $this->sanitize_wrapper( $input['wrapper'] ?? array() );

			return $clean;
		}

		$clean['enabled']       = empty( $input['enabled'] ) ? 0 : 1;
		$clean['force_from']    = empty( $input['force_from'] ) ? 0 : 1;
		$clean['smtp_auth']     = empty( $input['smtp_auth'] ) ? 0 : 1;
		$clean['auto_retry']    = empty( $input['auto_retry'] ) ? 0 : 1;
		$clean['delay_enabled'] = empty( $input['delay_enabled'] ) ? 0 : 1;

		$channel = isset( $input['channel'] ) ? sanitize_key( $input['channel'] ) : $current['channel'];
		if ( isset( self::channels()[ $channel ] ) ) {
			$clean['channel'] = $channel;
		} else {
			add_settings_error( self::OPTION, 'wpsm_channel', __( '无效的邮件通道，已保留原设置。', 'wp-simple-mail' ) );
		}

		foreach ( array( 'from_email', 'reply_to', 'gmail_email', 'outlook_email' ) as $key ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$email = sanitize_email( (string) $input[ $key ] );
			if ( '' !== $input[ $key ] && ( '' === $email || ! is_email( $email ) ) ) {
				/* translators: %s: 设置字段名 */
				add_settings_error( self::OPTION, 'wpsm_' . $key, sprintf( __( '%s 不是有效邮箱，已保留原值。', 'wp-simple-mail' ), $key ) );
				continue;
			}
			$clean[ $key ] = $email;
		}

		foreach ( array( 'from_name', 'smtp_host', 'smtp_username', 'gmail_client_id', 'outlook_client_id', 'outlook_tenant' ) as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$clean[ $key ] = sanitize_text_field( (string) $input[ $key ] );
			}
		}

		if ( '' !== $clean['smtp_host'] && ! preg_match( '/^[a-z0-9.-]+$/i', $clean['smtp_host'] ) ) {
			add_settings_error( self::OPTION, 'wpsm_smtp_host', __( 'SMTP 主机只能包含域名或 IP 字符，已保留原值。', 'wp-simple-mail' ) );
			$clean['smtp_host'] = $current['smtp_host'];
		}

		$port = isset( $input['smtp_port'] ) ? absint( $input['smtp_port'] ) : (int) $current['smtp_port'];
		if ( $port < 1 || $port > 65535 ) {
			add_settings_error( self::OPTION, 'wpsm_smtp_port', __( 'SMTP 端口必须在 1 到 65535 之间，已保留原值。', 'wp-simple-mail' ) );
		} else {
			$clean['smtp_port'] = $port;
		}

		$encryption = isset( $input['smtp_encryption'] ) ? sanitize_key( $input['smtp_encryption'] ) : $current['smtp_encryption'];
		if ( in_array( $encryption, array( '', 'ssl', 'tls' ), true ) ) {
			$clean['smtp_encryption'] = $encryption;
		} else {
			add_settings_error( self::OPTION, 'wpsm_smtp_encryption', __( '无效的 SMTP 加密方式，已保留原值。', 'wp-simple-mail' ) );
		}

		$preset_key = isset( $input['smtp_preset'] ) ? sanitize_key( (string) $input['smtp_preset'] ) : '';
		$presets    = self::smtp_presets();

		if ( '' !== $preset_key && isset( $presets[ $preset_key ] ) ) {
			$clean['smtp_preset'] = $preset_key;
			$host_empty           = '' === $clean['smtp_host'];

			if ( $host_empty ) {
				$clean['smtp_host'] = $presets[ $preset_key ]['host'];

				if ( ! isset( $input['smtp_port'] ) || '' === (string) $input['smtp_port'] ) {
					$clean['smtp_port'] = (int) $presets[ $preset_key ]['port'];
				}

				if ( ! isset( $input['smtp_encryption'] ) || '' === (string) $input['smtp_encryption'] ) {
					$clean['smtp_encryption'] = (string) $presets[ $preset_key ]['encryption'];
				}
			}
		} else {
			$clean['smtp_preset'] = '';
		}

		if ( '' === $clean['outlook_tenant'] || ! preg_match( '/^[a-z0-9.-]+$/i', $clean['outlook_tenant'] ) ) {
			add_settings_error( self::OPTION, 'wpsm_outlook_tenant', __( 'Outlook Tenant 无效，已恢复为 common。', 'wp-simple-mail' ) );
			$clean['outlook_tenant'] = 'common';
		}

		$retention = isset( $input['retention_days'] ) ? absint( $input['retention_days'] ) : (int) $current['retention_days'];
		if ( $retention < 1 || $retention > 3650 ) {
			add_settings_error( self::OPTION, 'wpsm_retention', __( '日志保留天数必须在 1 到 3650 之间，已保留原值。', 'wp-simple-mail' ) );
		} else {
			$clean['retention_days'] = $retention;
		}

		$delay_min = isset( $input['delay_min'] ) ? absint( $input['delay_min'] ) : (int) $current['delay_min'];
		if ( $delay_min < 1 || $delay_min > 300 ) {
			add_settings_error( self::OPTION, 'wpsm_delay_min', __( '随机延迟开始秒数必须在 1 到 300 之间（推荐 5–120 秒），已保留原值。', 'wp-simple-mail' ) );
			$delay_min = (int) $current['delay_min'];
		}
		$delay_max = isset( $input['delay_max'] ) ? absint( $input['delay_max'] ) : (int) $current['delay_max'];
		if ( $delay_max < 1 || $delay_max > 300 ) {
			add_settings_error( self::OPTION, 'wpsm_delay_max', __( '随机延迟结束秒数必须在 1 到 300 之间（推荐 5–120 秒），已保留原值。', 'wp-simple-mail' ) );
			$delay_max = (int) $current['delay_max'];
		}
		if ( $delay_max < $delay_min ) {
			add_settings_error( self::OPTION, 'wpsm_delay_range', __( '随机延迟结束秒数不能小于开始秒数，已自动调整为开始秒数。', 'wp-simple-mail' ) );
			$delay_max = $delay_min;
		}
		$clean['delay_min'] = $delay_min;
		$clean['delay_max'] = $delay_max;

		foreach ( array( 'smtp_password', 'gmail_client_secret', 'outlook_client_secret' ) as $key ) {
			if ( ! empty( $input[ 'clear_' . $key ] ) ) {
				$clean[ $key ] = '';
				continue;
			}
			if ( ! isset( $input[ $key ] ) || '' === $input[ $key ] ) {
				continue;
			}
			try {
				$clean[ $key ] = $this->crypto->encrypt( (string) $input[ $key ] );
			} catch ( RuntimeException $exception ) {
				add_settings_error( self::OPTION, 'wpsm_' . $key, $exception->getMessage() );
			}
		}

		$this->validate_active_channel( $clean );

		return $clean;
	}

	/**
	 * 方法 sanitize_templates。
	 *
	 * @param mixed $input 参数.
	 * @return array
	 */
	private function sanitize_templates( $input ): array {
		$existing = $this->get( 'templates', array() );
		if ( ! is_array( $input ) ) {
			return is_array( $existing ) ? $existing : array();
		}

		$keys      = class_exists( 'WPSM_Templates' ) ? array_keys( WPSM_Templates::scenarios() ) : array_keys( $input );
		$templates = array();

		foreach ( $keys as $key ) {
			$key               = sanitize_key( (string) $key );
			$row               = isset( $input[ $key ] ) && is_array( $input[ $key ] ) ? $input[ $key ] : array();
			$templates[ $key ] = array(
				'enabled' => empty( $row['enabled'] ) ? 0 : 1,
				'subject' => $this->limit_text( (string) ( $row['subject'] ?? '' ), 300 ),
				'body'    => $this->limit_html( (string) ( $row['body'] ?? '' ) ),
			);
		}

		return $templates;
	}

	/**
	 * 方法 sanitize_wrapper。
	 *
	 * @param mixed $input 参数.
	 * @return array
	 */
	private function sanitize_wrapper( $input ): array {
		$existing = $this->get( 'wrapper', array() );
		if ( ! is_array( $input ) ) {
			return is_array( $existing ) ? $existing : array(
				'enabled'         => 0,
				'header_enabled'  => 1,
				'footer_enabled'  => 1,
				'header'          => '',
				'footer'          => '',
				'apply_templates' => 1,
				'apply_others'    => 1,
			);
		}

		return array(
			'enabled'         => empty( $input['enabled'] ) ? 0 : 1,
			'header_enabled'  => empty( $input['header_enabled'] ) ? 0 : 1,
			'footer_enabled'  => empty( $input['footer_enabled'] ) ? 0 : 1,
			'header'          => $this->limit_html( (string) ( $input['header'] ?? '' ) ),
			'footer'          => $this->limit_html( (string) ( $input['footer'] ?? '' ) ),
			'apply_templates' => empty( $input['apply_templates'] ) ? 0 : 1,
			'apply_others'    => empty( $input['apply_others'] ) ? 0 : 1,
		);
	}

	/**
	 * 方法 limit_text。
	 *
	 * @param string $value 参数.
	 * @param int    $length 参数.
	 * @return string
	 */
	private function limit_text( string $value, int $length ): string {
		$value = sanitize_text_field( $value );

		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $length ) : substr( $value, 0, $length );
	}

	/**
	 * 方法 limit_html。
	 *
	 * @param string $value 参数.
	 * @return string
	 */
	private function limit_html( string $value ): string {
		$value = wp_kses_post( $value );

		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 100000 ) : substr( $value, 0, 100000 );
	}

	/**
	 * 方法 validate_active_channel。
	 *
	 * @param array $settings 参数.
	 */
	private function validate_active_channel( array $settings ): void {
		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$channel = $settings['channel'];
		$missing = array();

		if ( 'smtp' === $channel && '' === $settings['smtp_host'] ) {
			$missing[] = __( 'SMTP 主机', 'wp-simple-mail' );
		}
		if ( 'smtp' === $channel && $settings['smtp_auth'] ) {
			if ( '' === $settings['smtp_username'] ) {
				$missing[] = __( 'SMTP 用户名', 'wp-simple-mail' );
			}
			if ( '' === $this->crypto->decrypt( $settings['smtp_password'] ) ) {
				$missing[] = __( 'SMTP 密码或授权码', 'wp-simple-mail' );
			}
		}
		foreach ( array( 'gmail', 'outlook' ) as $oauth_channel ) {
			if ( $channel !== $oauth_channel ) {
				continue;
			}
			$labels = array(
				'client_id'     => 'gmail' === $oauth_channel ? __( 'Gmail Client ID', 'wp-simple-mail' ) : __( 'Outlook Client ID', 'wp-simple-mail' ),
				'email'         => 'gmail' === $oauth_channel ? __( 'Gmail 授权邮箱', 'wp-simple-mail' ) : __( 'Outlook 授权邮箱', 'wp-simple-mail' ),
				'client_secret' => 'gmail' === $oauth_channel ? __( 'Gmail Client Secret', 'wp-simple-mail' ) : __( 'Outlook Client Secret', 'wp-simple-mail' ),
			);
			foreach ( array( 'client_id', 'email' ) as $field ) {
				if ( '' === $settings[ $oauth_channel . '_' . $field ] ) {
					$missing[] = $labels[ $field ];
				}
			}
			if ( '' === $this->crypto->decrypt( $settings[ $oauth_channel . '_client_secret' ] ) ) {
				$missing[] = $labels['client_secret'];
			}
		}

		if ( $missing ) {
			add_settings_error(
				self::OPTION,
				'wpsm_incomplete',
				/* translators: %s: 缺失的配置项列表 */
				sprintf( __( '当前通道配置不完整：%s。启用后请先完成配置，插件不会静默切换通道。', 'wp-simple-mail' ), implode( '、', $missing ) ),
				'warning'
			);
		}
	}
}
