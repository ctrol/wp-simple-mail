<?php
/**
 * 文件 class-wpsm-log-list-table.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * 类 WPSM_Log_List_Table。
 */
final class WPSM_Log_List_Table extends WP_List_Table {

	/**
	 * 属性 logs。
	 *
	 * @var WPSM_Log_Repository
	 */
	private WPSM_Log_Repository $logs;

	/**
	 * 方法 __construct。
	 *
	 * @param WPSM_Log_Repository $logs 参数.
	 * @return mixed
	 */
	public function __construct( WPSM_Log_Repository $logs ) {
		$this->logs = $logs;
		parent::__construct(
			array(
				'singular' => 'wpsm_log',
				'plural'   => 'wpsm_logs',
				'ajax'     => false,
			)
		);
	}

	/**
	 * 方法 get_columns。
	 *
	 * @return array
	 */
	public function get_columns(): array {
		return array(
			'id'         => 'ID',
			'recipients' => __( '收件人', 'wp-simple-mail' ),
			'subject'    => __( '主题', 'wp-simple-mail' ),
			'channel'    => __( '通道', 'wp-simple-mail' ),
			'status'     => __( '状态', 'wp-simple-mail' ),
			'attempts'   => __( '尝试次数', 'wp-simple-mail' ),
			'created_at' => __( '发送时间', 'wp-simple-mail' ),
		);
	}

	/**
	 * 方法 get_sortable_columns。
	 *
	 * @return array
	 */
	public function get_sortable_columns(): array {
		return array(
			'id'         => array( 'id', false ),
			'subject'    => array( 'subject', false ),
			'channel'    => array( 'channel', false ),
			'status'     => array( 'status', false ),
			'attempts'   => array( 'attempts', false ),
			'created_at' => array( 'created_at', true ),
		);
	}

