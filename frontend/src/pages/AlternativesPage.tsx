import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight } from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Card, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { LoadingState } from '@/components/common/LoadingState';
import { productService } from '@/services/productService';
import type { AlternativeGroup, Product } from '@/types';

export function AlternativesPage() {
  const [groups, setGroups] = useState<AlternativeGroup[]>([]);
  const [activeSlug, setActiveSlug] = useState<string | null>(null);
  const [alternatives, setAlternatives] = useState<Product[]>([]);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    productService
      .alternativesDirectory()
      .then((data) => {
        setGroups(data);
        if (data[0]) setActiveSlug(data[0].slug);
      })
      .finally(() => setIsLoading(false));
  }, []);

  useEffect(() => {
    if (!activeSlug) return;
    productService.productAlternatives(activeSlug).then(setAlternatives).catch(() => {});
  }, [activeSlug]);

  return (
    <div className="container py-10">
      <PageHeader
        title="Alternatives directory"
        description="Find modern, indie, and open-source alternatives to popular SaaS tools."
      />

      {isLoading ? (
        <div className="mt-8"><LoadingState rows={3} /></div>
      ) : (
        <div className="mt-8 grid gap-6 lg:grid-cols-12">
          <div className="space-y-2.5 lg:col-span-4">
            {groups.map((g) => (
              <button
                key={g.id}
                type="button"
                onClick={() => setActiveSlug(g.slug)}
                className={`w-full rounded-lg border p-4 text-left transition-colors ${
                  activeSlug === g.slug
                    ? 'border-indigo-400 bg-indigo-50/50'
                    : 'border-border bg-card hover:bg-secondary/40'
                }`}
              >
                <div className="flex items-center justify-between">
                  <span className="text-sm font-semibold text-navy-900">
                    Alternatives to {g.name}
                  </span>
                  <Badge variant="outline">{g.alternatives_count}</Badge>
                </div>
                <p className="mt-1 text-xs text-muted-foreground">{g.category_name}</p>
              </button>
            ))}
          </div>

          <div className="space-y-3 lg:col-span-8">
            {alternatives.map((alt) => (
              <Card key={alt.id}>
                <CardContent className="flex items-center justify-between gap-4 p-5">
                  <div>
                    <div className="flex items-center gap-2">
                      <h3 className="text-sm font-semibold text-navy-900">{alt.name}</h3>
                      <Badge variant="outline" className="capitalize">
                        {alt.pricing_model.replace('_', ' ')}
                      </Badge>
                    </div>
                    <p className="mt-1 text-sm text-muted-foreground">{alt.tagline}</p>
                  </div>
                  <Link
                    to={`/products/${alt.slug}`}
                    className="inline-flex shrink-0 items-center gap-1 text-xs font-medium text-indigo-700 hover:underline"
                  >
                    View <ArrowRight className="h-3.5 w-3.5" />
                  </Link>
                </CardContent>
              </Card>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
