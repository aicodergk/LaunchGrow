import { useEffect, useState } from 'react';
import { PageHeader } from '@/components/common/PageHeader';
import { ProductCard } from '@/components/products/ProductCard';
import { LoadingState } from '@/components/common/LoadingState';
import { ErrorState } from '@/components/common/ErrorState';
import { productService } from '@/services/productService';
import type { Product, RankingPeriod } from '@/types';
import { cn } from '@/lib/utils';

const PERIODS: { value: RankingPeriod; label: string }[] = [
  { value: 'daily', label: 'Daily' },
  { value: 'weekly', label: 'Weekly' },
  { value: 'monthly', label: 'Monthly' },
  { value: 'yearly', label: 'Yearly' },
];

export function RankingsPage() {
  const [period, setPeriod] = useState<RankingPeriod>('daily');
  const [products, setProducts] = useState<Product[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadRankings = async (activePeriod: RankingPeriod) => {
    setIsLoading(true);
    setError(null);
    try {
      setProducts(await productService.rankings(activePeriod));
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unable to load rankings.');
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    void loadRankings(period);
  }, [period]);

  const handleUpvote = async (productId: number) => {
    try {
      const result = await productService.toggleUpvote(productId);
      setProducts((prev) =>
        prev.map((p) =>
          p.id === productId
            ? {
                ...p,
                has_upvoted: result.upvoted,
                upvotes_count: result.upvotes_count ?? p.upvotes_count + (result.upvoted ? 1 : -1),
              }
            : p
        )
      );
    } catch {
      // Handled gracefully
    }
  };

  return (
    <div className="container py-10">
      <PageHeader
        title="Launch rankings"
        description="Top SaaS products across daily, weekly, monthly, and yearly leaderboards."
        action={
          <div className="inline-flex rounded-md border border-border bg-secondary/50 p-1">
            {PERIODS.map((p) => (
              <button
                key={p.value}
                type="button"
                onClick={() => setPeriod(p.value)}
                className={cn(
                  'rounded px-3 py-1.5 text-xs font-medium transition-colors',
                  period === p.value
                    ? 'bg-background text-navy-900 shadow-subtle'
                    : 'text-muted-foreground hover:text-foreground'
                )}
              >
                {p.label}
              </button>
            ))}
          </div>
        }
      />

      <div className="mt-6">
        {isLoading && <LoadingState rows={5} />}
        {!isLoading && error && <ErrorState message={error} onRetry={() => loadRankings(period)} />}
        {!isLoading && !error && (
          <div className="space-y-3">
            {products.map((product, index) => (
              <ProductCard
                key={product.id}
                product={product}
                rank={index + 1}
                onUpvote={handleUpvote}
              />
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
