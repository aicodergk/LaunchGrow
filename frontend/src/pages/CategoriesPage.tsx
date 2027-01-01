import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight } from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Card, CardContent } from '@/components/ui/card';
import { LoadingState } from '@/components/common/LoadingState';
import { ErrorState } from '@/components/common/ErrorState';
import { categoryService } from '@/services/categoryService';
import type { Category } from '@/types';

export function CategoriesPage() {
  const [categories, setCategories] = useState<Category[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const load = async () => {
    setIsLoading(true);
    setError(null);
    try {
      setCategories(await categoryService.list());
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unable to load categories.');
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    void load();
  }, []);

  return (
    <div className="container py-10">
      <PageHeader
        title="Product categories"
        description="Explore SaaS launches organized by problem space and workflow."
      />

      <div className="mt-8">
        {isLoading && <LoadingState rows={3} />}
        {!isLoading && error && <ErrorState message={error} onRetry={load} />}
        {!isLoading && !error && (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {categories.map((cat) => (
              <Link key={cat.id} to={`/discover?category=${cat.slug}`}>
                <Card className="h-full transition-colors hover:border-slate-300">
                  <CardContent className="p-5">
                    <div className="flex items-center justify-between">
                      <h2 className="text-base font-semibold text-navy-900">{cat.name}</h2>
                      <span className="text-xs font-medium text-muted-foreground">
                        {cat.product_count} products
                      </span>
                    </div>
                    <p className="mt-2 text-sm text-muted-foreground">{cat.description}</p>
                    <span className="mt-4 inline-flex items-center gap-1 text-xs font-medium text-indigo-700">
                      Browse category <ArrowRight className="h-3.5 w-3.5" />
                    </span>
                  </CardContent>
                </Card>
              </Link>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
