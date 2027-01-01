import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Check, Copy, ExternalLink, Tag } from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { LoadingState } from '@/components/common/LoadingState';
import { ErrorState } from '@/components/common/ErrorState';
import { EmptyState } from '@/components/common/EmptyState';
import { apiClient } from '@/services/api/client';

interface DealItem {
  id: number;
  product_id: number;
  product_name: string;
  product_slug: string;
  title: string;
  description?: string | null;
  discount_label: string;
  coupon_code?: string | null;
  deal_url: string;
  expires_at?: string | null;
  claims_count: number;
}

export function DealsPage() {
  const [deals, setDeals] = useState<DealItem[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [copiedId, setCopiedId] = useState<number | null>(null);

  const load = async () => {
    setIsLoading(true);
    setError(null);
    try {
      const res = await apiClient.request<DealItem[]>('/deals');
      setDeals(res.data);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unable to load deals.');
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    void load();
  }, []);

  const copyCode = async (id: number, code: string) => {
    try {
      await navigator.clipboard.writeText(code);
      setCopiedId(id);
      setTimeout(() => setCopiedId(null), 2000);
    } catch {
      // Clipboard may be unavailable in restricted contexts
    }
  };

  return (
    <div className="container py-10">
      <PageHeader
        title="Deals & marketplace"
        description="Exclusive SaaS discounts, founder credits, and lifetime offers from LaunchGrow makers."
        action={
          <Link to="/launchpad">
            <Button variant="outline" size="sm">
              Launch a product
            </Button>
          </Link>
        }
      />

      <div className="mt-8">
        {isLoading && <LoadingState rows={3} />}
        {!isLoading && error && <ErrorState message={error} onRetry={load} />}
        {!isLoading && !error && deals.length === 0 && (
          <EmptyState
            title="No active deals right now"
            description="Check back soon or submit a deal for your product from your organization workspace."
          />
        )}
        {!isLoading && !error && deals.length > 0 && (
          <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            {deals.map((deal) => (
              <Card key={deal.id} className="flex flex-col justify-between">
                <CardContent className="flex h-full flex-col p-5">
                  <div className="flex items-start justify-between gap-2">
                    <Link
                      to={`/products/${deal.product_slug}`}
                      className="text-xs font-medium text-indigo-700 hover:underline"
                    >
                      {deal.product_name}
                    </Link>
                    <Badge variant="success" className="gap-1">
                      <Tag className="h-3 w-3" />
                      {deal.discount_label}
                    </Badge>
                  </div>
                  <h2 className="mt-2 text-base font-semibold text-navy-900">{deal.title}</h2>
                  {deal.description && (
                    <p className="mt-1.5 flex-1 text-sm text-muted-foreground">{deal.description}</p>
                  )}

                  {deal.coupon_code && (
                    <div className="mt-4 flex items-center justify-between rounded-md border border-dashed border-border bg-secondary/40 px-3 py-2 text-xs">
                      <span className="font-mono font-semibold text-navy-900">
                        {deal.coupon_code}
                      </span>
                      <button
                        type="button"
                        onClick={() => copyCode(deal.id, deal.coupon_code!)}
                        className="inline-flex items-center gap-1 font-medium text-indigo-700 hover:underline"
                      >
                        {copiedId === deal.id ? (
                          <>
                            <Check className="h-3.5 w-3.5" /> Copied
                          </>
                        ) : (
                          <>
                            <Copy className="h-3.5 w-3.5" /> Copy
                          </>
                        )}
                      </button>
                    </div>
                  )}

                  <div className="mt-4 flex items-center justify-between border-t border-border pt-3">
                    <span className="text-xs text-muted-foreground">
                      {deal.expires_at
                        ? `Ends ${new Date(deal.expires_at).toLocaleDateString()}`
                        : 'Ongoing offer'}
                    </span>
                    <a href={deal.deal_url} target="_blank" rel="noopener noreferrer">
                      <Button size="sm">
                        Claim deal
                        <ExternalLink className="h-3.5 w-3.5" />
                      </Button>
                    </a>
                  </div>
                </CardContent>
              </Card>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
