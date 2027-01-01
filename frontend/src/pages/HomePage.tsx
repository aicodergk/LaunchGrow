import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, CheckCircle2, Layers, Rocket, Users } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { ProductCard } from '@/components/products/ProductCard';
import { LoadingState } from '@/components/common/LoadingState';
import { ErrorState } from '@/components/common/ErrorState';
import { productService } from '@/services/productService';
import { categoryService } from '@/services/categoryService';
import type { Category, Product } from '@/types';

export function HomePage() {
  const [products, setProducts] = useState<Product[]>([]);
  const [categories, setCategories] = useState<Category[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [productList, categoryList] = await Promise.all([
        productService.rankings('daily'),
        categoryService.list(),
      ]);
      setProducts(productList.slice(0, 5));
      setCategories(categoryList.slice(0, 6));
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unable to load launch feed.');
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    void loadData();
  }, []);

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
      // Unauthenticated users can still browse; upvote errors handled cleanly in later milestone
    }
  };

  return (
    <div>
      {/* Hero */}
      <section className="border-b border-border bg-background">
        <div className="container py-16 lg:py-20">
          <div className="mx-auto max-w-3xl text-center">
            <Badge variant="accent" className="mb-4">
              Multi-tenant SaaS launchpad &amp; community
            </Badge>
            <h1 className="text-4xl font-semibold tracking-tight text-navy-900 sm:text-5xl">
              Launch. Get Seen. Grow.
            </h1>
            <p className="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-muted-foreground sm:text-lg">
              The curated launchpad where software makers ship new releases, collect honest
              feedback, and build compounding distribution with early adopters.
            </p>
            <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
              <Link to="/launchpad">
                <Button size="lg">
                  <Rocket className="h-4 w-4" />
                  Launch your product
                </Button>
              </Link>
              <Link to="/discover">
                <Button variant="outline" size="lg">
                  Explore products
                  <ArrowRight className="h-4 w-4" />
                </Button>
              </Link>
            </div>
          </div>
        </div>
      </section>

      {/* Main Feed + Sidebar */}
      <section className="container py-12">
        <div className="grid gap-10 lg:grid-cols-12">
          <div className="lg:col-span-8">
            <div className="mb-5 flex items-center justify-between">
              <div>
                <h2 className="text-lg font-semibold tracking-tight text-navy-900">
                  Top launches today
                </h2>
                <p className="text-sm text-muted-foreground">
                  Ranked by community upvotes and discussion activity.
                </p>
              </div>
              <Link
                to="/rankings"
                className="text-sm font-medium text-indigo-700 hover:underline"
              >
                View all rankings
              </Link>
            </div>

            {isLoading && <LoadingState rows={4} />}
            {!isLoading && error && <ErrorState message={error} onRetry={loadData} />}
            {!isLoading && !error && (
              <div className="space-y-3">
                {products.map((product, idx) => (
                  <ProductCard
                    key={product.id}
                    product={product}
                    rank={idx + 1}
                    onUpvote={handleUpvote}
                  />
                ))}
              </div>
            )}
          </div>

          <aside className="space-y-6 lg:col-span-4">
            <Card>
              <CardContent className="p-5">
                <h3 className="text-sm font-semibold text-navy-900">Browse categories</h3>
                <div className="mt-3 space-y-1.5">
                  {categories.map((cat) => (
                    <Link
                      key={cat.id}
                      to={`/discover?category=${cat.slug}`}
                      className="flex items-center justify-between rounded-md px-2.5 py-2 text-sm text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
                    >
                      <span>{cat.name}</span>
                      <span className="text-xs">{cat.product_count}</span>
                    </Link>
                  ))}
                </div>
                <Link
                  to="/categories"
                  className="mt-3 inline-flex items-center gap-1 text-xs font-medium text-indigo-700 hover:underline"
                >
                  All categories <ArrowRight className="h-3.5 w-3.5" />
                </Link>
              </CardContent>
            </Card>

            <Card className="bg-secondary/40">
              <CardContent className="p-5">
                <h3 className="text-sm font-semibold text-navy-900">Ready to ship?</h3>
                <p className="mt-1.5 text-sm text-muted-foreground">
                  Create a maker profile or organization workspace to schedule your next launch.
                </p>
                <div className="mt-4 flex flex-col gap-2">
                  <Link to="/register">
                    <Button className="w-full" size="sm">
                      Create free account
                    </Button>
                  </Link>
                  <Link to="/deals">
                    <Button variant="outline" className="w-full" size="sm">
                      Browse SaaS deals
                    </Button>
                  </Link>
                </div>
              </CardContent>
            </Card>
          </aside>
        </div>
      </section>

      {/* Value Pillars */}
      <section className="border-t border-border bg-secondary/25">
        <div className="container py-14">
          <div className="grid gap-6 md:grid-cols-3">
            <div className="rounded-lg border border-border bg-background p-5">
              <Layers className="h-5 w-5 text-indigo-600" />
              <h3 className="mt-3 text-sm font-semibold text-navy-900">Structured launches</h3>
              <p className="mt-1.5 text-sm text-muted-foreground">
                Schedule launches, track daily to yearly rankings, and compare products side by
                side.
              </p>
            </div>
            <div className="rounded-lg border border-border bg-background p-5">
              <Users className="h-5 w-5 text-indigo-600" />
              <h3 className="mt-3 text-sm font-semibold text-navy-900">Multi-tenant workspaces</h3>
              <p className="mt-1.5 text-sm text-muted-foreground">
                Manage multiple products, team members, and billing inside dedicated organization
                workspaces.
              </p>
            </div>
            <div className="rounded-lg border border-border bg-background p-5">
              <CheckCircle2 className="h-5 w-5 text-indigo-600" />
              <h3 className="mt-3 text-sm font-semibold text-navy-900">Built for reliability</h3>
              <p className="mt-1.5 text-sm text-muted-foreground">
                Powered by a clean React 19 frontend and a decoupled PHP 8.4 Slim REST API with
                MySQL.
              </p>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}
