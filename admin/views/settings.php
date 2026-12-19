<?php
/**
 * 邮件设置视图。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$presets   = WPSM_Settings::smtp_presets();
$preset_js = array();
foreach ( $presets as $preset_key => $preset ) {
	$preset_js[ $preset_key ] = array(
		'host'       => $preset['host'],
		'port'       => (int) $preset['port'],
		'encryption' => $preset['encryption'],
		'note'       => $preset['note'],
	);
}
$groups    = array(
	array(
		'label' => __( '常规', 'wp-simple-mail' ),
		'tone'  => 'blue',
		'items' => array(
			array(
				'key'  => 'general',
				'main' => __( '基本设置', 'wp-simple-mail' ),
				'sub'  => __( '开关、通道与发件人', 'wp-simple-mail' ),
			),
		),
	),
	array(
		'label' => __( '发送通道', 'wp-simple-mail' ),
		'tone'  => 'purple',
		'items' => array(
			array(
				'key'  => 'smtp',
				'main' => __( 'SMTP 设置', 'wp-simple-mail' ),
				'sub'  => __( 'SMTP 发送与预设', 'wp-simple-mail' ),
			),
			array(
				'key'  => 'gmail',
				'main' => 'Gmail OAuth',
				'sub'  => __( '授权、令牌与回调', 'wp-simple-mail' ),
			),
			array(
				'key'  => 'outlook',
				'main' => 'Outlook OAuth',
				'sub'  => __( '授权、令牌与回调', 'wp-simple-mail' ),
			),
		),
	),
	array(
		'label' => __( '其它', 'wp-simple-mail' ),
		'tone'  => 'amber',
		'items' => array(
			array(
				'key'  => 'logs',
				'main' => __( '日志与重试', 'wp-simple-mail' ),
				'sub'  => __( '记录、保留与自动重试', 'wp-simple-mail' ),
			),
			array(
				'key'  => 'delivery',
				'main' => __( '延迟投递', 'wp-simple-mail' ),
				'sub'  => __( '随机延迟、错峰发送', 'wp-simple-mail' ),
			),
		),
	),
);
$first_tab = 'general';
?>
<div class="wrap">
	<h1>邮擎</h1>
	<?php $this->render_notice(); ?>
	<?php settings_errors( WPSM_Settings::OPTION ); ?>
	<p class="wpsm-muted"><?php esc_html_e( '使用一个启用的邮件通道接管 WordPress 邮件。配置不完整或发送失败时不会静默切换到其他通道。', 'wp-simple-mail' ); ?></p>

	<div class="wpsm-side-layout">
		<nav class="wpsm-side-nav" aria-label="<?php esc_attr_e( '设置分区', 'wp-simple-mail' ); ?>">
			<?php foreach ( $groups as $group ) : ?>
				<div class="wpsm-nav-block wpsm-tone-<?php echo esc_attr( $group['tone'] ); ?>">
					<p class="wpsm-nav-group"><?php echo esc_html( $group['label'] ); ?></p>
					<?php foreach ( $group['items'] as $item ) : ?>
						<?php $item_class = 'wpsm-nav-item' . ( $item['key'] === $first_tab ? ' nav-tab-active' : '' ); ?>
						<a href="#wpsm-tab-<?php echo esc_attr( $item['key'] ); ?>" class="<?php echo esc_attr( $item_class ); ?>" data-wpsm-tab-link="<?php echo esc_attr( $item['key'] ); ?>">
							<span class="wpsm-nav-main"><?php echo esc_html( $item['main'] ); ?></span>
							<span class="wpsm-nav-sub"><?php echo esc_html( $item['sub'] ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</nav>

		<div class="wpsm-side-main">
			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
				<?php settings_fields( 'wpsm_settings_group' ); ?>
				<input type="hidden" name="wpsm_settings[form]" value="settings">

				<div class="wpsm-panel" id="wpsm-tab-general" data-wpsm-tab-panel="general">
					<h2><?php esc_html_e( '基本设置', 'wp-simple-mail' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( '启用插件通道', 'wp-simple-mail' ); ?></th>
							<td><label><input type="checkbox" name="wpsm_settings[enabled]" value="1" <?php checked( (int) $settings['enabled'], 1 ); ?>> <?php esc_html_e( '接管 wp_mail() 发送', 'wp-simple-mail' ); ?></label><p class="description"><?php esc_html_e( '关闭时继续使用 WordPress 默认发送，且不记录邮件日志。', 'wp-simple-mail' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-channel"><?php esc_html_e( '邮件通道', 'wp-simple-mail' ); ?></label></th>
							<td><select id="wpsm-channel" name="wpsm_settings[channel]">
								<?php foreach ( WPSM_Settings::channels() as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['channel'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-from-email"><?php esc_html_e( '发件人邮箱', 'wp-simple-mail' ); ?></label></th>
							<td><input class="regular-text" type="email" id="wpsm-from-email" name="wpsm_settings[from_email]" value="<?php echo esc_attr( (string) ( $settings['from_email'] ?? '' ) ); ?>" autocomplete="email"><p class="description"><?php esc_html_e( '通常应与 SMTP 或 OAuth 授权邮箱一致，也可使用服务商允许的别名。', 'wp-simple-mail' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-from-name"><?php esc_html_e( '发件人名称', 'wp-simple-mail' ); ?></label></th>
							<td><input class="regular-text" type="text" id="wpsm-from-name" name="wpsm_settings[from_name]" value="<?php echo esc_attr( (string) ( $settings['from_name'] ?? '' ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-reply-to">Reply-To</label></th>
							<td><input class="regular-text" type="email" id="wpsm-reply-to" name="wpsm_settings[reply_to]" value="<?php echo esc_attr( (string) ( $settings['reply_to'] ?? '' ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( '覆盖规则', 'wp-simple-mail' ); ?></th>
							<td><label><input type="checkbox" name="wpsm_settings[force_from]" value="1" <?php checked( (int) $settings['force_from'], 1 ); ?>> <?php esc_html_e( '强制覆盖其他插件设置的发件人和 Reply-To', 'wp-simple-mail' ); ?></label><p class="description"><?php esc_html_e( '未强制时，仅替换 WordPress 默认发件人或空 Reply-To。', 'wp-simple-mail' ); ?></p></td>
						</tr>
					</table>
				</div>

				<div class="wpsm-panel" id="wpsm-tab-smtp" data-wpsm-tab-panel="smtp" hidden>
					<h2><?php esc_html_e( 'SMTP 设置', 'wp-simple-mail' ); ?></h2>
					<p class="description"><?php esc_html_e( '选择服务商预设会自动填充主机、端口与加密方式；163、QQ 等邮箱请把客户端授权码填入密码栏。', 'wp-simple-mail' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="wpsm-smtp-preset"><?php esc_html_e( '服务商预设', 'wp-simple-mail' ); ?></label></th>
							<td>
								<select id="wpsm-smtp-preset" name="wpsm_settings[smtp_preset]" data-presets="<?php echo esc_attr( (string) wp_json_encode( $preset_js ) ); ?>">
									<option value=""><?php esc_html_e( '自定义 / 手动填写', 'wp-simple-mail' ); ?></option>
									<?php foreach ( $presets as $preset_key => $preset ) : ?>
										<option value="<?php echo esc_attr( $preset_key ); ?>" <?php selected( (string) ( $settings['smtp_preset'] ?? '' ), $preset_key ); ?>><?php echo esc_html( $preset['label'] ); ?></option>
									<?php endforeach; ?>
								</select>
								<?php $active_preset = (string) ( $settings['smtp_preset'] ?? '' ); ?>
								<p class="description" id="wpsm-smtp-preset-note"><?php echo isset( $presets[ $active_preset ] ) ? esc_html( $presets[ $active_preset ]['note'] ) : ''; ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-smtp-host"><?php esc_html_e( 'SMTP 主机', 'wp-simple-mail' ); ?></label></th>
							<td><input class="regular-text" type="text" id="wpsm-smtp-host" name="wpsm_settings[smtp_host]" value="<?php echo esc_attr( (string) ( $settings['smtp_host'] ?? '' ) ); ?>" placeholder="smtp.example.com"></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-smtp-port"><?php esc_html_e( '端口', 'wp-simple-mail' ); ?></label></th>
							<td><input class="small-text" type="number" min="1" max="65535" id="wpsm-smtp-port" name="wpsm_settings[smtp_port]" value="<?php echo esc_attr( (string) ( $settings['smtp_port'] ?? '' ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-smtp-encryption"><?php esc_html_e( '加密', 'wp-simple-mail' ); ?></label></th>
							<td><select id="wpsm-smtp-encryption" name="wpsm_settings[smtp_encryption]">
								<option value="ssl" <?php selected( $settings['smtp_encryption'], 'ssl' ); ?>>SSL</option>
								<option value="tls" <?php selected( $settings['smtp_encryption'], 'tls' ); ?>>TLS / STARTTLS</option>
								<option value="" <?php selected( $settings['smtp_encryption'], '' ); ?>><?php esc_html_e( '无加密', 'wp-simple-mail' ); ?></option>
							</select><p class="description"><?php esc_html_e( '多数服务商使用 465 + SSL，也有部分使用 587 + TLS，预设已自动选好。', 'wp-simple-mail' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'SMTP 认证', 'wp-simple-mail' ); ?></th>
							<td><label><input type="checkbox" name="wpsm_settings[smtp_auth]" value="1" <?php checked( (int) $settings['smtp_auth'], 1 ); ?>> <?php esc_html_e( '启用用户名和密码认证', 'wp-simple-mail' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-smtp-username"><?php esc_html_e( 'SMTP 用户名', 'wp-simple-mail' ); ?></label></th>
							<td><input class="regular-text" type="text" id="wpsm-smtp-username" name="wpsm_settings[smtp_username]" value="<?php echo esc_attr( (string) ( $settings['smtp_username'] ?? '' ) ); ?>" autocomplete="username"></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-smtp-password"><?php esc_html_e( 'SMTP 密码 / 授权码', 'wp-simple-mail' ); ?></label></th>
							<td><input class="regular-text" type="password" id="wpsm-smtp-password" name="wpsm_settings[smtp_password]" value="" placeholder="<?php echo empty( $settings['smtp_password'] ) ? '' : esc_attr__( '已保存，留空保持不变', 'wp-simple-mail' ); ?>" autocomplete="new-password"><p class="description"><?php esc_html_e( '加密保存，日志不会记录该值。', 'wp-simple-mail' ); ?></p><label><input type="checkbox" name="wpsm_settings[clear_smtp_password]" value="1"> <?php esc_html_e( '清除已保存的密码', 'wp-simple-mail' ); ?></label></td>
						</tr>
					</table>
				</div>

				<div class="wpsm-panel" id="wpsm-tab-gmail" data-wpsm-tab-panel="gmail" hidden>
					<h2>Gmail OAuth 2.0</h2>
					<table class="form-table" role="presentation">
						<tr><th scope="row"><label for="wpsm-gmail-id">Client ID</label></th><td><input class="regular-text code" type="text" id="wpsm-gmail-id" name="wpsm_settings[gmail_client_id]" value="<?php echo esc_attr( (string) ( $settings['gmail_client_id'] ?? '' ) ); ?>"></td></tr>
						<tr><th scope="row"><label for="wpsm-gmail-secret">Client Secret</label></th><td><input class="regular-text" type="password" id="wpsm-gmail-secret" name="wpsm_settings[gmail_client_secret]" value="" placeholder="<?php echo empty( $settings['gmail_client_secret'] ) ? '' : esc_attr__( '已保存，留空保持不变', 'wp-simple-mail' ); ?>" autocomplete="new-password"><br><label><input type="checkbox" name="wpsm_settings[clear_gmail_client_secret]" value="1"> <?php esc_html_e( '清除已保存的 Secret', 'wp-simple-mail' ); ?></label></td></tr>
						<tr><th scope="row"><label for="wpsm-gmail-email"><?php esc_html_e( '授权邮箱', 'wp-simple-mail' ); ?></label></th><td><input class="regular-text" type="email" id="wpsm-gmail-email" name="wpsm_settings[gmail_email]" value="<?php echo esc_attr( (string) ( $settings['gmail_email'] ?? '' ) ); ?>"><p class="description"><?php esc_html_e( 'Gmail 应用需配置 https://mail.google.com/ 权限；公开应用可能需要完成 Google 验证。', 'wp-simple-mail' ); ?></p></td></tr>
					</table>
				</div>

				<div class="wpsm-panel" id="wpsm-tab-outlook" data-wpsm-tab-panel="outlook" hidden>
					<h2>Outlook OAuth 2.0</h2>
					<table class="form-table" role="presentation">
						<tr><th scope="row"><label for="wpsm-outlook-id">Client ID</label></th><td><input class="regular-text code" type="text" id="wpsm-outlook-id" name="wpsm_settings[outlook_client_id]" value="<?php echo esc_attr( (string) ( $settings['outlook_client_id'] ?? '' ) ); ?>"></td></tr>
						<tr><th scope="row"><label for="wpsm-outlook-secret">Client Secret</label></th><td><input class="regular-text" type="password" id="wpsm-outlook-secret" name="wpsm_settings[outlook_client_secret]" value="" placeholder="<?php echo empty( $settings['outlook_client_secret'] ) ? '' : esc_attr__( '已保存，留空保持不变', 'wp-simple-mail' ); ?>" autocomplete="new-password"><br><label><input type="checkbox" name="wpsm_settings[clear_outlook_client_secret]" value="1"> <?php esc_html_e( '清除已保存的 Secret', 'wp-simple-mail' ); ?></label></td></tr>
						<tr><th scope="row"><label for="wpsm-outlook-email"><?php esc_html_e( '授权邮箱', 'wp-simple-mail' ); ?></label></th><td><input class="regular-text" type="email" id="wpsm-outlook-email" name="wpsm_settings[outlook_email]" value="<?php echo esc_attr( (string) ( $settings['outlook_email'] ?? '' ) ); ?>"></td></tr>
						<tr><th scope="row"><label for="wpsm-outlook-tenant">Tenant</label></th><td><input class="regular-text" type="text" id="wpsm-outlook-tenant" name="wpsm_settings[outlook_tenant]" value="<?php echo esc_attr( (string) ( $settings['outlook_tenant'] ?? '' ) ); ?>"><p class="description"><?php esc_html_e( '通常为 common，也可填写组织 Tenant ID。应用需授权 SMTP.Send 与 offline_access。', 'wp-simple-mail' ); ?></p></td></tr>
					</table>
				</div>

				<div class="wpsm-panel" id="wpsm-tab-logs" data-wpsm-tab-panel="logs" hidden>
					<h2><?php esc_html_e( '日志与重试', 'wp-simple-mail' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr><th scope="row"><?php esc_html_e( '自动重试', 'wp-simple-mail' ); ?></th><td><label><input type="checkbox" name="wpsm_settings[auto_retry]" value="1" <?php checked( (int) $settings['auto_retry'], 1 ); ?>> <?php esc_html_e( '失败后最多自动重试 3 次（5、15、30 分钟）', 'wp-simple-mail' ); ?></label><p class="description"><?php echo wp_kses_post( __( '<strong>默认关闭。</strong>SMTP 超时可能已实际投递，重试存在重复邮件风险。', 'wp-simple-mail' ) ); ?></p></td></tr>
						<tr><th scope="row"><label for="wpsm-retention"><?php esc_html_e( '日志保留天数', 'wp-simple-mail' ); ?></label></th><td><input class="small-text" type="number" min="1" max="3650" id="wpsm-retention" name="wpsm_settings[retention_days]" value="<?php echo esc_attr( (string) ( $settings['retention_days'] ?? '' ) ); ?>"><p class="description"><?php esc_html_e( '默认 30 天。成功邮件不保存正文；待发送和失败正文加密保存，并在发送成功或到期清理后删除。', 'wp-simple-mail' ); ?></p></td></tr>
					</table>
				</div>

				<div class="wpsm-panel" id="wpsm-tab-delivery" data-wpsm-tab-panel="delivery" hidden>
					<h2><?php esc_html_e( '延迟投递', 'wp-simple-mail' ); ?></h2>
					<p class="description"><?php esc_html_e( '自动触发的邮件会先进入待发送队列，在随机延迟后通过 WP-Cron 发送，用于错开多个站点使用同一邮箱账号时的并发认证；测试邮件和手工重发立即发送。', 'wp-simple-mail' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( '启用延迟投递', 'wp-simple-mail' ); ?></th>
							<td><label><input type="checkbox" name="wpsm_settings[delay_enabled]" value="1" <?php checked( (int) ( $settings['delay_enabled'] ?? 1 ), 1 ); ?>> <?php esc_html_e( '对自动触发的邮件随机延迟发送', 'wp-simple-mail' ); ?></label><p class="description"><?php esc_html_e( '关闭后所有邮件立即尝试发送。', 'wp-simple-mail' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-delay-min"><?php esc_html_e( '最小延迟（秒）', 'wp-simple-mail' ); ?></label></th>
							<td><input class="small-text" type="number" min="1" max="300" id="wpsm-delay-min" name="wpsm_settings[delay_min]" value="<?php echo esc_attr( (string) ( $settings['delay_min'] ?? 5 ) ); ?>"><p class="description"><?php esc_html_e( '每封邮件会在最小与最大延迟之间随机等待，推荐范围 5–120 秒；默认 5–60 秒。', 'wp-simple-mail' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-delay-max"><?php esc_html_e( '最大延迟（秒）', 'wp-simple-mail' ); ?></label></th>
							<td><input class="small-text" type="number" min="1" max="300" id="wpsm-delay-max" name="wpsm_settings[delay_max]" value="<?php echo esc_attr( (string) ( $settings['delay_max'] ?? 60 ) ); ?>"><p class="description"><?php esc_html_e( '延迟投递依赖 WP-Cron 执行，请确保站点定时任务正常运行。', 'wp-simple-mail' ); ?></p></td>
						</tr>
					</table>
				</div>

				<?php submit_button( __( '保存设置', 'wp-simple-mail' ) ); ?>
			</form>

			<?php foreach ( array( 'gmail', 'outlook' ) as $oauth_channel ) : ?>
				<div class="wpsm-panel" data-wpsm-tab-panel="<?php echo esc_attr( $oauth_channel ); ?>" hidden>
					<h2><?php echo 'gmail' === $oauth_channel ? 'Gmail' : 'Outlook'; ?> <?php esc_html_e( '授权操作', 'wp-simple-mail' ); ?></h2>
					<p><?php esc_html_e( '回调 URL：', 'wp-simple-mail' ); ?></p>
					<input type="text" readonly class="wpsm-oauth-url code" value="<?php echo esc_attr( $oauth->redirect_url() ); ?>" onclick="this.select();">
					<p><?php esc_html_e( '请将上面的 URL 添加到 OAuth 应用的已授权重定向 URI。修改 Client ID / Secret 后请先保存设置。', 'wp-simple-mail' ); ?></p>
					<p class="wpsm-auth-status"><?php esc_html_e( '状态：', 'wp-simple-mail' ); ?><?php echo $oauth->is_authorized( $oauth_channel ) ? esc_html__( '已保存授权令牌', 'wp-simple-mail' ) : esc_html__( '尚未授权', 'wp-simple-mail' ); ?><?php $stored_email = $oauth->get_stored_email( $oauth_channel ); ?>
					<?php
					if ( $stored_email ) :
						?>
						（<?php echo esc_html( $stored_email ); ?>）<?php endif; ?></p>
					<div class="wpsm-actions">
						<form class="wpsm-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="wpsm_oauth_start"><input type="hidden" name="channel" value="<?php echo esc_attr( $oauth_channel ); ?>">
							<?php wp_nonce_field( 'wpsm_oauth_start' ); ?>
							<?php submit_button( __( '开始 OAuth 授权', 'wp-simple-mail' ), 'primary', 'submit', false ); ?>
						</form>
						<form class="wpsm-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpsm-confirm="<?php esc_attr_e( '确定撤销本地授权吗？之后需要重新授权才能发送。', 'wp-simple-mail' ); ?>">
							<input type="hidden" name="action" value="wpsm_oauth_revoke"><input type="hidden" name="channel" value="<?php echo esc_attr( $oauth_channel ); ?>">
							<?php wp_nonce_field( 'wpsm_oauth_revoke' ); ?>
							<?php submit_button( __( '撤销授权', 'wp-simple-mail' ), 'secondary', 'submit', false ); ?>
						</form>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</div>
