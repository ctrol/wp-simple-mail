<?php
/**
 * 文件 class-wpsm-admin.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Admin。
 */
final class WPSM_Admin {

	/**
	 * 属性 settings。
	 *
	 * @var WPSM_Settings
	 */
	private WPSM_Settings $settings;
	/**
	 * 属性 logs。
	 *
	 * @var WPSM_Log_Repository
	 */
	private WPSM_Log_Repository $logs;
	/**
	 * 属性 oauth。
	 *
	 * @var WPSM_OAuth
	 */
	private WPSM_OAuth $oauth;
	/**
	 * 属性 mailer。
	 *
	 * @var WPSM_Mailer
	 */
	private WPSM_Mailer $mailer;
	/**
	 * 属性 retry。
	 *
	 * @var WPSM_Retry
	 */
	private WPSM_Retry $retry;
	/**
	 * 属性 diagnostics。
	 *
	 * @var WPSM_Diagnostics
	 */
	private WPSM_Diagnostics $diagnostics;
	/**
	 * 属性 crypto。
	 *
	 * @var WPSM_Crypto
	 */
	private WPSM_Crypto $crypto;

	/**
	 * 方法 __construct。
	 *
	 * @param WPSM_Settings       $settings 参数.
	 * @param WPSM_Log_Repository $logs 参数.
	 * @param WPSM_OAuth          $oauth 参数.
	 * @param WPSM_Mailer         $mailer 参数.
	 * @param WPSM_Retry          $retry 参数.
	 * @param WPSM_Diagnostics    $diagnostics 参数.
	 * @param WPSM_Crypto         $crypto 参数.
	 * @return mixed
	 */
	public function __construct( WPSM_Settings $settings, WPSM_Log_Repository $logs, WPSM_OAuth $oauth, WPSM_Mailer $mailer, WPSM_Retry $retry, WPSM_Diagnostics $diagnostics, WPSM_Crypto $crypto ) {
		$this->settings    = $settings;
		$this->logs        = $logs;
		$this->oauth       = $oauth;
		$this->mailer      = $mailer;
		$this->retry       = $retry;
		$this->diagnostics = $diagnostics;
		$this->crypto      = $crypto;
	}

	/**
	 * 方法 register_hooks。
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_wpsm_test', array( $this, 'handle_test' ) );
		add_action( 'admin_post_wpsm_diagnose', array( $this, 'handle_diagnose' ) );
		add_action( 'admin_post_wpsm_retry', array( $this, 'handle_retry' ) );
		add_action( 'admin_post_wpsm_clear_logs', array( $this, 'handle_clear_logs' ) );
		add_action( 'admin_post_wpsm_cleanup_now', array( $this, 'handle_cleanup_now' ) );
		add_action( 'wp_ajax_wpsm_dashboard_emails', array( $this, 'handle_dashboard_emails' ) );
	}

	/**
	 * 方法 admin_menu。
	 */
	public function admin_menu(): void {
		add_menu_page( '邮擎', '邮擎', 'manage_options', 'wp-simple-mail', array( $this, 'render_settings' ), 'dashicons-email-alt' );
		add_submenu_page( 'wp-simple-mail', __( '邮件看板', 'wp-simple-mail' ), __( '邮件看板', 'wp-simple-mail' ), 'manage_options', 'wpsm-dashboard', array( $this, 'render_dashboard' ) );
		add_submenu_page( 'wp-simple-mail', __( '邮件设置', 'wp-simple-mail' ), __( '邮件设置', 'wp-simple-mail' ), 'manage_options', 'wp-simple-mail', array( $this, 'render_settings' ) );
		add_submenu_page( 'wp-simple-mail', __( '邮件模板', 'wp-simple-mail' ), __( '邮件模板', 'wp-simple-mail' ), 'manage_options', 'wpsm-templates', array( $this, 'render_templates' ) );
		add_submenu_page( 'wp-simple-mail', __( '邮件日志', 'wp-simple-mail' ), __( '邮件日志', 'wp-simple-mail' ), 'manage_options', 'wpsm-logs', array( $this, 'render_logs' ) );
		add_submenu_page( 'wp-simple-mail', __( '测试与诊断', 'wp-simple-mail' ), __( '测试与诊断', 'wp-simple-mail' ), 'manage_options', 'wpsm-tools', array( $this, 'render_tools' ) );

		// 移除 WordPress 自动生成的与父级同名的重复菜单项.
		global $submenu;

		if ( isset( $submenu['wp-simple-mail'] ) && is_array( $submenu['wp-simple-mail'] ) ) {
			foreach ( $submenu['wp-simple-mail'] as $index => $item ) {
				if ( isset( $item[0], $item[2] ) && '邮擎' === $item[0] && 'wp-simple-mail' === $item[2] ) {
					unset( $submenu['wp-simple-mail'][ $index ] );
				}
			}
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- 重新索引以移除 WordPress 自动生成的重复子菜单项.
			$submenu['wp-simple-mail'] = array_values( $submenu['wp-simple-mail'] );
		}
	}

