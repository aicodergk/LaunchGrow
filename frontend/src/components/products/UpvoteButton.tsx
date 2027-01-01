import { ChevronUp } from 'lucide-react';
import { cn, formatNumber } from '@/lib/utils';

interface UpvoteButtonProps {
  count: number;
  active?: boolean;
  onClick?: () => void;
  disabled?: boolean;
}

export function UpvoteButton({ count, active, onClick, disabled }: UpvoteButtonProps) {
  return (
    <button
      type="button"
      onClick={(e) => {
        e.preventDefault();
        e.stopPropagation();
        onClick?.();
      }}
      disabled={disabled}
      aria-pressed={active}
      aria-label={`Upvote (${count})`}
      className={cn(
        'flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-md border text-xs font-semibold transition-colors',
        active
          ? 'border-indigo-300 bg-indigo-50 text-indigo-700'
          : 'border-border bg-background text-foreground hover:border-indigo-200 hover:bg-secondary/60'
      )}
    >
      <ChevronUp className={cn('h-4 w-4 -mb-0.5', active && 'text-indigo-600')} />
      <span>{formatNumber(count)}</span>
    </button>
  );
}
