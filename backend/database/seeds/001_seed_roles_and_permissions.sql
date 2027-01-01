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