	/**
	 * 方法 enqueue_assets。
	 */
	public function enqueue_assets(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 仅用于判断当前后台页面，不处理数据。
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		if ( ! in_array( $page, array( 'wp-simple-mail', 'wpsm-dashboard', 'wpsm-logs', 'wpsm-tools', 'wpsm-templates' ), true ) ) {
			return;
		}

		wp_enqueue_style( 'wpsm-admin', WPSM_URL . 'assets/admin.css', array(), WPSM_VERSION );
		wp_enqueue_script( 'wpsm-admin', WPSM_URL . 'assets/admin.js', array(), WPSM_VERSION, true );

		if ( 'wpsm-dashboard' === $page ) {
			wp_localize_script(
				'wpsm-admin',
				'wpsmDash',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'logsUrl' => admin_url( 'admin.php?page=wpsm-logs' ),
					'nonce'   => wp_create_nonce( 'wpsm_dashboard_emails' ),
					'i18n'    => array(
						'loading' => __( '正在加载…', 'wp-simple-mail' ),
						'empty'   => __( '没有符合条件的邮件。', 'wp-simple-mail' ),
						'failed'  => __( '加载失败，请重试。', 'wp-simple-mail' ),
					),
				)
			);
		}
	}

	/**
	 * 方法 render_dashboard。
	 */
	public function render_dashboard(): void {
		$this->authorize();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 只读统计周期，已做白名单校验。
		$range     = isset( $_GET['range'] ) ? absint( $_GET['range'] ) : 30;
		$dashboard = new WPSM_Dashboard( $this->settings, $this->logs, $this->oauth );
		$data      = $dashboard->get_data( $range );
		$data      = array_merge( $data, array( 'trend_svg' => $dashboard->trend_svg( $data['trend'] ) ) );
		require WPSM_DIR . 'admin/views/dashboard.php';
	}

	/**
	 * 方法 render_settings。
	 */
	public function render_settings(): void {
		$this->authorize();
		$settings = $this->settings->get_all();
		$oauth    = $this->oauth;
		require WPSM_DIR . 'admin/views/settings.php';
	}

	/**
	 * 方法 render_templates。
	 */
	public function render_templates(): void {
		$this->authorize();
		$settings  = $this->settings->get_all();
		$scenarios = WPSM_Templates::scenarios();
		$templates = is_array( $settings['templates'] ?? null ) ? $settings['templates'] : array();
		$wrapper   = WPSM_Templates::resolve_wrapper( $settings['wrapper'] ?? array() );
		require WPSM_DIR . 'admin/views/templates.php';
	}

	/**
	 * 方法 render_logs。
	 */
	public function render_logs(): void {
		$this->authorize();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 只读日志 ID，用于展示，已做整数转换。
		$log_id = isset( $_GET['log_id'] ) ? absint( $_GET['log_id'] ) : 0;

		if ( $log_id ) {
			$log = $this->logs->get( $log_id );
			if ( ! $log ) {
				wp_die( esc_html__( '邮件日志不存在。', 'wp-simple-mail' ) );
			}
			$payload = null;
			if ( ! empty( $log['payload'] ) ) {
				$json    = $this->crypto->decrypt( (string) $log['payload'] );
				$decoded = '' !== $json ? json_decode( $json, true ) : null;
				$payload = is_array( $decoded ) ? $decoded : null;
			}
			require WPSM_DIR . 'admin/views/log-detail.php';
			return;
		}

		require_once WPSM_DIR . 'includes/class-wpsm-log-list-table.php';
		$list_table = new WPSM_Log_List_Table( $this->logs );
		$list_table->prepare_items();
		require WPSM_DIR . 'admin/views/logs.php';
	}

	/**
	 * 方法 render_tools。
	 */
	public function render_tools(): void {
		$this->authorize();
		$settings    = $this->settings->get_all();
		$diagnostics = get_transient( 'wpsm_diagnostics_' . get_current_user_id() );
		require WPSM_DIR . 'admin/views/tools.php';
	}

	/**
	 * 方法 handle_dashboard_emails，看板卡片明细弹窗数据。
	 */
	public function handle_dashboard_emails(): void {
		$this->authorize();
		check_ajax_referer( 'wpsm_dashboard_emails', 'nonce' );

		$scope     = isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : 'today';
		$dashboard = new WPSM_Dashboard( $this->settings, $this->logs, $this->oauth );

		wp_send_json_success( array( 'items' => $dashboard->emails( $scope ) ) );
	}

	/**
	 * 方法 handle_test。
	 */
	public function handle_test(): void {
		$this->authorize();
		check_admin_referer( 'wpsm_test' );
		$recipient = isset( $_POST['recipient'] ) ? sanitize_email( wp_unslash( $_POST['recipient'] ) ) : '';

		if ( ! is_email( $recipient ) ) {
			$this->redirect( 'wpsm-tools', __( '请输入有效的测试收件邮箱。', 'wp-simple-mail' ), 'error' );
		}

		if ( $this->mailer->send_test( $recipient ) ) {
			$this->redirect( 'wpsm-tools', __( '测试邮件发送成功，请在邮件日志中查看记录。', 'wp-simple-mail' ) );
		}

		$this->redirect( 'wpsm-tools', __( '测试邮件发送失败：', 'wp-simple-mail' ) . $this->mailer->get_last_error(), 'error' );
	}

	/**
	 * 方法 handle_diagnose。
	 */
	public function handle_diagnose(): void {
		$this->authorize();
		check_admin_referer( 'wpsm_diagnose' );
		$channel = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : '';
		$results = $this->diagnostics->run( $channel );
		set_transient( 'wpsm_diagnostics_' . get_current_user_id(), $results, MINUTE_IN_SECONDS );
		$this->redirect( 'wpsm-tools', __( '连接诊断已完成。', 'wp-simple-mail' ) );
	}

	/**
	 * 方法 handle_retry。
	 */
	public function handle_retry(): void {
		$this->authorize();
		$id = isset( $_REQUEST['log_id'] ) ? absint( $_REQUEST['log_id'] ) : 0;
		check_admin_referer( 'wpsm_retry_' . $id );
		$result = $this->retry->retry( $id, false );
		$return = isset( $_POST['wpsm_return'] ) ? sanitize_key( wp_unslash( $_POST['wpsm_return'] ) ) : 'wpsm-logs';
		$return = in_array( $return, array( 'wpsm-logs', 'wpsm-dashboard' ), true ) ? $return : 'wpsm-logs';

		if ( is_wp_error( $result ) ) {
			$this->redirect( $return, __( '重发失败：', 'wp-simple-mail' ) . $result->get_error_message(), 'error', $id );
		}

		$this->redirect( $return, __( '邮件重发成功。', 'wp-simple-mail' ), 'success', $id );
	}

	/**
	 * 方法 handle_clear_logs。
	 */
	public function handle_clear_logs(): void {
		$this->authorize();
		check_admin_referer( 'wpsm_clear_logs' );
		$deleted = $this->logs->delete_all();
		wp_clear_scheduled_hook( 'wpsm_retry_email' );
		/* translators: %d: 已删除的邮件日志数量 */
		$this->redirect( 'wpsm-logs', sprintf( __( '已删除 %d 条邮件日志。', 'wp-simple-mail' ), $deleted ) );
	}

	/**
	 * 方法 handle_cleanup_now。
	 */
	public function handle_cleanup_now(): void {
		$this->authorize();
		check_admin_referer( 'wpsm_cleanup_now' );
		$deleted = $this->logs->delete_expired( (int) $this->settings->get( 'retention_days', 30 ) );
		update_option( 'wpsm_last_cleanup', time(), false );
		/* translators: %d: 已删除的邮件日志数量 */
		$this->redirect( 'wpsm-logs', sprintf( __( '按保留期清理完成，共删除 %d 条日志。', 'wp-simple-mail' ), $deleted ) );
	}

	/**
	 * 方法 render_notice。
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 仅显示重定向后的提示信息，已做转义。
		if ( empty( $_GET['wpsm_message'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 仅显示提示类型，已做白名单校验。
		$type = isset( $_GET['wpsm_type'] ) ? sanitize_key( $_GET['wpsm_type'] ) : 'success';
		$type = in_array( $type, array( 'success', 'error', 'warning', 'info' ), true ) ? $type : 'info';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 仅显示提示文本，已做转义。
		$message = sanitize_text_field( wp_unslash( $_GET['wpsm_message'] ) );
		printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $type ), esc_html( $message ) );
	}

	/**
	 * 方法 authorize。
	 */
	private function authorize(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '你没有权限执行此操作。', 'wp-simple-mail' ) );
		}
	}

	/**
	 * 方法 redirect。
	 *
	 * @param string $page 参数.
	 * @param string $message 参数.
	 * @param string $type 参数.
	 * @param int    $log_id 参数.
	 */
	private function redirect( string $page, string $message, string $type = 'success', int $log_id = 0 ): void {
		$args = array(
			'page'         => $page,
			'wpsm_message' => function_exists( 'mb_substr' ) ? mb_substr( $message, 0, 500 ) : substr( $message, 0, 500 ),
			'wpsm_type'    => $type,
		);
		if ( $log_id ) {
			$args['log_id'] = $log_id;
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}
}
