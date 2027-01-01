import { ApiError, type ApiAdapter, type ApiEnvelope, type RequestOptions } from './types';
import { MOCK_CATEGORIES, MOCK_DEMO_USER, MOCK_PRODUCTS } from './mockData';
import type { AlternativeGroup, CreateProductInput, Product, Review, Tag, User } from '@/types';
import type { CollectionItem, CommentItem, Discussion, MakerProfile } from '../communityService';
import type {
  ActivityLogItem,
  Organization,
  OrgInvitation,
  OrgMember,
  RolePermissionRow,
} from '../workspaceService';

const delay = (ms = 140) => new Promise((resolve) => setTimeout(resolve, ms));

const MOCK_TAGS: Tag[] = [
  { id: 1, name: 'B2B SaaS', slug: 'b2b-saas', usage_count: 14 },
  { id: 2, name: 'Open Source', slug: 'open-source', usage_count: 6 },
  { id: 3, name: 'AI Agents', slug: 'ai-agents', usage_count: 9 },
  { id: 4, name: 'API First', slug: 'api-first', usage_count: 11 },
  { id: 5, name: 'Analytics', slug: 'analytics', usage_count: 8 },
  { id: 6, name: 'No-Code', slug: 'no-code', usage_count: 5 },
  { id: 7, name: 'Bootstrapped', slug: 'bootstrapped', usage_count: 12 },
];

export class MockApiAdapter implements ApiAdapter {
  readonly mode = 'mock' as const;
  private products: Product[] = MOCK_PRODUCTS.map((p, idx) => ({
    ...p,
    reviews_count: 2 + idx,
    average_rating: Number((4.4 + (idx % 5) * 0.1).toFixed(1)),
    launch_option: idx === 0 ? 'skip_the_line' : idx === 1 ? 'fast_track' : 'free_waitlist',
    is_bookmarked: false,
    tags: [MOCK_TAGS[idx % MOCK_TAGS.length], MOCK_TAGS[(idx + 1) % MOCK_TAGS.length]],
    features: [
      { id: 1, title: 'Fast setup', description: 'Deploy or integrate in under 5 minutes.' },
      { id: 2, title: 'Team workspaces', description: 'Collaborate with granular roles.' },
      { id: 3, title: 'REST API & webhooks', description: 'Automate workflows programmatically.' },
    ],
    badges:
      idx === 0
        ? [{ code: 'daily_1', label: '#1 Product of the Day', period_type: 'daily', color_token: 'amber' }]
        : idx < 3
          ? [{ code: 'daily_top3', label: 'Top 3 of the Day', period_type: 'daily', color_token: 'indigo' }]
          : [],
  }));

  private reviews: Record<number, Review[]> = {
    1: [
      {
        id: 1,
        product_id: 1,
        rating: 5,
        title: 'Cleanest SaaS analytics I have used',
        body: 'Switched from a bloated enterprise tool and saved hours every week.',
        author_name: 'Hannah Kim',
        author_username: 'hannahkim',
        created_at: '2026-12-30T12:00:00Z',
      },
    ],
  };

  private discussions: Discussion[] = [
    {
      id: 1,
      topic: 'launch-strategy',
      title: 'What worked best for your first 100 beta users?',
      slug: 'first-100-beta-users',
      body: 'We launched our SaaS in private beta last week and want to compare cold outreach vs community launches. Share what actually converted for you!',
      likes_count: 24,
      comments_count: 2,
      author_name: 'Maya Patel',
      author_username: 'mayapatel',
      created_at: '2026-12-30T15:00:00Z',
    },
    {
      id: 2,
      topic: 'build-in-public',
      title: 'Moving from monolith to React 19 + PHP 8.4 Slim 4 on shared hosting',
      slug: 'react-19-php-84-shared-hosting',
      body: 'Sharing our clean decoupled setup: Vite static frontend + Slim 4 REST API with PDO MySQL on cPanel. Fast deploys and super low infra cost.',
      likes_count: 19,
      comments_count: 1,
      author_name: 'Arjun Mehta',
      author_username: 'arjunmehta',
      created_at: '2026-12-29T11:30:00Z',
    },
  ];

