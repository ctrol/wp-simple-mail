<?php
/**
 * 文件 class-wpsm-crypto.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Crypto。
 */
final class WPSM_Crypto {

	private const PREFIX = 'wpsm1:';

	/**
	 * 请求内缓存的派生密钥。
	 *
	 * @var string
	 */
	private string $cache_key = '';

	/**
	 * 方法 available。
	 *
	 * @return bool
	 */
	public function available(): bool {
		return function_exists( 'sodium_crypto_secretbox' )
			&& function_exists( 'sodium_crypto_secretbox_open' )
			&& defined( 'AUTH_KEY' )
			&& defined( 'SECURE_AUTH_KEY' )
			&& defined( 'LOGGED_IN_KEY' )
			&& defined( 'NONCE_KEY' )
			&& strlen( AUTH_KEY . SECURE_AUTH_KEY . LOGGED_IN_KEY . NONCE_KEY ) >= 32;
	}

	/**
	 * 方法 encrypt。
	 *
	 * @param string $plain 参数.
	 * @return string
	 * @throws RuntimeException 加密不可用时抛出.
	 */
	public function encrypt( string $plain ): string {
		if ( ! $this->available() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- 异常消息由 WordPress 处理，非直接输出。
			throw new RuntimeException( __( '邮擎需要 sodium 扩展和有效的 WordPress 安全密钥。', 'wp-simple-mail' ) );
		}

		$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = sodium_crypto_secretbox( $plain, $nonce, $this->key() );

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- 用于编码加密后的二进制密文。
		return self::PREFIX . base64_encode( $nonce . $cipher );
	}

	/**
	 * 方法 decrypt。
	 *
	 * @param string $payload 参数.
	 * @return string
	 */
	public function decrypt( string $payload ): string {
		if ( '' === $payload || ! $this->available() || ! str_starts_with( $payload, self::PREFIX ) ) {
			return '';
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- 用于解码加密后的二进制密文。
		$binary  = base64_decode( substr( $payload, strlen( self::PREFIX ) ), true );
		$minimum = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES;

		if ( false === $binary || strlen( $binary ) < $minimum ) {
			return '';
		}

		$nonce  = substr( $binary, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = substr( $binary, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

		try {
			$plain = sodium_crypto_secretbox_open( $cipher, $nonce, $this->key() );
		} catch ( SodiumException $exception ) {
			return '';
		}

		return is_string( $plain ) ? $plain : '';
	}

	/**
	 * 方法 key。
	 *
	 * @return string
	 */
	private function key(): string {
		if ( '' !== $this->cache_key ) {
			return $this->cache_key;
		}

		$material        = AUTH_KEY . SECURE_AUTH_KEY . LOGGED_IN_KEY . NONCE_KEY;
		$this->cache_key = hash_hmac( 'sha256', 'wp-simple-mail/encryption/v1', $material, true );

		return $this->cache_key;
	}
}
