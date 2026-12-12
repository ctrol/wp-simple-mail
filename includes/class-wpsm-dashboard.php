<?php
/**
 * 文件 class-wpsm-dashboard.php 定义。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 类 WPSM_Dashboard，聚合邮件日志数据用于看板展示。
 */
final class WPSM_Dashboard {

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
	 * 方法 __construct。
	 *
	 * @param WPSM_Settings       $settings 参数.
	 * @param WPSM_Log_Repository $logs 参数.
	 * @param WPSM_OAuth          $oauth 参数.
	 */
	public function __construct( WPSM_Settings $settings, WPSM_Log_Repository $logs, WPSM_OAuth $oauth ) {
		$this->settings = $settings;
		$this->logs     = $logs;
		$this->oauth    = $oauth;
	}

	/**
	 * 聚合看板数据。
	 *
	 * @param int $days 统计天数，仅允许 7、14、30.
	 * @return array
	 */
	public function get_data( int $days ): array {
		global $wpdb;

		$days  = in_array( $days, array( 7, 14, 30 ), true ) ? $days : 30;
		$table = $wpdb->prefix . 'wpsm_logs';

		$this->logs->ensure_table();

		$timezone  = wp_timezone();
		$now       = new DateTimeImmutable( 'now', $timezone );
		$start     = $now->setTime( 0, 0, 0 )->modify( '-' . ( $days - 1 ) . ' days' );
		$start_utc = $start->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 自定义日志表，表名来自 $wpdb->prefix。
		$rows = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 表名来自 $wpdb->prefix，可信。
			$wpdb->prepare( "SELECT status, channel, created_at FROM {$table} WHERE created_at >= %s AND is_test = 0", $start_utc ),
			ARRAY_A
		);
		$rows = is_array( $rows ) ? $rows : array();

		$day_keys = array();
		$buckets  = array();
		for ( $i = 0; $i < $days; $i++ ) {
			$key             = $start->modify( '+' . $i . ' days' )->format( 'Y-m-d' );
			$day_keys[]      = $key;
			$buckets[ $key ] = array(
				'sent'   => 0,
				'failed' => 0,
				'other'  => 0,
			);
		}

		$period_status  = array(
			'sent'    => 0,
			'failed'  => 0,
			'pending' => 0,
			'sending' => 0,
		);
		$channel_counts = array();
		$utc            = new DateTimeZone( 'UTC' );

		foreach ( $rows as $row ) {
			$status = (string) ( $row['status'] ?? '' );
			$stamp  = (string) ( $row['created_at'] ?? '' );

			if ( '' === $stamp ) {
				continue;
			}

			try {
				$date = new DateTimeImmutable( $stamp, $utc );
			} catch ( Exception $exception ) {
				continue;
			}

			$key = $date->setTimezone( $timezone )->format( 'Y-m-d' );

			if ( ! isset( $buckets[ $key ] ) ) {
				continue;
			}

			if ( 'sent' === $status ) {
				++$buckets[ $key ]['sent'];
			} elseif ( 'failed' === $status ) {
				++$buckets[ $key ]['failed'];
			} else {
				++$buckets[ $key ]['other'];
			}

			if ( isset( $period_status[ $status ] ) ) {
				++$period_status[ $status ];
			}

			$channel                    = (string) ( $row['channel'] ?? '' );
			$channel                    = '' === $channel ? 'unknown' : $channel;
			$channel_counts[ $channel ] = ( $channel_counts[ $channel ] ?? 0 ) + 1;
		}

		$trend = array(
			'labels' => array(),
			'sent'   => array(),
			'failed' => array(),
		);
		foreach ( $day_keys as $key ) {
			$trend['labels'][] = $key;
			$trend['sent'][]   = $buckets[ $key ]['sent'];
			$trend['failed'][] = $buckets[ $key ]['failed'];
		}

		$today_key = $now->format( 'Y-m-d' );
		$yday_key  = $now->modify( '-1 day' )->format( 'Y-m-d' );
		$today     = $buckets[ $today_key ] ?? array(
			'sent'   => 0,
			'failed' => 0,
			'other'  => 0,
		);
		$yesterday = $buckets[ $yday_key ] ?? array(
			'sent'   => 0,
			'failed' => 0,
			'other'  => 0,
		);

