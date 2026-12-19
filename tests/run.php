<?php

declare(strict_types=1);

define('ABSPATH', dirname(__DIR__) . '/');
define('AUTH_KEY', 'test-only-auth-key-not-for-production-0001');
define('SECURE_AUTH_KEY', 'test-only-secure-key-not-for-production-0002');
define('LOGGED_IN_KEY', 'test-only-logged-key-not-for-production-0003');
define('NONCE_KEY', 'test-only-nonce-key-not-for-production-0004');
define('MINUTE_IN_SECONDS', 60);
define('DAY_IN_SECONDS', 86400);
define('ARRAY_A', 'ARRAY_A');

$GLOBALS['wpsm_test_options'] = array();
$GLOBALS['wpsm_test_errors'] = array();

function get_option(string $name, $default = false)
{
    return $GLOBALS['wpsm_test_options'][$name] ?? $default;
}
function wp_unslash($value)
{
    return $value;
}
function sanitize_key($key): string
{
    return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key));
}
function sanitize_email($email): string
{
    return filter_var(trim((string) $email), FILTER_SANITIZE_EMAIL);
}
function is_email($email): bool
{
    return false !== filter_var($email, FILTER_VALIDATE_EMAIL);
}
function sanitize_text_field($value): string
{
    return trim(strip_tags((string) $value));
}
function absint($value): int
{
    return abs((int) $value);
}
function add_settings_error($setting, $code, $message, $type = 'error'): void
{
    $GLOBALS['wpsm_test_errors'][] = compact('setting', 'code', 'message', 'type');
}
function wp_json_encode($value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
function wp_kses_post($value): string
{
    return (string) $value;
}
function esc_html($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function esc_url($value): string
{
    return (string) $value;
}
function __($text, $domain = 'default')
{
    return $text;
}
function esc_html__($text, $domain = 'default'): string
{
    return esc_html($text);
}
function esc_attr__($text, $domain = 'default'): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}
function esc_html_e($text, $domain = 'default'): void
{
    echo esc_html($text);
}
function esc_attr_e($text, $domain = 'default'): void
{
    echo esc_attr__($text, $domain);
}
function home_url(string $path = ''): string
{
    return 'https://example.test' . $path;
}
function update_option(string $name, $value, $autoload = null): bool
{
    $GLOBALS['wpsm_test_options'][$name] = $value;

    return true;
}
function delete_option(string $name): bool
{
    unset($GLOBALS['wpsm_test_options'][$name]);

    return true;
}
function get_transient($key)
{
    return isset($GLOBALS['wpsm_test_transients'][$key]) ? $GLOBALS['wpsm_test_transients'][$key] : false;
}
function set_transient($key, $value, $ttl = 0): bool
{
    $GLOBALS['wpsm_test_transients'][$key] = $value;

    return true;
}
function delete_transient($key): bool
{
    unset($GLOBALS['wpsm_test_transients'][$key]);

    return true;
}
function wp_cache_delete($key, $group = ''): bool
{
    return true;
}
function admin_url(string $path = ''): string
{
    return 'https://example.test/wp-admin/' . $path;
}
function network_admin_url(string $path = ''): string
{
    return 'https://example.test/wp-admin/network/' . $path;
}
function get_bloginfo(string $show = ''): string
{
    return 'version' === $show ? '6.4.3' : '';
}
function is_wp_error($value): bool
{
    return $value instanceof WP_Error;
}
function add_query_arg(array $args, string $url): string
{
    return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($args);
}
function get_current_user_id(): int
{
    return 1;
}
function current_user_can(string $capability): bool
{
    return 'manage_options' === $capability;
}
function check_admin_referer(string $action): void
{
}

final class WP_Error
{
    private string $code;
    private string $message;

    public function __construct(string $code = '', string $message = '')
    {
        $this->code = $code;
        $this->message = $message;
    }

    public function get_error_code(): string
    {
        return $this->code;
    }

    public function get_error_message(): string
    {
        return $this->message;
    }
}

final class WPSM_Test_WPDB
{
    public string $prefix = 'wp_';
    public int $insert_id = 0;
    public array $rows = array();
    public array $last_formats = array();

    public function insert(string $table, array $data, array $formats): int
    {
        $this->insert_id = count($this->rows) + 1;
        $data['id'] = $this->insert_id;
        $data += array('auto_attempts' => 0, 'next_retry_at' => null);
        $this->rows[$this->insert_id] = $data;

        return 1;
    }

    public function update(string $table, array $data, array $where, array $formats, array $where_formats): int
    {
        $id = (int) $where['id'];
        if (!isset($this->rows[$id])) {
            return 0;
        }
        $this->last_formats = $formats;
        $this->rows[$id] = array_merge($this->rows[$id], $data);

        return 1;
    }

    public function prepare(string $query, ...$args): string
    {
        if (1 === count($args) && is_array($args[0])) {
            $args = $args[0];
        }

        return vsprintf($query, $args);
    }

    public function get_row(string $query, string $output): ?array
    {
        preg_match('/WHERE id = (\d+)/', $query, $matches);
        $id = (int) ($matches[1] ?? 0);

        return $this->rows[$id] ?? null;
    }

    public function query(string $query): int
    {
        if (!str_starts_with($query, 'UPDATE')) {
            return 0;
        }
        preg_match('/WHERE id = (\d+)/', $query, $matches);
        $id = (int) ($matches[1] ?? 0);
        if (!isset($this->rows[$id]) || 'failed' !== $this->rows[$id]['status']) {
            return 0;
        }
        preg_match('/auto_attempts = auto_attempts \+ (\d+)/', $query, $matches);
        $automatic = (int) ($matches[1] ?? 0);
        ++$this->rows[$id]['attempts'];
        $this->rows[$id]['auto_attempts'] += $automatic;
        $this->rows[$id]['status'] = 'sending';
        $this->rows[$id]['next_retry_at'] = null;

        return 1;
    }

    public function get_var(?string $query = null, int $x = 0, int $y = 0): ?string
    {
        if (null !== $query && false !== strpos($query, 'SHOW TABLES')) {
            return $this->prefix . 'wpsm_logs';
        }

        return null;
    }

    public function get_col(string $query, int $x = 0): array
    {
        return array();
    }

    public function suppress_errors(bool $suppress = true): bool
    {
        return true;
    }
}

$GLOBALS['wpdb'] = new WPSM_Test_WPDB();

require dirname(__DIR__) . '/includes/class-wpsm-crypto.php';
require dirname(__DIR__) . '/includes/class-wpsm-settings.php';
require dirname(__DIR__) . '/includes/class-wpsm-log-repository.php';
require dirname(__DIR__) . '/includes/class-wpsm-retry.php';
require dirname(__DIR__) . '/includes/class-wpsm-oauth.php';
require dirname(__DIR__) . '/includes/class-wpsm-templates.php';

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    ++$checks;
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$crypto = new WPSM_Crypto();
$check($crypto->available(), '测试环境缺少 sodium。');
$plain = '敏感正文 <script>alert(1)</script> 与令牌';
$encrypted = $crypto->encrypt($plain);
$check(str_starts_with($encrypted, 'wpsm1:'), '密文缺少版本前缀。');
$check(!str_contains($encrypted, $plain), '密文泄露了明文。');
$check($crypto->decrypt($encrypted) === $plain, '加解密往返失败。');
$check($crypto->decrypt('') === '', '空密文应返回空串。');
$check($crypto->decrypt('not-encrypted') === '', '无效密文应返回空串。');

$raw = base64_decode(substr($encrypted, 6), true);
$raw[0] = $raw[0] ^ "\x01";
$tampered = 'wpsm1:' . base64_encode($raw);
$check($crypto->decrypt($tampered) === '', '被篡改的密文不应解密成功。');

$check(WPSM_Retry::delay_for(0) === 300, '第一次自动重试应为 5 分钟。');
$check(WPSM_Retry::delay_for(1) === 900, '第二次自动重试应为 15 分钟。');
$check(WPSM_Retry::delay_for(2) === 1800, '第三次自动重试应为 30 分钟。');
$check(WPSM_Retry::delay_for(3) === 1800, '超出上限后的延迟应安全回落。');

$check(WPSM_Settings::defaults()['enabled'] === 0, '插件通道默认不应启用。');
$check(WPSM_Settings::defaults()['auto_retry'] === 0, '自动重试默认必须关闭。');
$check(WPSM_Settings::defaults()['retention_days'] === 30, '日志默认保留 30 天。');
$check(WPSM_Settings::defaults()['delay_enabled'] === 1, '延迟投递默认应启用。');
$check(WPSM_Settings::defaults()['delay_min'] === 5, '延迟投递默认最小延迟应为 5 秒。');
$check(WPSM_Settings::defaults()['delay_max'] === 60, '延迟投递默认最大延迟应为 60 秒。');
$check(array_map('strval', array_keys(WPSM_Settings::channels())) === array('php', 'gmail', 'outlook', 'smtp'), '邮件通道列表不符合设计。');
$check(isset(WPSM_Settings::smtp_presets()['163']), '前置条件：163 必须作为 SMTP 预设存在。');

$settings = new WPSM_Settings();
$invalid = $settings->sanitize(array('channel' => 'unknown', 'smtp_port' => 70000, 'smtp_encryption' => 'invalid', 'retention_days' => 0));
$check('php' === $invalid['channel'], '无效通道必须保留原值。');
$check(465 === $invalid['smtp_port'], '无效端口必须保留原值。');
$check('ssl' === $invalid['smtp_encryption'], '无效加密方式必须保留原值。');
$check(30 === $invalid['retention_days'], '无效保留期必须保留原值。');

$delay_saved = $settings->sanitize(array('delay_enabled' => 1, 'delay_min' => 10, 'delay_max' => 120));
$check(1 === $delay_saved['delay_enabled'] && 10 === (int) $delay_saved['delay_min'] && 120 === (int) $delay_saved['delay_max'], '自定义随机延迟范围未正确保存。');
$delay_off = $settings->sanitize(array('delay_min' => 5, 'delay_max' => 60));
$check(0 === $delay_off['delay_enabled'], '未勾选时延迟投递必须关闭。');
$delay_swap = $settings->sanitize(array('delay_enabled' => 1, 'delay_min' => 90, 'delay_max' => 30));
$check(90 === (int) $delay_swap['delay_min'] && 90 === (int) $delay_swap['delay_max'], '最大延迟小于最小延迟时应自动调整为相同值。');

$preset_saved = $settings->sanitize(array('channel' => 'smtp', 'smtp_preset' => 'qq', 'smtp_host' => '', 'smtp_port' => '', 'smtp_encryption' => ''));
$check('qq' === $preset_saved['smtp_preset'], '服务商预设必须被保存。');
$check('smtp.qq.com' === $preset_saved['smtp_host'], '预设应自动填充主机。');
$check(465 === $preset_saved['smtp_port'], '预设应自动填充端口。');
$check('ssl' === $preset_saved['smtp_encryption'], '预设应自动填充加密方式。');

$preset_kept = $settings->sanitize(array('channel' => 'smtp', 'smtp_preset' => 'qq', 'smtp_host' => 'mail.example.com', 'smtp_port' => 2525, 'smtp_encryption' => 'tls'));
$check('mail.example.com' === $preset_kept['smtp_host'], '已有主机不得被预设覆盖。');
$check(2525 === $preset_kept['smtp_port'], '已有端口不得被预设覆盖。');
$check('tls' === $preset_kept['smtp_encryption'], '已有加密方式不得被预设覆盖。');

$preset_unknown = $settings->sanitize(array('channel' => 'smtp', 'smtp_preset' => 'unknown_provider'));
$check('' === $preset_unknown['smtp_preset'], '未知预设必须被清空。');

$GLOBALS['wpsm_test_options'][WPSM_Settings::OPTION] = array(
    'channel'         => '163',
    'smtp_host'       => '',
    'smtp_port'       => 0,
    'smtp_encryption' => '',
    'smtp_username'   => 'someone@163.com',
);
unset($GLOBALS['wpsm_test_options']['wpsm_migrated_163_channel']);
$migrator = new WPSM_Settings();
$migrator->maybe_migrate();
$migrated = $migrator->get_all();
$check('smtp' === $migrated['channel'], '旧 163 通道必须迁移为 SMTP 通道。');
$check('163' === $migrated['smtp_preset'], '迁移后必须设置为 163 预设。');
$check('smtp.163.com' === $migrated['smtp_host'], '迁移后必须补齐 163 主机。');
$check(465 === $migrated['smtp_port'], '迁移后必须补齐 465 端口。');
$check('ssl' === $migrated['smtp_encryption'], '迁移后必须补齐 SSL。');
$check('someone@163.com' === $migrated['smtp_username'], '迁移不得改动用户名。');

$secret = "  p@ss<%>&\"'\\  ";
$saved = $settings->sanitize(array('channel' => 'smtp', 'smtp_password' => $secret));
$check($crypto->decrypt($saved['smtp_password']) === $secret, '密码必须原样加密保存，不能被文本消毒破坏。');
$GLOBALS['wpsm_test_options'][WPSM_Settings::OPTION] = $saved;
$kept = $settings->sanitize(array('channel' => 'smtp', 'smtp_password' => ''));
$check($kept['smtp_password'] === $saved['smtp_password'], '密码留空必须保留原密文。');
$cleared = $settings->sanitize(array('channel' => 'smtp', 'clear_smtp_password' => 1));
$check('' === $cleared['smtp_password'], '显式清除必须移除密码。');

$logs = new WPSM_Log_Repository();
$log_id = $logs->start(array('to' => 'user@example.com', 'subject' => '测试', 'message' => $plain, 'headers' => array(), 'attachments' => array()), 'smtp');
$check($log_id > 0, '日志应成功创建。');
$check(null === $logs->get($log_id)['payload'], '新日志不得保存正文。');
$logs->mark_failed($log_id, 'smtp', '测试失败', $encrypted, time() + 300);
$check('failed' === $logs->get($log_id)['status'], '失败状态未写入。');
$check($encrypted === $logs->get($log_id)['payload'], '失败密文未写入。');
$check($logs->acquire_retry_lock($log_id, true), '失败邮件第一次应取得重试锁。');
$check(!$logs->acquire_retry_lock($log_id, true), '同一邮件不得重复取得重试锁。');
$locked = $logs->get($log_id);
$check(2 === (int) $locked['attempts'] && 1 === (int) $locked['auto_attempts'], '重试次数或自动次数不正确。');
$logs->mark_failed($log_id, 'smtp', '再次失败', $encrypted, null);
$logs->mark_sent($log_id, 'smtp');
$sent = $logs->get($log_id);
$check('sent' === $sent['status'] && null === $sent['payload'] && null === $sent['next_retry_at'], '成功后必须清除正文和重试时间。');
$check(null === $GLOBALS['wpdb']->last_formats[1] && null === $GLOBALS['wpdb']->last_formats[4], '成功清理字段必须使用 NULL 格式。');

$queued_log_id = $logs->start(array('to' => 'delay@example.com', 'subject' => '延迟', 'message' => $plain, 'headers' => array(), 'attachments' => array()), 'smtp');
$logs->mark_queued($queued_log_id, $encrypted);
$queued = $logs->get($queued_log_id);
$check('pending' === $queued['status'] && $encrypted === $queued['payload'], '延迟队列邮件必须保存待发送状态和加密负载。');
$logs->mark_sent($queued_log_id, 'smtp');
$queued_sent = $logs->get($queued_log_id);
$check('sent' === $queued_sent['status'] && null === $queued_sent['payload'], '延迟邮件发送成功后必须清除加密负载。');

$GLOBALS['wpsm_test_options'][WPSM_Settings::OPTION] = array_merge(
    WPSM_Settings::defaults(),
    array(
        'channel'             => 'gmail',
        'gmail_client_id'     => 'client-id.apps.googleusercontent.com',
        'gmail_client_secret' => $crypto->encrypt('secret-value'),
        'gmail_email'         => 'sender@example.com',
        'outlook_tenant'      => 'bad tenant/',
    )
);
$settings = new WPSM_Settings();
$oauth = new WPSM_OAuth($settings, $crypto);
$check(str_contains($oauth->redirect_url(), 'action=wpsm_oauth_callback'), 'OAuth 回调 URL 不正确。');
$check(!$oauth->is_authorized('gmail'), '未授权时不应显示已授权。');
$bad = $oauth->get_access_token('gmail');
$check($bad instanceof WP_Error && 'wpsm_oauth_not_authorized' === $bad->get_error_code(), '未授权时应返回明确 WP_Error。');
$check($oauth->get_access_token('php') instanceof WP_Error, '非 OAuth 通道不应请求令牌。');

$GLOBALS['wpsm_test_options']['wpsm_gmail_tokens'] = array(
    'access_token'  => $crypto->encrypt('access-value'),
    'refresh_token' => $crypto->encrypt('refresh-value'),
    'expires_at'    => time() + 3600,
    'email'         => 'sender@example.com',
    'client_id'     => hash('sha256', 'client-id.apps.googleusercontent.com'),
);
$oauth = new WPSM_OAuth($settings, $crypto);
$check($oauth->is_authorized('gmail'), '存在刷新令牌时应显示已授权。');
$check('sender@example.com' === $oauth->get_stored_email('gmail'), '应返回已授权邮箱。');
$check('access-value' === $oauth->get_access_token('gmail'), '未过期访问令牌应直接复用。');

$GLOBALS['wpsm_test_options']['wpsm_gmail_tokens']['client_id'] = hash('sha256', 'old-client-id');
$oauth = new WPSM_OAuth($settings, $crypto);
$stale = $oauth->get_access_token('gmail');
$check($stale instanceof WP_Error && 'wpsm_oauth_client' === $stale->get_error_code(), 'Client ID 变更后必须要求重新授权。');

$check(12 === count(WPSM_Templates::scenarios()), '内置模板场景数量不正确。');
$GLOBALS['wpsm_test_options'][WPSM_Settings::OPTION] = array_merge(
    WPSM_Settings::defaults(),
    array(
        'enabled'    => 1,
        'auto_retry' => 1,
        'templates'  => array('new_user' => array('enabled' => 1, 'subject' => '欢迎 {{user_login}}', 'body' => '<p>你好 {{user_login}}</p>')),
        'wrapper'    => array('enabled' => 1, 'header' => '<div class="head">页眉</div>', 'footer' => '<div>页脚</div>'),
    )
);
$settings = new WPSM_Settings();
$templates = new WPSM_Templates($settings);

$wrapped = $templates->apply_wrapper(array('to' => 'a@example.com', 'subject' => 's', 'message' => '<p>正文</p>', 'headers' => array()));
$check(str_contains($wrapped['message'], '<!-- wpsm-wrapper -->'), '包裹标记缺失。');
$check(str_contains($wrapped['message'], '页眉') && str_contains($wrapped['message'], '页脚'), '页眉页脚未套用。');
$check(str_contains(implode("\n", (array) $wrapped['headers']), 'Content-Type: text/html'), 'HTML 邮件缺少 Content-Type。');
$rewrapped = $templates->apply_wrapper($wrapped);
$check(1 === substr_count($rewrapped['message'], '<!-- wpsm-wrapper -->'), '重复包裹未被阻止。');
$plain = $templates->apply_wrapper(array('message' => 'plain', 'headers' => array()));
$check(str_contains($plain['message'], '<!-- wpsm-wrapper -->'), '未渲染模板的邮件也应被全局包裹。');

$saved_templates = $settings->sanitize(array(
    'form'      => 'templates',
    'templates' => array(
        'new_user' => array('enabled' => 1, 'subject' => '主题 {{user_login}}', 'body' => '<p>正文</p><script>bad()</script>'),
        'unknown'  => array('enabled' => 1, 'subject' => 'x', 'body' => 'y'),
    ),
    'wrapper'   => array('enabled' => 1, 'header' => '<b>头</b>', 'footer' => '<i>脚</i>'),
));
$check(1 === $saved_templates['enabled'] && 1 === $saved_templates['auto_retry'], '保存模板不得关闭插件或自动重试。');
$check(isset($saved_templates['templates']['new_user']) && !isset($saved_templates['templates']['unknown']), '模板场景必须按白名单保存。');
$check(12 === count($saved_templates['templates']), '未填写的场景也应保留空模板。');
$check('主题 {{user_login}}' === $saved_templates['templates']['new_user']['subject'], '模板主题保存不正确。');
$check(1 === $saved_templates['wrapper']['enabled'], '页脚包裹设置未保存。');
$check(0 === $saved_templates['wrapper']['header_enabled'] && 0 === $saved_templates['wrapper']['footer_enabled'], '未勾选时页眉页脚开关应关闭。');

$GLOBALS['wpsm_test_options'][WPSM_Settings::OPTION]['wrapper'] = array(
    'enabled' => 1, 'header_enabled' => 1, 'footer_enabled' => 0,
    'header' => '<div>仅页眉</div>', 'footer' => '<div>仅页脚</div>',
    'apply_templates' => 1, 'apply_others' => 1,
);
$settings = new WPSM_Settings();
$templates = new WPSM_Templates($settings);
$header_only = $templates->apply_wrapper(array('message' => '<p>正文</p>', 'headers' => array()));
$check(str_contains($header_only['message'], '仅页眉'), '只启用页眉时必须输出页眉。');
$check(!str_contains($header_only['message'], '仅页脚'), '关闭页脚后不得输出页脚。');

$GLOBALS['wpsm_test_options'][WPSM_Settings::OPTION]['wrapper']['header_enabled'] = 0;
$GLOBALS['wpsm_test_options'][WPSM_Settings::OPTION]['wrapper']['footer_enabled'] = 1;
$settings = new WPSM_Settings();
$templates = new WPSM_Templates($settings);
$footer_only = $templates->apply_wrapper(array('message' => '<p>正文</p>', 'headers' => array()));
$check(!str_contains($footer_only['message'], '仅页眉'), '关闭页眉后不得输出页眉。');
$check(str_contains($footer_only['message'], '仅页脚'), '只启用页脚时必须输出页脚。');

$GLOBALS['wpsm_test_options'][WPSM_Settings::OPTION]['wrapper']['footer_enabled'] = 0;
$settings = new WPSM_Settings();
$templates = new WPSM_Templates($settings);
$no_wrapper = $templates->apply_wrapper(array('message' => '<p>正文</p>', 'headers' => array()));
$check(!str_contains($no_wrapper['message'], '<!-- wpsm-wrapper -->'), '页眉页脚都关闭时不应包裹。');

$GLOBALS['wpsm_test_options']['blogname'] = '示例站点';
$GLOBALS['wpsm_test_options'][WPSM_Settings::OPTION]['templates'] = array(
    'core_update'         => array('enabled' => 1, 'subject' => '核心 {{version}} {{update_type_label}}', 'body' => '<p>{{current_version}} → {{version}}</p><p>{{result_message}}</p><p>{{original_body}}</p>'),
    'plugin_update'       => array('enabled' => 1, 'subject' => '插件 {{update_type_label}}', 'body' => '<p>P:{{updated_plugins}}|{{failed_plugins}}</p>'),
    'theme_update'        => array('enabled' => 1, 'subject' => '主题 {{update_type_label}}', 'body' => '<p>T:{{updated_themes}}|{{failed_themes}}</p>'),
    'plugin_theme_update' => array('enabled' => 1, 'subject' => '合并 {{update_type_label}}', 'body' => '<p>C:{{updated_plugins}}{{updated_themes}}</p>'),
);
$settings  = new WPSM_Settings();
$templates = new WPSM_Templates($settings);
$update_email = array('to' => 'admin@example.com', 'subject' => '原始主题', 'body' => "第一行\n第二行", 'headers' => '');
$core_offer   = (object) array('current' => '6.7.1');
$core_result  = $templates->core_update_email($update_email, 'manual', $core_offer, null);
$check('核心 6.7.1 有可用更新' === $core_result['subject'], '核心更新可用通知主题模板未生效。');
$check(false !== strpos((string) $core_result['body'], '6.4.3 → 6.7.1'), '核心更新版本变量未替换。');
$check(false !== strpos((string) $core_result['body'], '第一行<br />'), '核心更新原始正文未转换换行。');
$check(false !== stripos(implode("\n", (array) $core_result['headers']), 'text/html'), '核心更新模板应添加 HTML 邮件头。');

$error_result = $templates->core_update_email($update_email, 'fail', $core_offer, new WP_Error('update_failed', '复制文件失败'));
$check(false !== strpos((string) $error_result['body'], 'update_failed 复制文件失败'), '核心更新错误信息变量未替换。');
$check(false !== strpos((string) $error_result['subject'], '自动更新失败'), '核心更新失败标签不正确。');

$plugin_item = (object) array(
    'name' => '示例 &amp; 插件',
    'item' => (object) array('current_version' => '1.0.0', 'new_version' => '1.1.0'),
);
$theme_item  = (object) array(
    'name' => '示例主题',
    'item' => (object) array('current_version' => '2.0.0', 'new_version' => '2.1.0'),
);
$plugin_result = $templates->plugin_theme_update_email($update_email, 'success', array('plugin' => array($plugin_item)), array());
$check('插件 成功' === $plugin_result['subject'], '插件更新模板选择不正确。');
$check(false !== strpos((string) $plugin_result['body'], '示例 &amp; 插件（1.0.0 → 1.1.0）'), '插件更新列表未转义或未渲染。');
$check(false === strpos((string) $plugin_result['body'], '示例主题'), '仅插件更新时不应出现主题模板内容。');

$theme_result = $templates->plugin_theme_update_email($update_email, 'success', array('theme' => array($theme_item)), array());
$check('主题 成功' === $theme_result['subject'], '主题更新模板选择不正确。');
$check(false !== strpos((string) $theme_result['body'], '示例主题（2.0.0 → 2.1.0）'), '主题更新列表未渲染。');

$combined_result = $templates->plugin_theme_update_email(
    $update_email,
    'mixed',
    array('plugin' => array($plugin_item), 'theme' => array($theme_item)),
    array()
);
$check('合并 部分成功' === $combined_result['subject'], '插件与主题合并更新模板选择不正确。');
$check(false !== strpos((string) $combined_result['body'], '示例插件') || false !== strpos((string) $combined_result['body'], '示例 &amp; 插件'), '合并更新缺少插件列表。');
$check(false !== strpos((string) $combined_result['body'], '示例主题'), '合并更新缺少主题列表。');
$no_updates = $templates->plugin_theme_update_email($update_email, 'success', array(), array());
$check($no_updates === $update_email, '没有更新项目时不应替换原始邮件。');

echo "邮擎基础测试通过：{$checks} 项。\n";
