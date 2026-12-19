<?php
/**
 * 邮件模板视图。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$template_row = static function ( array $templates, string $key ): array {
	return WPSM_Templates::resolve_template( $templates, $key );
};
$rows         = array();
foreach ( $scenarios as $scenario_key => $scenario_data ) {
	$rows[ $scenario_key ] = $template_row( $templates, $scenario_key );
}
$groups    = array(
	array(
		'label' => __( '账户与登录', 'wp-simple-mail' ),
		'tone'  => 'blue',
		'keys'  => array( 'new_user', 'new_user_admin', 'password_reset', 'password_changed', 'password_confirm', 'email_confirm' ),
	),
	array(
		'label' => __( '评论通知', 'wp-simple-mail' ),
		'tone'  => 'green',
		'keys'  => array( 'comment_notify', 'comment_moderation' ),
	),
	array(
		'label' => __( '更新通知', 'wp-simple-mail' ),
		'tone'  => 'amber',
		'keys'  => array( 'core_update', 'plugin_update', 'theme_update', 'plugin_theme_update' ),
	),
	array(
		'label' => __( '全局', 'wp-simple-mail' ),
		'tone'  => 'purple',
		'keys'  => array( 'wrapper' ),
	),
);
$first_tab = 'new_user';
?>
<div class="wrap">
	<h1><?php esc_html_e( '邮件模板', 'wp-simple-mail' ); ?></h1>
	<?php $this->render_notice(); ?>
	<?php settings_errors( WPSM_Settings::OPTION ); ?>
	<p class="wpsm-muted"><?php esc_html_e( '模板只影响 WordPress 默认事务邮件与更新通知。留空的主题或正文会继续使用 WordPress 原文；变量在发送时替换，并以安全转义后的文本插入。模板正文支持 HTML，会以 HTML 邮件发送。', 'wp-simple-mail' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'wpsm_settings_group' ); ?>
		<input type="hidden" name="wpsm_settings[form]" value="templates">

		<div class="wpsm-side-layout">
			<nav class="wpsm-side-nav" aria-label="<?php esc_attr_e( '模板场景', 'wp-simple-mail' ); ?>">
				<?php foreach ( $groups as $group ) : ?>
					<div class="wpsm-nav-block wpsm-tone-<?php echo esc_attr( $group['tone'] ); ?>">
						<p class="wpsm-nav-group"><?php echo esc_html( $group['label'] ); ?></p>
					<?php foreach ( $group['keys'] as $key ) : ?>
						<?php
						if ( 'wrapper' === $key ) {
							$item_main = __( '页眉与页脚', 'wp-simple-mail' );
							$item_sub  = __( '所有邮件统一外观', 'wp-simple-mail' );
							$item_on   = ! empty( $wrapper['enabled'] );
						} else {
							$item_main = (string) $scenarios[ $key ]['label'];
							$item_sub  = '';
							if ( preg_match( '/^(.+)（(.+)）$/u', $item_main, $label_parts ) ) {
								$item_main = $label_parts[1];
								$item_sub  = $label_parts[2];
							}
							$item_on = ! empty( $rows[ $key ]['enabled'] );
						}
						$item_class = 'wpsm-nav-item' . ( $key === $first_tab ? ' nav-tab-active' : '' );
						?>
						<a href="#wpsm-tab-<?php echo esc_attr( $key ); ?>" class="<?php echo esc_attr( $item_class ); ?>" data-wpsm-tab-link="<?php echo esc_attr( $key ); ?>">
							<span class="wpsm-nav-main"><?php echo esc_html( $item_main ); ?>
							<?php
							if ( $item_on ) :
								?>
								<span class="wpsm-nav-dot" aria-hidden="true"></span><?php endif; ?></span>
							<?php if ( '' !== $item_sub ) : ?>
								<span class="wpsm-nav-sub"><?php echo esc_html( $item_sub ); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</nav>

			<div class="wpsm-side-main">
				<?php foreach ( $scenarios as $key => $scenario ) : ?>
					<?php
					$row          = $rows[ $key ];
					$panel_hidden = ( $key === $first_tab ) ? '' : ' hidden';
					?>
					<div class="wpsm-panel wpsm-wide" id="wpsm-tab-<?php echo esc_attr( $key ); ?>" data-wpsm-tab-panel="<?php echo esc_attr( $key ); ?>"<?php echo esc_attr( $panel_hidden ); ?>>
						<h2><?php echo esc_html( $scenario['label'] ); ?></h2>
						<p><label><input type="checkbox" name="wpsm_settings[templates][<?php echo esc_attr( $key ); ?>][enabled]" value="1" <?php checked( (int) $row['enabled'], 1 ); ?>> <?php esc_html_e( '启用此场景模板', 'wp-simple-mail' ); ?></label></p>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="wpsm-subject-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( '邮件主题', 'wp-simple-mail' ); ?></label></th>
								<td><input class="large-text" type="text" id="wpsm-subject-<?php echo esc_attr( $key ); ?>" name="wpsm_settings[templates][<?php echo esc_attr( $key ); ?>][subject]" value="<?php echo esc_attr( (string) $row['subject'] ); ?>" maxlength="300"></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpsm-body-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'HTML 正文', 'wp-simple-mail' ); ?></label></th>
								<td>
									<textarea class="large-text code" rows="10" id="wpsm-body-<?php echo esc_attr( $key ); ?>" name="wpsm_settings[templates][<?php echo esc_attr( $key ); ?>][body]"><?php echo esc_textarea( (string) $row['body'] ); ?></textarea>
									<p class="description"><?php esc_html_e( '可用变量：', 'wp-simple-mail' ); ?>
									<?php
									foreach ( $scenario['variables'] as $variable ) :
										?>
										<code><?php echo esc_html( $variable ); ?></code> <?php endforeach; ?></p>
								</td>
							</tr>
						</table>
						<div class="wpsm-preview" data-wpsm-preview data-template-key="<?php echo esc_attr( $key ); ?>" data-sample="<?php echo esc_attr( (string) wp_json_encode( WPSM_Templates::sample_context( $key ) ) ); ?>">
							<p class="wpsm-preview-title"><?php esc_html_e( '实时预览（使用示例数据，随输入更新）', 'wp-simple-mail' ); ?></p>
							<p class="wpsm-preview-subject" data-wpsm-preview-subject></p>
							<iframe class="wpsm-preview-frame" data-wpsm-preview-frame sandbox="" title="<?php echo esc_attr( sprintf( /* translators: %s: 场景名称 */ __( '%s 模板预览', 'wp-simple-mail' ), $scenario['label'] ) ); ?>"></iframe>
						</div>
					</div>
				<?php endforeach; ?>

				<div class="wpsm-panel wpsm-wide" id="wpsm-tab-wrapper" data-wpsm-tab-panel="wrapper" hidden>
					<h2><?php esc_html_e( '页眉与页脚', 'wp-simple-mail' ); ?></h2>
					<p><label><input type="checkbox" name="wpsm_settings[wrapper][enabled]" value="1" <?php checked( (int) $wrapper['enabled'], 1 ); ?>> <?php esc_html_e( '启用统一页眉和页脚', 'wp-simple-mail' ); ?></label></p>
					<p class="description"><?php esc_html_e( '在场景模板之后套用，并自动按 HTML 邮件发送。若正文已包含本插件页眉标记则不会重复包裹；页眉与页脚可在下方分别启用。', 'wp-simple-mail' ); ?></p>
					<p><label><input type="checkbox" name="wpsm_settings[wrapper][apply_templates]" value="1" <?php checked( (int) $wrapper['apply_templates'], 1 ); ?>> <?php esc_html_e( '添加到上方场景模板邮件', 'wp-simple-mail' ); ?></label></p>
					<p><label><input type="checkbox" name="wpsm_settings[wrapper][apply_others]" value="1" <?php checked( (int) $wrapper['apply_others'], 1 ); ?>> <?php esc_html_e( '添加到其他外发邮件（WordPress 核心与其他插件）', 'wp-simple-mail' ); ?></label></p>
					<p class="description"><?php esc_html_e( '两项都不勾选时，页眉页脚不会添加到任何邮件。场景模板的预览按这里的勾选实时套用。', 'wp-simple-mail' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="wpsm-wrapper-header"><?php esc_html_e( '页眉 HTML', 'wp-simple-mail' ); ?></label></th>
							<td>
								<p><label><input type="checkbox" name="wpsm_settings[wrapper][header_enabled]" value="1" <?php checked( (int) $wrapper['header_enabled'], 1 ); ?>> <?php esc_html_e( '启用页眉', 'wp-simple-mail' ); ?></label></p>
								<textarea class="large-text code" rows="5" id="wpsm-wrapper-header" name="wpsm_settings[wrapper][header]"><?php echo esc_textarea( (string) $wrapper['header'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpsm-wrapper-footer"><?php esc_html_e( '页脚 HTML', 'wp-simple-mail' ); ?></label></th>
							<td>
								<p><label><input type="checkbox" name="wpsm_settings[wrapper][footer_enabled]" value="1" <?php checked( (int) $wrapper['footer_enabled'], 1 ); ?>> <?php esc_html_e( '启用页脚', 'wp-simple-mail' ); ?></label></p>
								<textarea class="large-text code" rows="5" id="wpsm-wrapper-footer" name="wpsm_settings[wrapper][footer]"><?php echo esc_textarea( (string) $wrapper['footer'] ); ?></textarea>
							</td>
						</tr>
					</table>
					<div class="wpsm-preview" data-wpsm-wrapper-preview data-site-name="<?php echo esc_attr( (string) get_option( 'blogname' ) ); ?>" data-site-url="<?php echo esc_attr( home_url( '/' ) ); ?>">
						<p class="wpsm-preview-title"><?php esc_html_e( '实时预览（随输入更新，正文为示例内容）', 'wp-simple-mail' ); ?></p>
						<iframe class="wpsm-preview-frame" data-wpsm-wrapper-frame sandbox="" title="<?php esc_attr_e( '页眉页脚预览', 'wp-simple-mail' ); ?>"></iframe>
					</div>
				</div>
			</div>
		</div>

		<?php submit_button( __( '保存模板', 'wp-simple-mail' ) ); ?>
	</form>
</div>
