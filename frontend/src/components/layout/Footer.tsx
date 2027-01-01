import { Link } from 'react-router-dom';
import { BrandLogo } from '@/components/common/BrandLogo';
import { isMockMode } from '@/services/api/client';

export function Footer() {
  return (
    <footer className="border-t border-border bg-secondary/30">
      <div className="container py-12">
        <div className="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <BrandLogo />
            <p className="mt-3 text-sm text-muted-foreground">
              Launch. Get Seen. Grow. The multi-tenant SaaS launchpad and maker community.
            </p>
            {isMockMode && (
              <p className="mt-3 inline-flex rounded border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                Preview mode (Mock API adapter)
              </p>
            )}
          </div>

          <div>
            <h4 className="text-xs font-semibold uppercase tracking-wider text-navy-900">
              Platform
            </h4>
            <ul className="mt-3 space-y-2 text-sm text-muted-foreground">
              <li><Link to="/discover" className="hover:text-foreground">Discover</Link></li>
              <li><Link to="/categories" className="hover:text-foreground">Categories</Link></li>
              <li><Link to="/rankings" className="hover:text-foreground">Rankings</Link></li>
              <li><Link to="/launchpad" className="hover:text-foreground">Launchpad</Link></li>
            </ul>
          </div>

          <div>
            <h4 className="text-xs font-semibold uppercase tracking-wider text-navy-900">
              Directory
            </h4>
            <ul className="mt-3 space-y-2 text-sm text-muted-foreground">
              <li><Link to="/compare" className="hover:text-foreground">Compare tools</Link></li>
              <li><Link to="/alternatives" className="hover:text-foreground">Alternatives</Link></li>
              <li><Link to="/deals" className="hover:text-foreground">Deals & marketplace</Link></li>
              <li><Link to="/community" className="hover:text-foreground">Community feed</Link></li>
            </ul>
          </div>

          <div>
            <h4 className="text-xs font-semibold uppercase tracking-wider text-navy-900">
              Workspace
            </h4>
            <ul className="mt-3 space-y-2 text-sm text-muted-foreground">
              <li><Link to="/dashboard" className="hover:text-foreground">User dashboard</Link></li>
              <li><Link to="/org" className="hover:text-foreground">Organization workspace</Link></li>
              <li><Link to="/billing" className="hover:text-foreground">Subscription & billing</Link></li>
              <li><Link to="/admin" className="hover:text-foreground">Super Admin</Link></li>
            </ul>
          </div>
        </div>

        <div className="mt-10 flex flex-col items-start justify-between gap-2 border-t border-border pt-6 text-xs text-muted-foreground sm:flex-row sm:items-center">
          <p>© {new Date().getFullYear()} LaunchGrow. All rights reserved.</p>
          <p>Powered by React 19 + PHP 8.4 Slim REST API + MySQL</p>
        </div>
      </div>
    </footer>
  );
}
