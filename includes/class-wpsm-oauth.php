<?php
/**
 * 文件 class-wpsm-oauth.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_OAuth。
 */
final class WPSM_OAuth {

	private const STATE_TTL = 600;

	/**
	 * 属性 settings。
	 *
	 * @var WPSM_Settings
	 */
	private WPSM_Settings $settings;
	/**
	 * 属性 crypto。
	 *
	 * @var WPSM_Crypto
	 */
	private WPSM_Crypto $crypto;

	/**
	 * 方法 __construct。
	 *
	 * @param WPSM_Settings $settings 参数.
	 * @param WPSM_Crypto   $crypto 参数.
	 * @return mixed
	 */
	public function __construct( WPSM_Settings $settings, WPSM_Crypto $crypto ) {
		$this->settings = $settings;
		$this->crypto   = $crypto;
	}

	/**
	 * 方法 register_hooks。
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_wpsm_oauth_start', array( $this, 'handle_start' ) );
		add_action( 'admin_post_wpsm_oauth_callback', array( $this, 'handle_callback' ) );
		add_action( 'admin_post_wpsm_oauth_revoke', array( $this, 'handle_revoke' ) );
	}

	/**
	 * 方法 redirect_url。
	 *
	 * @return string
	 */
	public function redirect_url(): string {
		return admin_url( 'admin-post.php?action=wpsm_oauth_callback' );
	}

	/**
	 * 方法 is_authorized。
	 *
	 * @param string $channel 参数.
	 * @return bool
	 */
	public function is_authorized( string $channel ): bool {
		$tokens = $this->get_tokens( $channel );

		return '' !== $this->crypto->decrypt( (string) ( $tokens['refresh_token'] ?? '' ) );
	}

	/**
	 * 方法 get_stored_email。
	 *
	 * @param string $channel 参数.
	 * @return string
	 */
	public function get_stored_email( string $channel ): string {
		if ( ! in_array( $channel, array( 'gmail', 'outlook' ), true ) ) {
			return '';
		}

		$tokens = $this->get_tokens( $channel );
		$email  = (string) ( $tokens['email'] ?? '' );

		return '' !== $email ? $email : (string) $this->settings->get( $channel . '_email', '' );
	}

	/**
	 * 获取指定通道的访问令牌。
	 *
	 * @param string $channel 邮件通道标识.
	 * @return string|WP_Error
	 */
	public function get_access_token( string $channel ) {
		if ( ! in_array( $channel, array( 'gmail', 'outlook' ), true ) ) {
			return new WP_Error( 'wpsm_oauth_channel', __( '该通道不使用 OAuth。', 'wp-simple-mail' ) );
		}

		$tokens        = $this->get_tokens( $channel );
		$stored_client = (string) ( $tokens['client_id'] ?? '' );

		if ( '' !== $stored_client && ! hash_equals( $stored_client, $this->hash_client_id( $channel ) ) ) {
			return new WP_Error( 'wpsm_oauth_client', __( 'OAuth Client ID 已变更，请重新授权。', 'wp-simple-mail' ) );
		}

		$access  = $this->crypto->decrypt( (string) ( $tokens['access_token'] ?? '' ) );
		$expires = (int) ( $tokens['expires_at'] ?? 0 );

		if ( '' !== $access && $expires > time() + 120 ) {
			return $access;
		}

		return $this->refresh_with_lock( $channel );
	}

	/**
	 * 方法 handle_start。
	 */
	public function handle_start(): void {
		$this->authorize( 'wpsm_oauth_start' );
		$channel       = $this->requested_channel();
		$client_id     = (string) $this->settings->get( $channel . '_client_id', '' );
		$client_secret = $this->settings->get_secret( $channel . '_client_secret' );

		if ( '' === $client_id || '' === $client_secret ) {
			$this->redirect_back( __( '请先保存 Client ID 和 Client Secret，再开始授权。', 'wp-simple-mail' ), 'error' );
		}

		try {
			$state = bin2hex( random_bytes( 16 ) );
		} catch ( Exception $exception ) {
			$this->redirect_back( __( '无法生成授权 state，请重试。', 'wp-simple-mail' ), 'error' );
		}

		set_transient(
			$this->state_key( $state ),
			array(
				'user_id' => get_current_user_id(),
				'channel' => $channel,
				'created' => time(),
			),
			self::STATE_TTL
		);

		$url = 'gmail' === $channel ? $this->google_authorize_url( $state ) : $this->microsoft_authorize_url( $state );
		if ( is_wp_error( $url ) ) {
			$this->redirect_back( $url->get_error_message(), 'error' );
		}

		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- 跳转到外部 OAuth 授权端点，不能使用 wp_safe_redirect。
		wp_redirect( esc_url_raw( $url ) );
		exit;
	}

