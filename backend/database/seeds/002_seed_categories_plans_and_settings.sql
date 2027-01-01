-- 002_seed_categories_plans_and_settings.sql
-- Default product categories, subscription plans, and platform settings

INSERT INTO product_categories (name, slug, description, icon, sort_order) VALUES
('AI & Automation', 'ai-automation', 'Workflow agents, copilots, and intelligent automation tools.', 'Sparkles', 1),
('Developer Tools', 'developer-tools', 'APIs, CLIs, SDKs, and infrastructure built for engineers.', 'Code2', 2),
('Analytics & BI', 'analytics-bi', 'Product analytics, revenue dashboards, and attribution.', 'BarChart3', 3),
('Marketing & Growth', 'marketing-growth', 'SEO, email campaigns, landing pages, and distribution.', 'TrendingUp', 4),
('Productivity', 'productivity', 'Docs, issue trackers, async collaboration, and focus apps.', 'Layers', 5),
('Design & Creative', 'design-creative', 'UI kits, prototyping tools, and visual asset workflows.', 'Palette', 6)
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT INTO subscription_plans (
    slug, name, description, price_monthly_cents, price_yearly_cents, currency,
    max_products, max_team_members, featured_credits_monthly, features_json, is_active, sort_order
) VALUES
(
    'free',
    'Starter Free',
    'Launch your first SaaS product and collect community feedback.',
    0,
    0,
    'USD',
    2,
    2,
    0,
    JSON_ARRAY('Up to 2 products', '2 team members', 'Daily launch queue', 'Community reviews'),
    1,
    1
),
(
    'pro',
    'Growth Pro',
    'For growing SaaS teams launching frequently and tracking conversion.',
    2900,
    29000,
    'USD',
    15,
    10,
    2,
    JSON_ARRAY('Up to 15 products', '10 team members', '2 featured launch credits/mo', 'Analytics & cohort insights', 'Priority review queue'),
    1,
    2
),
(
    'enterprise',
    'Scale Enterprise',
    'For studios, agencies, and multi-product portfolios.',
    9900,
    99000,
    'USD',
    100,
    50,
    8,
    JSON_ARRAY('Up to 100 products', '50 team members', '8 featured launch credits/mo', 'Dedicated account support', 'Full audit log export'),
    1,
    3
)
ON DUPLICATE KEY UPDATE name = VALUES(name), price_monthly_cents = VALUES(price_monthly_cents);

INSERT INTO platform_settings (setting_key, setting_value, value_type, description) VALUES
('site_name', 'LaunchGrow', 'string', 'Public platform name.'),
('site_tagline', 'Launch. Get Seen. Grow.', 'string', 'Public platform tagline.'),
('require_launch_approval', 'true', 'boolean', 'Require admin moderation before launches go live.'),
('allow_public_registration', 'true', 'boolean', 'Allow new users to register accounts.'),
('max_login_attempts', '5', 'integer', 'Maximum failed login attempts per lockout window.'),
('login_lockout_minutes', '15', 'integer', 'Lockout window in minutes after repeated failed logins.')
ON DUPLICATE KEY UPDATE description = VALUES(description);
