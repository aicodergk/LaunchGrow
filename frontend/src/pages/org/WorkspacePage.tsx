import { useEffect, useState } from 'react';
import {
  Activity,
  Building2,
  Mail,
  Plus,
  Settings,
  Shield,
  Trash2,
  Users,
} from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
  workspaceService,
  type ActivityLogItem,
  type Organization,
  type OrgInvitation,
  type OrgMember,
  type RolePermissionRow,
} from '@/services/workspaceService';
import { cn } from '@/lib/utils';

type TabKey = 'members' | 'invitations' | 'permissions' | 'settings' | 'activity';

const ROLE_OPTIONS = [
  'tenant_owner',
  'tenant_admin',
  'product_manager',
  'editor',
  'analyst',
  'member',
];

export function WorkspacePage() {
  const [activeTab, setActiveTab] = useState<TabKey>('members');
  const [orgs, setOrgs] = useState<Organization[]>([]);
  const [activeOrg, setActiveOrg] = useState<Organization | null>(null);
  const [members, setMembers] = useState<OrgMember[]>([]);
  const [invitations, setInvitations] = useState<OrgInvitation[]>([]);
  const [permissions, setPermissions] = useState<RolePermissionRow[]>([]);
  const [logs, setLogs] = useState<ActivityLogItem[]>([]);
  const [statusMsg, setStatusMsg] = useState<string | null>(null);

  // Forms
  const [newOrgName, setNewOrgName] = useState('');
  const [inviteEmail, setInviteEmail] = useState('');
  const [inviteRole, setInviteRole] = useState('editor');
  const [settingsName, setSettingsName] = useState('');
  const [settingsDesc, setSettingsDesc] = useState('');
  const [settingsUrl, setSettingsUrl] = useState('');

  const loadWorkspace = async () => {
    const [orgList, current, memberList, invList, permList, logList] = await Promise.all([
      workspaceService.listOrganizations(),
      workspaceService.currentOrganization(),
      workspaceService.listMembers(),
      workspaceService.listInvitations(),
      workspaceService.getPermissions(),
      workspaceService.listActivityLogs(),
    ]);
    setOrgs(orgList);
    setActiveOrg(current.organization);
    setSettingsName(current.organization.name);
    setSettingsDesc(current.organization.description ?? '');
    setSettingsUrl(current.organization.website_url ?? '');
    setMembers(memberList);
    setInvitations(invList);
    setPermissions(permList);
    setLogs(logList);
  };

  useEffect(() => {
    void loadWorkspace();
  }, []);

  const flash = (msg: string) => {
    setStatusMsg(msg);
    setTimeout(() => setStatusMsg(null), 3000);
  };

  const handleSwitchOrg = async (orgId: number) => {
    const res = await workspaceService.switchOrganization(orgId);
    setActiveOrg(res.organization);
    await loadWorkspace();
    flash(`Switched active session to "${res.organization.name}".`);
  };

  const handleCreateOrg = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newOrgName.trim()) return;
    const created = await workspaceService.createOrganization(newOrgName.trim());
    setNewOrgName('');
    await loadWorkspace();
    flash(`Created organization "${created.name}".`);
  };

  const handleInvite = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!inviteEmail.trim()) return;
    await workspaceService.createInvitation(inviteEmail.trim(), inviteRole);
    setInviteEmail('');
    setInvitations(await workspaceService.listInvitations());
    flash('Invitation created.');
  };

  const handleRevoke = async (id: number) => {
    await workspaceService.revokeInvitation(id);
    setInvitations(await workspaceService.listInvitations());
  };

  const handleRoleChange = async (memberId: number, roleSlug: string) => {
    await workspaceService.updateMemberRole(memberId, roleSlug);
    setMembers(await workspaceService.listMembers());
    flash('Member role updated.');
  };

  const handleRemoveMember = async (memberId: number) => {
    await workspaceService.removeMember(memberId);
    setMembers(await workspaceService.listMembers());
    flash('Member removed from organization.');
  };

  const handleSaveSettings = async (e: React.FormEvent) => {
    e.preventDefault();
    await workspaceService.updateOrganization({
      name: settingsName.trim(),
      description: settingsDesc.trim(),
      website_url: settingsUrl.trim() || undefined,
    });
    await loadWorkspace();
    flash('Organization settings saved.');
  };

  const tabs: { key: TabKey; label: string; icon: typeof Users }[] = [
    { key: 'members', label: 'Members', icon: Users },
    { key: 'invitations', label: 'Invitations', icon: Mail },
    { key: 'permissions', label: 'Permissions', icon: Shield },
    { key: 'settings', label: 'Settings', icon: Settings },
    { key: 'activity', label: 'Activity logs', icon: Activity },
  ];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Organization workspace"
        description="Manage multi-tenant organizations, team access, roles, permissions, and audit history."
        action={
          activeOrg && (
            <div className="flex items-center gap-2">
              <Building2 className="h-4 w-4 text-muted-foreground" />
              <select
                value={activeOrg.id}
                onChange={(e) => handleSwitchOrg(Number(e.target.value))}
                className="h-9 rounded-md border border-input bg-background px-3 text-sm font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
              >
                {orgs.map((o) => (
                  <option key={o.id} value={o.id}>
                    {o.name}
                  </option>
                ))}
              </select>
            </div>
          )
        }
      />

      {statusMsg && (
        <div className="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-700">
          {statusMsg}
        </div>
      )}

      {/* Create Organization Bar */}
      <Card>
        <CardContent className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p className="text-sm font-semibold text-navy-900">Active: {activeOrg?.name}</p>
            <p className="text-xs text-muted-foreground">
              Session context is verified server-side against organization membership.
            </p>
          </div>
          <form onSubmit={handleCreateOrg} className="flex gap-2">
            <Input
              value={newOrgName}
              onChange={(e) => setNewOrgName(e.target.value)}
              placeholder="New organization name"
              className="w-56"
            />
            <Button type="submit" size="sm" variant="outline">
              <Plus className="h-4 w-4" />
              Create org
            </Button>
          </form>
        </CardContent>
      </Card>

      {/* Tabs */}
      <div className="flex flex-wrap gap-1 border-b border-border pb-2">
        {tabs.map((tab) => {
          const Icon = tab.icon;
          return (
            <button
              key={tab.key}
              type="button"
              onClick={() => setActiveTab(tab.key)}
              className={cn(
                'inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors',
                activeTab === tab.key
                  ? 'bg-navy-800 text-white'
                  : 'text-muted-foreground hover:bg-secondary hover:text-foreground'
              )}
            >
              <Icon className="h-3.5 w-3.5" />
              {tab.label}
            </button>
          );
        })}
      </div>

      {/* Tab Content */}
      {activeTab === 'members' && (
        <Card>
          <CardHeader>
            <CardTitle>Team members</CardTitle>
            <CardDescription>Assign tenant roles or remove members from the active organization.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-3">
            {members.map((m) => (
              <div
                key={m.member_id}
                className="flex flex-col gap-3 rounded-md border border-border p-3.5 sm:flex-row sm:items-center sm:justify-between"
              >
                <div>
                  <p className="text-sm font-semibold text-navy-900">{m.name}</p>
                  <p className="text-xs text-muted-foreground">{m.email}</p>
                </div>
                <div className="flex items-center gap-2">
                  <select
                    value={m.role_slugs.split(',')[0]}
                    onChange={(e) => handleRoleChange(m.member_id, e.target.value)}
                    className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                  >
                    {ROLE_OPTIONS.map((r) => (
                      <option key={r} value={r}>
                        {r.replace('_', ' ')}
                      </option>
                    ))}
                  </select>
                  <Button
                    variant="ghost"
                    size="icon"
                    onClick={() => handleRemoveMember(m.member_id)}
                    aria-label="Remove member"
                  >
                    <Trash2 className="h-4 w-4 text-destructive" />
                  </Button>
                </div>
              </div>
            ))}
          </CardContent>
        </Card>
      )}

      {activeTab === 'invitations' && (
        <Card>
          <CardHeader>
            <CardTitle>Member invitations</CardTitle>
            <CardDescription>Invite collaborators using hashed, expiring invitation tokens.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-5">
            <form onSubmit={handleInvite} className="flex flex-col gap-2 sm:flex-row">
              <Input
                type="email"
                value={inviteEmail}
                onChange={(e) => setInviteEmail(e.target.value)}
                placeholder="teammate@company.com"
                className="flex-1"
                required
              />
              <select
                value={inviteRole}
                onChange={(e) => setInviteRole(e.target.value)}
                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
              >
                {ROLE_OPTIONS.filter((r) => r !== 'tenant_owner').map((r) => (
                  <option key={r} value={r}>
                    {r.replace('_', ' ')}
                  </option>
                ))}
              </select>
              <Button type="submit">Send invite</Button>
            </form>

            <div className="space-y-2">
              {invitations.map((inv) => (
                <div
                  key={inv.id}
                  className="flex items-center justify-between rounded-md border border-border p-3 text-sm"
                >
                  <div>
                    <p className="font-medium text-navy-900">{inv.email}</p>
                    <p className="text-xs text-muted-foreground">
                      Role: {inv.role_slug.replace('_', ' ')} · Status: {inv.status}
                    </p>
                  </div>
                  {inv.status === 'pending' && (
                    <Button variant="outline" size="sm" onClick={() => handleRevoke(inv.id)}>
                      Revoke
                    </Button>
                  )}
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      )}

      {activeTab === 'permissions' && (
        <Card>
          <CardHeader>
            <CardTitle>Role &amp; permission matrix</CardTitle>
            <CardDescription>
              Platform Super Admin permissions are isolated separately from tenant roles.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid gap-2 sm:grid-cols-2">
              {permissions.map((row, idx) => (
                <div
                  key={idx}
                  className="flex items-center justify-between rounded-md border border-border bg-secondary/20 px-3 py-2 text-xs"
                >
                  <span className="font-semibold text-navy-900">{row.role_name}</span>
                  <Badge variant="outline">{row.permission_slug}</Badge>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      )}

      {activeTab === 'settings' && (
        <Card>
          <CardHeader>
            <CardTitle>Organization settings</CardTitle>
          </CardHeader>
          <CardContent>
            <form onSubmit={handleSaveSettings} className="max-w-lg space-y-4">
              <div className="space-y-1.5">
                <label className="text-sm font-medium">Organization name</label>
                <Input value={settingsName} onChange={(e) => setSettingsName(e.target.value)} required />
              </div>
              <div className="space-y-1.5">
                <label className="text-sm font-medium">Description</label>
                <textarea
                  rows={3}
                  value={settingsDesc}
                  onChange={(e) => setSettingsDesc(e.target.value)}
                  className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
              </div>
              <div className="space-y-1.5">
                <label className="text-sm font-medium">Website URL</label>
                <Input value={settingsUrl} onChange={(e) => setSettingsUrl(e.target.value)} />
              </div>
              <Button type="submit">Save settings</Button>
            </form>
          </CardContent>
        </Card>
      )}

      {activeTab === 'activity' && (
        <Card>
          <CardHeader>
            <CardTitle>Organization activity logs</CardTitle>
            <CardDescription>Tenant-scoped audit trail for the active organization.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-2">
            {logs.map((log) => (
              <div
                key={log.id}
                className="flex flex-col justify-between gap-1 rounded-md border border-border p-3 text-xs sm:flex-row sm:items-center"
              >
                <div>
                  <Badge variant="secondary" className="mr-2">{log.action}</Badge>
                  <span className="text-muted-foreground">
                    by {log.actor_name ?? log.actor_email ?? 'System'}
                  </span>
                </div>
                <span className="text-muted-foreground">
                  {new Date(log.created_at).toLocaleString()}
                </span>
              </div>
            ))}
          </CardContent>
        </Card>
      )}
    </div>
  );
}
