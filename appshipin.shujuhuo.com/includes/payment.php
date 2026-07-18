<?php
require_once __DIR__ . '/functions.php';

function payment_debug_context(array $context): array
{
    $masked = $context;
    $secretKeys = ['hupijiao_appsecret', 'appsecret', 'hash', 'sign'];
    foreach ($secretKeys as $key) {
        if (!array_key_exists($key, $masked)) {
            continue;
        }
        $value = (string) $masked[$key];
        $masked[$key] = $value === '' ? '' : ('***len=' . strlen($value));
    }
    if (isset($masked['params']) && is_array($masked['params'])) {
        $masked['params'] = payment_debug_context($masked['params']);
    }
    if (isset($masked['response']) && is_array($masked['response'])) {
        $masked['response'] = payment_debug_context($masked['response']);
    }
    return $masked;
}

function payment_debug_log(string $event, array $context = []): void
{
    $payload = [
        'time' => date('Y-m-d H:i:s'),
        'event' => $event,
        'context' => payment_debug_context($context),
    ];
    error_log('[qingyu_payment] ' . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function payment_setting(string $key, string $fallback = ''): string
{
    return trim(app_setting($key, $fallback));
}

function hupijiao_enabled(): bool
{
    return payment_setting('hupijiao_appid') !== '' && payment_setting('hupijiao_appsecret') !== '';
}

function current_base_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $scheme = strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https' ? 'https' : 'http';
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $script = preg_replace('#/(api|admin)$#', '', rtrim($script, '/')) ?: '';
    return rtrim($scheme . '://' . $host . $script, '/');
}

function hupijiao_sign(array $params, string $secret): string
{
    unset($params['hash'], $params['sign']);
    ksort($params);
    $pairs = [];
    foreach ($params as $key => $value) {
        if ($value === '' || $value === null) {
            continue;
        }
        $pairs[] = $key . '=' . $value;
    }
    $query = implode('&', $pairs);
    return strtolower(md5($query . $secret));
}

function hupijiao_verify(array $params): bool
{
    $secret = payment_setting('hupijiao_appsecret');
    $hash = strtolower((string)($params['hash'] ?? $params['sign'] ?? ''));
    return $secret !== '' && $hash !== '' && hash_equals($hash, hupijiao_sign($params, $secret));
}

function ensure_payment_schema(?PDO $pdo = null): void
{
    $pdo = $pdo ?: db();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $hasColumn = function (string $table, string $column) use ($stmt, $dbName): bool {
            $stmt->execute([$dbName, $table, $column]);
            return (int)$stmt->fetchColumn() > 0;
        };
    } else {
        $hasColumn = function (string $table, string $column) use ($pdo): bool {
            foreach ($pdo->query("PRAGMA table_info({$table})")->fetchAll() as $field) {
                if (($field['name'] ?? '') === $column) return true;
            }
            return false;
        };
    }
    $columns = [
        'order_no' => "VARCHAR(64) NULL",
        'transaction_id' => "VARCHAR(128) NULL",
        'paid_amount' => "DECIMAL(10,2) NULL",
        'vip_expire_at' => "DATETIME NULL",
        'notify_payload' => "TEXT NULL",
    ];
    foreach ($columns as $name => $definition) {
        if (!$hasColumn('orders', $name)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN {$name} {$definition}");
        }
    }
}

function create_order_no(): string
{
    return 'QY' . date('YmdHis') . random_int(100000, 999999);
}

function hupijiao_request(array $params): array
{
    $url = payment_setting('hupijiao_gateway', 'https://api.xunhupay.com/payment/do.html');
    return hupijiao_post($url, $params);
}

