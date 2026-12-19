<?php
/**
 * 文件 class-wpsm-log-repository.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Log_Repository。
 */
final class WPSM_Log_Repository {

	/**
	 * 属性 table。
	 *
	 * @var string
	 */
	private string $table;

	/**
	 * 方法 __construct。
	 *
	 * @return mixed
	 */
	public function __construct() {
		global $wpdb;
		$this->table = $wpdb->prefix . 'wpsm_logs';
	}

	/**
	 * 方法 create_table。
	 */
	public function create_table(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table   = $this->table;

		$sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            channel varchar(32) NOT NULL DEFAULT '',
            recipients longtext NULL,
            subject text NULL,
            payload longtext NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            error text NULL,
            attempts int(10) unsigned NOT NULL DEFAULT 0,
            auto_attempts int(10) unsigned NOT NULL DEFAULT 0,
            next_retry_at datetime NULL,
            is_test tinyint(1) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status_next_retry (status,next_retry_at),
            KEY created_at (created_at)
        ) {$charset};";

		dbDelta( $sql );
	}

	/**
	 * 确保日志表存在，缺失时兜底重建（仅在当前请求检查一次）。
	 */
	public function ensure_table(): void {
		static $verified = false;

		if ( $verified ) {
			return;
		}

		global $wpdb;

		// 兼容 MySQL 与 SQLite：query() 成功返回行数（空表为 0），失败返回 false.
		$wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 表名来自 $wpdb->prefix，可信；仅用于探测表是否存在。
		$result = $wpdb->query( "SELECT 1 FROM {$this->table} LIMIT 1" );
		$wpdb->suppress_errors( false );

		if ( false === $result ) {
			$this->create_table();
		}

		$verified = true;
	}

	/**
	 * 方法 start。
	 *
	 * @param array  $atts 参数.
	 * @param string $channel 参数.
	 * @param bool   $is_test 参数.
	 * @return int
	 */
	public function start( array $atts, string $channel, bool $is_test = false ): int {
		global $wpdb;

		$this->ensure_table();

		$now = gmdate( 'Y-m-d H:i:s' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- 插件自建日志表，无对应缓存接口。
		$inserted = $wpdb->insert(
			$this->table,
			array(
				'channel'    => $channel,
				'recipients' => wp_json_encode( $atts['to'] ?? '' ),
				'subject'    => (string) ( $atts['subject'] ?? '' ),
				'payload'    => null,
				'status'     => 'pending',
				'error'      => '',
				'attempts'   => 1,
				'is_test'    => $is_test ? 1 : 0,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%s', null, '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return 1 === $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * 将邮件标记为待延迟发送并保存加密负载。
	 *
	 * @param int    $id 参数.
	 * @param string $payload 参数.
	 */
	public function mark_queued( int $id, string $payload ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- 日志状态需即时写入。
		$wpdb->update(
			$this->table,
			array(
				'payload'       => $payload,
				'status'        => 'pending',
				'error'         => '',
				'next_retry_at' => null,
				'updated_at'    => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%s', null, '%s' ),
			array( '%d' )
		);
	}

	/**
	 * 方法 mark_sent。
	 *
	 * @param int    $id 参数.
	 * @param string $channel 参数.
	 */
	public function mark_sent( int $id, string $channel ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- 日志状态需即时写入。
		$wpdb->update(
			$this->table,
			array(
				'channel'       => $channel,
				'payload'       => null,
				'status'        => 'sent',
				'error'         => '',
				'next_retry_at' => null,
				'updated_at'    => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $id ),
			array( '%s', null, '%s', '%s', null, '%s' ),
			array( '%d' )
		);
	}

	/**
	 * 方法 mark_failed。
	 *
	 * @param int    $id 参数.
	 * @param string $channel 参数.
	 * @param string $error 参数.
	 * @param string $payload 参数.
	 * @param ?int   $next_retry_at 参数.
	 */
	public function mark_failed( int $id, string $channel, string $error, string $payload, ?int $next_retry_at ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- 日志状态需即时写入。
		$wpdb->update(
			$this->table,
			array(
				'channel'       => $channel,
				'payload'       => $payload,
				'status'        => 'failed',
				'error'         => $error,
				'next_retry_at' => $next_retry_at ? gmdate( 'Y-m-d H:i:s', $next_retry_at ) : null,
				'updated_at'    => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%s', '%s', null, '%s' ),
			array( '%d' )
		);
	}

	/**
	 * 方法 get。
	 *
	 * @param int $id 参数.
	 * @return ?array
	 */
	public function get( int $id ): ?array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- 按 ID 读取日志，无缓存必要。
		$row = $wpdb->get_row(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 表名来自 $wpdb->prefix，可信。
			$wpdb->prepare( "SELECT * FROM {$this->table} WHERE id = %d", $id ),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * 方法 paginate。
	 *
	 * @param array $args 参数.
	 * @return array
	 */
	public function paginate( array $args ): array {
		global $wpdb;

		$page     = max( 1, absint( $args['page'] ?? 1 ) );
		$per_page = min( 100, max( 1, absint( $args['per_page'] ?? 20 ) ) );
		$where    = array( '1=1' );
		$params   = array();

		if ( ! empty( $args['status'] ) && in_array( $args['status'], array( 'pending', 'sending', 'sent', 'failed' ), true ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}
		if ( ! empty( $args['channel'] ) && ( isset( WPSM_Settings::channels()[ $args['channel'] ] ) || 'default' === $args['channel'] ) ) {
			$where[]  = 'channel = %s';
			$params[] = $args['channel'];
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';
			$where[]  = '(recipients LIKE %s OR subject LIKE %s OR error LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$order_by = $args['orderby'] ?? 'created_at';
		if ( ! in_array( $order_by, array( 'id', 'subject', 'channel', 'status', 'attempts', 'created_at' ), true ) ) {
			$order_by = 'created_at';
		}
		$order     = strtoupper( (string) ( $args['order'] ?? 'DESC' ) );
		$order     = 'ASC' === $order ? 'ASC' : 'DESC';
		$where_sql = implode( ' AND ', $where );
		$count_sql = "SELECT COUNT(*) FROM {$this->table} WHERE {$where_sql}";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- 查询已通过 prepare() 处理。
		$total    = (int) $wpdb->get_var( $params ? $wpdb->prepare( $count_sql, $params ) : $count_sql );
		$offset   = ( $page - 1 ) * $per_page;
		$query    = "SELECT * FROM {$this->table} WHERE {$where_sql} ORDER BY {$order_by} {$order} LIMIT %d OFFSET %d";
		$params[] = $per_page;
		$params[] = $offset;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- 查询已通过 prepare() 处理。
		$items = $wpdb->get_results( $wpdb->prepare( $query, $params ), ARRAY_A );

		return array(
			'items' => is_array( $items ) ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * 方法 acquire_retry_lock。
	 *
	 * @param int  $id 参数.
	 * @param bool $automatic 参数.
	 * @return bool
	 */
	public function acquire_retry_lock( int $id, bool $automatic ): bool {
		global $wpdb;

		$auto_increment = $automatic ? 1 : 0;
		$sql            = "UPDATE {$this->table}
            SET status = 'sending', attempts = attempts + 1,
                auto_attempts = auto_attempts + %d, error = '', next_retry_at = NULL, updated_at = %s
            WHERE id = %d AND status = 'failed'";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- 查询已通过 prepare() 处理。
		return 1 === $wpdb->query( $wpdb->prepare( $sql, $auto_increment, gmdate( 'Y-m-d H:i:s' ), $id ) );
	}

	/**
	 * 取得延迟邮件发送锁，将待发送队列邮件标记为发送中。
	 *
	 * @param int $id 参数.
	 * @return bool
	 */
	public function acquire_queue_lock( int $id ): bool {
		global $wpdb;

		$sql = "UPDATE {$this->table}
            SET status = 'sending', error = '', next_retry_at = NULL, updated_at = %s
            WHERE id = %d AND status = 'pending' AND payload IS NOT NULL AND payload <> ''";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- 查询已通过 prepare() 处理。
		return 1 === $wpdb->query( $wpdb->prepare( $sql, gmdate( 'Y-m-d H:i:s' ), $id ) );
	}

	/**
	 * 方法 delete_expired。
	 *
	 * @param int $days 参数.
	 * @return int
	 */
	public function delete_expired( int $days ): int {
		global $wpdb;

		$days    = min( 3650, max( 1, $days ) );
		$cutoff  = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		$deleted = 0;

		// 分批删除，避免日志量大时长时间锁表，兼容 MySQL 与 SQLite.
		for ( $batch = 0; $batch < 1000; $batch++ ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 表名来自 $wpdb->prefix，可信。
			$ids = $wpdb->get_col(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 表名来自 $wpdb->prefix，可信。
				$wpdb->prepare( "SELECT id FROM {$this->table} WHERE created_at < %s LIMIT 1000", $cutoff )
			);

			if ( empty( $ids ) ) {
				break;
			}

			$ids = array_map( 'absint', $ids );
			$in  = implode( ',', $ids );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $in 由 absint 整数拼接，非用户输入。
			$affected = (int) $wpdb->query( "DELETE FROM {$this->table} WHERE id IN ($in)" );

			$deleted += $affected;

			if ( $affected < 1000 ) {
				break;
			}
		}

		return $deleted;
	}

	/**
	 * 方法 delete_all。
	 *
	 * @return int
	 */
	public function delete_all(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 表名来自 $wpdb->prefix，可信。
		return (int) $wpdb->query( "DELETE FROM {$this->table}" );
	}
}
