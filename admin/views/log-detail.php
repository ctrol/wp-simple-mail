<?php
/**
 * 邮件日志详情视图。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$recipients    = json_decode( (string) $log['recipients'], true );
$recipients    = is_array( $recipients ) ? implode( ', ', array_map( 'strval', $recipients ) ) : (string) $recipients;
$channels      = WPSM_Settings::channels();
$channel_label = 'default' === $log['channel'] ? __( 'WordPress 默认', 'wp-simple-mail' ) : ( $channels[ $log['channel'] ] ?? $log['channel'] );
?>
<div class="wrap">
	<h1><?php esc_html_e( '邮件日志', 'wp-simple-mail' ); ?> #<?php echo (int) $log['id']; ?></h1>
	<?php $this->render_notice(); ?>
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsm-logs' ) ); ?>">&larr; <?php esc_html_e( '返回邮件日志', 'wp-simple-mail' ); ?></a></p>
	<div class="wpsm-panel wpsm-wide">
		<table class="widefat striped">
			<tbody>
				<tr><th><?php esc_html_e( '主题', 'wp-simple-mail' ); ?></th><td><?php echo esc_html( (string) $log['subject'] ); ?>
				<?php
				if ( ! empty( $log['is_test'] ) ) :
					?>
					<span class="wpsm-test-badge"><?php esc_html_e( '测试', 'wp-simple-mail' ); ?></span><?php endif; ?></td></tr>
				<tr><th><?php esc_html_e( '收件人', 'wp-simple-mail' ); ?></th><td><?php echo esc_html( $recipients ); ?></td></tr>
				<tr><th><?php esc_html_e( '通道', 'wp-simple-mail' ); ?></th><td><?php echo esc_html( $channel_label ); ?></td></tr>
				<tr><th><?php esc_html_e( '状态', 'wp-simple-mail' ); ?></th><td><?php echo esc_html( (string) $log['status'] ); ?></td></tr>
				<tr><th><?php esc_html_e( '尝试次数', 'wp-simple-mail' ); ?></th><td><?php /* translators: 1: 总尝试次数，2: 自动重试次数 */ printf( esc_html__( '%1$d（自动 %2$d）', 'wp-simple-mail' ), (int) $log['attempts'], (int) $log['auto_attempts'] ); ?></td></tr>
				<tr><th><?php esc_html_e( '创建时间', 'wp-simple-mail' ); ?></th><td><?php echo esc_html( get_date_from_gmt( (string) $log['created_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?><?php esc_html_e( '（站点时区）', 'wp-simple-mail' ); ?></td></tr>
				<tr><th><?php esc_html_e( '更新时间', 'wp-simple-mail' ); ?></th><td><?php echo esc_html( get_date_from_gmt( (string) $log['updated_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td></tr>
				<?php
				if ( ! empty( $log['next_retry_at'] ) ) :
					?>
					<tr><th><?php esc_html_e( '下次自动重试', 'wp-simple-mail' ); ?></th><td><?php echo esc_html( get_date_from_gmt( (string) $log['next_retry_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td></tr><?php endif; ?>
				<?php
				if ( ! empty( $log['error'] ) ) :
					?>
					<tr><th><?php esc_html_e( '错误', 'wp-simple-mail' ); ?></th><td><pre class="wpsm-code"><?php echo esc_html( (string) $log['error'] ); ?></pre></td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>

	<?php if ( 'failed' === $log['status'] && ! empty( $log['payload'] ) ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpsm-confirm="<?php esc_attr_e( 'SMTP 超时可能已实际投递，确定要重发吗？', 'wp-simple-mail' ); ?>">
			<input type="hidden" name="action" value="wpsm_retry"><input type="hidden" name="log_id" value="<?php echo (int) $log['id']; ?>">
			<?php wp_nonce_field( 'wpsm_retry_' . (int) $log['id'] ); ?>
			<?php submit_button( __( '重发此邮件', 'wp-simple-mail' ), 'primary', 'submit', false ); ?>
		</form>
	<?php endif; ?>

	<?php if ( is_array( $payload ) ) : ?>
		<div class="wpsm-panel wpsm-wide">
			<h2><?php esc_html_e( '失败邮件正文', 'wp-simple-mail' ); ?></h2>
			<p class="description"><?php esc_html_e( '为防止脚本执行，HTML 正文仅按纯文本显示。', 'wp-simple-mail' ); ?></p>
			<pre class="wpsm-message-body"><?php echo esc_html( (string) ( $payload['message'] ?? '' ) ); ?></pre>
			<h3><?php esc_html_e( '邮件头', 'wp-simple-mail' ); ?></h3>
			<pre class="wpsm-code"><?php echo esc_html( (string) wp_json_encode( $payload['headers'] ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></pre>
			<h3><?php esc_html_e( '附件路径', 'wp-simple-mail' ); ?></h3>
			<?php $attachments = $payload['attachments'] ?? array(); ?>
			<?php if ( $attachments ) : ?>
				<ul>
				<?php
				foreach ( $attachments as $attachment ) :
					?>
					<li><code><?php echo esc_html( (string) $attachment ); ?></code> — <?php echo is_readable( $attachment ) && is_file( $attachment ) ? esc_html__( '可用', 'wp-simple-mail' ) : esc_html__( '已丢失或不可读', 'wp-simple-mail' ); ?></li><?php endforeach; ?></ul>
			<?php else : ?>
				<p><?php esc_html_e( '无附件', 'wp-simple-mail' ); ?></p>
			<?php endif; ?>
		</div>
	<?php elseif ( ! empty( $log['payload'] ) ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( '无法解密邮件正文。WordPress 安全密钥可能已变更，请重新发送该邮件。', 'wp-simple-mail' ); ?></p></div>
	<?php elseif ( 'sent' === $log['status'] ) : ?>
		<p class="wpsm-muted"><?php esc_html_e( '该邮件已发送成功，正文与附件路径未保留。', 'wp-simple-mail' ); ?></p>
	<?php endif; ?>
</div>
