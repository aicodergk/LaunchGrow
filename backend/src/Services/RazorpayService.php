<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\AppException;
use App\Support\AuditLogger;
use Closure;
use PDO;

final class RazorpayService
{
    /**
     * @param Closure(): PDO $pdoFactory
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly Closure $pdoFactory,
        private readonly AuditLogger $audit,
        private readonly array $config
    ) {
    }

    public function createOrder(int $orgId, int $userId, string $planSlug, string $billingCycle): array
    {
        $pdo = ($this->pdoFactory)();
        $planStmt = $pdo->prepare(
            'SELECT * FROM subscription_plans WHERE slug = :slug AND is_active = 1 LIMIT 1'
        );
        $planStmt->execute(['slug' => $planSlug]);
        $plan = $planStmt->fetch();

        if ($plan === false) {
            throw new AppException('Subscription plan not found.', 404);
        }

        $amount = $billingCycle === 'yearly'
            ? (int) $plan['price_yearly_cents']
            : (int) $plan['price_monthly_cents'];

        if ($amount <= 0) {
            throw new AppException('Free plans do not require a Razorpay order.', 422);
        }

        $keyId = (string) ($this->config['key_id'] ?? '');
        $keySecret = (string) ($this->config['key_secret'] ?? '');
        if ($keyId === '' || $keySecret === '') {
            throw new AppException('Razorpay server credentials are not configured.', 503);
        }

        $currency = (string) ($plan['currency'] ?: ($this->config['currency'] ?? 'INR'));
        $receipt = sprintf('lg_%d_%d', $orgId, time());

        $payload = json_encode([
            'amount' => $amount,
            'currency' => $currency,
            'receipt' => $receipt,
            'notes' => [
                'organization_id' => (string) $orgId,
                'plan_slug' => $planSlug,
                'billing_cycle' => $billingCycle,
            ],
        ]);

        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERPWD => "{$keyId}:{$keySecret}",
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded) || empty($decoded['id'])) {
            throw new AppException('Unable to create Razorpay order.', 502);
        }

        $orderId = (string) $decoded['id'];

        $pdo->prepare(
            'INSERT INTO razorpay_orders
                (organization_id, user_id, plan_id, billing_cycle, razorpay_order_id, amount_cents, currency, status, receipt)
             VALUES
                (:org_id, :user_id, :plan_id, :cycle, :rzp_order_id, :amount, :currency, "created", :receipt)'
        )->execute([
            'org_id' => $orgId,
            'user_id' => $userId,
            'plan_id' => (int) $plan['id'],
            'cycle' => $billingCycle,
            'rzp_order_id' => $orderId,
            'amount' => $amount,
            'currency' => $currency,
            'receipt' => $receipt,
        ]);

        $this->audit->log('billing.razorpay_order_created', $userId, $orgId, 'razorpay_order', null, [
            'order_id' => $orderId,
            'plan_slug' => $planSlug,
            'billing_cycle' => $billingCycle,
        ]);

        // Only return public key_id; NEVER expose key_secret
        return [
            'order_id' => $orderId,
            'amount' => $amount,
            'currency' => $currency,
            'key_id' => $keyId,
            'plan_name' => $plan['name'],
            'billing_cycle' => $billingCycle,
        ];
    }

    public function verifyAndActivate(
        int $orgId,
        int $userId,
        string $orderId,
        string $paymentId,
        string $signature
    ): array {
        $keySecret = (string) ($this->config['key_secret'] ?? '');
        if ($keySecret === '') {
            throw new AppException('Razorpay server credentials are not configured.', 503);
        }

        $expected = hash_hmac('sha256', "{$orderId}|{$paymentId}", $keySecret);
        if (!hash_equals($expected, $signature)) {
            $this->audit->log('billing.signature_verification_failed', $userId, $orgId, 'razorpay_order', null, [
                'order_id' => $orderId,
                'payment_id' => $paymentId,
            ]);
            throw new AppException('Invalid payment signature.', 400);
        }

        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'SELECT * FROM razorpay_orders WHERE razorpay_order_id = :oid AND organization_id = :org_id LIMIT 1'
        );
        $stmt->execute(['oid' => $orderId, 'org_id' => $orgId]);
        $order = $stmt->fetch();

        if ($order === false) {
            throw new AppException('Order not found for active organization.', 404);
        }

        if ($order['status'] === 'paid') {
            return ['verified' => true, 'already_processed' => true];
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE razorpay_orders SET status = "paid" WHERE id = :id')
                ->execute(['id' => (int) $order['id']]);

            // Cancel previous active subscription for this org
            $pdo->prepare(
                'UPDATE subscriptions SET status = "cancelled", cancelled_at = NOW()
                 WHERE organization_id = :org_id AND status IN ("trialing", "active")'
            )->execute(['org_id' => $orgId]);

            $interval = $order['billing_cycle'] === 'yearly' ? 'INTERVAL 1 YEAR' : 'INTERVAL 1 MONTH';
            $subStmt = $pdo->prepare(
                "INSERT INTO subscriptions
                    (organization_id, plan_id, billing_cycle, status, provider, provider_subscription_id, current_period_start, current_period_end)
                 VALUES
                    (:org_id, :plan_id, :cycle, 'active', 'razorpay', :provider_id, NOW(), DATE_ADD(NOW(), {$interval}))"
            );
            $subStmt->execute([
                'org_id' => $orgId,
                'plan_id' => (int) $order['plan_id'],
                'cycle' => $order['billing_cycle'],
                'provider_id' => $orderId,
            ]);
            $subscriptionId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO payments
                    (organization_id, subscription_id, user_id, amount_cents, currency, status, provider, provider_payment_id, description, paid_at)
                 VALUES
                    (:org_id, :sub_id, :user_id, :amount, :currency, "succeeded", "razorpay", :pid, :desc, NOW())'
            )->execute([
                'org_id' => $orgId,
                'sub_id' => $subscriptionId,
                'user_id' => $userId,
                'amount' => (int) $order['amount_cents'],
                'currency' => $order['currency'],
                'pid' => $paymentId,
                'desc' => "Razorpay subscription ({$order['billing_cycle']})",
            ]);

            $pdo->commit();

            $this->audit->log('billing.payment_verified', $userId, $orgId, 'subscription', $subscriptionId, [
                'order_id' => $orderId,
                'payment_id' => $paymentId,
            ]);

            return ['verified' => true, 'subscription_id' => $subscriptionId, 'status' => 'active'];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function handleWebhook(string $rawBody, string $signatureHeader, string $eventId): array
    {
        $webhookSecret = (string) ($this->config['webhook_secret'] ?? '');
        if ($webhookSecret === '') {
            throw new AppException('Webhook secret is not configured.', 503);
        }

        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);
        if (!hash_equals($expected, $signatureHeader)) {
            throw new AppException('Invalid webhook signature.', 401);
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload) || empty($payload['event'])) {
            throw new AppException('Malformed webhook payload.', 400);
        }

        $eventType = (string) $payload['event'];
        $safeEventId = $eventId !== '' ? $eventId : hash('sha256', $rawBody);

        $pdo = ($this->pdoFactory)();
        // Idempotency check
        $dup = $pdo->prepare('SELECT id FROM webhook_events WHERE provider = "razorpay" AND event_id = :eid LIMIT 1');
        $dup->execute(['eid' => $safeEventId]);
        if ($dup->fetchColumn() !== false) {
            return ['status' => 'duplicate_ignored'];
        }

        $pdo->prepare(
            'INSERT INTO webhook_events (provider, event_id, event_type, signature_valid, payload_json, status)
             VALUES ("razorpay", :eid, :type, 1, :payload, "processed")'
        )->execute([
            'eid' => $safeEventId,
            'type' => $eventType,
            'payload' => $rawBody,
        ]);

        if ($eventType === 'payment.failed') {
            $orderId = $payload['payload']['payment']['entity']['order_id'] ?? null;
            if (is_string($orderId) && $orderId !== '') {
                $pdo->prepare('UPDATE razorpay_orders SET status = "failed" WHERE razorpay_order_id = :oid')
                    ->execute(['oid' => $orderId]);
            }
        } elseif ($eventType === 'refund.processed') {
            $refund = $payload['payload']['refund']['entity'] ?? [];
            $providerPaymentId = (string) ($refund['payment_id'] ?? '');
            $providerRefundId = (string) ($refund['id'] ?? '');
            if ($providerPaymentId !== '' && $providerRefundId !== '') {
                $payStmt = $pdo->prepare('SELECT id, organization_id, currency FROM payments WHERE provider_payment_id = :pid LIMIT 1');
                $payStmt->execute(['pid' => $providerPaymentId]);
                $pay = $payStmt->fetch();
                if ($pay !== false) {
                    $pdo->prepare(
                        'INSERT IGNORE INTO refunds (payment_id, organization_id, provider, provider_refund_id, amount_cents, currency, status, processed_at)
                         VALUES (:pid, :org_id, "razorpay", :rid, :amt, :cur, "processed", NOW())'
                    )->execute([
                        'pid' => (int) $pay['id'],
                        'org_id' => (int) $pay['organization_id'],
                        'rid' => $providerRefundId,
                        'amt' => (int) ($refund['amount'] ?? 0),
                        'cur' => (string) $pay['currency'],
                    ]);
                    $pdo->prepare('UPDATE payments SET status = "refunded" WHERE id = :id')
                        ->execute(['id' => (int) $pay['id']]);
                }
            }
        } elseif ($eventType === 'subscription.charged') {
            $subId = $payload['payload']['subscription']['entity']['id'] ?? null;
            if (is_string($subId) && $subId !== '') {
                $pdo->prepare(
                    'UPDATE subscriptions SET status = "active", current_period_end = DATE_ADD(COALESCE(current_period_end, NOW()), INTERVAL 1 MONTH)
                     WHERE provider_subscription_id = :sid'
                )->execute(['sid' => $subId]);
            }
        }

        return ['status' => 'processed', 'event' => $eventType];
    }

    public function listRefundsForOrg(int $orgId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT id, payment_id, provider_refund_id, amount_cents, currency, reason, status, processed_at, created_at
             FROM refunds
             WHERE organization_id = :org_id
             ORDER BY created_at DESC'
        );
        $stmt->execute(['org_id' => $orgId]);
        return $stmt->fetchAll();
    }
}
