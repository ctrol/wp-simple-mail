<?php
/**
 * 邮件看板视图。
 *
 * @package wp-simple-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cards        = $data['cards'];
$health       = $data['health'];
$channels     = WPSM_Settings::channels();
$fmt_ts       = static function ( int $timestamp ): string {
	return $timestamp > 0 ? wp_date( 'Y-m-d H:i', $timestamp ) : '—';
};
$fmt_delta    = static function ( ?float $delta ): string {
	if ( null === $delta ) {
		return __( '较昨日 —', 'wp-simple-mail' );
	}
	/* translators: %s: 百分比 */
	return sprintf( __( '较昨日 %s', 'wp-simple-mail' ), ( $delta > 0 ? '+' : '' ) . $delta . '%' );
};
$range_base   = admin_url( 'admin.php' );
$period_total = max( 1, (int) $cards['period_total'] );
?>
<div class="wrap wpsm-dash">
	<div class="wpsm-dash-head">
		<h1><?php esc_html_e( '邮件看板', 'wp-simple-mail' ); ?></h1>
		<div class="wpsm-range-switch" role="group" aria-label="<?php esc_attr_e( '统计周期', 'wp-simple-mail' ); ?>">
			<?php foreach ( array( 7, 14, 30 ) as $range ) : ?>
				<a class="wpsm-range<?php echo $range === $data['days'] ? ' is-active' : ''; ?>" href="
				<?php
				echo esc_url(
					add_query_arg(
						array(
							'page'  => 'wpsm-dashboard',
							'range' => $range,
						),
						$range_base
					)
				);
				?>
									">
					<?php
					/* translators: %d: 天数 */
					echo esc_html( sprintf( __( '近 %d 天', 'wp-simple-mail' ), $range ) );
					?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php $this->render_notice(); ?>

	<div class="wpsm-stats">
		<a class="wpsm-stat is-clickable" href="#wpsm-emails" data-wpsm-scope="today" data-wpsm-title="<?php esc_attr_e( '今日发送', 'wp-simple-mail' ); ?>">
			<span class="wpsm-stat-icon wpsm-tone-blue"><span class="dashicons dashicons-email-alt"></span></span>
			<div class="wpsm-stat-body">
				<span class="wpsm-stat-label"><?php esc_html_e( '今日发送', 'wp-simple-mail' ); ?></span>
				<strong class="wpsm-stat-value"><?php echo esc_html( (string) $cards['today_total'] ); ?></strong>
				<span class="wpsm-stat-meta<?php echo null !== $cards['today_delta'] && $cards['today_delta'] >= 0 ? ' wpsm-up' : ''; ?>"><?php echo esc_html( $fmt_delta( $cards['today_delta'] ) ); ?><span class="wpsm-stat-more"><?php esc_html_e( '查看明细', 'wp-simple-mail' ); ?></span></span>
			</div>
		</a>
		<div class="wpsm-stat">
			<span class="wpsm-stat-icon wpsm-tone-green"><span class="dashicons dashicons-yes-alt"></span></span>
			<div class="wpsm-stat-body">
				<span class="wpsm-stat-label"><?php esc_html_e( '今日成功率', 'wp-simple-mail' ); ?></span>
				<strong class="wpsm-stat-value"><?php echo null === $cards['today_rate'] ? '—' : esc_html( $cards['today_rate'] . '%' ); ?></strong>
				<span class="wpsm-stat-meta">
					<?php
					/* translators: 1: 成功数 2: 失败数 */
					echo esc_html( sprintf( __( '成功 %1$d / 失败 %2$d', 'wp-simple-mail' ), (int) $cards['today_sent'], (int) $cards['today_failed'] ) );
					?>
				</span>
			</div>
		</div>
		<a class="wpsm-stat is-clickable" href="#wpsm-emails" data-wpsm-scope="today_failed" data-wpsm-title="<?php esc_attr_e( '今日失败', 'wp-simple-mail' ); ?>">
			<span class="wpsm-stat-icon wpsm-tone-red"><span class="dashicons dashicons-warning"></span></span>
			<div class="wpsm-stat-body">
				<span class="wpsm-stat-label"><?php esc_html_e( '今日失败', 'wp-simple-mail' ); ?></span>
				<strong class="wpsm-stat-value"><?php echo esc_html( (string) $cards['today_failed'] ); ?></strong>
				<span class="wpsm-stat-meta<?php echo null !== $cards['failed_delta'] && $cards['failed_delta'] > 0 ? ' wpsm-down' : ''; ?>"><?php echo esc_html( $fmt_delta( $cards['failed_delta'] ) ); ?><span class="wpsm-stat-more"><?php esc_html_e( '查看明细', 'wp-simple-mail' ); ?></span></span>
			</div>
		</a>
		<a class="wpsm-stat is-clickable" href="#wpsm-emails" data-wpsm-scope="retrying" data-wpsm-title="<?php esc_attr_e( '待重试', 'wp-simple-mail' ); ?>">
			<span class="wpsm-stat-icon wpsm-tone-amber"><span class="dashicons dashicons-update"></span></span>
			<div class="wpsm-stat-body">
				<span class="wpsm-stat-label"><?php esc_html_e( '待重试', 'wp-simple-mail' ); ?></span>
				<strong class="wpsm-stat-value"><?php echo esc_html( (string) $cards['retrying'] ); ?></strong>
				<span class="wpsm-stat-meta">
					<?php
					/* translators: %d: 队列数量 */
					echo esc_html( sprintf( __( '队列中 %d 封', 'wp-simple-mail' ), (int) $cards['queued'] ) );
					?>
					<span class="wpsm-stat-more"><?php esc_html_e( '查看明细', 'wp-simple-mail' ); ?></span>
				</span>
			</div>
		</a>
	</div>

	<div class="wpsm-dash-grid">
		<div class="wpsm-dash-main">
			<section class="wpsm-card">
				<div class="wpsm-card-head">
					<h2><?php esc_html_e( '发送趋势', 'wp-simple-mail' ); ?></h2>
					<div class="wpsm-legend">
						<span class="wpsm-legend-item"><i class="wpsm-dot wpsm-dot-sent"></i><?php esc_html_e( '成功', 'wp-simple-mail' ); ?></span>
						<span class="wpsm-legend-item"><i class="wpsm-dot wpsm-dot-failed"></i><?php esc_html_e( '失败', 'wp-simple-mail' ); ?></span>
					</div>
				</div>
				<?php if ( 0 === (int) $cards['period_total'] ) : ?>
					<p class="wpsm-empty"><?php esc_html_e( '所选周期内没有邮件记录。发信后这里会显示趋势。', 'wp-simple-mail' ); ?></p>
				<?php else : ?>
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG 由插件内部生成，数值已强制转换。
					echo $data['trend_svg'];
					?>
				<?php endif; ?>
			</section>

			<section class="wpsm-card">
				<div class="wpsm-card-head">
					<h2><?php esc_html_e( '最近失败', 'wp-simple-mail' ); ?></h2>
					<a class="wpsm-link" href="
					<?php
					echo esc_url(
						add_query_arg(
							array(
								'page'   => 'wpsm-logs',
								'status' => 'failed',
							),
							$range_base
						)
					);
					?>
					"><?php esc_html_e( '查看全部失败记录', 'wp-simple-mail' ); ?></a>
				</div>
				<?php if ( empty( $data['recent_failures'] ) ) : ?>
					<p class="wpsm-empty"><?php esc_html_e( '没有失败记录。', 'wp-simple-mail' ); ?></p>
				<?php else : ?>
					<table class="wpsm-table widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( '邮件', 'wp-simple-mail' ); ?></th>
								<th><?php esc_html_e( '通道', 'wp-simple-mail' ); ?></th>
								<th><?php esc_html_e( '错误', 'wp-simple-mail' ); ?></th>
								<th><?php esc_html_e( '时间', 'wp-simple-mail' ); ?></th>
								<th><?php esc_html_e( '操作', 'wp-simple-mail' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $data['recent_failures'] as $failure ) : ?>
								<?php
								$recipients = json_decode( (string) $failure['recipients'], true );
								$recipient  = is_array( $recipients ) ? (string) reset( $recipients ) : (string) $failure['recipients'];
								$subject    = (string) $failure['subject'];
								$channel    = (string) $failure['channel'];
								$log_url    = add_query_arg(
									array(
										'page'   => 'wpsm-logs',
										'log_id' => (int) $failure['id'],
									),
									$range_base
								);
								?>
								<tr>
									<td>
										<strong><?php echo esc_html( '' !== $subject ? $subject : __( '(无主题)', 'wp-simple-mail' ) ); ?></strong><br>
										<span class="wpsm-muted"><?php echo esc_html( $recipient ); ?></span>
									</td>
									<td><?php echo esc_html( $channels[ $channel ] ?? $channel ); ?></td>
									<td class="wpsm-error-cell" title="<?php echo esc_attr( (string) $failure['error'] ); ?>"><?php echo esc_html( wp_trim_words( (string) $failure['error'], 12, '…' ) ); ?></td>
									<td><?php echo esc_html( get_date_from_gmt( (string) $failure['created_at'], 'm-d H:i' ) ); ?></td>
									<td class="wpsm-row-actions">
										<a class="button button-small" href="<?php echo esc_url( $log_url ); ?>"><?php esc_html_e( '查看', 'wp-simple-mail' ); ?></a>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpsm-confirm="<?php esc_attr_e( '确定重发这封邮件吗？', 'wp-simple-mail' ); ?>">
											<input type="hidden" name="action" value="wpsm_retry">
											<input type="hidden" name="log_id" value="<?php echo esc_attr( (string) $failure['id'] ); ?>">
											<input type="hidden" name="wpsm_return" value="wpsm-dashboard">
											<?php wp_nonce_field( 'wpsm_retry_' . (int) $failure['id'] ); ?>
											<button type="submit" class="button button-small"><?php esc_html_e( '重发', 'wp-simple-mail' ); ?></button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</section>
		</div>

		<aside class="wpsm-dash-side">
			<section class="wpsm-card">
				<div class="wpsm-card-head"><h2><?php esc_html_e( '运行体检', 'wp-simple-mail' ); ?></h2></div>
				<ul class="wpsm-health">
					<li>
						<span class="wpsm-status-dot <?php echo $health['enabled'] ? 'is-ok' : 'is-off'; ?>"></span>
						<span class="wpsm-health-label"><?php esc_html_e( '插件接管', 'wp-simple-mail' ); ?></span>
						<span class="wpsm-health-value"><?php echo $health['enabled'] ? esc_html__( '已启用', 'wp-simple-mail' ) : esc_html__( '未启用', 'wp-simple-mail' ); ?></span>
					</li>
					<li>
						<span class="wpsm-status-dot <?php echo empty( $health['missing'] ) ? 'is-ok' : 'is-warn'; ?>"></span>
						<span class="wpsm-health-label"><?php esc_html_e( '当前通道', 'wp-simple-mail' ); ?></span>
						<span class="wpsm-health-value">
							<?php echo esc_html( $health['channel_name'] ); ?>
							<?php if ( ! empty( $health['missing'] ) ) : ?>
								<br><span class="wpsm-warn-text"><?php echo esc_html( implode( '、', $health['missing'] ) ); ?><?php esc_html_e( ' 未配置', 'wp-simple-mail' ); ?></span>
							<?php endif; ?>
						</span>
					</li>
					<?php if ( null !== $health['oauth_ok'] ) : ?>
						<li>
							<span class="wpsm-status-dot <?php echo $health['oauth_ok'] ? 'is-ok' : 'is-bad'; ?>"></span>
							<span class="wpsm-health-label"><?php esc_html_e( 'OAuth 授权', 'wp-simple-mail' ); ?></span>
							<span class="wpsm-health-value"><?php echo $health['oauth_ok'] ? esc_html__( '已授权', 'wp-simple-mail' ) : esc_html__( '未授权', 'wp-simple-mail' ); ?></span>
						</li>
					<?php endif; ?>
					<li>
						<span class="wpsm-status-dot <?php echo $health['cleanup_at'] > 0 ? 'is-ok' : 'is-warn'; ?>"></span>
						<span class="wpsm-health-label"><?php esc_html_e( '日志清理任务', 'wp-simple-mail' ); ?></span>
						<span class="wpsm-health-value"><?php echo $health['cleanup_at'] > 0 ? esc_html( $fmt_ts( $health['cleanup_at'] ) ) : esc_html__( '未安排', 'wp-simple-mail' ); ?></span>
					</li>
					<li>
						<span class="wpsm-status-dot <?php echo $health['auto_retry'] && $health['retry_at'] > 0 ? 'is-ok' : 'is-off'; ?>"></span>
						<span class="wpsm-health-label"><?php esc_html_e( '自动重试', 'wp-simple-mail' ); ?></span>
						<span class="wpsm-health-value">
							<?php
							if ( ! $health['auto_retry'] ) {
								esc_html_e( '未启用', 'wp-simple-mail' );
							} else {
								echo $health['retry_at'] > 0 ? esc_html( $fmt_ts( $health['retry_at'] ) ) : esc_html__( '等待排期', 'wp-simple-mail' );
							}
							?>
						</span>
					</li>
					<li>
						<span class="wpsm-status-dot is-info"></span>
						<span class="wpsm-health-label"><?php esc_html_e( '日志量', 'wp-simple-mail' ); ?></span>
						<span class="wpsm-health-value">
							<?php
							/* translators: 1: 日志条数 2: 保留天数 */
							echo esc_html( sprintf( __( '%1$d 条，保留 %2$d 天', 'wp-simple-mail' ), (int) $health['total_logs'], (int) $health['retention'] ) );
							?>
							<br><span class="wpsm-muted"><?php echo esc_html( $health['last_cleanup'] > 0 ? $fmt_ts( $health['last_cleanup'] ) : __( '尚未清理', 'wp-simple-mail' ) ); ?></span>
						</span>
					</li>
				</ul>
			</section>

			<section class="wpsm-card">
				<div class="wpsm-card-head"><h2><?php esc_html_e( '通道分布', 'wp-simple-mail' ); ?></h2></div>
				<?php if ( empty( $data['channel_counts'] ) ) : ?>
					<p class="wpsm-empty"><?php esc_html_e( '暂无发送记录。', 'wp-simple-mail' ); ?></p>
				<?php else : ?>
					<?php $channel_max = max( 1, max( $data['channel_counts'] ) ); ?>
					<ul class="wpsm-bars">
						<?php foreach ( $data['channel_counts'] as $channel_key => $channel_count ) : ?>
							<li>
								<span class="wpsm-bar-label"><?php echo esc_html( $channels[ $channel_key ] ?? $channel_key ); ?></span>
								<span class="wpsm-bar-track"><span class="wpsm-bar-fill" style="width:<?php echo esc_attr( round( $channel_count * 100 / $channel_max, 1 ) . '%' ); ?>"></span></span>
								<span class="wpsm-bar-value"><?php echo esc_html( (string) $channel_count ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>

			<section class="wpsm-card">
				<div class="wpsm-card-head"><h2><?php esc_html_e( '失败原因 Top 5', 'wp-simple-mail' ); ?></h2></div>
				<?php if ( empty( $data['reasons'] ) ) : ?>
					<p class="wpsm-empty"><?php esc_html_e( '所选周期内没有失败邮件。', 'wp-simple-mail' ); ?></p>
				<?php else : ?>
					<ul class="wpsm-bars wpsm-bars-red">
						<?php foreach ( $data['reasons'] as $reason ) : ?>
							<li>
								<span class="wpsm-bar-label"><?php echo esc_html( $reason['label'] ); ?></span>
								<span class="wpsm-bar-track"><span class="wpsm-bar-fill" style="width:<?php echo esc_attr( min( 100, (float) $reason['percent'] ) . '%' ); ?>"></span></span>
								<span class="wpsm-bar-value"><?php echo esc_html( (string) $reason['count'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
		</aside>
	</div>

	<div class="wpsm-card">
		<div class="wpsm-card-head"><h2><?php esc_html_e( '状态分布', 'wp-simple-mail' ); ?></h2></div>
		<?php if ( 0 === (int) $cards['period_total'] ) : ?>
			<p class="wpsm-empty"><?php esc_html_e( '暂无数据。', 'wp-simple-mail' ); ?></p>
		<?php else : ?>
			<?php
			$segments = array(
				array(
					'key'   => 'sent',
					'label' => __( '成功', 'wp-simple-mail' ),
					'class' => 'is-ok',
				),
				array(
					'key'   => 'failed',
					'label' => __( '失败', 'wp-simple-mail' ),
					'class' => 'is-bad',
				),
				array(
					'key'   => 'pending',
					'label' => __( '待发送', 'wp-simple-mail' ),
					'class' => 'is-warn',
				),
				array(
					'key'   => 'sending',
					'label' => __( '发送中', 'wp-simple-mail' ),
					'class' => 'is-info',
				),
			);
			?>
			<div class="wpsm-stack">
				<?php foreach ( $segments as $segment ) : ?>
					<?php $count = (int) ( $data['period_status'][ $segment['key'] ] ?? 0 ); ?>
					<?php if ( $count <= 0 ) : ?>
						<?php continue; ?>
					<?php endif; ?>
					<span class="wpsm-stack-seg <?php echo esc_attr( $segment['class'] ); ?>" style="width:<?php echo esc_attr( round( $count * 100 / $period_total, 2 ) . '%' ); ?>" title="<?php echo esc_attr( $segment['label'] . ' ' . $count ); ?>"></span>
				<?php endforeach; ?>
			</div>
			<ul class="wpsm-stack-legend">
				<?php foreach ( $segments as $segment ) : ?>
					<?php $count = (int) ( $data['period_status'][ $segment['key'] ] ?? 0 ); ?>
					<li><i class="wpsm-dot <?php echo esc_attr( $segment['class'] ); ?>"></i><?php echo esc_html( $segment['label'] ); ?> <strong><?php echo esc_html( (string) $count ); ?></strong></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</div>