		$today_total     = $today['sent'] + $today['failed'] + $today['other'];
		$yesterday_total = $yesterday['sent'] + $yesterday['failed'] + $yesterday['other'];
		$finished        = $today['sent'] + $today['failed'];
		$rate            = $finished > 0 ? round( $today['sent'] * 100 / $finished, 1 ) : null;

		// 当前待重试与队列中的邮件，按整表统计.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 自定义日志表，表名可信。
		$retrying = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'failed' AND next_retry_at IS NOT NULL AND is_test = 0" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 自定义日志表，表名可信。
		$queued = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status IN ('pending','sending') AND is_test = 0" );

		$reasons = $this->get_reasons( $table, $start_utc, $period_status['failed'] );
		$recent  = $this->get_recent_failures( $table );

		arsort( $channel_counts );

		return array(
			'days'            => $days,
			'trend'           => $trend,
			'period_status'   => $period_status,
			'channel_counts'  => $channel_counts,
			'cards'           => array(
				'today_total'   => $today_total,
				'today_sent'    => $today['sent'],
				'today_rate'    => $rate,
				'today_failed'  => $today['failed'],
				'today_delta'   => $this->delta( $today_total, $yesterday_total ),
				'failed_delta'  => $this->delta( $today['failed'], $yesterday['failed'] ),
				'retrying'      => $retrying,
				'queued'        => $queued,
				'period_total'  => $period_status['sent'] + $period_status['failed'] + $period_status['pending'] + $period_status['sending'],
				'period_sent'   => $period_status['sent'],
				'period_failed' => $period_status['failed'],
			),
			'reasons'         => $reasons,
			'recent_failures' => $recent,
			'health'          => $this->get_health(),
		);
	}

	/**
	 * 计算相对变化百分比。
	 *
	 * @param int $current 当前值.
	 * @param int $previous 上一周期值.
	 * @return ?float
	 */
	private function delta( int $current, int $previous ): ?float {
		if ( $previous <= 0 ) {
			return null;
		}

		return round( ( $current - $previous ) * 100 / $previous, 1 );
	}

	/**
	 * 失败原因归类统计。
	 *
	 * @param string $table 表名.
	 * @param string $start_utc 起始时间（UTC）.
	 * @param int    $failed_total 周期内失败总数.
	 * @return array
	 */
	private function get_reasons( string $table, string $start_utc, int $failed_total ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 自定义日志表，表名可信。
		$rows = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 表名来自 $wpdb->prefix，可信。
			$wpdb->prepare( "SELECT error, COUNT(*) AS total FROM {$table} WHERE status = 'failed' AND is_test = 0 AND error <> '' AND created_at >= %s GROUP BY error ORDER BY total DESC LIMIT 50", $start_utc ),
			ARRAY_A
		);
		$rows = is_array( $rows ) ? $rows : array();

		$categories = array(
			'auth'      => array(
				'label' => __( '认证失败', 'wp-simple-mail' ),
				'count' => 0,
			),
			'timeout'   => array(
				'label' => __( '连接超时', 'wp-simple-mail' ),
				'count' => 0,
			),
			'connect'   => array(
				'label' => __( '连接被拒绝', 'wp-simple-mail' ),
				'count' => 0,
			),
			'recipient' => array(
				'label' => __( '收件人无效', 'wp-simple-mail' ),
				'count' => 0,
			),
			'oauth'     => array(
				'label' => __( 'OAuth 令牌', 'wp-simple-mail' ),
				'count' => 0,
			),
			'other'     => array(
				'label' => __( '其他错误', 'wp-simple-mail' ),
				'count' => 0,
			),
		);

		foreach ( $rows as $row ) {
			$error = strtolower( (string) ( $row['error'] ?? '' ) );
			$total = (int) ( $row['total'] ?? 0 );
			$categories[ $this->categorize_error( $error ) ]['count'] += $total;
		}

		$denominator = max( 1, $failed_total );
		$result      = array();
		foreach ( $categories as $category ) {
			if ( $category['count'] <= 0 ) {
				continue;
			}
			$category['percent'] = round( $category['count'] * 100 / $denominator, 1 );
			$result[]            = $category;
		}

		usort(
			$result,
			static function ( array $a, array $b ): int {
				return $b['count'] <=> $a['count'];
			}
		);

		return array_slice( $result, 0, 5 );
	}

	/**
	 * 将错误信息归入固定分类。
	 *
	 * @param string $error 已转小写的错误信息.
	 * @return string
	 */
	private function categorize_error( string $error ): string {
		$rules = array(
			'auth'      => array( 'authenticate', 'authentication', '535', 'credentials', 'password', '认证', '授权码' ),
			'timeout'   => array( 'timeout', 'timed out', '超时' ),
			'connect'   => array( 'connection refused', 'connect failed', 'could not connect', '10061', '连接' ),
			'recipient' => array( 'recipient', '550', 'mailbox unavailable', 'no such user', '收件人' ),
			'oauth'     => array( 'oauth', 'token', 'refresh' ),
		);

		foreach ( $rules as $category => $needles ) {
			foreach ( $needles as $needle ) {
				if ( false !== strpos( $error, $needle ) ) {
					return $category;
				}
			}
		}

		return 'other';
	}

	/**
	 * 最近失败记录。
	 *
	 * @param string $table 表名.
	 * @return array
	 */
	private function get_recent_failures( string $table ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 自定义日志表，表名可信。
		$rows = $wpdb->get_results( "SELECT id, subject, recipients, channel, error, attempts, created_at FROM {$table} WHERE status = 'failed' AND is_test = 0 ORDER BY created_at DESC LIMIT 8", ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * 运行体检数据。
	 *
	 * @return array
	 */
	private function get_health(): array {
		$settings = $this->settings->get_all();
		$channel  = (string) ( $settings['channel'] ?? 'php' );
		$missing  = $this->missing_config( $settings, $channel );
		$oauth_ok = null;

		if ( in_array( $channel, array( 'gmail', 'outlook' ), true ) ) {
			$oauth_ok = $this->oauth->is_authorized( $channel );
		}

		$cleanup_at = wp_next_scheduled( 'wpsm_cleanup_logs' );
		$retry_at   = wp_next_scheduled( 'wpsm_retry_email' );
		$last_log   = (int) get_option( 'wpsm_last_cleanup', 0 );
		$total_logs = $this->count_logs();

		return array(
			'enabled'      => ! empty( $settings['enabled'] ),
			'channel'      => $channel,
			'channel_name' => WPSM_Settings::channels()[ $channel ] ?? $channel,
			'missing'      => $missing,
			'oauth_ok'     => $oauth_ok,
			'cleanup_at'   => is_numeric( $cleanup_at ) ? (int) $cleanup_at : 0,
			'retry_at'     => is_numeric( $retry_at ) ? (int) $retry_at : 0,
			'last_cleanup' => $last_log,
			'retention'    => (int) ( $settings['retention_days'] ?? 30 ),
			'total_logs'   => $total_logs,
			'auto_retry'   => ! empty( $settings['auto_retry'] ),
		);
	}

	/**
	 * 统计日志总条数。
	 *
	 * @return int
	 */
	private function count_logs(): int {
		global $wpdb;

		$table = $wpdb->prefix . 'wpsm_logs';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 自定义日志表，表名可信。
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * 检查当前通道缺失的配置项。
	 *
	 * @param array  $settings 设置数组.
	 * @param string $channel 当前通道.
	 * @return array
	 */
	private function missing_config( array $settings, string $channel ): array {
		$missing = array();

		if ( 'smtp' === $channel && '' === (string) ( $settings['smtp_host'] ?? '' ) ) {
			$missing[] = __( 'SMTP 主机', 'wp-simple-mail' );
		}
		if ( '163' === $channel || ( 'smtp' === $channel && ! empty( $settings['smtp_auth'] ) ) ) {
			if ( '' === (string) ( $settings['smtp_username'] ?? '' ) ) {
				$missing[] = __( 'SMTP 用户名', 'wp-simple-mail' );
			}
			if ( '' === $this->settings->get_secret( 'smtp_password' ) ) {
				$missing[] = __( 'SMTP 密码或授权码', 'wp-simple-mail' );
			}
		}
		if ( 'gmail' === $channel || 'outlook' === $channel ) {
			if ( '' === (string) ( $settings[ $channel . '_client_id' ] ?? '' ) ) {
				$missing[] = __( 'Client ID', 'wp-simple-mail' );
			}
			if ( '' === $this->settings->get_secret( $channel . '_client_secret' ) ) {
				$missing[] = __( 'Client Secret', 'wp-simple-mail' );
			}
			if ( '' === (string) ( $settings[ $channel . '_email' ] ?? '' ) ) {
				$missing[] = __( '授权邮箱', 'wp-simple-mail' );
			}
		}

		return $missing;
	}

	/**
	 * 查询指定范围的邮件明细，用于看板卡片弹窗。
	 *
	 * @param string $scope 范围：today、today_failed、retrying、queued.
	 * @param int    $limit 返回条数上限.
	 * @return array
	 */
	public function emails( string $scope, int $limit = 20 ): array {
		global $wpdb;

		$table = $wpdb->prefix . 'wpsm_logs';
		$limit = min( 50, max( 1, $limit ) );

		$this->logs->ensure_table();

		$timezone = wp_timezone();
		$now      = new DateTimeImmutable( 'now', $timezone );
		$start    = $now->setTime( 0, 0, 0 )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );

		if ( 'today_failed' === $scope ) {
			$where = $wpdb->prepare( 'created_at >= %s AND status = %s AND is_test = 0', $start, 'failed' );
		} elseif ( 'retrying' === $scope ) {
			$where = "status = 'failed' AND next_retry_at IS NOT NULL AND is_test = 0";
		} elseif ( 'queued' === $scope ) {
			$where = "status IN ('pending','sending') AND is_test = 0";
		} else {
			$where = $wpdb->prepare( 'created_at >= %s AND is_test = 0', $start );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 自定义日志表，$where 已通过 prepare() 或固定白名单构造。
		$rows = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 表名来自 $wpdb->prefix，条件为内部构造。
			$wpdb->prepare( "SELECT id, subject, recipients, channel, status, error, created_at FROM {$table} WHERE {$where} ORDER BY created_at DESC LIMIT %d", $limit ),
			ARRAY_A
		);
		$rows = is_array( $rows ) ? $rows : array();

		$channels = WPSM_Settings::channels();
		$statuses = array(
			'sent'    => __( '成功', 'wp-simple-mail' ),
			'failed'  => __( '失败', 'wp-simple-mail' ),
			'pending' => __( '待发送', 'wp-simple-mail' ),
			'sending' => __( '发送中', 'wp-simple-mail' ),
		);
		$items    = array();

		foreach ( $rows as $row ) {
			$recipients = json_decode( (string) ( $row['recipients'] ?? '' ), true );
			$recipient  = is_array( $recipients ) ? (string) reset( $recipients ) : (string) ( $row['recipients'] ?? '' );
			$channel    = (string) ( $row['channel'] ?? '' );

			$items[] = array(
				'id'        => (int) $row['id'],
				'subject'   => (string) ( $row['subject'] ?? '' ),
				'recipient' => $recipient,
				'channel'   => $channels[ $channel ] ?? $channel,
				'status'    => $statuses[ (string) $row['status'] ] ?? (string) $row['status'],
				'error'     => wp_trim_words( (string) ( $row['error'] ?? '' ), 16, '…' ),
				'time'      => get_date_from_gmt( (string) $row['created_at'], 'm-d H:i' ),
				'url'       => add_query_arg(
					array(
						'page'   => 'wpsm-logs',
						'log_id' => (int) $row['id'],
					),
					admin_url( 'admin.php' )
				),
			);
		}

		return $items;
	}

	/**
	 * 生成趋势折线图 SVG。
	 *
	 * @param array $trend 趋势数据.
	 * @return string
	 */
	public function trend_svg( array $trend ): string {
		$labels = $trend['labels'] ?? array();
		$sent   = $trend['sent'] ?? array();
		$failed = $trend['failed'] ?? array();
		$count  = count( $labels );

		if ( 0 === $count ) {
			return '';
		}

		$width    = 720;
		$height   = 240;
		$pad_l    = 34;
		$pad_r    = 24;
		$pad_t    = 14;
		$pad_b    = 30;
		$plot_w   = $width - $pad_l - $pad_r;
		$plot_h   = $height - $pad_t - $pad_b;
		$max      = max( 1, max( $sent ), max( $failed ) );
		$max      = (int) ceil( $max / 4 ) * 4;
		$baseline = $pad_t + $plot_h;
		$x_at     = static function ( int $index ) use ( $pad_l, $plot_w, $count ): float {
			return $count > 1 ? $pad_l + $index * $plot_w / ( $count - 1 ) : $pad_l + $plot_w / 2;
		};
		$y_at     = static function ( float $value ) use ( $pad_t, $plot_h, $max ): float {
			return $pad_t + $plot_h * ( 1 - $value / $max );
		};

		$grid = '';
		for ( $i = 0; $i <= 4; $i++ ) {
			$value = $max * $i / 4;
			$y     = $y_at( $value );
			$grid .= sprintf(
				'<line class="wpsm-grid" x1="%1$s" y1="%2$s" x2="%3$s" y2="%2$s"></line><text class="wpsm-axis" x="%4$s" y="%5$s" text-anchor="end">%6$s</text>',
				$pad_l,
				round( $y, 1 ),
				$width - $pad_r,
				$pad_l - 6,
				round( $y + 3, 1 ),
				(int) $value
			);
		}

		$sent_points   = array();
		$failed_points = array();
		$markers       = '';
		$step          = max( 1, (int) ceil( $count / 6 ) );

		foreach ( $labels as $index => $label ) {
			$x1              = $x_at( $index );
			$sent_points[]   = round( $x1, 1 ) . ',' . round( $y_at( (float) $sent[ $index ] ), 1 );
			$failed_points[] = round( $x1, 1 ) . ',' . round( $y_at( (float) $failed[ $index ] ), 1 );
			$markers        .= sprintf(
				'<circle class="wpsm-point-sent" cx="%1$s" cy="%2$s" r="%3$s"><title>%4$s：成功 %5$s</title></circle>',
				round( $x1, 1 ),
				round( $y_at( (float) $sent[ $index ] ), 1 ),
				$count > 20 ? 2 : 3,
				esc_html( $label ),
				(int) $sent[ $index ]
			);

			if ( 0 === ( $index % $step ) || $count - 1 === $index ) {
				$markers .= sprintf(
					'<text class="wpsm-axis" x="%1$s" y="%2$s" text-anchor="middle">%3$s</text>',
					round( $x1, 1 ),
					$baseline + 18,
					esc_html( gmdate( 'm/d', strtotime( $label . ' UTC' ) ) )
				);
			}
		}

		$area = 'M' . round( $x_at( 0 ), 1 ) . ',' . $baseline . ' L' . implode( ' L', $sent_points ) . ' L' . round( $x_at( $count - 1 ), 1 ) . ',' . $baseline . ' Z';

		return sprintf(
			'<svg class="wpsm-chart" viewBox="0 0 %1$d %2$d" role="img" aria-label="%3$s">%4$s<path class="wpsm-area" d="%5$s"></path><polyline class="wpsm-line-sent" points="%6$s"></polyline><polyline class="wpsm-line-failed" points="%7$s"></polyline>%8$s</svg>',
			$width,
			$height,
			esc_attr__( '发送趋势', 'wp-simple-mail' ),
			$grid,
			$area,
			implode( ' ', $sent_points ),
			implode( ' ', $failed_points ),
			$markers
		);
	}
}
