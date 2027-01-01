import { Link } from 'react-router-dom';
import { MessageSquare } from 'lucide-react';
import type { Product } from '@/types';
import { Badge } from '@/components/ui/badge';
import { UpvoteButton } from './UpvoteButton';

interface ProductCardProps {
  product: Product;
  rank?: number;
  onUpvote?: (productId: number) => void;
}

const PRICING_LABELS: Record<Product['pricing_model'], string> = {
  free: 'Free',
  freemium: 'Freemium',
  paid: 'Paid',
  open_source: 'Open Source',
};

export function ProductCard({ product, rank, onUpvote }: ProductCardProps) {
  const initials = product.name.slice(0, 2).toUpperCase();

  return (
    <div className="group flex items-center justify-between gap-4 rounded-lg border border-border bg-card p-4 transition-colors hover:border-slate-300">
      <Link to={`/products/${product.slug}`} className="flex min-w-0 flex-1 items-center gap-3.5">
        {rank !== undefined && (
          <span className="w-5 shrink-0 text-center text-xs font-semibold text-muted-foreground">
            {rank}
          </span>
        )}
        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-md border border-border bg-secondary text-sm font-semibold text-navy-800">
          {initials}
        </div>
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <h3 className="truncate text-sm font-semibold text-navy-900 group-hover:text-indigo-700">
              {product.name}
            </h3>
            <Badge variant="outline" className="hidden sm:inline-flex">
              {PRICING_LABELS[product.pricing_model]}
            </Badge>
            {(product.badges ?? []).slice(0, 1).map((b) => (
              <Badge key={b.code} variant="success" className="hidden sm:inline-flex">
                {b.label}
              </Badge>
            ))}
          </div>
          <p className="mt-0.5 truncate text-sm text-muted-foreground">{product.tagline}</p>
          <div className="mt-1.5 flex items-center gap-3 text-xs text-muted-foreground">
            <span>{product.category_name}</span>
            <span className="inline-flex items-center gap-1">
              <MessageSquare className="h-3.5 w-3.5" />
              {product.comments_count}
            </span>
          </div>
        </div>
      </Link>
      <UpvoteButton
        count={product.upvotes_count}
        active={product.has_upvoted}
        onClick={() => onUpvote?.(product.id)}
      />
    </div>
  );
}