	/**
	 * 方法 prepare_items。
	 */
	public function prepare_items(): void {
		$per_page = 20;
		$result   = $this->logs->paginate(
			array(
				'page'     => $this->get_pagenum(),
				'per_page' => $per_page,
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 列表筛选参数，只读且已清洗。
				'search'   => isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '',
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 列表筛选参数，只读且已清洗。
				'status'   => isset( $_REQUEST['status'] ) ? sanitize_key( $_REQUEST['status'] ) : '',
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 列表筛选参数，只读且已清洗。
				'channel'  => isset( $_REQUEST['channel'] ) ? sanitize_key( $_REQUEST['channel'] ) : '',
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 列表排序参数，只读且已清洗。
				'orderby'  => isset( $_REQUEST['orderby'] ) ? sanitize_key( $_REQUEST['orderby'] ) : 'created_at',
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 列表排序参数，只读且已清洗。
				'order'    => isset( $_REQUEST['order'] ) ? sanitize_key( $_REQUEST['order'] ) : 'desc',
			)
		);

		$this->items           = $result['items'];
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $result['total'] / $per_page ),
			)
		);
	}

	/**
	 * 方法 no_items。
	 */
	public function no_items(): void {
		esc_html_e( '暂无邮件日志。', 'wp-simple-mail' );
	}

	/**
	 * 方法 column_id。
	 *
	 * @param array $item 参数.
	 * @return string
	 */
	public function column_id( array $item ): string {
		return (string) (int) $item['id'];
	}

	/**
	 * 方法 column_recipients。
	 *
	 * @param array $item 参数.
	 * @return string
	 */
	public function column_recipients( array $item ): string {
		$recipients = json_decode( (string) $item['recipients'], true );
		if ( is_string( $recipients ) ) {
			return esc_html( $recipients );
		}
		if ( is_array( $recipients ) ) {
			return esc_html( implode( ', ', array_map( 'strval', $recipients ) ) );
		}

		return '—';
	}

	/**
	 * 方法 column_subject。
	 *
	 * @param array $item 参数.
	 * @return string
	 */
	public function column_subject( array $item ): string {
		$url     = admin_url( 'admin.php?page=wpsm-logs&log_id=' . (int) $item['id'] );
		$title   = '' !== (string) $item['subject'] ? (string) $item['subject'] : __( '（无主题）', 'wp-simple-mail' );
		$test    = ! empty( $item['is_test'] ) ? ' <span class="wpsm-test-badge">' . __( '测试', 'wp-simple-mail' ) . '</span>' : '';
		$actions = array( 'details' => '<a href="' . esc_url( $url ) . '">' . __( '查看详情', 'wp-simple-mail' ) . '</a>' );

		if ( 'failed' === $item['status'] && ! empty( $item['payload'] ) ) {
			$retry_url        = wp_nonce_url(
				admin_url( 'admin-post.php?action=wpsm_retry&log_id=' . (int) $item['id'] ),
				'wpsm_retry_' . (int) $item['id']
			);
			$actions['retry'] = '<a href="' . esc_url( $retry_url ) . '" data-wpsm-confirm="' . esc_attr__( 'SMTP 超时可能已实际投递，确定要重发吗？', 'wp-simple-mail' ) . '">' . __( '重发', 'wp-simple-mail' ) . '</a>';
		}

		return '<a href="' . esc_url( $url ) . '"><strong>' . esc_html( $title ) . '</strong></a>' . $test . $this->row_actions( $actions );
	}

	/**
	 * 方法 column_channel。
	 *
	 * @param array $item 参数.
	 * @return string
	 */
	public function column_channel( array $item ): string {
		$channels = WPSM_Settings::channels();
		$label    = 'default' === $item['channel'] ? __( 'WordPress 默认', 'wp-simple-mail' ) : ( $channels[ $item['channel'] ] ?? $item['channel'] );

		return esc_html( $label );
	}

	/**
	 * 方法 column_status。
	 *
	 * @param array $item 参数.
	 * @return string
	 */
	public function column_status( array $item ): string {
		$labels = array(
			'pending' => __( '待发送', 'wp-simple-mail' ),
			'sending' => __( '重发中', 'wp-simple-mail' ),
			'sent'    => __( '成功', 'wp-simple-mail' ),
			'failed'  => __( '失败', 'wp-simple-mail' ),
		);
		$status = (string) $item['status'];
		$label  = $labels[ $status ] ?? $status;

		return '<span class="wpsm-status wpsm-status-' . esc_attr( $status ) . '">' . esc_html( $label ) . '</span>';
	}

	/**
	 * 方法 column_attempts。
	 *
	 * @param array $item 参数.
	 * @return string
	 */
	public function column_attempts( array $item ): string {
		/* translators: 1: 总尝试次数，2: 自动重试次数 */
		return sprintf( __( '%1$d（自动 %2$d）', 'wp-simple-mail' ), (int) $item['attempts'], (int) $item['auto_attempts'] );
	}

	/**
	 * 方法 column_created_at。
	 *
	 * @param array $item 参数.
	 * @return string
	 */
	public function column_created_at( array $item ): string {
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

		return esc_html( get_date_from_gmt( (string) $item['created_at'], $format ) );
	}

	/**
	 * 方法 column_default。
	 *
	 * @param mixed $item 参数.
	 * @param mixed $column_name 参数.
	 * @return mixed
	 */
	public function column_default( $item, $column_name ) {
		return esc_html( (string) ( $item[ $column_name ] ?? '' ) );
	}

	/**
	 * 方法 extra_tablenav。
	 *
	 * @param mixed $which 参数.
	 */
	protected function extra_tablenav( $which ): void {
		if ( 'top' !== $which ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 列表筛选参数，只读且已清洗。
		$status = isset( $_REQUEST['status'] ) ? sanitize_key( $_REQUEST['status'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 列表筛选参数，只读且已清洗。
		$channel = isset( $_REQUEST['channel'] ) ? sanitize_key( $_REQUEST['channel'] ) : '';
		echo '<div class="alignleft actions">';
		echo '<label class="screen-reader-text" for="wpsm-status-filter">' . esc_html__( '按状态筛选', 'wp-simple-mail' ) . '</label>';
		echo '<select name="status" id="wpsm-status-filter"><option value="">' . esc_html__( '全部状态', 'wp-simple-mail' ) . '</option>';
		foreach ( array(
			'sent'    => __( '成功', 'wp-simple-mail' ),
			'failed'  => __( '失败', 'wp-simple-mail' ),
			'pending' => __( '待发送', 'wp-simple-mail' ),
			'sending' => __( '重发中', 'wp-simple-mail' ),
		) as $key => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $status, $key, false ), esc_html( $label ) );
		}
		echo '</select>';
		echo '<label class="screen-reader-text" for="wpsm-channel-filter">' . esc_html__( '按通道筛选', 'wp-simple-mail' ) . '</label>';
		echo '<select name="channel" id="wpsm-channel-filter"><option value="">' . esc_html__( '全部通道', 'wp-simple-mail' ) . '</option>';
		foreach ( WPSM_Settings::channels() as $key => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $channel, $key, false ), esc_html( $label ) );
		}
		echo '</select>';
		submit_button( __( '筛选', 'wp-simple-mail' ), 'secondary', 'filter_action', false );
		echo '</div>';
	}
}