  private comments: CommentItem[] = [
    {
      id: 1,
      parent_id: null,
      entity_type: 'discussion',
      entity_id: 1,
      body: 'Personalized demos for 20 founder friends got us our first 10 paying teams.',
      likes_count: 6,
      author_name: 'Liam Carter',
      author_username: 'liamcarter',
      created_at: '2026-12-30T16:10:00Z',
    },
    {
      id: 2,
      parent_id: 1,
      entity_type: 'discussion',
      entity_id: 1,
      body: 'Agreed—direct feedback loops beat broad ads early on.',
      likes_count: 3,
      author_name: 'Sofia Reyes',
      author_username: 'sofiareyes',
      created_at: '2026-12-30T17:00:00Z',
    },
  ];

  private collections: CollectionItem[] = [
    {
      id: 1,
      name: 'Indie Founder Launch Stack',
      slug: 'indie-founder-launch-stack',
      description: 'Lean tools for analytics, changelogs, and customer onboarding.',
      items_count: 4,
      curator_name: 'Maya Patel',
      curator_username: 'mayapatel',
    },
  ];

  private orgs: Organization[] = [
    {
      id: 1,
      name: 'LaunchGrow Studio',
      slug: 'launchgrow-studio',
      description: 'Primary product studio workspace.',
      website_url: 'https://launchgrow.example',
      status: 'active',
      role_slugs: 'tenant_owner',
    },
    {
      id: 2,
      name: 'Acme Labs',
      slug: 'acme-labs',
      description: 'Secondary SaaS experiments workspace.',
      website_url: 'https://acmelabs.example',
      status: 'active',
      role_slugs: 'tenant_admin',
    },
  ];
  private activeOrgId = 1;

  private members: OrgMember[] = [
    {
      member_id: 1,
      user_id: 1,
      name: 'Alex Morgan',
      username: 'alexmorgan',
      email: 'demo@launchgrow.example',
      status: 'active',
      role_slugs: 'tenant_owner',
      joined_at: '2026-01-15T10:00:00Z',
    },
    {
      member_id: 2,
      user_id: 2,
      name: 'Maya Patel',
      username: 'mayapatel',
      email: 'maya@launchgrow.example',
      status: 'active',
      role_slugs: 'product_manager',
      joined_at: '2026-03-04T09:00:00Z',
    },
  ];

  private invitations: OrgInvitation[] = [
    {
      id: 1,
      email: 'jordan@partner.example',
      role_slug: 'editor',
      role_name: 'Editor',
      status: 'pending',
      invited_by_name: 'Alex Morgan',
      created_at: '2026-12-28T08:00:00Z',
    },
  ];

  private activityLogs: ActivityLogItem[] = [
    {
      id: 1,
      action: 'org.switched',
      entity_type: 'organization',
      actor_name: 'Alex Morgan',
      actor_email: 'demo@launchgrow.example',
      created_at: '2026-12-31T10:00:00Z',
    },
    {
      id: 2,
      action: 'product.created',
      entity_type: 'product',
      actor_name: 'Maya Patel',
      actor_email: 'maya@launchgrow.example',
      created_at: '2026-12-30T14:20:00Z',
    },
  ];

  private followedMakerIds = new Set<number>();
  private currentUser: User | null = null;

