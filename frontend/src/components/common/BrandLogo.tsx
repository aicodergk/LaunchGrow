import { Rocket } from 'lucide-react';
import { cn } from '@/lib/utils';

export function BrandLogo({ className }: { className?: string }) {
  return (
    <span className={cn('inline-flex items-center gap-2 font-semibold tracking-tight text-navy-900', className)}>
      <span className="inline-flex h-7 w-7 items-center justify-center rounded-md bg-navy-800 text-white">
        <Rocket className="h-4 w-4" />
      </span>
      <span className="text-[15px]">LaunchGrow</span>
    </span>
  );
}
