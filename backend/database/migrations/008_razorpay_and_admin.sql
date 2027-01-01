-- 008_razorpay_and_admin.sql
-- Adds Razorpay orders, refunds, webhook idempotency logs, and aligns Business plan

CREATE TABLE IF NOT EXISTS razorpay_orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    plan_id BIGINT UNSIGNED NOT NULL,
    billing_cycle ENUM('monthly', 'yearly') NOT NULL DEFAULT 'monthly',
    razorpay_order_id VARCHAR(120) NOT NULL,
    amount_cents INT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'INR',
    status ENUM('created', 'paid', 'failed', 'expired') NOT NULL DEFAULT 'created',
    receipt VARCHAR(80) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_razorpay_orders_provider_id (razorpay_order_id),
    INDEX idx_rzp_orders_org (organization_id),
    CONSTRAINT fk_rzp_orders_org
        FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    CONSTRAINT fk_rzp_orders_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_rzp_orders_plan
        FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS refunds (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id BIGINT UNSIGNED NOT NULL,
    organization_id BIGINT UNSIGNED NOT NULL,
    provider VARCHAR(40) NOT NULL DEFAULT 'razorpay',
    provider_refund_id VARCHAR(120) NOT NULL,
    amount_cents INT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'INR',
    reason VARCHAR(255) NULL,
    status ENUM('pending', 'processed', 'failed') NOT NULL DEFAULT 'pending',
    processed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_refunds_provider_id (provider_refund_id),
    INDEX idx_refunds_payment (payment_id),
    INDEX idx_refunds_org (organization_id),
    CONSTRAINT fk_refunds_payment
        FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
    CONSTRAINT fk_refunds_org
        FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider VARCHAR(40) NOT NULL DEFAULT 'razorpay',
    event_id VARCHAR(160) NOT NULL,
    event_type VARCHAR(120) NOT NULL,
    signature_valid TINYINT(1) NOT NULL DEFAULT 1,
    payload_json JSON NULL,
    status ENUM('processed', 'ignored', 'failed') NOT NULL DEFAULT 'processed',
    processed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_webhook_events_provider_event (provider, event_id),
    INDEX idx_webhook_events_type (event_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure the 3 configurable plans exist: Free, Pro, Business
INSERT INTO subscription_plans (
    slug, name, description, price_monthly_cents, price_yearly_cents, currency,
    max_products, max_team_members, featured_credits_monthly, features_json, is_active, sort_order
) VALUES
(
    'free',
    'Free',
    'Launch your first SaaS product and collect community feedback.',
    0, 0, 'INR', 2, 2, 0,
    JSON_ARRAY('Up to 2 products', '2 team members', 'Free Waitlist queue', 'Community reviews'),
    1, 1
),
(
    'pro',
    'Pro',
    'For growing SaaS teams launching regularly with priority placement.',
    199900, 1999000, 'INR', 15, 10, 2,
    JSON_ARRAY('Up to 15 products', '10 team members', '2 Fast Track credits/mo', 'Product comparison & analytics', 'Priority review queue'),
    1, 2
),
(
    'business',
    'Business',
    'For studios, agencies, and multi-product SaaS organizations.',
    499900, 4999000, 'INR', 100, 50, 8,
    JSON_ARRAY('Up to 100 products', '50 team members', '8 Skip the Line credits/mo', 'Full org audit logs', 'Dedicated support'),
    1, 3
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    price_monthly_cents = VALUES(price_monthly_cents),
    price_yearly_cents = VALUES(price_yearly_cents),
    max_products = VALUES(max_products),
    max_team_members = VALUES(max_team_members),
    featured_credits_monthly = VALUES(featured_credits_monthly),
    features_json = VALUES(features_json),
    is_active = 1;