  async request<T>(path: string, options: RequestOptions = {}): Promise<ApiEnvelope<T>> {
    await delay();
    const method = options.method ?? 'GET';
    const cleanPath = path.startsWith('/') ? path : `/${path}`;

    if (cleanPath === '/health') return { success: true, data: { status: 'ok' } as T };
    if (cleanPath === '/categories') return { success: true, data: MOCK_CATEGORIES as T };
    if (cleanPath === '/tags') return { success: true, data: MOCK_TAGS as T };
    if (cleanPath === '/deals' && method === 'GET') {
      return {
        success: true,
        data: [
          {
            id: 1, product_id: 1, product_name: 'PulseMetrics', product_slug: 'pulsemetrics',
            title: '50% off first year on Growth plan',
            description: 'Exclusive launch offer for LaunchGrow community founders.',
            discount_label: '50% OFF', coupon_code: 'LAUNCH50',
            deal_url: 'https://pulsemetrics.example/deals',
            expires_at: '2027-03-31T23:59:59Z', claims_count: 18,
          },
          {
            id: 2, product_id: 2, product_name: 'ShipDock', product_slug: 'shipdock',
            title: '3 months free for bootstrapped teams',
            description: 'Launch your public changelog and feedback board at no cost for Q1.',
            discount_label: '3 MO FREE', coupon_code: 'SHIPQ1',
            deal_url: 'https://shipdock.example/deals',
            expires_at: '2027-02-28T23:59:59Z', claims_count: 11,
          },
        ] as T,
      };
    }

    // Billing & Razorpay mock preview
    if (cleanPath === '/plans') {
      return {
        success: true,
        data: [
          {
            id: 1, slug: 'free', name: 'Free',
            description: 'Launch your first SaaS product and collect community feedback.',
            price_monthly_cents: 0, price_yearly_cents: 0, currency: 'INR',
            max_products: 2, max_team_members: 2, featured_credits_monthly: 0,
            features_json: ['Up to 2 products', '2 team members', 'Free Waitlist queue', 'Community reviews'],
          },
          {
            id: 2, slug: 'pro', name: 'Pro',
            description: 'For growing SaaS teams launching regularly with priority placement.',
            price_monthly_cents: 199900, price_yearly_cents: 1999000, currency: 'INR',
            max_products: 15, max_team_members: 10, featured_credits_monthly: 2,
            features_json: ['Up to 15 products', '10 team members', '2 Fast Track credits/mo', 'Comparison & analytics'],
          },
          {
            id: 3, slug: 'business', name: 'Business',
            description: 'For studios, agencies, and multi-product SaaS organizations.',
            price_monthly_cents: 499900, price_yearly_cents: 4999000, currency: 'INR',
            max_products: 100, max_team_members: 50, featured_credits_monthly: 8,
            features_json: ['Up to 100 products', '50 team members', '8 Skip the Line credits/mo', 'Full org audit logs'],
          },
        ] as T,
      };
    }
    if (cleanPath === '/tenant/subscription') {
      return {
        success: true,
        data: {
          id: 1, plan_slug: 'free', plan_name: 'Free', billing_cycle: 'monthly', status: 'active',
          max_products: 2, max_team_members: 2, featured_credits_monthly: 0,
        } as T,
      };
    }
    if (cleanPath === '/tenant/payments') {
      return {
        success: true,
        data: [
          {
            id: 1, amount_cents: 199900, currency: 'INR', status: 'succeeded',
            provider: 'razorpay', description: 'Preview sample — Razorpay Pro (monthly)',
            paid_at: '2026-12-01T10:00:00Z', created_at: '2026-12-01T10:00:00Z',
          },
        ] as T,
      };
    }
    if (cleanPath === '/tenant/refunds') return { success: true, data: [] as T };
    if (cleanPath === '/tenant/billing/razorpay/order' && method === 'POST') {
      const body = (options.body ?? {}) as { plan_slug: string; billing_cycle: string };
      return {
        success: true,
        data: {
          order_id: `order_mock_${Date.now()}`,
          amount: body.plan_slug === 'business' ? 499900 : 199900,
          currency: 'INR',
          key_id: 'rzp_test_mock_preview_only',
          plan_name: body.plan_slug === 'business' ? 'Business' : 'Pro',
          billing_cycle: body.billing_cycle,
        } as T,
      };
    }
    if (cleanPath === '/tenant/billing/razorpay/verify' && method === 'POST') {
      return { success: true, data: { verified: true, subscription_id: 2, status: 'active' } as T };
    }

    // Super Admin mock preview (production uses MySQL aggregates)
    if (cleanPath === '/admin/overview') {
      return {
        success: true,
        data: {
          users_count: 148, organizations_count: 42, products_count: 68, launches_count: 74,
          pending_launches_count: 4, votes_count: 1842, reviews_count: 96,
          active_subscriptions_count: 29, payments_count: 54,
          gross_revenue_cents: 10994500, refunded_cents: 199900, net_revenue_cents: 10794600,
          mrr_cents: 6297100, categories_count: 6, active_deals_count: 8,
          discussions_count: 34, open_reports_count: 2,
        } as T,
      };
    }
    if (cleanPath === '/admin/users') {
      return {
        success: true,
        data: [
          { id: 1, name: 'Alex Morgan', username: 'alexmorgan', email: 'demo@launchgrow.example', is_super_admin: 1, status: 'active', created_at: '2026-01-15T10:00:00Z' },
          { id: 2, name: 'Maya Patel', username: 'mayapatel', email: 'maya@launchgrow.example', is_super_admin: 0, status: 'active', created_at: '2026-02-20T12:00:00Z' },
        ] as T,
      };
    }
    if (cleanPath === '/admin/organizations') {
      return {
        success: true,
        data: this.orgs.map((o) => ({
          id: o.id, name: o.name, slug: o.slug, owner_email: 'demo@launchgrow.example',
          members_count: 2, products_count: 3, status: o.status,
        })) as T,
      };
    }
    if (cleanPath === '/admin/reports') {
      return {
        success: true,
        data: [
          { id: 1, entity_type: 'discussion', entity_id: 2, reason: 'spam', status: 'open', reporter_email: 'maya@launchgrow.example', created_at: '2026-12-30T09:00:00Z' },
        ] as T,
      };
    }
    if (cleanPath.startsWith('/admin/reports/') && method === 'PUT') {
      return { success: true, data: { updated: true } as T };
    }
    if (cleanPath === '/admin/audit-logs') {
      return {
        success: true,
        data: this.activityLogs.map((l) => ({
          id: l.id, action: l.action, entity_type: l.entity_type,
          actor_email: l.actor_email, ip_address: '127.0.0.1', created_at: l.created_at,
        })) as T,
      };
    }
    if (cleanPath === '/admin/settings') {
      return {
        success: true,
        data: [
          { setting_key: 'site_name', setting_value: 'LaunchGrow', value_type: 'string', description: 'Public platform name.' },
          { setting_key: 'require_launch_approval', setting_value: 'true', value_type: 'boolean', description: 'Require admin moderation before launches go live.' },
          { setting_key: 'max_login_attempts', setting_value: '5', value_type: 'integer', description: 'Failed login attempts before lockout.' },
        ] as T,
      };
    }
    if (cleanPath.startsWith('/admin/settings/') && method === 'PUT') {
      return { success: true, data: { updated: true } as T };
    }
    if (cleanPath === '/admin/rankings/recalculate' && method === 'POST') {
      return { success: true, data: { ranked_count: this.products.length, badges_awarded: 3 } as T };
    }

    // Community discussions
    if (cleanPath === '/discussions' && method === 'GET') {
      const topic = options.query?.topic ? String(options.query.topic) : '';
      const list = topic ? this.discussions.filter((d) => d.topic === topic) : this.discussions;
      return { success: true, data: list as T };
    }
    if (cleanPath === '/discussions' && method === 'POST') {
      const body = (options.body ?? {}) as { title: string; body: string; topic: string };
      const created: Discussion = {
        id: Date.now(),
        topic: body.topic || 'general',
        title: body.title,
        slug: body.title.toLowerCase().replace(/[^a-z0-9]+/g, '-'),
        body: body.body,
        likes_count: 0,
        comments_count: 0,
        author_name: this.currentUser?.name ?? MOCK_DEMO_USER.name,
        author_username: this.currentUser?.username ?? MOCK_DEMO_USER.username,
        created_at: new Date().toISOString(),
      };
      this.discussions.unshift(created);
      return { success: true, data: { id: created.id } as T };
    }

    const commentsMatch = cleanPath.match(/^\/comments\/([^/]+)\/(\d+)$/);
    if (commentsMatch && method === 'GET') {
      const list = this.comments.filter(
        (c) => c.entity_type === commentsMatch[1] && c.entity_id === Number(commentsMatch[2])
      );
      return { success: true, data: list as T };
    }
    if (cleanPath === '/comments' && method === 'POST') {
      const body = (options.body ?? {}) as { entity_type: string; entity_id: number; body: string; parent_id?: number | null };
      const created: CommentItem = {
        id: Date.now(),
        parent_id: body.parent_id ?? null,
        entity_type: body.entity_type,
        entity_id: body.entity_id,
        body: body.body,
        likes_count: 0,
        author_name: this.currentUser?.name ?? MOCK_DEMO_USER.name,
        author_username: this.currentUser?.username ?? MOCK_DEMO_USER.username,
        created_at: new Date().toISOString(),
      };
      this.comments.push(created);
      const disc = this.discussions.find((d) => d.id === body.entity_id);
      if (disc) disc.comments_count += 1;
      return { success: true, data: { id: created.id } as T };
    }

    if (cleanPath === '/likes/toggle' && method === 'POST') {
      const body = (options.body ?? {}) as { entity_type: string; entity_id: number };
      const disc = this.discussions.find((d) => d.id === body.entity_id);
      if (disc) {
        disc.is_liked = !disc.is_liked;
        disc.likes_count += disc.is_liked ? 1 : -1;
        return { success: true, data: { liked: disc.is_liked, likes_count: disc.likes_count } as T };
      }
      return { success: true, data: { liked: true, likes_count: 1 } as T };
    }

    if (cleanPath === '/collections' && method === 'GET') {
      return { success: true, data: this.collections as T };
    }
    if (cleanPath === '/collections' && method === 'POST') {
      const body = (options.body ?? {}) as { name: string; description?: string };
      const created: CollectionItem = {
        id: Date.now(),
        name: body.name,
        slug: body.name.toLowerCase().replace(/[^a-z0-9]+/g, '-'),
        description: body.description,
        items_count: 0,
        curator_name: this.currentUser?.name ?? MOCK_DEMO_USER.name,
        curator_username: this.currentUser?.username ?? MOCK_DEMO_USER.username,
      };
      this.collections.unshift(created);
      return { success: true, data: { id: created.id } as T };
    }

    if (cleanPath === '/reports' && method === 'POST') {
      return { success: true, data: { id: Date.now() } as T };
    }

    const makerMatch = cleanPath.match(/^\/makers\/([^/]+)$/);
    if (makerMatch && method === 'GET') {
      const username = makerMatch[1];
      const profile: MakerProfile = {
        id: 2,
        name: username === 'mayapatel' ? 'Maya Patel' : username,
        username,
        headline: 'SaaS Founder & Product Builder',
        bio: 'Building calm software for independent teams and sharing lessons along the way.',
        location: 'Remote',
        website_url: 'https://launchgrow.example',
        specialty: 'Product & Growth',
        is_verified: true,
        products_launched_count: 3,
        followers_count: 142 + (this.followedMakerIds.has(2) ? 1 : 0),
        is_following: this.followedMakerIds.has(2),
      };
      return { success: true, data: profile as T };
    }

    const followMatch = cleanPath.match(/^\/users\/(\d+)\/follow$/);
    if (followMatch && method === 'POST') {
      const uid = Number(followMatch[1]);
      if (this.followedMakerIds.has(uid)) {
        this.followedMakerIds.delete(uid);
        return { success: true, data: { following: false, followers_count: 142 } as T };
      }
      this.followedMakerIds.add(uid);
      return { success: true, data: { following: true, followers_count: 143 } as T };
    }

    // Organizations & Tenant Workspace
    if (cleanPath === '/organizations' && method === 'GET') {
      return { success: true, data: this.orgs as T };
    }
    if (cleanPath === '/organizations' && method === 'POST') {
      const body = (options.body ?? {}) as { name: string; description?: string };
      const org: Organization = {
        id: this.orgs.length + 1,
        name: body.name,
        slug: body.name.toLowerCase().replace(/[^a-z0-9]+/g, '-'),
        description: body.description,
        status: 'active',
        role_slugs: 'tenant_owner',
      };
      this.orgs.push(org);
      this.activeOrgId = org.id;
      return { success: true, data: org as T };
    }
    if (cleanPath === '/organizations/switch' && method === 'POST') {
      const body = (options.body ?? {}) as { organization_id: number };
      const found = this.orgs.find((o) => o.id === Number(body.organization_id));
      if (!found) throw new ApiError('Organization not found.', 403);
      this.activeOrgId = found.id;
      this.activityLogs.unshift({
        id: Date.now(),
        action: 'org.switched',
        entity_type: 'organization',
        actor_name: this.currentUser?.name ?? MOCK_DEMO_USER.name,
        actor_email: this.currentUser?.email ?? MOCK_DEMO_USER.email,
        created_at: new Date().toISOString(),
      });
      return { success: true, data: { organization: found, roles: [found.role_slugs ?? 'member'], permissions: [] } as T };
    }
    if (cleanPath === '/tenant/organization' && method === 'GET') {
      const active = this.orgs.find((o) => o.id === this.activeOrgId) ?? this.orgs[0];
      return { success: true, data: { organization: active, roles: [active.role_slugs ?? 'member'], permissions: [] } as T };
    }
    if (cleanPath === '/tenant/organization' && method === 'PUT') {
      const body = (options.body ?? {}) as { name: string; description?: string; website_url?: string };
      const active = this.orgs.find((o) => o.id === this.activeOrgId) ?? this.orgs[0];
      active.name = body.name;
      active.description = body.description;
      active.website_url = body.website_url;
      return { success: true, data: active as T };
    }
    if (cleanPath === '/tenant/members' && method === 'GET') {
      return { success: true, data: this.members as T };
    }
    const roleMatch = cleanPath.match(/^\/tenant\/members\/(\d+)\/role$/);
    if (roleMatch && method === 'PUT') {
      const body = (options.body ?? {}) as { role_slug: string };
      const member = this.members.find((m) => m.member_id === Number(roleMatch[1]));
      if (member) member.role_slugs = body.role_slug;
      return { success: true, data: { updated: true } as T };
    }
    const rmMemberMatch = cleanPath.match(/^\/tenant\/members\/(\d+)$/);
    if (rmMemberMatch && method === 'DELETE') {
      this.members = this.members.filter((m) => m.member_id !== Number(rmMemberMatch[1]));
      return { success: true, data: { removed: true } as T };
    }
    if (cleanPath === '/tenant/invitations' && method === 'GET') {
      return { success: true, data: this.invitations as T };
    }
    if (cleanPath === '/tenant/invitations' && method === 'POST') {
      const body = (options.body ?? {}) as { email: string; role_slug: string };
      const inv: OrgInvitation = {
        id: Date.now(),
        email: body.email,
        role_slug: body.role_slug,
        role_name: body.role_slug.replace('_', ' '),
        status: 'pending',
        invited_by_name: this.currentUser?.name ?? MOCK_DEMO_USER.name,
        created_at: new Date().toISOString(),
      };
      this.invitations.unshift(inv);
      return { success: true, data: inv as T };
    }
    const invDelMatch = cleanPath.match(/^\/tenant\/invitations\/(\d+)$/);
    if (invDelMatch && method === 'DELETE') {
      this.invitations = this.invitations.map((i) =>
        i.id === Number(invDelMatch[1]) ? { ...i, status: 'revoked' } : i
      );
      return { success: true, data: { revoked: true } as T };
    }
    if (cleanPath === '/tenant/permissions' && method === 'GET') {
      const rows: RolePermissionRow[] = [
        { role_slug: 'tenant_owner', role_name: 'Tenant Owner', permission_slug: 'org.delete', module: 'organization' },
        { role_slug: 'tenant_owner', role_name: 'Tenant Owner', permission_slug: 'billing.manage', module: 'billing' },
        { role_slug: 'tenant_admin', role_name: 'Tenant Admin', permission_slug: 'org.members.manage', module: 'organization' },
        { role_slug: 'product_manager', role_name: 'Product Manager', permission_slug: 'launches.manage', module: 'launches' },
        { role_slug: 'editor', role_name: 'Editor', permission_slug: 'products.update', module: 'products' },
        { role_slug: 'analyst', role_name: 'Analyst', permission_slug: 'analytics.read', module: 'analytics' },
        { role_slug: 'member', role_name: 'Member', permission_slug: 'products.read', module: 'products' },
      ];
      return { success: true, data: rows as T };
    }
    if (cleanPath === '/tenant/activity-logs' && method === 'GET') {
      return { success: true, data: this.activityLogs as T };
    }

    // Catalog & Launchpad
    if (cleanPath === '/products/compare' && method === 'GET') {
      const slugs = String(options.query?.slugs ?? '').split(',').map((s) => s.trim()).filter(Boolean);
      return { success: true, data: this.products.filter((p) => slugs.includes(p.slug)) as T };
    }
    if (cleanPath === '/alternatives' && method === 'GET') {
      const groups: AlternativeGroup[] = this.products.slice(0, 4).map((p) => ({
        id: p.id, name: p.name, slug: p.slug, tagline: p.tagline, category_name: p.category_name, alternatives_count: 3,
      }));
      return { success: true, data: groups as T };
    }
    const altMatch = cleanPath.match(/^\/products\/([^/]+)\/alternatives$/);
    if (altMatch && method === 'GET') {
      const src = this.products.find((p) => p.slug === altMatch[1]);
      const alts = this.products.filter((p) => p.slug !== altMatch[1] && (!src || p.category_slug === src.category_slug));
      return { success: true, data: (alts.length ? alts : this.products.slice(0, 3)) as T };
    }
    if (cleanPath === '/products' && method === 'GET') {
      const category = options.query?.category ? String(options.query.category) : '';
      const q = options.query?.q ? String(options.query.q).toLowerCase() : '';
      let items = [...this.products];
      if (category) items = items.filter((p) => p.category_slug === category);
      if (q) items = items.filter((p) => p.name.toLowerCase().includes(q) || p.tagline.toLowerCase().includes(q));
      return { success: true, data: items as T, meta: { total: items.length } };
    }
    if (cleanPath.startsWith('/rankings/') && method === 'GET') {
      return { success: true, data: [...this.products].sort((a, b) => b.upvotes_count - a.upvotes_count) as T };
    }
    const reviewsMatch = cleanPath.match(/^\/products\/(\d+)\/reviews$/);
    if (reviewsMatch) {
      const pid = Number(reviewsMatch[1]);
      if (method === 'GET') return { success: true, data: (this.reviews[pid] ?? []) as T };
      if (method === 'POST') {
        const body = (options.body ?? {}) as { rating: number; title: string; body: string };
        const review: Review = {
          id: Date.now(), product_id: pid, rating: body.rating, title: body.title, body: body.body,
          author_name: this.currentUser?.name ?? MOCK_DEMO_USER.name,
          author_username: this.currentUser?.username ?? MOCK_DEMO_USER.username,
          created_at: new Date().toISOString(),
        };
        this.reviews[pid] = [review, ...(this.reviews[pid] ?? [])];
        return { success: true, data: { id: review.id } as T };
      }
    }
    if (cleanPath === '/users/me/bookmarks/toggle' && method === 'POST') {
      const body = (options.body ?? {}) as { entity_type: string; entity_id: number };
      if (body.entity_type === 'product') {
        const product = this.products.find((p) => p.id === body.entity_id);
        if (product) {
          product.is_bookmarked = !product.is_bookmarked;
          return { success: true, data: { bookmarked: product.is_bookmarked } as T };
        }
      }
      return { success: true, data: { bookmarked: true } as T };
    }
    const upvoteMatch = cleanPath.match(/^\/(?:products|launches)\/(\d+)\/(?:upvote|vote)$/);
    if (upvoteMatch && method === 'POST') {
      const product = this.products.find((p) => p.id === Number(upvoteMatch[1]));
      if (!product) throw new ApiError('Launch not found.', 404);
      product.has_upvoted = !product.has_upvoted;
      product.upvotes_count += product.has_upvoted ? 1 : -1;
      return {
        success: true,
        data: {
          upvoted: product.has_upvoted,
          upvotes_count: product.upvotes_count,
          votes_count: product.upvotes_count,
        } as T,
      };
    }
    if (cleanPath === '/tenant/products' && method === 'POST') {
      const body = (options.body ?? {}) as CreateProductInput;
      const category = MOCK_CATEGORIES.find((c) => c.id === Number(body.category_id)) ?? MOCK_CATEGORIES[0];
      const created: Product = {
        id: this.products.length + 1, name: body.name,
        slug: `${body.name.toLowerCase().replace(/[^a-z0-9]+/g, '-')}-${Date.now().toString().slice(-3)}`,
        tagline: body.tagline, description: body.description, website_url: body.website_url,
        pricing_model: body.pricing_model, category_id: category.id, category_name: category.name, category_slug: category.slug,
        maker_name: this.currentUser?.name ?? MOCK_DEMO_USER.name,
        maker_username: this.currentUser?.username ?? MOCK_DEMO_USER.username,
        upvotes_count: 1, comments_count: 0, reviews_count: 0, average_rating: 0,
        launched_at: body.launch_date || new Date().toISOString(), launch_option: body.launch_option,
        tags: MOCK_TAGS.filter((t) => body.tag_ids.includes(t.id)),
        features: body.features.map((f, i) => ({ id: i + 1, title: f.title, description: f.description })),
      };
      this.products.unshift(created);
      return { success: true, data: created as T };
    }
    const slugMatch = cleanPath.match(/^\/products\/([^/]+)$/);
    if (slugMatch && method === 'GET') {
      const product = this.products.find((p) => p.slug === slugMatch[1]);
      if (!product) throw new ApiError('Product not found.', 404);
      return { success: true, data: product as T };
    }

    // Auth
    if (cleanPath === '/auth/login' && method === 'POST') {
      const body = (options.body ?? {}) as { email?: string; password?: string };
      const user: User = { ...MOCK_DEMO_USER, email: body.email || MOCK_DEMO_USER.email };
      this.currentUser = user;
      return { success: true, data: { user, token: 'mock-dev-session' } as T };
    }
    if (cleanPath === '/auth/register' && method === 'POST') {
      const body = (options.body ?? {}) as { name?: string; email?: string };
      const user: User = {
        ...MOCK_DEMO_USER, name: body.name || 'Maker',
        username: (body.name || 'maker').toLowerCase().replace(/[^a-z0-9]/g, ''),
        email: body.email || 'maker@launchgrow.example',
      };
      this.currentUser = user;
      return { success: true, data: { user, token: 'mock-dev-session' } as T };
    }
    if (cleanPath === '/auth/logout' && method === 'POST') {
      this.currentUser = null;
      return { success: true, data: { logged_out: true } as T };
    }
    if (cleanPath === '/auth/csrf' && method === 'GET') {
      return { success: true, data: { csrf_token: 'mock-csrf-token' } as T };
    }
    if (cleanPath === '/auth/me' && method === 'GET') {
      if (!options.authToken) throw new ApiError('Authentication required.', 401);
      return { success: true, data: (this.currentUser ?? MOCK_DEMO_USER) as T };
    }

    throw new ApiError(`Mock endpoint not implemented: ${method} ${cleanPath}`, 404);
  }
}
