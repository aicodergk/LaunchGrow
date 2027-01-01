import { useEffect, useState } from 'react';
import {
  Activity,
  BarChart3,
  Building2,
  Flag,
  RefreshCw,
  Settings,
  ShieldAlert,
  Users,
} from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
  adminService,
  type AdminAuditLogRow,
  type AdminOrgRow,
  type AdminOverviewMetrics,
  type AdminReportRow,
  type AdminUserRow,
  type PlatformSettingRow,
} from '@/services/adminService';
import { cn } from '@/lib/utils';

type AdminTab = 'overview' | 'users' | 'organizations' | 'reports' | 'audit' | 'settings';

function formatInr(cents: number) {
  return new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    maximumFractionDigits: 0,
  }).format(cents / 100);
}

export function AdminPage() {
  const [tab, setTab] = useState<AdminTab>('overview');
  const [metrics, setMetrics] = useState<AdminOverviewMetrics | null>(null);
  const [users, setUsers] = useState<AdminUserRow[]>([]);
  const [orgs, setOrgs] = useState<AdminOrgRow[]>([]);
  const [reports, setReports] = useState<AdminReportRow[]>([]);
  const [logs, setLogs] = useState<AdminAuditLogRow[]>([]);
  const [settings, setSettings] = useState<PlatformSettingRow[]>([]);
  const [notice, setNotice] = useState<string | null>(null);

  const loadAll = async () => {
    const [m, u, o, r, l, s] = await Promise.all([
      adminService.overview(),
      adminService.users(),
      adminService.organizations(),
      adminService.reports(),
      adminService.auditLogs(),
      adminService.settings(),
    ]);
    setMetrics(m);
    setUsers(u);
    setOrgs(o);
    setReports(r);
    setLogs(l);
    setSettings(s);
  };

  useEffect(() => {
    void loadAll();
  }, []);

  const flash = (msg: string) => {
    setNotice(msg);
    setTimeout(() => setNotice(null), 3000);
  };

  const handleRecalculate = async () => {
    await adminService.recalculateRankings('daily');
    flash('Daily rankings and badges recalculated.');
  };

  const handleResolveReport = async (id: number, status: 'resolved' | 'dismissed') => {
    await adminService.resolveReport(id, status);
    setReports(await adminService.reports());
    flash(`Report marked as ${status}.`);
  };

  const handleSettingSave = async (key: string, value: string) => {
    await adminService.updateSetting(key, value);
    flash(`Updated setting "${key}".`);
  };

  const tabs: { key: AdminTab; label: string; icon: typeof BarChart3 }[] = [
    { key: 'overview', label: 'Dashboard', icon: BarChart3 },
    { key: 'users', label: 'Users', icon: Users },
    { key: 'organizations', label: 'Organizations', icon: Building2 },
    { key: 'reports', label: 'Moderation & Reports', icon: Flag },
    { key: 'audit', label: 'Audit logs', icon: Activity },
    { key: 'settings', label: 'Settings', icon: Settings },
  ];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Platform Super Admin"
        description="System-wide metrics, revenue/MRR, tenant governance, moderation, and settings — strictly separate from tenant admin."
        action={
          <Button variant="outline" size="sm" onClick={handleRecalculate}>
            <RefreshCw className="h-4 w-4" />
            Recalculate rankings
          </Button>
        }
      />

      {notice && (
        <div className="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-700">
          {notice}
        </div>
      )}

      <div className="flex flex-wrap gap-1 border-b border-border pb-2">
        {tabs.map((t) => {
          const Icon = t.icon;
          return (
            <button
              key={t.key}
              type="button"
              onClick={() => setTab(t.key)}
              className={cn(
                'inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors',
                tab === t.key
                  ? 'bg-navy-800 text-white'
                  : 'text-muted-foreground hover:bg-secondary hover:text-foreground'
              )}
            >
              <Icon className="h-3.5 w-3.5" />
              {t.label}
            </button>
          );
        })}
      </div>

      {tab === 'overview' && metrics && (
        <div className="space-y-6">
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
              <CardContent className="p-5">
                <p className="text-xs font-medium text-muted-foreground">Monthly Recurring Revenue (MRR)</p>
                <p className="mt-1.5 text-2xl font-semibold text-navy-900">{formatInr(metrics.mrr_cents)}</p>
              </CardContent>
            </Card>
            <Card>
              <CardContent className="p-5">
                <p className="text-xs font-medium text-muted-foreground">Net Revenue</p>
                <p className="mt-1.5 text-2xl font-semibold text-navy-900">{formatInr(metrics.net_revenue_cents)}</p>
                <p className="mt-0.5 text-[11px] text-muted-foreground">
                  Gross {formatInr(metrics.gross_revenue_cents)} · Refunded {formatInr(metrics.refunded_cents)}
                </p>
              </CardContent>
            </Card>
            <Card>
              <CardContent className="p-5">
                <p className="text-xs font-medium text-muted-foreground">Active Subscriptions</p>
                <p className="mt-1.5 text-2xl font-semibold text-navy-900">{metrics.active_subscriptions_count}</p>
                <p className="mt-0.5 text-[11px] text-muted-foreground">{metrics.payments_count} total payments</p>
              </CardContent>
            </Card>
            <Card>
              <CardContent className="p-5">
                <p className="text-xs font-medium text-muted-foreground">Open Reports / Pending Launches</p>
                <p className="mt-1.5 text-2xl font-semibold text-navy-900">
                  {metrics.open_reports_count} / {metrics.pending_launches_count}
                </p>
              </CardContent>
            </Card>
          </div>

          <div className="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
            {[
              ['Users', metrics.users_count],
              ['Organizations', metrics.organizations_count],
              ['Products', metrics.products_count],
              ['Launches', metrics.launches_count],
              ['Votes', metrics.votes_count],
              ['Reviews', metrics.reviews_count],
              ['Categories', metrics.categories_count],
              ['Active Deals', metrics.active_deals_count],
              ['Discussions', metrics.discussions_count],
            ].map(([label, val]) => (
              <Card key={String(label)}>
                <CardContent className="p-4">
                  <p className="text-xs text-muted-foreground">{label}</p>
                  <p className="mt-1 text-lg font-semibold text-navy-900">{val}</p>
                </CardContent>
              </Card>
            ))}
          </div>

          <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
            <ShieldAlert className="h-4 w-4 text-indigo-600" />
            In production (`VITE_API_MODE=api`), every metric above is computed directly from MySQL via `/api/v1/admin/overview`.
          </p>
        </div>
      )}

      {tab === 'users' && (
        <Card>
          <CardHeader><CardTitle>Platform users</CardTitle></CardHeader>
          <CardContent className="space-y-2">
            {users.map((u) => (
              <div key={u.id} className="flex items-center justify-between rounded-md border border-border p-3 text-sm">
                <div>
                  <p className="font-semibold text-navy-900">{u.name} <span className="font-normal text-muted-foreground">@{u.username}</span></p>
                  <p className="text-xs text-muted-foreground">{u.email}</p>
                </div>
                <div className="flex items-center gap-2">
                  {u.is_super_admin === 1 && <Badge variant="accent">Super Admin</Badge>}
                  <Badge variant="outline">{u.status}</Badge>
                </div>
              </div>
            ))}
          </CardContent>
        </Card>
      )}

      {tab === 'organizations' && (
        <Card>
          <CardHeader><CardTitle>Tenant organizations</CardTitle></CardHeader>
          <CardContent className="space-y-2">
            {orgs.map((o) => (
              <div key={o.id} className="flex items-center justify-between rounded-md border border-border p-3 text-sm">
                <div>
                  <p className="font-semibold text-navy-900">{o.name}</p>
                  <p className="text-xs text-muted-foreground">Owner: {o.owner_email}</p>
                </div>
                <div className="flex items-center gap-3 text-xs text-muted-foreground">
                  <span>{o.members_count} members</span>
                  <span>{o.products_count} products</span>
                  <Badge variant="outline">{o.status}</Badge>
                </div>
              </div>
            ))}
          </CardContent>
        </Card>
      )}

      {tab === 'reports' && (
        <Card>
          <CardHeader>
            <CardTitle>Community moderation &amp; reports</CardTitle>
            <CardDescription>Review flagged products, launches, discussions, and comments.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-2">
            {reports.map((r) => (
              <div key={r.id} className="flex flex-col gap-3 rounded-md border border-border p-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                <div>
                  <div className="flex items-center gap-2">
                    <Badge variant="outline">{r.entity_type} #{r.entity_id}</Badge>
                    <Badge variant="secondary">{r.reason}</Badge>
                    <Badge variant={r.status === 'open' ? 'accent' : 'outline'}>{r.status}</Badge>
                  </div>
                  <p className="mt-1 text-xs text-muted-foreground">Reported by {r.reporter_email}</p>
                </div>
                {r.status === 'open' && (
                  <div className="flex gap-2">
                    <Button size="sm" variant="outline" onClick={() => handleResolveReport(r.id, 'resolved')}>
                      Resolve
                    </Button>
                    <Button size="sm" variant="ghost" onClick={() => handleResolveReport(r.id, 'dismissed')}>
                      Dismiss
                    </Button>
                  </div>
                )}
              </div>
            ))}
          </CardContent>
        </Card>
      )}

      {tab === 'audit' && (
        <Card>
          <CardHeader><CardTitle>Platform audit logs</CardTitle></CardHeader>
          <CardContent className="space-y-2">
            {logs.map((l) => (
              <div key={l.id} className="flex flex-col justify-between gap-1 rounded-md border border-border p-3 text-xs sm:flex-row sm:items-center">
                <div>
                  <Badge variant="secondary" className="mr-2">{l.action}</Badge>
                  <span className="text-muted-foreground">{l.actor_email ?? 'system'} · {l.ip_address ?? '—'}</span>
                </div>
                <span className="text-muted-foreground">{new Date(l.created_at).toLocaleString()}</span>
              </div>
            ))}
          </CardContent>
        </Card>
      )}

      {tab === 'settings' && (
        <Card>
          <CardHeader><CardTitle>Platform settings</CardTitle></CardHeader>
          <CardContent className="space-y-3">
            {settings.map((s) => (
              <div key={s.setting_key} className="flex flex-col gap-2 rounded-md border border-border p-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                  <p className="text-sm font-medium text-navy-900">{s.setting_key}</p>
                  <p className="text-xs text-muted-foreground">{s.description}</p>
                </div>
                <div className="flex gap-2">
                  <Input
                    defaultValue={s.setting_value}
                    className="w-44"
                    onBlur={(e) => {
                      if (e.target.value !== s.setting_value) {
                        void handleSettingSave(s.setting_key, e.target.value);
                      }
                    }}
                  />
                </div>
              </div>
            ))}
          </CardContent>
        </Card>
      )}
    </div>
  );
}
