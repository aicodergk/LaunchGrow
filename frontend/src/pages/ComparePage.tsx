import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Star } from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { LoadingState } from '@/components/common/LoadingState';
import { productService } from '@/services/productService';
import type { Product } from '@/types';
import { cn } from '@/lib/utils';

export function ComparePage() {
  const [catalog, setCatalog] = useState<Product[]>([]);
  const [selectedSlugs, setSelectedSlugs] = useState<string[]>([]);
  const [compared, setCompared] = useState<Product[]>([]);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    productService
      .list()
      .then((items) => {
        setCatalog(items);
        if (items.length >= 2) {
          setSelectedSlugs([items[0].slug, items[1].slug]);
        }
      })
      .finally(() => setIsLoading(false));
  }, []);

  useEffect(() => {
    if (selectedSlugs.length === 0) {
      setCompared([]);
      return;
    }
    productService.compare(selectedSlugs).then(setCompared).catch(() => {});
  }, [selectedSlugs]);

  const toggleSlug = (slug: string) => {
    setSelectedSlugs((prev) => {
      if (prev.includes(slug)) return prev.filter((s) => s !== slug);
      if (prev.length >= 3) return prev;
      return [...prev, slug];
    });
  };

  return (
    <div className="container py-10">
      <PageHeader
        title="Compare products"
        description="Select up to 3 SaaS products to compare pricing, ratings, features, and community traction side by side."
      />

      <div className="mt-6 flex flex-wrap gap-2">
        {catalog.map((item) => {
          const active = selectedSlugs.includes(item.slug);
          return (
            <button
              key={item.id}
              type="button"
              onClick={() => toggleSlug(item.slug)}
              className={cn(
                'rounded-md border px-3 py-1.5 text-xs font-medium transition-colors',
                active
                  ? 'border-navy-800 bg-navy-800 text-white'
                  : 'border-border bg-background text-muted-foreground hover:text-foreground'
              )}
            >
              {item.name}
            </button>
          );
        })}
      </div>

      <div className="mt-8">
        {isLoading ? (
          <LoadingState rows={3} />
        ) : compared.length === 0 ? (
          <Card>
            <CardContent className="py-12 text-center text-sm text-muted-foreground">
              Select at least one product above to view comparison details.
            </CardContent>
          </Card>
        ) : (
          <div className="overflow-x-auto rounded-lg border border-border bg-card">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-border bg-secondary/40">
                <tr>
                  <th className="w-44 px-4 py-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                    Attribute
                  </th>
                  {compared.map((p) => (
                    <th key={p.id} className="min-w-[200px] px-4 py-3 font-semibold text-navy-900">
                      <Link to={`/products/${p.slug}`} className="hover:text-indigo-700">
                        {p.name}
                      </Link>
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-border">
                <tr>
                  <td className="px-4 py-3 font-medium text-muted-foreground">Category</td>
                  {compared.map((p) => (
                    <td key={p.id} className="px-4 py-3">{p.category_name}</td>
                  ))}
                </tr>
                <tr>
                  <td className="px-4 py-3 font-medium text-muted-foreground">Pricing</td>
                  {compared.map((p) => (
                    <td key={p.id} className="px-4 py-3">
                      <Badge variant="outline" className="capitalize">
                        {p.pricing_model.replace('_', ' ')}
                      </Badge>
                    </td>
                  ))}
                </tr>
                <tr>
                  <td className="px-4 py-3 font-medium text-muted-foreground">Upvotes</td>
                  {compared.map((p) => (
                    <td key={p.id} className="px-4 py-3 font-semibold text-navy-900">
                      {p.upvotes_count}
                    </td>
                  ))}
                </tr>
                <tr>
                  <td className="px-4 py-3 font-medium text-muted-foreground">Rating</td>
                  {compared.map((p) => (
                    <td key={p.id} className="px-4 py-3">
                      <span className="inline-flex items-center gap-1 font-medium">
                        <Star className="h-3.5 w-3.5 fill-amber-400 text-amber-400" />
                        {p.average_rating ? p.average_rating.toFixed(1) : '—'}
                      </span>
                    </td>
                  ))}
                </tr>
                <tr>
                  <td className="px-4 py-3 font-medium text-muted-foreground align-top">Key features</td>
                  {compared.map((p) => (
                    <td key={p.id} className="px-4 py-3 align-top">
                      <ul className="space-y-1 text-xs text-muted-foreground">
                        {(p.features ?? []).map((f, idx) => (
                          <li key={idx}>• {f.title}</li>
                        ))}
                      </ul>
                    </td>
                  ))}
                </tr>
                <tr>
                  <td className="px-4 py-3 font-medium text-muted-foreground">Tags</td>
                  {compared.map((p) => (
                    <td key={p.id} className="px-4 py-3">
                      <div className="flex flex-wrap gap-1">
                        {(p.tags ?? []).map((t) => (
                          <Badge key={t.id} variant="secondary">{t.name}</Badge>
                        ))}
                      </div>
                    </td>
                  ))}
                </tr>
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
