<?php
/**
 * 测试与诊断视图。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( '测试与诊断', 'wp-simple-mail' ); ?></h1>
	<?php $this->render_notice(); ?>
	<div class="wpsm-panel">
		<h2><?php esc_html_e( '发送测试邮件', 'wp-simple-mail' ); ?></h2>
		<p><?php esc_html_e( '测试使用当前所选通道，即使“启用插件通道”尚未打开也可测试。测试记录会出现在邮件日志中。', 'wp-simple-mail' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wpsm_test">
			<?php wp_nonce_field( 'wpsm_test' ); ?>
			<label for="wpsm-test-recipient"><?php esc_html_e( '收件邮箱', 'wp-simple-mail' ); ?></label>
			<input class="regular-text" type="email" required id="wpsm-test-recipient" name="recipient" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
			<?php submit_button( __( '发送测试邮件', 'wp-simple-mail' ), 'primary', 'submit', false ); ?>
		</form>
	</div>

	<div class="wpsm-panel">
		<h2><?php esc_html_e( '连接诊断', 'wp-simple-mail' ); ?></h2>
		<p><?php esc_html_e( '诊断检查配置、PHP 邮件环境、SMTP 连接或 OAuth 令牌，不发送邮件。SMTP 密码认证请通过测试邮件验证。', 'wp-simple-mail' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wpsm_diagnose">
			<?php wp_nonce_field( 'wpsm_diagnose' ); ?>
			<label for="wpsm-diagnostic-channel"><?php esc_html_e( '诊断通道', 'wp-simple-mail' ); ?></label>
			<select id="wpsm-diagnostic-channel" name="channel">
				<?php foreach ( WPSM_Settings::channels() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['channel'], $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( '开始诊断', 'wp-simple-mail' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php if ( is_array( $diagnostics ) ) : ?>
			<h3><?php esc_html_e( '诊断结果', 'wp-simple-mail' ); ?></h3>
			<ul>
				<?php foreach ( $diagnostics as $result ) : ?>
					<li class="<?php echo ! empty( $result['success'] ) ? 'wpsm-diagnostic-success' : 'wpsm-diagnostic-error'; ?>"><strong><?php echo ! empty( $result['success'] ) ? esc_html__( '通过：', 'wp-simple-mail' ) : esc_html__( '未通过：', 'wp-simple-mail' ); ?></strong><?php echo esc_html( (string) $result['message'] ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</div>
