import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, Building2, CreditCard, Rocket, ShieldCheck } from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useAuth } from '@/context/AuthContext';
import { billingService, type ActiveSubscription } from '@/services/billingService';
import { workspaceService, type Organization } from '@/services/workspaceService';

export function DashboardPage() {
  const { user } = useAuth();
  const [orgs, setOrgs] = useState<Organization[]>([]);
  const [subscription, setSubscription] = useState<ActiveSubscription | null>(null);

  useEffect(() => {
    Promise.all([
      workspaceService.listOrganizations().catch(() => []),
      billingService.currentSubscription().catch(() => null),
    ]).then(([orgList, sub]) => {
      setOrgs(orgList);
      setSubscription(sub);
    });
  }, []);

  return (
    <div className="space-y-6">
      <PageHeader
        title={`Welcome back, ${user?.name ?? 'Maker'}`}
        description="Manage your launches, active organizations, and subscription plan from one workspace."
        action={
          <Link to="/launchpad">
            <Button size="sm">
              <Rocket className="h-4 w-4" />
              New launch
            </Button>
          </Link>
        }
      />

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <Card>
          <CardContent className="p-5">
            <div className="flex items-center justify-between">
              <span className="text-xs font-medium text-muted-foreground">Organizations</span>
              <Building2 className="h-4 w-4 text-indigo-600" />
            </div>
            <p className="mt-2 text-2xl font-semibold text-navy-900">{orgs.length}</p>
            <Link
              to="/org"
              className="mt-3 inline-flex items-center gap-1 text-xs font-medium text-indigo-700 hover:underline"
            >
              Manage workspace <ArrowRight className="h-3.5 w-3.5" />
            </Link>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="p-5">
            <div className="flex items-center justify-between">
              <span className="text-xs font-medium text-muted-foreground">Active plan</span>
              <CreditCard className="h-4 w-4 text-indigo-600" />
            </div>
            <p className="mt-2 text-2xl font-semibold text-navy-900">
              {subscription?.plan_name ?? 'Free'}
            </p>
            <p className="mt-0.5 text-xs text-muted-foreground">
              {subscription
                ? `${subscription.max_products} products · ${subscription.max_team_members} members`
                : 'Upgrade for higher quotas'}
            </p>
            <Link
              to="/billing"
              className="mt-3 inline-flex items-center gap-1 text-xs font-medium text-indigo-700 hover:underline"
            >
              View billing <ArrowRight className="h-3.5 w-3.5" />
            </Link>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="p-5">
            <div className="flex items-center justify-between">
              <span className="text-xs font-medium text-muted-foreground">Account role</span>
              <ShieldCheck className="h-4 w-4 text-indigo-600" />
            </div>
            <div className="mt-2">
              <Badge variant="accent" className="capitalize">
                {user?.role?.replace('_', ' ') ?? 'user'}
              </Badge>
            </div>
            <p className="mt-2 text-xs text-muted-foreground">{user?.email}</p>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Your organizations</CardTitle>
          <CardDescription>
            Switch between tenant workspaces or create a new one for another SaaS product.
          </CardDescription>
        </CardHeader>
        <CardContent className="space-y-2.5">
          {orgs.length === 0 ? (
            <p className="text-sm text-muted-foreground">
              No organizations found yet. Create one inside your workspace.
            </p>
          ) : (
            orgs.map((org) => (
              <div
                key={org.id}
                className="flex items-center justify-between rounded-md border border-border p-3.5 text-sm"
              >
                <div>
                  <p className="font-semibold text-navy-900">{org.name}</p>
                  <p className="text-xs text-muted-foreground">
                    Role: {(org.role_slugs ?? 'member').replace('_', ' ')}
                  </p>
                </div>
                <Link to="/org">
                  <Button variant="outline" size="sm">
                    Open workspace
                  </Button>
                </Link>
              </div>
            ))
          )}
        </CardContent>
      </Card>
    </div>
  );
}