function hupijiao_post(string $url, array $params): array
{
    payment_debug_log('hupijiao_post_request', [
        'url' => $url,
        'params' => $params,
    ]);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            payment_debug_log('hupijiao_post_transport_error', [
                'url' => $url,
                'params' => $params,
                'error' => $error,
            ]);
            throw new RuntimeException('支付请求失败：' . $error);
        }
    } else {
        $context = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => http_build_query($params), 'timeout' => 20]]);
        $body = file_get_contents($url, false, $context);
        if ($body === false) {
            payment_debug_log('hupijiao_post_transport_error', [
                'url' => $url,
                'params' => $params,
                'error' => 'file_get_contents returned false',
            ]);
            throw new RuntimeException('支付请求失败，请检查服务器网络或 cURL 扩展');
        }
    }
    payment_debug_log('hupijiao_post_response_raw', [
        'url' => $url,
        'params' => $params,
        'body' => mb_substr((string) $body, 0, 1000),
    ]);
    $data = json_decode((string)$body, true);
    if (!is_array($data)) {
        payment_debug_log('hupijiao_post_invalid_json', [
            'url' => $url,
            'params' => $params,
            'body' => mb_substr((string) $body, 0, 1000),
        ]);
        throw new RuntimeException('支付网关返回异常：' . mb_substr((string)$body, 0, 120));
    }
    if ((string)($data['errcode'] ?? '0') !== '0') {
        payment_debug_log('hupijiao_post_business_error', [
            'url' => $url,
            'params' => $params,
            'response' => $data,
        ]);
        throw new RuntimeException((string)($data['errmsg'] ?? $data['message'] ?? '支付下单失败'));
    }
    payment_debug_log('hupijiao_post_success', [
        'url' => $url,
        'params' => $params,
        'response' => $data,
    ]);
    return $data;
}

function hupijiao_paid_status(array $payload): bool
{
    if (isset($payload['data']) && is_array($payload['data'])) {
        return hupijiao_paid_status($payload['data']);
    }
    $status = strtolower((string)($payload['status'] ?? $payload['trade_status'] ?? $payload['order_status'] ?? ''));
    $paidStatuses = ['od', 'paid', 'success', 'complete', 'completed', '1', 'true'];
    if ($status !== '' && in_array($status, $paidStatuses, true)) {
        return true;
    }
    return !empty($payload['paid_time']) || !empty($payload['paid_at']) || !empty($payload['transaction_id']) || !empty($payload['open_order_id']);
}

function hupijiao_query_order(string $orderNo): array
{
    if (!hupijiao_enabled()) {
        throw new RuntimeException('虎皮椒支付尚未配置');
    }
    $params = [
        'appid' => payment_setting('hupijiao_appid'),
        'out_trade_order' => $orderNo,
        'time' => (string)time(),
        'nonce_str' => bin2hex(random_bytes(8)),
    ];
    $params['hash'] = hupijiao_sign($params, payment_setting('hupijiao_appsecret'));
    $data = hupijiao_post(payment_setting('hupijiao_query_gateway', 'https://api.xunhupay.com/payment/query.html'), $params);
    if (!empty($data['hash']) || !empty($data['sign'])) {
        $hash = strtolower((string)($data['hash'] ?? $data['sign']));
        if (!hash_equals($hash, hupijiao_sign($data, payment_setting('hupijiao_appsecret')))) {
            throw new RuntimeException('支付查单验签失败');
        }
    }
    payment_debug_log('hupijiao_query_success', [
        'order_no' => $orderNo,
        'response' => $data,
    ]);
    return $data;
}

function sync_hupijiao_order(string $orderNo): array
{
    ensure_payment_schema();
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_no = ? LIMIT 1');
    $stmt->execute([$orderNo]);
    $order = $stmt->fetch();
    if (!$order) {
        throw new RuntimeException('订单不存在');
    }
    if ($order['status'] === 'paid') {
        return ['paid' => true, 'order' => $order, 'payload' => null];
    }
    $payload = hupijiao_query_order($orderNo);
    $payloadData = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : $payload;
    if (hupijiao_paid_status($payloadData)) {
        $transactionId = (string)($payloadData['transaction_id'] ?? $payloadData['open_order_id'] ?? $payloadData['trade_no'] ?? '');
        $paidAmount = isset($payloadData['total_fee']) ? (float)$payloadData['total_fee'] : (isset($payloadData['amount']) ? (float)$payloadData['amount'] : null);
        activate_paid_order($orderNo, $transactionId ?: null, $paidAmount, $payloadData);
        $stmt->execute([$orderNo]);
        $order = $stmt->fetch();
        return ['paid' => true, 'order' => $order, 'payload' => $payload];
    }
    payment_debug_log('hupijiao_query_pending', [
        'order_no' => $orderNo,
        'response' => $payload,
    ]);
    return ['paid' => false, 'order' => $order, 'payload' => $payload];
}

