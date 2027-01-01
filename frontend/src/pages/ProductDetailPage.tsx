import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, Award, Bookmark, ExternalLink, MessageSquare, Star } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { UpvoteButton } from '@/components/products/UpvoteButton';
import { LoadingState } from '@/components/common/LoadingState';
import { ErrorState } from '@/components/common/ErrorState';
import { productService } from '@/services/productService';
import type { Product, Review } from '@/types';
import { cn } from '@/lib/utils';

export function ProductDetailPage() {
  const { slug = '' } = useParams();
  const [product, setProduct] = useState<Product | null>(null);
  const [reviews, setReviews] = useState<Review[]>([]);
  const [alternatives, setAlternatives] = useState<Product[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  // Review form state
  const [rating, setRating] = useState(5);
  const [reviewTitle, setReviewTitle] = useState('');
  const [reviewBody, setReviewBody] = useState('');
  const [reviewSubmitting, setReviewSubmitting] = useState(false);

  const load = async () => {
    setIsLoading(true);
    setError(null);
    try {
      const data = await productService.getBySlug(slug);
      setProduct(data);
      const [reviewList, altList] = await Promise.all([
        productService.listReviews(data.id),
        productService.productAlternatives(slug),
      ]);
      setReviews(reviewList);
      setAlternatives(altList.slice(0, 3));
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Product not found.');
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    void load();
  }, [slug]);

  const handleUpvote = async () => {
    if (!product) return;
    try {
      const result = await productService.toggleUpvote(product.id);
      setProduct({
        ...product,
        has_upvoted: result.upvoted,
        upvotes_count: result.upvotes_count ?? product.upvotes_count + (result.upvoted ? 1 : -1),
      });
    } catch {
      // Gracefully ignore when unauthenticated
    }
  };

  const handleBookmark = async () => {
    if (!product) return;
    try {
      const result = await productService.toggleBookmark(product.id);
      setProduct({ ...product, is_bookmarked: result.bookmarked });
    } catch {
      // Gracefully ignore
    }
  };

  const handleReviewSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!product || !reviewTitle.trim() || !reviewBody.trim()) return;
    setReviewSubmitting(true);
    try {
      await productService.submitReview(product.id, {
        rating,
        title: reviewTitle.trim(),
        body: reviewBody.trim(),
      });
      setReviews(await productService.listReviews(product.id));
      setReviewTitle('');
      setReviewBody('');
      setRating(5);
    } finally {
      setReviewSubmitting(false);
    }
  };

  if (isLoading) {
    return (
      <div className="container py-10">
        <LoadingState rows={2} />
      </div>
    );
  }

  if (error || !product) {
    return (
      <div className="container py-10">
        <ErrorState message={error ?? 'Product not found.'} onRetry={load} />
      </div>
    );
  }

  return (
    <div className="container py-10">
      <Link
        to="/discover"
        className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
      >
        <ArrowLeft className="h-4 w-4" />
        Back to discovery
      </Link>

      <div className="mt-6 flex flex-col gap-6 rounded-lg border border-border bg-card p-6 sm:flex-row sm:items-start sm:justify-between">
        <div className="flex items-start gap-4">
          <div className="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg border border-border bg-secondary text-lg font-semibold text-navy-800">
            {product.name.slice(0, 2).toUpperCase()}
          </div>
          <div>
            <div className="flex flex-wrap items-center gap-2">
              <h1 className="text-2xl font-semibold tracking-tight text-navy-900">
                {product.name}
              </h1>
              <Badge variant="accent">{product.category_name}</Badge>
              {(product.badges ?? []).map((b) => (
                <Badge key={b.code} variant="success" className="gap-1">
                  <Award className="h-3 w-3" />
                  {b.label}
                </Badge>
              ))}
            </div>
            <p className="mt-1.5 max-w-2xl text-sm text-muted-foreground">{product.tagline}</p>
            <div className="mt-3 flex flex-wrap items-center gap-4 text-xs text-muted-foreground">
              <span>
                By{' '}
                <Link
                  to={`/makers/${product.maker_username}`}
                  className="font-medium text-foreground hover:underline"
                >
                  {product.maker_name}
                </Link>
              </span>
              <span className="inline-flex items-center gap-1">
                <Star className="h-3.5 w-3.5 fill-amber-400 text-amber-400" />
                {product.average_rating ? product.average_rating.toFixed(1) : 'New'} ({reviews.length} reviews)
              </span>
              <span className="inline-flex items-center gap-1">
                <MessageSquare className="h-3.5 w-3.5" />
                {product.comments_count} comments
              </span>
            </div>
          </div>
        </div>

        <div className="flex items-center gap-2.5">
          <Button
            variant="outline"
            size="icon"
            onClick={handleBookmark}
            aria-label="Bookmark product"
            className={cn(product.is_bookmarked && 'border-indigo-300 bg-indigo-50 text-indigo-700')}
          >
            <Bookmark className={cn('h-4 w-4', product.is_bookmarked && 'fill-indigo-600')} />
          </Button>
          <UpvoteButton
            count={product.upvotes_count}
            active={product.has_upvoted}
            onClick={handleUpvote}
          />
          <a href={product.website_url} target="_blank" rel="noopener noreferrer">
            <Button>
              Visit website
              <ExternalLink className="h-4 w-4" />
            </Button>
          </a>
        </div>
      </div>

      <div className="mt-6 grid gap-6 lg:grid-cols-12">
        <div className="space-y-6 lg:col-span-8">
          <Card>
            <CardContent className="p-6">
              <h2 className="text-base font-semibold text-navy-900">About {product.name}</h2>
              <p className="mt-3 whitespace-pre-line text-sm leading-relaxed text-muted-foreground">
                {product.description ?? product.tagline}
              </p>

              {(product.tags ?? []).length > 0 && (
                <div className="mt-5 flex flex-wrap gap-1.5 border-t border-border pt-4">
                  {(product.tags ?? []).map((t) => (
                    <Badge key={t.id} variant="secondary">{t.name}</Badge>
                  ))}
                </div>
              )}
            </CardContent>
          </Card>

          {(product.features ?? []).length > 0 && (
            <Card>
              <CardHeader>
                <CardTitle>Key features</CardTitle>
              </CardHeader>
              <CardContent className="grid gap-3 sm:grid-cols-2">
                {(product.features ?? []).map((f, idx) => (
                  <div key={idx} className="rounded-md border border-border bg-secondary/25 p-3.5">
                    <h3 className="text-sm font-semibold text-navy-900">{f.title}</h3>
                    {f.description && (
                      <p className="mt-1 text-xs text-muted-foreground">{f.description}</p>
                    )}
                  </div>
                ))}
              </CardContent>
            </Card>
          )}

          {/* Reviews */}
          <Card>
            <CardHeader>
              <CardTitle>Reviews &amp; ratings</CardTitle>
            </CardHeader>
            <CardContent className="space-y-6">
              <form onSubmit={handleReviewSubmit} className="space-y-3 rounded-md border border-border bg-secondary/25 p-4">
                <div className="flex items-center gap-1">
                  {[1, 2, 3, 4, 5].map((star) => (
                    <button
                      key={star}
                      type="button"
                      onClick={() => setRating(star)}
                      aria-label={`Rate ${star} stars`}
                    >
                      <Star
                        className={cn(
                          'h-5 w-5',
                          star <= rating ? 'fill-amber-400 text-amber-400' : 'text-slate-300'
                        )}
                      />
                    </button>
                  ))}
                </div>
                <Input
                  value={reviewTitle}
                  onChange={(e) => setReviewTitle(e.target.value)}
                  placeholder="Review headline"
                  required
                />
                <textarea
                  rows={2}
                  value={reviewBody}
                  onChange={(e) => setReviewBody(e.target.value)}
                  placeholder="Share your honest experience with this product..."
                  className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                  required
                />
                <Button type="submit" size="sm" disabled={reviewSubmitting}>
                  {reviewSubmitting ? 'Posting...' : 'Post review'}
                </Button>
              </form>

              <div className="space-y-4">
                {reviews.length === 0 ? (
                  <p className="text-sm text-muted-foreground">No reviews yet. Be the first to review {product.name}.</p>
                ) : (
                  reviews.map((r) => (
                    <div key={r.id} className="border-t border-border pt-4 first:border-t-0 first:pt-0">
                      <div className="flex items-center justify-between">
                        <span className="text-sm font-semibold text-navy-900">{r.title}</span>
                        <span className="inline-flex items-center gap-1 text-xs font-medium text-amber-600">
                          <Star className="h-3.5 w-3.5 fill-amber-400 text-amber-400" />
                          {r.rating}.0
                        </span>
                      </div>
                      <p className="mt-1 text-sm text-muted-foreground">{r.body}</p>
                      <p className="mt-1.5 text-xs text-muted-foreground">By {r.author_name}</p>
                    </div>
                  ))
                )}
              </div>
            </CardContent>
          </Card>
        </div>

        <aside className="space-y-6 lg:col-span-4">
          <Card>
            <CardContent className="space-y-3 p-5 text-sm">
              <h3 className="font-semibold text-navy-900">Product info</h3>
              <div className="flex justify-between border-t border-border pt-3">
                <span className="text-muted-foreground">Pricing</span>
                <span className="font-medium capitalize">
                  {product.pricing_model.replace('_', ' ')}
                </span>
              </div>
              <div className="flex justify-between border-t border-border pt-3">
                <span className="text-muted-foreground">Category</span>
                <span className="font-medium">{product.category_name}</span>
              </div>
              {product.launch_option && (
                <div className="flex justify-between border-t border-border pt-3">
                  <span className="text-muted-foreground">Launch tier</span>
                  <span className="font-medium capitalize">
                    {product.launch_option.replace(/_/g, ' ')}
                  </span>
                </div>
              )}
              <div className="pt-2">
                <Link to="/compare">
                  <Button variant="outline" size="sm" className="w-full">
                    Compare with other tools
                  </Button>
                </Link>
              </div>
            </CardContent>
          </Card>

          {alternatives.length > 0 && (
            <Card>
              <CardContent className="p-5">
                <h3 className="text-sm font-semibold text-navy-900">Alternatives</h3>
                <div className="mt-3 space-y-2.5">
                  {alternatives.map((alt) => (
                    <Link
                      key={alt.id}
                      to={`/products/${alt.slug}`}
                      className="block rounded-md border border-border p-2.5 transition-colors hover:bg-secondary/50"
                    >
                      <p className="text-sm font-medium text-navy-900">{alt.name}</p>
                      <p className="truncate text-xs text-muted-foreground">{alt.tagline}</p>
                    </Link>
                  ))}
                </div>
              </CardContent>
            </Card>
          )}
        </aside>
      </div>
    </div>
  );
}
