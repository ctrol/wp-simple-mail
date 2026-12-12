<?php
/**
 * 文件 class-wpsm-oauth-token-provider.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! interface_exists( 'PHPMailer\\PHPMailer\\OAuthTokenProvider' ) ) {
	return;
}

/**
 * 类 WPSM_OAuth_Token_Provider。
 */
final class WPSM_OAuth_Token_Provider implements PHPMailer\PHPMailer\OAuthTokenProvider {

	/**
	 * 属性 oauth。
	 *
	 * @var WPSM_OAuth
	 */
	private WPSM_OAuth $oauth;
	/**
	 * 属性 channel。
	 *
	 * @var string
	 */
	private string $channel;
	/**
	 * 属性 email。
	 *
	 * @var string
	 */
	private string $email;

	/**
	 * 方法 __construct。
	 *
	 * @param WPSM_OAuth $oauth 参数.
	 * @param string     $channel 参数.
	 * @param string     $email 参数.
	 * @return mixed
	 */
	public function __construct( WPSM_OAuth $oauth, string $channel, string $email ) {
		$this->oauth   = $oauth;
		$this->channel = $channel;
		$this->email   = $email;
	}

	/**
	 * 方法 getOauth64。
	 *
	 * @return string
	 * @throws RuntimeException 无法获取访问令牌时抛出.
	 */
	public function getOauth64(): string {
		$token = $this->oauth->get_access_token( $this->channel );
		if ( is_wp_error( $token ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- 异常信息由调用方处理，非直接输出。
			throw new RuntimeException( $token->get_error_message() );
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- XOAUTH2 协议要求 base64 编码。
		return base64_encode( 'user=' . $this->email . "\001auth=Bearer " . $token . "\001\001" );
	}
}
