<?php
/**
 * 文件 class-wpsm-templates.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Templates。
 */
final class WPSM_Templates {

	private const WRAPPER_MARKER = '<!-- wpsm-wrapper -->';

	/**
	 * 属性 settings。
	 *
	 * @var WPSM_Settings
	 */
	private WPSM_Settings $settings;
	/**
	 * 属性 rendered_html。
	 *
	 * @var bool
	 */
	private bool $rendered_html = false;

	/**
	 * 方法 __construct。
	 *
	 * @param WPSM_Settings $settings 参数.
	 * @return mixed
	 */
	public function __construct( WPSM_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * 内置场景与可用变量。键名为设置存储键。
	 */
	public static function scenarios(): array {
		$common = array( '{{site_name}}', '{{site_url}}' );

		return array(
			'new_user'            => array(
				'label'     => __( '新用户注册通知（发给用户）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{user_login}}', '{{user_email}}', '{{user_id}}', '{{set_password_url}}' ) ),
			),
			'new_user_admin'      => array(
				'label'     => __( '新用户注册通知（发给管理员）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{user_login}}', '{{user_email}}', '{{user_id}}' ) ),
			),
			'password_reset'      => array(
				'label'     => __( '找回密码邮件', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{user_login}}', '{{user_email}}', '{{reset_url}}' ) ),
			),
			'password_changed'    => array(
				'label'     => __( '密码已修改通知（发给管理员）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{user_login}}', '{{user_email}}' ) ),
			),
			'password_confirm'    => array(
				'label'     => __( '密码修改确认（发给用户）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{user_login}}', '{{user_email}}' ) ),
			),
			'email_confirm'       => array(
				'label'     => __( '邮箱修改确认（发给用户）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{user_login}}', '{{new_email}}' ) ),
			),
			'comment_notify'      => array(
				'label'     => __( '评论通知（发给文章作者）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{comment_author}}', '{{comment_content}}', '{{post_title}}', '{{comment_link}}' ) ),
			),
			'comment_moderation'  => array(
				'label'     => __( '评论待审核通知（发给管理员）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{comment_author}}', '{{comment_content}}', '{{post_title}}', '{{comment_link}}' ) ),
			),
			'core_update'         => array(
				'label'     => __( 'WordPress 核心更新（可用更新与自动更新）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{update_type}}', '{{update_type_label}}', '{{version}}', '{{current_version}}', '{{result_message}}', '{{update_url}}', '{{about_url}}', '{{original_body}}' ) ),
			),
			'plugin_update'       => array(
				'label'     => __( '插件自动更新（成功或失败通知）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{update_type}}', '{{update_type_label}}', '{{updated_plugins}}', '{{failed_plugins}}', '{{plugins_url}}', '{{original_body}}' ) ),
			),
			'theme_update'        => array(
				'label'     => __( '主题自动更新（成功或失败通知）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{update_type}}', '{{update_type_label}}', '{{updated_themes}}', '{{failed_themes}}', '{{themes_url}}', '{{original_body}}' ) ),
			),
			'plugin_theme_update' => array(
				'label'     => __( '插件与主题同时更新（合并邮件）', 'wp-simple-mail' ),
				'variables' => array_merge( $common, array( '{{update_type}}', '{{update_type_label}}', '{{updated_plugins}}', '{{failed_plugins}}', '{{updated_themes}}', '{{failed_themes}}', '{{plugins_url}}', '{{themes_url}}', '{{original_body}}' ) ),
			),
		);
	}

	/**
	 * 各场景模板的默认内容，键名与 scenarios() 一致。
	 *
	 * @return array
	 */
	public static function defaults(): array {
		$open  = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.75;color:#1f2328;">';
		$note  = '<p style="margin-top:24px;font-size:12px;color:#6a737d;">此邮件由 {{site_name}} 自动发送，请勿直接回复。</p></div>';
		$link  = 'style="color:#0b6bcb;text-decoration:none;"';
		$btn   = 'style="display:inline-block;padding:10px 22px;border-radius:6px;background:#0b6bcb;color:#ffffff;text-decoration:none;"';
		$box   = 'style="margin:16px 0;padding:12px 16px;border-left:3px solid #d0d7de;background:#f6f8fa;color:#57606a;white-space:pre-wrap;"';
		$quote = 'style="margin:16px 0;padding:12px 16px;border-left:3px solid #d0d7de;background:#f6f8fa;color:#57606a;"';

		return array(
			'new_user'            => array(
				'enabled' => 1,
				'subject' => '欢迎加入 {{site_name}}',
				'body'    => $open
					. '<p>你好，{{user_login}}：</p>'
					. '<p>你在 {{site_name}} 的账号已创建成功，登录邮箱为 {{user_email}}。请点击下面的按钮设置密码：</p>'
					. '<p style="margin:24px 0;"><a href="{{set_password_url}}" ' . $btn . '>设置密码</a></p>'
					. '<p style="font-size:12px;color:#6a737d;">如果按钮无法点击，请复制以下链接在浏览器中打开：<br><a href="{{set_password_url}}" ' . $link . '>{{set_password_url}}</a></p>'
					. '<p>如果这不是你本人的操作，请忽略本邮件。</p>'
					. $note,
			),
			'new_user_admin'      => array(
				'enabled' => 1,
				'subject' => '{{site_name}} 有新用户注册：{{user_login}}',
				'body'    => $open
					. '<p>{{site_name}} 有新用户注册：</p>'
					. '<ul style="margin:0;padding-left:20px;">'
					. '<li>用户名：{{user_login}}</li>'
					. '<li>邮箱：{{user_email}}</li>'
					. '<li>用户 ID：{{user_id}}</li>'
					. '</ul>'
					. '<p style="margin-top:20px;"><a href="{{site_url}}" ' . $link . '>前往站点管理</a></p>'
					. $note,
			),
			'password_reset'      => array(
				'enabled' => 1,
				'subject' => '重置你在 {{site_name}} 的密码',
				'body'    => $open
					. '<p>你好，{{user_login}}：</p>'
					. '<p>我们收到了重置 {{site_name}} 账号（{{user_email}}）密码的请求。点击下面的按钮即可设置新密码：</p>'
					. '<p style="margin:24px 0;"><a href="{{reset_url}}" ' . $btn . '>重置密码</a></p>'
					. '<p style="font-size:12px;color:#6a737d;">链接 24 小时内有效。如果按钮无法点击，请复制以下链接在浏览器中打开：<br><a href="{{reset_url}}" ' . $link . '>{{reset_url}}</a></p>'
					. '<p>如果这不是你本人的操作，请忽略本邮件，你的密码不会被修改。</p>'
					. $note,
			),
			'password_changed'    => array(
				'enabled' => 1,
				'subject' => '{{site_name}}：{{user_login}} 的密码已修改',
				'body'    => $open
					. '<p>{{site_name}} 用户 {{user_login}}（{{user_email}}）的密码已被修改。</p>'
					. '<p>如果这不是你或站点管理员预期的操作，请尽快检查该账号安全并重置密码。</p>'
					. $note,
			),
			'password_confirm'    => array(
				'enabled' => 1,
				'subject' => '{{site_name}}：你的密码已修改',
				'body'    => $open
					. '<p>你好，{{user_login}}：</p>'
					. '<p>你的 {{site_name}} 账号密码已修改，相关通知已发送至 {{user_email}}。</p>'
					. '<p>如果这不是你本人的操作，请立即通过登录页的「找回密码」重置密码，并联系站点管理员。</p>'
					. $note,
			),
			'email_confirm'       => array(
				'enabled' => 1,
				'subject' => '{{site_name}}：邮箱已修改',
				'body'    => $open
					. '<p>你好，{{user_login}}：</p>'
					. '<p>你的 {{site_name}} 账号邮箱已修改为 {{new_email}}。</p>'
					. '<p>如果这不是你本人的操作，请立即联系站点管理员。</p>'
					. $note,
			),
			'comment_notify'      => array(
				'enabled' => 1,
				'subject' => '{{site_name}}：《{{post_title}}》收到新评论',
				'body'    => $open
					. '<p>你好：</p>'
					. '<p>文章《{{post_title}}》收到来自 {{comment_author}} 的新评论：</p>'
					. '<blockquote ' . $box . '>{{comment_content}}</blockquote>'
					. '<p style="margin-top:20px;"><a href="{{comment_link}}" ' . $link . '>查看并回复评论</a></p>'
					. $note,
			),
			'comment_moderation'  => array(
				'enabled' => 1,
				'subject' => '{{site_name}}：{{comment_author}} 的评论待审核',
				'body'    => $open
					. '<p>{{site_name}} 有一条新评论等待审核：</p>'
					. '<ul style="margin:0;padding-left:20px;">'
					. '<li>评论者：{{comment_author}}</li>'
					. '<li>文章：{{post_title}}</li>'
					. '</ul>'
					. '<blockquote ' . $box . '>{{comment_content}}</blockquote>'
					. '<p style="margin-top:20px;"><a href="{{comment_link}}" ' . $link . '>前往审核评论</a></p>'
					. $note,
			),
			'core_update'         => array(
				'enabled' => 1,
				'subject' => '{{site_name}}：WordPress {{version}} {{update_type_label}}',
				'body'    => $open
					. '<p>你好，{{site_name}} 管理员：</p>'
					. '<p>站点 <a href="{{site_url}}" ' . $link . '>{{site_name}}</a> 的 WordPress 核心更新通知：<strong>{{update_type_label}}</strong>。</p>'
					. '<ul style="margin:0;padding-left:20px;">'
					. '<li>当前版本：{{current_version}}</li>'
					. '<li>目标版本：{{version}}</li>'
					. '</ul>'
					. '<p style="margin:20px 0;"><a href="{{update_url}}" ' . $btn . '>前往更新页面</a></p>'
					. '<p style="margin:16px 0 6px;font-size:12px;color:#6a737d;">WordPress 原始通知内容：</p>'
					. '<div ' . $quote . '>{{original_body}}</div>'
					. $note,
			),
			'plugin_update'       => array(
				'enabled' => 1,
				'subject' => '{{site_name}}：插件自动更新{{update_type_label}}',
				'body'    => $open
					. '<p>你好，{{site_name}} 管理员：</p>'
					. '<p>站点 {{site_name}} 的插件自动更新结果：<strong>{{update_type_label}}</strong>。</p>'
					. '{{updated_plugins}}{{failed_plugins}}'
					. '<p style="margin:20px 0;"><a href="{{plugins_url}}" ' . $btn . '>前往插件管理</a></p>'
					. $note,
			),
			'theme_update'        => array(
				'enabled' => 1,
				'subject' => '{{site_name}}：主题自动更新{{update_type_label}}',
				'body'    => $open
					. '<p>你好，{{site_name}} 管理员：</p>'
					. '<p>站点 {{site_name}} 的主题自动更新结果：<strong>{{update_type_label}}</strong>。</p>'
					. '{{updated_themes}}{{failed_themes}}'
					. '<p style="margin:20px 0;"><a href="{{themes_url}}" ' . $btn . '>前往主题管理</a></p>'
					. $note,
			),
			'plugin_theme_update' => array(
				'enabled' => 1,
				'subject' => '{{site_name}}：插件与主题自动更新{{update_type_label}}',
				'body'    => $open
					. '<p>你好，{{site_name}} 管理员：</p>'
					. '<p>站点 {{site_name}} 的插件与主题自动更新结果：<strong>{{update_type_label}}</strong>。</p>'
					. '{{updated_plugins}}{{failed_plugins}}{{updated_themes}}{{failed_themes}}'
					. '<p style="margin:20px 0;"><a href="{{plugins_url}}" ' . $btn . '>管理插件</a>　<a href="{{themes_url}}" ' . $btn . '>管理主题</a></p>'
					. $note,
			),
		);
	}

	/**
	 * 全局页眉页脚的默认内容。
	 *
	 * @return array
	 */
	public static function wrapper_defaults(): array {
		return array(
			'enabled'         => 0,
			'header_enabled'  => 1,
			'footer_enabled'  => 1,
			'header'          => '<div style="padding:16px 0;border-bottom:2px solid #0b6bcb;font-family:Arial,Helvetica,sans-serif;font-size:18px;font-weight:700;"><a href="{{site_url}}" style="color:#1f2328;text-decoration:none;">{{site_name}}</a></div>',
			'footer'          => '<div style="margin-top:24px;padding-top:12px;border-top:1px solid #d0d7de;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#6a737d;">本邮件由 <a href="{{site_url}}" style="color:#0b6bcb;text-decoration:none;">{{site_name}}</a> 自动发送，请勿直接回复。</div>',
			'apply_templates' => 1,
			'apply_others'    => 1,
		);
	}

	/**
	 * 合并单个场景的已保存模板与默认内容。
	 *
	 * @param mixed  $templates 已保存的模板集合.
	 * @param string $scenario  场景键名.
	 * @return array
	 */
	public static function resolve_template( $templates, string $scenario ): array {
		$defaults = self::defaults();
		$base     = isset( $defaults[ $scenario ] ) ? $defaults[ $scenario ] : array(
			'enabled' => 0,
			'subject' => '',
			'body'    => '',
		);
		$row      = is_array( $templates ) && isset( $templates[ $scenario ] ) && is_array( $templates[ $scenario ] )
			? $templates[ $scenario ]
			: array();

		return array_merge( $base, $row );
	}

	/**
	 * 合并已保存的页眉页脚与默认内容。
	 *
	 * @param mixed $stored 已保存的包裹设置.
	 * @return array
	 */
	public static function resolve_wrapper( $stored ): array {
		$stored = is_array( $stored ) ? $stored : array();

		if ( empty( $stored['enabled'] ) && empty( $stored['header'] ) && empty( $stored['footer'] ) ) {
			return self::wrapper_defaults();
		}

		return array_merge( self::wrapper_defaults(), $stored );
	}

	/**
	 * 生成模板预览用的示例变量值。
	 *
	 * @param string $scenario 场景键名.
	 * @return array
	 */
	public static function sample_context( string $scenario ): array {
		$login = 'zhangsan';
		$mail  = 'zhangsan@example.com';
		$link  = home_url( '/wp-login.php?action=rp&key=demo&login=' . $login );

		$common = array(
			'{{site_name}}' => (string) get_option( 'blogname' ),
			'{{site_url}}'  => home_url( '/' ),
		);

		$sample_plugin_list = '<p style="margin:16px 0 4px;"><strong>' . esc_html__( '已更新的插件', 'wp-simple-mail' ) . '</strong></p><ul style="margin:0 0 12px;padding-left:20px;"><li>' . esc_html__( '示例插件（1.0.0 → 1.1.0）', 'wp-simple-mail' ) . '</li></ul>';
		$sample_theme_list  = '<p style="margin:16px 0 4px;"><strong>' . esc_html__( '已更新的主题', 'wp-simple-mail' ) . '</strong></p><ul style="margin:0 0 12px;padding-left:20px;"><li>' . esc_html__( '示例主题（2.0.0 → 2.1.0）', 'wp-simple-mail' ) . '</li></ul>';

		$samples = array(
			'new_user'            => array(
				'{{user_login}}'       => $login,
				'{{user_email}}'       => $mail,
				'{{user_id}}'          => '12',
				'{{set_password_url}}' => $link,
			),
			'new_user_admin'      => array(
				'{{user_login}}' => $login,
				'{{user_email}}' => $mail,
				'{{user_id}}'    => '12',
			),
			'password_reset'      => array(
				'{{user_login}}' => $login,
				'{{user_email}}' => $mail,
				'{{reset_url}}'  => $link,
			),
			'password_changed'    => array(
				'{{user_login}}' => $login,
				'{{user_email}}' => $mail,
			),
			'password_confirm'    => array(
				'{{user_login}}' => $login,
				'{{user_email}}' => $mail,
			),
			'email_confirm'       => array(
				'{{user_login}}' => $login,
				'{{new_email}}'  => 'new-address@example.com',
			),
			'comment_notify'      => array(
				'{{comment_author}}'  => '访客小王',
				'{{comment_content}}' => '这是一条用于预览模板效果的示例评论，换行与链接会按实际邮件样式展示。',
				'{{post_title}}'      => '示例文章标题',
				'{{comment_link}}'    => home_url( '/?p=1#comment-1' ),
			),
			'comment_moderation'  => array(
				'{{comment_author}}'  => '访客小王',
				'{{comment_content}}' => '这是一条用于预览模板效果的示例评论，换行与链接会按实际邮件样式展示。',
				'{{post_title}}'      => '示例文章标题',
				'{{comment_link}}'    => home_url( '/?p=1#comment-1' ),
			),
			'core_update'         => array(
				'{{update_type}}'       => 'manual',
				'{{update_type_label}}' => __( '有可用更新', 'wp-simple-mail' ),
				'{{version}}'           => '6.7.1',
				'{{current_version}}'   => '6.4.3',
				'{{result_message}}'    => '',
				'{{update_url}}'        => admin_url( 'update-core.php' ),
				'{{about_url}}'         => admin_url( 'about.php' ),
				'{{original_body}}'     => __( 'WordPress 6.7.1 现已可用，请前往更新页面完成更新。', 'wp-simple-mail' ),
			),
			'plugin_update'       => array(
				'{{update_type}}'       => 'success',
				'{{update_type_label}}' => __( '成功', 'wp-simple-mail' ),
				'{{updated_plugins}}'   => $sample_plugin_list,
				'{{failed_plugins}}'    => '',
				'{{plugins_url}}'       => admin_url( 'plugins.php' ),
				'{{original_body}}'     => __( '示例插件已自动更新到最新版本。', 'wp-simple-mail' ),
			),
			'theme_update'        => array(
				'{{update_type}}'       => 'success',
				'{{update_type_label}}' => __( '成功', 'wp-simple-mail' ),
				'{{updated_themes}}'    => $sample_theme_list,
				'{{failed_themes}}'     => '',
				'{{themes_url}}'        => admin_url( 'themes.php' ),
				'{{original_body}}'     => __( '示例主题已自动更新到最新版本。', 'wp-simple-mail' ),
			),
			'plugin_theme_update' => array(
				'{{update_type}}'       => 'mixed',
				'{{update_type_label}}' => __( '部分成功', 'wp-simple-mail' ),
				'{{updated_plugins}}'   => $sample_plugin_list,
				'{{failed_plugins}}'    => '',
				'{{updated_themes}}'    => $sample_theme_list,
				'{{failed_themes}}'     => '',
				'{{plugins_url}}'       => admin_url( 'plugins.php' ),
				'{{themes_url}}'        => admin_url( 'themes.php' ),
				'{{original_body}}'     => __( '部分插件或主题已自动更新，部分更新失败。', 'wp-simple-mail' ),
			),
		);

		return array_merge( $common, $samples[ $scenario ] ?? array() );
	}

	/**
	 * 方法 register_hooks。
	 */
	public function register_hooks(): void {
		add_filter( 'wp_new_user_notification_email', array( $this, 'new_user_notification' ), 999, 3 );
		add_filter( 'wp_new_user_notification_email_admin', array( $this, 'new_user_admin_notification' ), 999, 3 );
		add_filter( 'retrieve_password_notification_email', array( $this, 'password_reset_notification' ), 999, 3 );
		add_filter( 'wp_password_change_notification_email', array( $this, 'password_changed_notification' ), 999, 2 );
		add_filter( 'send_password_change_email', array( $this, 'password_confirm_notification' ), 999, 3 );
		add_filter( 'send_email_change_email', array( $this, 'email_confirm_notification' ), 999, 3 );
		add_filter( 'comment_notification_subject', array( $this, 'comment_notify_subject' ), 999, 2 );
		add_filter( 'comment_notification_text', array( $this, 'comment_notify_text' ), 999, 2 );
		add_filter( 'comment_moderation_subject', array( $this, 'comment_moderation_subject' ), 999, 2 );
		add_filter( 'comment_moderation_text', array( $this, 'comment_moderation_text' ), 999, 2 );
		add_filter( 'auto_core_update_email', array( $this, 'core_update_email' ), 999, 4 );
		add_filter( 'auto_plugin_theme_update_email', array( $this, 'plugin_theme_update_email' ), 999, 4 );
		add_filter( 'wp_mail', array( $this, 'apply_wrapper' ), 1001 );
	}

	/**
	 * 方法 new_user_notification。
	 *
	 * @param mixed $email 参数.
	 * @param mixed $user 参数.
	 * @param mixed $blogname 参数.
	 * @return mixed
	 */
	public function new_user_notification( $email, $user, $blogname ) {
		if ( ! is_array( $email ) || ! $user instanceof WP_User ) {
			return $email;
		}

		$set_password_url = esc_url( $this->extract_url( (string) ( $email['message'] ?? '' ) ) );
		if ( '' === $set_password_url && $this->needs( 'new_user', '{{set_password_url}}' ) ) {
			return $email;
		}

		return $this->apply(
			$email,
			'new_user',
			array(
				'{{site_name}}'        => esc_html( (string) $blogname ),
				'{{site_url}}'         => esc_url( home_url( '/' ) ),
				'{{user_login}}'       => esc_html( $user->user_login ),
				'{{user_email}}'       => esc_html( $user->user_email ),
				'{{user_id}}'          => (string) (int) $user->ID,
				'{{set_password_url}}' => $set_password_url,
			)
		);
	}

	/**
	 * 方法 new_user_admin_notification。
	 *
	 * @param mixed $email 参数.
	 * @param mixed $user 参数.
	 * @param mixed $blogname 参数.
	 * @return mixed
	 */
	public function new_user_admin_notification( $email, $user, $blogname ) {
		if ( ! is_array( $email ) || ! $user instanceof WP_User ) {
			return $email;
		}

		return $this->apply(
			$email,
			'new_user_admin',
			array(
				'{{site_name}}'  => esc_html( (string) $blogname ),
				'{{site_url}}'   => esc_url( home_url( '/' ) ),
				'{{user_login}}' => esc_html( $user->user_login ),
				'{{user_email}}' => esc_html( $user->user_email ),
				'{{user_id}}'    => (string) (int) $user->ID,
			)
		);
	}

	/**
	 * 方法 password_reset_notification。
	 *
	 * @param mixed $email 参数.
	 * @param mixed $user_login 参数.
	 * @param mixed $user_data 参数.
	 * @return mixed
	 */
	public function password_reset_notification( $email, $user_login, $user_data ) {
		if ( ! is_array( $email ) ) {
			return $email;
		}

		$reset_url = esc_url( $this->extract_url( (string) ( $email['message'] ?? '' ) ) );
		if ( '' === $reset_url && $this->needs( 'password_reset', '{{reset_url}}' ) ) {
			return $email;
		}

		return $this->apply(
			$email,
			'password_reset',
			array(
				'{{site_name}}'  => esc_html( (string) get_option( 'blogname' ) ),
				'{{site_url}}'   => esc_url( home_url( '/' ) ),
				'{{user_login}}' => esc_html( (string) $user_login ),
				'{{user_email}}' => esc_html( (string) ( $user_data->user_email ?? '' ) ),
				'{{reset_url}}'  => $reset_url,
			)
		);
	}

	/**
	 * 方法 password_changed_notification。
	 *
	 * @param mixed $email 参数.
	 * @param mixed $user 参数.
	 * @return mixed
	 */
	public function password_changed_notification( $email, $user ) {
		if ( ! is_array( $email ) || ! $user instanceof WP_User ) {
			return $email;
		}

		return $this->apply(
			$email,
			'password_changed',
			array(
				'{{site_name}}'  => esc_html( (string) get_option( 'blogname' ) ),
				'{{site_url}}'   => esc_url( home_url( '/' ) ),
				'{{user_login}}' => esc_html( $user->user_login ),
				'{{user_email}}' => esc_html( $user->user_email ),
			)
		);
	}

	/**
	 * 方法 password_confirm_notification。
	 *
	 * @param mixed $email 参数.
	 * @param mixed $user 参数.
	 * @param mixed $userdata 参数.
	 * @return mixed
	 */
	public function password_confirm_notification( $email, $user, $userdata ) {
		if ( ! is_array( $email ) ) {
			return $email;
		}

		$login = $this->field( $user, 'user_login' );
		$mail  = $this->field( $user, 'user_email' );
		if ( '' === $login && '' === $mail ) {
			$login = $this->field( $userdata, 'user_login' );
			$mail  = $this->field( $userdata, 'user_email' );
		}

		return $this->apply(
			$email,
			'password_confirm',
			array(
				'{{site_name}}'  => esc_html( (string) get_option( 'blogname' ) ),
				'{{site_url}}'   => esc_url( home_url( '/' ) ),
				'{{user_login}}' => esc_html( $login ),
				'{{user_email}}' => esc_html( $mail ),
			)
		);
	}

	/**
	 * 方法 email_confirm_notification。
	 *
	 * @param mixed $email 参数.
	 * @param mixed $user 参数.
	 * @param mixed $userdata 参数.
	 * @return mixed
	 */
	public function email_confirm_notification( $email, $user, $userdata ) {
		if ( ! is_array( $email ) ) {
			return $email;
		}

		$login     = $this->field( $user, 'user_login' );
		$new_email = $this->field( $user, 'user_email' );
		if ( '' === $login ) {
			$login = $this->field( $userdata, 'user_login' );
		}
		if ( '' === $new_email ) {
			$new_email = $this->field( $userdata, 'user_email' );
		}

		return $this->apply(
			$email,
			'email_confirm',
			array(
				'{{site_name}}'  => esc_html( (string) get_option( 'blogname' ) ),
				'{{site_url}}'   => esc_url( home_url( '/' ) ),
				'{{user_login}}' => esc_html( $login ),
				'{{new_email}}'  => esc_html( $new_email ),
			)
		);
	}

	/**
	 * 方法 comment_notify_subject。
	 *
	 * @param mixed $subject 参数.
	 * @param mixed $comment_id 参数.
	 * @return mixed
	 */
	public function comment_notify_subject( $subject, $comment_id ) {
		$template = $this->template( 'comment_notify' );
		if ( ! $template['enabled'] || '' === $template['subject'] ) {
			return $subject;
		}

		return $this->render( $template['subject'], $this->comment_context( (int) $comment_id ) );
	}

	/**
	 * 方法 comment_notify_text。
	 *
	 * @param mixed $message 参数.
	 * @param mixed $comment_id 参数.
	 * @return mixed
	 */
	public function comment_notify_text( $message, $comment_id ) {
		return $this->apply_comment_body( $message, 'comment_notify', (int) $comment_id );
	}

	/**
	 * 方法 comment_moderation_subject。
	 *
	 * @param mixed $subject 参数.
	 * @param mixed $comment_id 参数.
	 * @return mixed
	 */
	public function comment_moderation_subject( $subject, $comment_id ) {
		$template = $this->template( 'comment_moderation' );
		if ( ! $template['enabled'] || '' === $template['subject'] ) {
			return $subject;
		}

		return $this->render( $template['subject'], $this->comment_context( (int) $comment_id ) );
	}

	/**
	 * 方法 comment_moderation_text。
	 *
	 * @param mixed $message 参数.
	 * @param mixed $comment_id 参数.
	 * @return mixed
	 */
	public function comment_moderation_text( $message, $comment_id ) {
		return $this->apply_comment_body( $message, 'comment_moderation', (int) $comment_id );
	}

	/**
	 * 替换 WordPress 核心更新通知邮件。
	 *
	 * @param mixed  $email       邮件参数.
	 * @param string $type        更新通知类型.
	 * @param mixed  $core_update 核心更新信息.
	 * @param mixed  $result      更新结果.
	 * @return mixed
	 */
	public function core_update_email( $email, $type, $core_update, $result ) {
		if ( ! is_array( $email ) ) {
			return $email;
		}

		$type   = sanitize_key( (string) $type );
		$labels = array(
			'manual'   => __( '有可用更新', 'wp-simple-mail' ),
			'success'  => __( '自动更新成功', 'wp-simple-mail' ),
			'fail'     => __( '自动更新失败', 'wp-simple-mail' ),
			'critical' => __( '更新严重失败', 'wp-simple-mail' ),
		);
		$label  = isset( $labels[ $type ] ) ? $labels[ $type ] : $type;

		$version = '';
		if ( 'success' === $type ) {
			$version = $this->field( $core_update, 'current' );
		} elseif ( function_exists( 'get_preferred_from_update_core' ) ) {
			$preferred = get_preferred_from_update_core();
			if ( is_object( $preferred ) ) {
				$version = $this->field( $preferred, 'current' );
			}
		}
		if ( '' === $version ) {
			$version = $this->field( $core_update, 'version' );
		}
		if ( '' === $version ) {
			$version = $this->field( $core_update, 'current' );
		}

		$result_message = '';
		if ( is_wp_error( $result ) ) {
			$result_message = trim( $result->get_error_code() . ' ' . $result->get_error_message() );
		}

		$context = array(
			'{{site_name}}'         => esc_html( (string) get_option( 'blogname' ) ),
			'{{site_url}}'          => esc_url( home_url( '/' ) ),
			'{{update_type}}'       => esc_html( $type ),
			'{{update_type_label}}' => esc_html( $label ),
			'{{version}}'           => esc_html( $version ),
			'{{current_version}}'   => esc_html( (string) get_bloginfo( 'version' ) ),
			'{{result_message}}'    => esc_html( $result_message ),
			'{{update_url}}'        => esc_url( network_admin_url( 'update-core.php' ) ),
			'{{about_url}}'         => esc_url( admin_url( 'about.php' ) ),
			'{{original_body}}'     => nl2br( esc_html( (string) ( $email['body'] ?? '' ) ) ),
		);

		return $this->apply( $email, 'core_update', $context );
	}

	/**
	 * 替换插件与主题自动更新结果通知邮件。
	 *
	 * @param mixed  $email              邮件参数.
	 * @param string $type               更新结果类型.
	 * @param mixed  $successful_updates 成功的更新列表.
	 * @param mixed  $failed_updates     失败的更新列表.
	 * @return mixed
	 */
	public function plugin_theme_update_email( $email, $type, $successful_updates, $failed_updates ) {
		if ( ! is_array( $email ) ) {
			return $email;
		}

		$type               = sanitize_key( (string) $type );
		$labels             = array(
			'success' => __( '成功', 'wp-simple-mail' ),
			'fail'    => __( '失败', 'wp-simple-mail' ),
			'mixed'   => __( '部分成功', 'wp-simple-mail' ),
		);
		$label              = isset( $labels[ $type ] ) ? $labels[ $type ] : $type;
		$successful_updates = is_array( $successful_updates ) ? $successful_updates : array();
		$failed_updates     = is_array( $failed_updates ) ? $failed_updates : array();

		$updated_plugins = $this->update_list_html( $successful_updates['plugin'] ?? array(), __( '已更新的插件', 'wp-simple-mail' ) );
		$failed_plugins  = $this->update_list_html( $failed_updates['plugin'] ?? array(), __( '更新失败的插件', 'wp-simple-mail' ) );
		$updated_themes  = $this->update_list_html( $successful_updates['theme'] ?? array(), __( '已更新的主题', 'wp-simple-mail' ) );
		$failed_themes   = $this->update_list_html( $failed_updates['theme'] ?? array(), __( '更新失败的主题', 'wp-simple-mail' ) );

		$has_plugins = '' !== $updated_plugins || '' !== $failed_plugins;
		$has_themes  = '' !== $updated_themes || '' !== $failed_themes;

		if ( ! $has_plugins && ! $has_themes ) {
			return $email;
		}

		$scenario = 'plugin_update';
		if ( $has_plugins && $has_themes ) {
			$scenario = 'plugin_theme_update';
		} elseif ( $has_themes ) {
			$scenario = 'theme_update';
		}

		$context = array(
			'{{site_name}}'         => esc_html( (string) get_option( 'blogname' ) ),
			'{{site_url}}'          => esc_url( home_url( '/' ) ),
			'{{update_type}}'       => esc_html( $type ),
			'{{update_type_label}}' => esc_html( $label ),
			'{{updated_plugins}}'   => $updated_plugins,
			'{{failed_plugins}}'    => $failed_plugins,
			'{{updated_themes}}'    => $updated_themes,
			'{{failed_themes}}'     => $failed_themes,
			'{{plugins_url}}'       => esc_url( admin_url( 'plugins.php' ) ),
			'{{themes_url}}'        => esc_url( admin_url( 'themes.php' ) ),
			'{{original_body}}'     => nl2br( esc_html( (string) ( $email['body'] ?? '' ) ) ),
		);

		return $this->apply( $email, $scenario, $context );
	}

	/**
	 * 方法 apply_wrapper。
	 *
	 * @param array $atts 参数.
	 * @return array
	 */
	public function apply_wrapper( array $atts ): array {
		$wrapper             = $this->wrapper();
		$message             = (string) ( $atts['message'] ?? '' );
		$from_template       = $this->rendered_html;
		$needs_html          = $this->rendered_html;
		$this->rendered_html = false;
		$scope_enabled       = $from_template ? ! empty( $wrapper['apply_templates'] ) : ! empty( $wrapper['apply_others'] );
		$header              = empty( $wrapper['header_enabled'] ) ? '' : (string) $wrapper['header'];
		$footer              = empty( $wrapper['footer_enabled'] ) ? '' : (string) $wrapper['footer'];

		if (
			! empty( $wrapper['enabled'] )
			&& $scope_enabled
			&& '' !== trim( $header . $footer )
			&& ! str_contains( $message, self::WRAPPER_MARKER )
		) {
			$context         = array(
				'{{site_name}}' => esc_html( (string) get_option( 'blogname' ) ),
				'{{site_url}}'  => esc_url( home_url( '/' ) ),
			);
			$atts['message'] = self::WRAPPER_MARKER . "\n"
				. ( '' !== trim( $header ) ? $this->render( $header, $context ) . "\n" : '' )
				. $message . "\n"
				. ( '' !== trim( $footer ) ? $this->render( $footer, $context ) : '' );
			$needs_html      = true;
		}

		if ( $needs_html ) {
			$atts['headers'] = $this->html_headers( $atts['headers'] ?? array() );
		}

		return $atts;
	}

	/**
	 * 方法 apply_comment_body。
	 *
	 * @param mixed  $message 参数.
	 * @param string $scenario 参数.
	 * @param int    $comment_id 参数.
	 * @return mixed
	 */
	private function apply_comment_body( $message, string $scenario, int $comment_id ) {
		$template = $this->template( $scenario );
		if ( ! $template['enabled'] || '' === $template['body'] ) {
			return $message;
		}

		$this->rendered_html = true;

		return $this->render( $template['body'], $this->comment_context( $comment_id ) );
	}

	/**
	 * 方法 apply。
	 *
	 * @param mixed  $email 参数.
	 * @param string $scenario 参数.
	 * @param array  $context 参数.
	 * @return mixed
	 */
	private function apply( $email, string $scenario, array $context ) {
		$template = $this->template( $scenario );
		if ( ! $template['enabled'] ) {
			return $email;
		}

		if ( '' !== $template['subject'] ) {
			$email['subject'] = $this->render( $template['subject'], $context );
		}

		if ( '' !== $template['body'] ) {
			$field               = array_key_exists( 'message', $email ) ? 'message' : 'body';
			$email[ $field ]     = $this->render( $template['body'], $context );
			$email['headers']    = $this->html_headers( $email['headers'] ?? array() );
			$this->rendered_html = true;
		}

		return $email;
	}

	/**
	 * 生成更新项目列表的 HTML 片段。
	 *
	 * @param mixed  $items   更新项目列表.
	 * @param string $heading 列表标题.
	 * @return string
	 */
	private function update_list_html( $items, string $heading ): string {
		if ( ! is_array( $items ) || empty( $items ) ) {
			return '';
		}

		$rows = array();
		foreach ( $items as $entry ) {
			if ( ! is_object( $entry ) ) {
				continue;
			}
			$name    = isset( $entry->name ) ? html_entity_decode( (string) $entry->name, ENT_QUOTES, 'UTF-8' ) : '';
			$item    = isset( $entry->item ) && is_object( $entry->item ) ? $entry->item : $entry;
			$current = $this->field( $item, 'current_version' );
			$new     = $this->field( $item, 'new_version' );

			if ( '' !== $current && '' !== $new ) {
				$line = sprintf(
					/* translators: 1: 项目名称，2: 当前版本，3: 新版本 */
					__( '%1$s（%2$s → %3$s）', 'wp-simple-mail' ),
					$name,
					$current,
					$new
				);
			} elseif ( '' !== $new ) {
				$line = sprintf(
					/* translators: 1: 项目名称，2: 版本号 */
					__( '%1$s（版本 %2$s）', 'wp-simple-mail' ),
					$name,
					$new
				);
			} else {
				$line = $name;
			}

			if ( '' !== trim( $line ) ) {
				$rows[] = '<li>' . esc_html( $line ) . '</li>';
			}
		}

		if ( empty( $rows ) ) {
			return '';
		}

		return '<p style="margin:16px 0 4px;"><strong>' . esc_html( $heading ) . '</strong></p><ul style="margin:0 0 12px;padding-left:20px;">' . implode( '', $rows ) . '</ul>';
	}

	/**
	 * 方法 comment_context。
	 *
	 * @param int $comment_id 参数.
	 * @return array
	 */
	private function comment_context( int $comment_id ): array {
		$comment = get_comment( $comment_id );
		if ( ! $comment ) {
			return array(
				'{{site_name}}'       => esc_html( (string) get_option( 'blogname' ) ),
				'{{site_url}}'        => esc_url( home_url( '/' ) ),
				'{{comment_author}}'  => '',
				'{{comment_content}}' => '',
				'{{post_title}}'      => '',
				'{{comment_link}}'    => '',
			);
		}

		return array(
			'{{site_name}}'       => esc_html( (string) get_option( 'blogname' ) ),
			'{{site_url}}'        => esc_url( home_url( '/' ) ),
			'{{comment_author}}'  => esc_html( (string) $comment->comment_author ),
			'{{comment_content}}' => esc_html( (string) $comment->comment_content ),
			'{{post_title}}'      => esc_html( (string) get_the_title( (int) $comment->comment_post_ID ) ),
			'{{comment_link}}'    => esc_url( get_comment_link( $comment ) ),
		);
	}

	/**
	 * 方法 template。
	 *
	 * @param string $scenario 参数.
	 * @return array
	 */
	private function template( string $scenario ): array {
		return self::resolve_template( $this->settings->get( 'templates', array() ), $scenario );
	}

	/**
	 * 判断已启用的模板是否依赖某个变量。
	 *
	 * @param string $scenario    场景键名.
	 * @param string $placeholder 变量占位符.
	 * @return bool
	 */
	private function needs( string $scenario, string $placeholder ): bool {
		$template = $this->template( $scenario );

		return $template['enabled'] && str_contains( $template['subject'] . $template['body'], $placeholder );
	}

	/**
	 * 方法 wrapper。
	 *
	 * @return array
	 */
	private function wrapper(): array {
		return self::resolve_wrapper( $this->settings->get( 'wrapper', array() ) );
	}

	/**
	 * 方法 render。
	 *
	 * @param string $text 参数.
	 * @param array  $context 参数.
	 * @return string
	 */
	private function render( string $text, array $context ): string {
		return strtr( $text, $context );
	}

	/**
	 * 方法 html_headers。
	 *
	 * @param mixed $headers 参数.
	 * @return array
	 */
	private function html_headers( $headers ): array {
		if ( is_string( $headers ) ) {
			$parts   = preg_split( '/\r\n|\n|\r/', $headers );
			$headers = is_array( $parts ) ? array_filter( array_map( 'trim', $parts ) ) : array();
		}
		if ( ! is_array( $headers ) ) {
			$headers = array();
		}

		foreach ( $headers as $key => $value ) {
			if ( is_int( $key ) && preg_match( '/^content-type\s*:/i', (string) $value ) ) {
				return $headers;
			}
			if ( is_string( $key ) && 'content-type' === strtolower( $key ) ) {
				return $headers;
			}
		}

		$headers[] = 'Content-Type: text/html; charset=UTF-8';

		return $headers;
	}

	/**
	 * 方法 extract_url。
	 *
	 * @param string $message 参数.
	 * @return string
	 */
	private function extract_url( string $message ): string {
		if ( preg_match( '#https?://[^\s<>"\']+#i', $message, $matches ) ) {
			return $matches[0];
		}

		return '';
	}

	/**
	 * 方法 field。
	 *
	 * @param mixed  $data 参数.
	 * @param string $key 参数.
	 * @return string
	 */
	private function field( $data, string $key ): string {
		if ( is_array( $data ) ) {
			return (string) ( $data[ $key ] ?? '' );
		}
		if ( is_object( $data ) && isset( $data->{$key} ) ) {
			return (string) $data->{$key};
		}

		return '';
	}
}