function create_hupijiao_payment(array $order, array $package): array
{
    if (!hupijiao_enabled()) {
        throw new RuntimeException('虎皮椒支付尚未配置，请先到后台“界面配置”填写 AppID 和 AppSecret。');
    }
    $base = current_base_url();
    $params = [
        'version' => '1.1',
        'appid' => payment_setting('hupijiao_appid'),
        'trade_order_id' => $order['order_no'],
        'payment' => payment_setting('hupijiao_payment', 'wechat'),
        'total_fee' => number_format((float)$order['amount'], 2, '.', ''),
        'title' => payment_setting('site_name', '轻瑜') . ' - ' . $package['name'] . '会员',
        'time' => (string)time(),
        'notify_url' => $base . '/api/payment_notify.php',
        'return_url' => $base . '/payment_return.php?order_no=' . urlencode($order['order_no']),
        'nonce_str' => bin2hex(random_bytes(8)),
    ];
    $params['hash'] = hupijiao_sign($params, payment_setting('hupijiao_appsecret'));
    $data = hupijiao_request($params);
    $payData = isset($data['data']) && is_array($data['data']) ? $data['data'] : $data;
    $payUrl = (string)($payData['url'] ?? $payData['pay_url'] ?? $payData['mweb_url'] ?? $payData['cashier_url'] ?? '');
    if ($payUrl === '') {
        throw new RuntimeException('支付网关未返回支付链接');
    }
    payment_debug_log('hupijiao_create_payment_success', [
        'order_no' => $order['order_no'] ?? '',
        'response' => $data,
        'pay_url' => $payUrl,
    ]);
    return ['pay_url' => $payUrl, 'raw' => $data];
}

function activate_paid_order(string $orderNo, ?string $transactionId, ?float $paidAmount, array $payload = []): bool
{
    ensure_payment_schema();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT o.*, p.days FROM orders o LEFT JOIN vip_packages p ON p.id = o.package_id WHERE o.order_no = ? LIMIT 1');
        $stmt->execute([$orderNo]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new RuntimeException('订单不存在');
        }
        if ($order['status'] === 'paid') {
            $pdo->commit();
            return true;
        }
        if ($paidAmount !== null && ((float)$paidAmount + 0.00001) < (float)$order['amount']) {
            throw new RuntimeException('实付金额小于订单金额');
        }
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$order['user_id']]);
        $user = $stmt->fetch();
        if (!$user) {
            throw new RuntimeException('用户不存在');
        }
        $base = (!empty($user['vip_expire_at']) && strtotime($user['vip_expire_at']) > time()) ? strtotime($user['vip_expire_at']) : time();
        $expire = date('Y-m-d H:i:s', strtotime('+' . (int)$order['days'] . ' day', $base));
        $pdo->prepare('UPDATE users SET vip_expire_at = ? WHERE id = ?')->execute([$expire, $user['id']]);
        $pdo->prepare('UPDATE orders SET status = ?, transaction_id = ?, paid_amount = ?, vip_expire_at = ?, notify_payload = ?, paid_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([
            'paid',
            $transactionId,
            $paidAmount ?? (float)$order['amount'],
            $expire,
            $payload ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null,
            $order['id'],
        ]);
        $pdo->commit();
        payment_debug_log('activate_paid_order_success', [
            'order_no' => $orderNo,
            'transaction_id' => $transactionId,
            'paid_amount' => $paidAmount,
            'vip_expire_at' => $expire,
        ]);
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        payment_debug_log('activate_paid_order_error', [
            'order_no' => $orderNo,
            'error' => $e->getMessage(),
        ]);
        throw $e;
    }
}
