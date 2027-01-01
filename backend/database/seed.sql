-- LaunchGrow Consolidated Idempotent Seed Script
-- Run AFTER install.sql via phpMyAdmin or: mysql -u <user> -p <database> < seed.sql

SET NAMES utf8mb4;

-- 001_seed_roles_and_permissions.sql
-- System roles (platform & tenant) and granular RBAC permissions

INSERT INTO roles (slug, name, scope, description, is_system) VALUES
('platform_super_admin', 'Platform Super Admin', 'platform', 'Full platform-wide administration, strictly separate from tenant roles.', 1),
('tenant_owner', 'Tenant Owner', 'tenant', 'Full ownership of an organization including billing, roles, and deletion.', 1),
('tenant_admin', 'Tenant Admin', 'tenant', 'Manages organization members, products, launches, deals, and settings.', 1),
('product_manager', 'Product Manager', 'tenant', 'Creates and manages products, features, launches, and deals.', 1),
('editor', 'Editor', 'tenant', 'Edits product content, features, release notes, and discussions.', 1),
('analyst', 'Analyst', 'tenant', 'Reads organization analytics, rankings, reviews, and billing summaries.', 1),
('member', 'Member', 'tenant', 'Standard organization member with read access and participation.', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT INTO permissions (slug, name, scope, module, description) VALUES
-- Platform-scoped permissions (only Platform Super Admin)
('platform.overview.read', 'View Platform Overview', 'platform', 'admin', 'View platform-wide health and summary metrics.'),
('platform.users.manage', 'Manage Users', 'platform', 'admin', 'List, suspend, or restore platform users.'),
('platform.organizations.manage', 'Manage Organizations', 'platform', 'admin', 'Inspect or suspend tenant organizations.'),
('platform.launches.moderate', 'Moderate Launches', 'platform', 'admin', 'Approve, reject, or feature product launches.'),
('platform.settings.manage', 'Manage Platform Settings', 'platform', 'admin', 'Update global platform configuration settings.'),
('platform.audit_logs.read', 'Read Platform Audit Logs', 'platform', 'admin', 'View system-wide security and audit logs.'),

-- Tenant-scoped permissions
('org.read', 'View Organization', 'tenant', 'organization', 'View organization profile and summary.'),
('org.update', 'Update Organization', 'tenant', 'organization', 'Update organization name, logo, and details.'),
('org.delete', 'Delete Organization', 'tenant', 'organization', 'Soft-delete the organization.'),
('org.members.read', 'View Members', 'tenant', 'organization', 'List members inside the organization.'),
('org.members.manage', 'Manage Members', 'tenant', 'organization', 'Invite, update roles, and remove organization members.'),
('products.read', 'View Products', 'tenant', 'products', 'View tenant products and drafts.'),
('products.create', 'Create Products', 'tenant', 'products', 'Create new products inside the organization.'),
('products.update', 'Update Products', 'tenant', 'products', 'Edit product details and features.'),
('products.delete', 'Delete Products', 'tenant', 'products', 'Archive or soft-delete tenant products.'),
('launches.read', 'View Launches', 'tenant', 'launches', 'View tenant product launches and drafts.'),
('launches.manage', 'Manage Launches', 'tenant', 'launches', 'Create, schedule, and edit product launches.'),
('deals.manage', 'Manage Deals', 'tenant', 'deals', 'Create, update, and disable tenant deals.'),
('discussions.manage', 'Manage Discussions', 'tenant', 'community', 'Pin, edit, or close tenant discussions.'),
('analytics.read', 'View Analytics', 'tenant', 'analytics', 'View launch metrics, rankings, and review insights.'),
('billing.read', 'View Billing', 'tenant', 'billing', 'View organization subscription and payment history.'),
('billing.manage', 'Manage Billing', 'tenant', 'billing', 'Change subscription plans and manage billing.')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

-- Map platform permissions to Platform Super Admin
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.slug = 'platform_super_admin' AND p.scope = 'platform';

-- Tenant Owner: all tenant permissions
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.slug = 'tenant_owner' AND p.scope = 'tenant';

-- Tenant Admin: all tenant permissions except org.delete
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.slug = 'tenant_admin' AND p.scope = 'tenant' AND p.slug <> 'org.delete';

-- Product Manager
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.slug = 'product_manager' AND p.slug IN (
    'org.read', 'org.members.read',
    'products.read', 'products.create', 'products.update', 'products.delete',
    'launches.read', 'launches.manage', 'deals.manage', 'discussions.manage', 'analytics.read'
);

-- Editor
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.slug = 'editor' AND p.slug IN (
    'org.read', 'products.read', 'products.update', 'launches.read', 'discussions.manage'
);

-- Analyst
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.slug = 'analyst' AND p.slug IN (
    'org.read', 'products.read', 'launches.read', 'analytics.read', 'billing.read'
);

-- Member
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.slug = 'member' AND p.slug IN (
    'org.read', 'products.read', 'launches.read'
);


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


-- 003_seed_tags_and_badges.sql
-- Default product tags and launch ranking badges

INSERT INTO tags (name, slug) VALUES
('B2B SaaS', 'b2b-saas'),
('Open Source', 'open-source'),
('AI Agents', 'ai-agents'),
('Self-Hosted', 'self-hosted'),
('No-Code', 'no-code'),
('API First', 'api-first'),
('Analytics', 'analytics'),
('Bootstrapped', 'bootstrapped'),
('Collaboration', 'collaboration'),
('Automation', 'automation')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO launch_badges (code, label, description, period_type, min_rank, max_rank, color_token) VALUES
('daily_1', '#1 Product of the Day', 'Finished 1st in daily launch rankings.', 'daily', 1, 1, 'amber'),
('daily_top3', 'Top 3 of the Day', 'Finished in the top 3 daily launches.', 'daily', 2, 3, 'indigo'),
('weekly_1', '#1 Product of the Week', 'Finished 1st in weekly launch rankings.', 'weekly', 1, 1, 'violet'),
('monthly_1', '#1 Product of the Month', 'Finished 1st in monthly launch rankings.', 'monthly', 1, 1, 'blue'),
('yearly_1', '#1 Product of the Year', 'Finished 1st in yearly launch rankings.', 'yearly', 1, 1, 'emerald'),
('fast_track', 'Fast Track', 'Launched via the Fast Track option.', 'special', NULL, NULL, 'indigo'),
('relaunch', 'Relaunch', 'Major version or relaunch milestone.', 'special', NULL, NULL, 'slate')
ON DUPLICATE KEY UPDATE label = VALUES(label), description = VALUES(description);

