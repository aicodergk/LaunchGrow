import { Link } from 'react-router-dom';
import { PageHeader } from '@/components/common/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

interface ModuleFoundationPageProps {
  title: string;
  description: string;
  apiRoute: string;
  plannedFeatures: string[];
  contained?: boolean;
}

export function ModuleFoundationPage({
  title,
  description,
  apiRoute,
  plannedFeatures,
  contained = true,
}: ModuleFoundationPageProps) {
  return (
    <div className={contained ? 'container py-10' : ''}>
      <PageHeader
        title={title}
        description={description}
        action={<Badge variant="outline">Foundation ready</Badge>}
      />

      <Card className="mt-6">
        <CardContent className="p-6">
          <p className="text-sm text-muted-foreground">
            This module is wired into the routing, layout, and API architecture and ready for
            incremental implementation backed by MySQL via{' '}
            <code className="rounded bg-secondary px-1.5 py-0.5 text-xs font-medium text-navy-900">
              {apiRoute}
            </code>
            .
          </p>
          <ul className="mt-4 grid gap-2 sm:grid-cols-2">
            {plannedFeatures.map((feature) => (
              <li
                key={feature}
                className="flex items-center gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2 text-sm text-foreground"
              >
                <span className="h-1.5 w-1.5 rounded-full bg-indigo-600" />
                {feature}
              </li>
            ))}
          </ul>
          <div className="mt-6">
            <Link to="/discover">
              <Button variant="outline" size="sm">
                Back to product discovery
              </Button>
            </Link>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