	/**
	 * 方法 handle_callback。
	 */
	public function handle_callback(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '你没有权限完成授权。', 'wp-simple-mail' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth 回调参数，后续通过 state 临时值校验。
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth 回调参数，后续通过 state 临时值校验。
		$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth 回调参数，后续通过 state 临时值校验。
		$provider_error = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';
		$state_key      = $this->state_key( $state );
		$stored         = '' !== $state ? get_transient( $state_key ) : false;

		if ( '' !== $state ) {
			delete_transient( $state_key );
		}

		if ( ! is_array( $stored ) ) {
			$this->redirect_back( __( '授权 state 无效或已过期，请重新开始授权。', 'wp-simple-mail' ), 'error' );
		}

		$channel = isset( $stored['channel'] ) ? (string) $stored['channel'] : '';
		if ( ! in_array( $channel, array( 'gmail', 'outlook' ), true ) || (int) ( $stored['user_id'] ?? 0 ) !== get_current_user_id() ) {
			$this->redirect_back( __( '授权状态与当前管理员或通道不匹配，请重新开始授权。', 'wp-simple-mail' ), 'error' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth 回调参数，仅用于比对已校验的 state 通道。
		$requested_channel = isset( $_GET['channel'] ) ? sanitize_key( wp_unslash( $_GET['channel'] ) ) : '';
		if ( '' !== $requested_channel && $requested_channel !== $channel ) {
			$this->redirect_back( __( '授权通道不匹配，请重新开始授权。', 'wp-simple-mail' ), 'error' );
		}

		if ( '' !== $provider_error ) {
			/* translators: %s: 授权方返回的错误信息 */
			$this->redirect_back( sprintf( __( '授权方返回错误：%s', 'wp-simple-mail' ), $provider_error ), 'error' );
		}

		if ( '' === $code || (int) ( $stored['created'] ?? 0 ) < time() - self::STATE_TTL ) {
			$this->redirect_back( __( '授权 code 缺失或 state 已过期，请重新开始授权。', 'wp-simple-mail' ), 'error' );
		}

		$result = $this->exchange_code( $channel, $code );
		if ( is_wp_error( $result ) ) {
			$this->redirect_back( $result->get_error_message(), 'error' );
		}

		$this->redirect_back( __( 'OAuth 授权成功，可以发送测试邮件。', 'wp-simple-mail' ), 'success' );
	}

	/**
	 * 方法 handle_revoke。
	 */
	public function handle_revoke(): void {
		$this->authorize( 'wpsm_oauth_revoke' );
		$channel = $this->requested_channel();
		$tokens  = $this->get_tokens( $channel );
		$access  = $this->crypto->decrypt( (string) ( $tokens['access_token'] ?? '' ) );

		delete_option( $this->option_name( $channel ) );

		if ( 'gmail' === $channel && '' !== $access ) {
			wp_remote_post(
				'https://oauth2.googleapis.com/revoke',
				array(
					'timeout' => 10,
					'body'    => array( 'token' => $access ),
				)
			);
		}

		$this->redirect_back( __( '已撤销本地授权令牌。', 'wp-simple-mail' ), 'success' );
	}

	/**
	 * 使用 refresh token 刷新访问令牌。
	 *
	 * @param string $channel 邮件通道标识.
	 * @return string|WP_Error
	 */
	private function refresh_with_lock( string $channel ) {
		$lock = 'wpsm_oauth_refresh_' . $channel;

		if ( get_transient( $lock ) ) {
			// 另一个请求正在刷新：等待并绕过对象缓存重读已写入的新令牌.
			for ( $i = 0; $i < 6; $i++ ) {
				usleep( 500000 );
				$tokens = $this->read_tokens_fresh( $channel );
				$access = $this->crypto->decrypt( (string) ( $tokens['access_token'] ?? '' ) );
				if ( '' !== $access && (int) ( $tokens['expires_at'] ?? 0 ) > time() + 120 ) {
					return $access;
				}
			}

			return new WP_Error( 'wpsm_oauth_refreshing', __( 'OAuth 令牌正在刷新，请稍后重试。', 'wp-simple-mail' ) );
		}

		set_transient( $lock, 1, 30 );

		try {
			return $this->refresh( $channel );
		} finally {
			delete_transient( $lock );
		}
	}

	/**
	 * 绕过对象缓存读取令牌，用于并发刷新等待后的重读。
	 *
	 * @param string $channel 邮件通道标识.
	 * @return array
	 */
	private function read_tokens_fresh( string $channel ): array {
		wp_cache_delete( $this->option_name( $channel ), 'options' );

		return $this->get_tokens( $channel );
	}

	/**
	 * 使用 refresh token 刷新访问令牌。
	 *
	 * @param string $channel 邮件通道标识.
	 * @return string|WP_Error
	 */
	private function refresh( string $channel ) {
		$tokens        = $this->get_tokens( $channel );
		$refresh_token = $this->crypto->decrypt( (string) ( $tokens['refresh_token'] ?? '' ) );
		if ( '' === $refresh_token ) {
			return new WP_Error( 'wpsm_oauth_not_authorized', __( '尚未完成 OAuth 授权，请先在设置页授权。', 'wp-simple-mail' ) );
		}

		return $this->request_token(
			$channel,
			array(
				'grant_type'    => 'refresh_token',
				'refresh_token' => $refresh_token,
			)
		);
	}

	/**
	 * 用授权码交换访问令牌。
	 *
	 * @param string $channel 邮件通道标识.
	 * @param string $code 授权码.
	 * @return string|WP_Error
	 */
	private function exchange_code( string $channel, string $code ) {
		return $this->request_token(
			$channel,
			array(
				'grant_type' => 'authorization_code',
				'code'       => $code,
			)
		);
	}

	/**
	 * 向 OAuth 提供方请求令牌。
	 *
	 * @param string $channel 邮件通道标识.
	 * @param array  $params 请求参数.
	 * @return string|WP_Error
	 */
	private function request_token( string $channel, array $params ) {
		$client_id     = (string) $this->settings->get( $channel . '_client_id', '' );
		$client_secret = $this->settings->get_secret( $channel . '_client_secret' );
		if ( '' === $client_id || '' === $client_secret ) {
			return new WP_Error( 'wpsm_oauth_config', __( 'OAuth Client ID 或 Client Secret 未配置。', 'wp-simple-mail' ) );
		}

		$params['client_id']     = $client_id;
		$params['client_secret'] = $client_secret;
		$params['redirect_uri']  = $this->redirect_url();

		$response = wp_remote_post(
			$this->token_endpoint( $channel ),
			array(
				'timeout' => 20,
				'body'    => $params,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			/* translators: %s: HTTP 请求错误信息 */
			return new WP_Error( 'wpsm_oauth_http', sprintf( __( 'OAuth 请求失败：%s', 'wp-simple-mail' ), $response->get_error_message() ) );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $status || ! is_array( $body ) || empty( $body['access_token'] ) ) {
			$detail = is_array( $body ) ? (string) ( $body['error_description'] ?? $body['error'] ?? '' ) : '';
			$detail = '' !== $detail ? $detail : 'HTTP ' . $status;

			/* translators: %s: 令牌交换失败的详情 */
			return new WP_Error( 'wpsm_oauth_token', sprintf( __( 'OAuth 令牌交换失败：%s', 'wp-simple-mail' ), $this->truncate( $detail ) ) );
		}

		$existing      = $this->get_tokens( $channel );
		$refresh_token = (string) ( $body['refresh_token'] ?? $this->crypto->decrypt( (string) ( $existing['refresh_token'] ?? '' ) ) );
		$expires_in    = max( 60, (int) ( $body['expires_in'] ?? 3600 ) );

		try {
			$tokens = array(
				'access_token'  => $this->crypto->encrypt( (string) $body['access_token'] ),
				'refresh_token' => '' !== $refresh_token ? $this->crypto->encrypt( $refresh_token ) : '',
				'expires_at'    => time() + $expires_in,
				'email'         => (string) $this->settings->get( $channel . '_email', '' ),
				'client_id'     => $this->hash_client_id( $channel ),
			);
		} catch ( RuntimeException $exception ) {
			return new WP_Error( 'wpsm_oauth_crypto', $exception->getMessage() );
		}

		update_option( $this->option_name( $channel ), $tokens, false );

		return (string) $body['access_token'];
	}

	/**
	 * 方法 google_authorize_url。
	 *
	 * @param string $state 参数.
	 * @return string
	 */
	private function google_authorize_url( string $state ): string {
		return add_query_arg(
			array(
				'client_id'     => (string) $this->settings->get( 'gmail_client_id', '' ),
				'redirect_uri'  => $this->redirect_url(),
				'response_type' => 'code',
				'scope'         => 'https://mail.google.com/',
				'state'         => $state,
				'access_type'   => 'offline',
				'prompt'        => 'consent',
			),
			'https://accounts.google.com/o/oauth2/v2/auth'
		);
	}

	/**
	 * 方法 microsoft_authorize_url。
	 *
	 * @param string $state 参数.
	 * @return string
	 */
	private function microsoft_authorize_url( string $state ): string {
		$tenant = $this->tenant();

		return add_query_arg(
			array(
				'client_id'     => (string) $this->settings->get( 'outlook_client_id', '' ),
				'redirect_uri'  => $this->redirect_url(),
				'response_type' => 'code',
				'response_mode' => 'query',
				'scope'         => 'offline_access https://outlook.office.com/SMTP.Send',
				'state'         => $state,
			),
			'https://login.microsoftonline.com/' . $tenant . '/oauth2/v2.0/authorize'
		);
	}

	/**
	 * 方法 token_endpoint。
	 *
	 * @param string $channel 参数.
	 * @return string
	 */
	private function token_endpoint( string $channel ): string {
		if ( 'gmail' === $channel ) {
			return 'https://oauth2.googleapis.com/token';
		}

		return 'https://login.microsoftonline.com/' . $this->tenant() . '/oauth2/v2.0/token';
	}

	/**
	 * 方法 tenant。
	 *
	 * @return string
	 */
	private function tenant(): string {
		$tenant = (string) $this->settings->get( 'outlook_tenant', 'common' );

		return preg_match( '/^[a-z0-9.-]+$/i', $tenant ) ? $tenant : 'common';
	}

	/**
	 * 方法 get_tokens。
	 *
	 * @param string $channel 参数.
	 * @return array
	 */
	private function get_tokens( string $channel ): array {
		if ( ! in_array( $channel, array( 'gmail', 'outlook' ), true ) ) {
			return array();
		}

		$tokens = get_option( $this->option_name( $channel ), array() );

		return is_array( $tokens ) ? $tokens : array();
	}

	/**
	 * 方法 option_name。
	 *
	 * @param string $channel 参数.
	 * @return string
	 */
	private function option_name( string $channel ): string {
		return 'wpsm_' . $channel . '_tokens';
	}

	/**
	 * 方法 state_key。
	 *
	 * @param string $state 参数.
	 * @return string
	 */
	private function state_key( string $state ): string {
		return 'wpsm_oauth_state_' . hash( 'sha256', $state );
	}

	/**
	 * 方法 hash_client_id。
	 *
	 * @param string $channel 参数.
	 * @return string
	 */
	private function hash_client_id( string $channel ): string {
		return hash( 'sha256', (string) $this->settings->get( $channel . '_client_id', '' ) );
	}

	/**
	 * 方法 requested_channel。
	 *
	 * @return string
	 */
	private function requested_channel(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 管理操作已由 authorize() 校验 nonce 与权限。
		$channel = isset( $_REQUEST['channel'] ) ? sanitize_key( wp_unslash( $_REQUEST['channel'] ) ) : '';
		if ( ! in_array( $channel, array( 'gmail', 'outlook' ), true ) ) {
			$this->redirect_back( __( '无效的 OAuth 通道。', 'wp-simple-mail' ), 'error' );
		}

		return $channel;
	}

	/**
	 * 方法 authorize。
	 *
	 * @param string $nonce_action 参数.
	 */
	private function authorize( string $nonce_action ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '你没有权限执行此操作。', 'wp-simple-mail' ) );
		}

		check_admin_referer( $nonce_action );
	}

	/**
	 * 方法 redirect_back。
	 *
	 * @param string $message 参数.
	 * @param string $type 参数.
	 */
	private function redirect_back( string $message, string $type = 'success' ): void {
		$args = array(
			'page'         => 'wp-simple-mail',
			'wpsm_message' => $this->truncate( $message, 400 ),
			'wpsm_type'    => in_array( $type, array( 'success', 'error', 'warning', 'info' ), true ) ? $type : 'info',
		);

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * 方法 truncate。
	 *
	 * @param string $message 参数.
	 * @param int    $length 参数.
	 * @return string
	 */
	private function truncate( string $message, int $length = 2000 ): string {
		$message = sanitize_text_field( $message );

		return function_exists( 'mb_substr' ) ? mb_substr( $message, 0, $length ) : substr( $message, 0, $length );
	}
}
