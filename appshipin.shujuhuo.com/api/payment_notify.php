<?php
require_once __DIR__ . '/../includes/payment.php';

$payload = array_merge($_GET, $_POST);
try {
    payment_debug_log('payment_notify_received', [
        'payload' => $payload,
    ]);
    if (!hupijiao_verify($payload)) {
        payment_debug_log('payment_notify_invalid_sign', [
            'payload' => $payload,
        ]);
        http_response_code(400);
        echo 'fail';
        exit;
    }
    $status = strtolower((string)($payload['status'] ?? $payload['trade_status'] ?? ''));
    if ($status !== '' && !hupijiao_paid_status($payload)) {
        echo 'success';
        exit;
    }
    $orderNo = (string)($payload['trade_order_id'] ?? $payload['out_trade_no'] ?? '');
    if ($orderNo === '') {
        throw new RuntimeException('缺少订单号');
    }
    $transactionId = (string)($payload['transaction_id'] ?? $payload['open_order_id'] ?? '');
    $paidAmount = isset($payload['total_fee']) ? (float)$payload['total_fee'] : null;
    activate_paid_order($orderNo, $transactionId ?: null, $paidAmount, $payload);
    payment_debug_log('payment_notify_success', [
        'order_no' => $orderNo,
        'transaction_id' => $transactionId,
        'paid_amount' => $paidAmount,
    ]);
    echo 'success';
} catch (Throwable $e) {
    payment_debug_log('payment_notify_error', [
        'payload' => $payload,
        'error' => $e->getMessage(),
    ]);
    http_response_code(500);
    echo 'fail';
}
