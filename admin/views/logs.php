<?php
/**
 * 邮件日志列表视图。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( '邮件日志', 'wp-simple-mail' ); ?></h1>
	<?php $this->render_notice(); ?>
	<p class="wpsm-muted"><?php esc_html_e( '成功邮件仅保留元数据；待发送和失败邮件正文加密保存，发送成功后自动清除。', 'wp-simple-mail' ); ?></p>
	<div class="wpsm-actions">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wpsm_cleanup_now">
			<?php wp_nonce_field( 'wpsm_cleanup_now' ); ?>
			<?php submit_button( __( '立即清理过期日志', 'wp-simple-mail' ), 'secondary', 'submit', false ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpsm-confirm="<?php esc_attr_e( '确定删除全部邮件日志吗？此操作不可恢复。', 'wp-simple-mail' ); ?>">
			<input type="hidden" name="action" value="wpsm_clear_logs">
			<?php wp_nonce_field( 'wpsm_clear_logs' ); ?>
			<?php submit_button( __( '清空全部日志', 'wp-simple-mail' ), 'delete', 'submit', false ); ?>
		</form>
	</div>
	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<input type="hidden" name="page" value="wpsm-logs">
		<?php $list_table->search_box( __( '搜索日志', 'wp-simple-mail' ), 'wpsm-log-search' ); ?>
		<?php $list_table->display(); ?>
	</form>
</div>
