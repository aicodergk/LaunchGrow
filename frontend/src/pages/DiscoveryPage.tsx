import { useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Search } from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { ProductCard } from '@/components/products/ProductCard';
import { LoadingState } from '@/components/common/LoadingState';
import { ErrorState } from '@/components/common/ErrorState';
import { EmptyState } from '@/components/common/EmptyState';
import { productService } from '@/services/productService';
import { categoryService } from '@/services/categoryService';
import type { Category, Product } from '@/types';
import { cn } from '@/lib/utils';

export function DiscoveryPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const activeCategory = searchParams.get('category') ?? '';
  const [query, setQuery] = useState(searchParams.get('q') ?? '');
  const [products, setProducts] = useState<Product[]>([]);
  const [categories, setCategories] = useState<Category[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const fetchProducts = async (cat: string, q: string) => {
    setIsLoading(true);
    setError(null);
    try {
      const data = await productService.list({ category: cat || undefined, q: q || undefined });
      setProducts(data);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to load products.');
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    categoryService.list().then(setCategories).catch(() => {});
  }, []);

  useEffect(() => {
    void fetchProducts(activeCategory, searchParams.get('q') ?? '');
  }, [activeCategory, searchParams]);

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    const next = new URLSearchParams(searchParams);
    if (query.trim()) {
      next.set('q', query.trim());
    } else {
      next.delete('q');
    }
    setSearchParams(next);
  };

  const selectCategory = (slug: string) => {
    const next = new URLSearchParams(searchParams);
    if (slug) {
      next.set('category', slug);
    } else {
      next.delete('category');
    }
    setSearchParams(next);
  };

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
        title="Discover products"
        description="Search and filter SaaS tools launched by makers on LaunchGrow."
      />

      <div className="mt-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <form onSubmit={handleSearch} className="flex w-full max-w-md gap-2">
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder="Search products, categories..."
              className="pl-9"
            />
          </div>
          <Button type="submit" variant="outline">
            Search
          </Button>
        </form>

        <div className="flex flex-wrap gap-1.5">
          <button
            type="button"
            onClick={() => selectCategory('')}
            className={cn(
              'rounded-md border px-3 py-1.5 text-xs font-medium transition-colors',
              activeCategory === ''
                ? 'border-navy-800 bg-navy-800 text-white'
                : 'border-border bg-background text-muted-foreground hover:text-foreground'
            )}
          >
            All
          </button>
          {categories.map((cat) => (
            <button
              key={cat.id}
              type="button"
              onClick={() => selectCategory(cat.slug)}
              className={cn(
                'rounded-md border px-3 py-1.5 text-xs font-medium transition-colors',
                activeCategory === cat.slug
                  ? 'border-navy-800 bg-navy-800 text-white'
                  : 'border-border bg-background text-muted-foreground hover:text-foreground'
              )}
            >
              {cat.name}
            </button>
          ))}
        </div>
      </div>

      <div className="mt-6">
        {isLoading && <LoadingState rows={4} />}
        {!isLoading && error && (
          <ErrorState
            message={error}
            onRetry={() => fetchProducts(activeCategory, searchParams.get('q') ?? '')}
          />
        )}
        {!isLoading && !error && products.length === 0 && (
          <EmptyState
            title="No matching products"
            description="Try clearing your search or selecting a different category."
            action={
              <Button variant="outline" size="sm" onClick={() => setSearchParams({})}>
                Clear filters
              </Button>
            }
          />
        )}
        {!isLoading && !error && products.length > 0 && (
          <div className="space-y-3">
            {products.map((product) => (
              <ProductCard key={product.id} product={product} onUpvote={handleUpvote} />
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
