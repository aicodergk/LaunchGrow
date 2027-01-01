import { useEffect, useState } from 'react';
import { Check, CreditCard, ShieldCheck } from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { isMockMode } from '@/services/api/client';
import {
  billingService,
  type ActiveSubscription,
  type PaymentRecord,
  type RefundRecord,
  type SubscriptionPlan,
} from '@/services/billingService';
import { cn } from '@/lib/utils';

declare global {
  interface Window {
    Razorpay?: new (options: Record<string, unknown>) => { open: () => void };
  }
}

function formatMoney(cents: number, currency = 'INR') {
  return new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency,
    maximumFractionDigits: 0,
  }).format(cents / 100);
}

export function BillingPage() {
  const [plans, setPlans] = useState<SubscriptionPlan[]>([]);
  const [subscription, setSubscription] = useState<ActiveSubscription | null>(null);
  const [payments, setPayments] = useState<PaymentRecord[]>([]);
  const [refunds, setRefunds] = useState<RefundRecord[]>([]);
  const [cycle, setCycle] = useState<'monthly' | 'yearly'>('monthly');
  const [statusMessage, setStatusMessage] = useState<string | null>(null);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [processingSlug, setProcessingSlug] = useState<string | null>(null);

  const load = async () => {
    const [planList, sub, payList, refList] = await Promise.all([
      billingService.listPlans(),
      billingService.currentSubscription(),
      billingService.listPayments(),
      billingService.listRefunds(),
    ]);
    setPlans(planList);
    setSubscription(sub);
    setPayments(payList);
    setRefunds(refList);
  };

  useEffect(() => {
    void load();
  }, []);

  const handleUpgrade = async (plan: SubscriptionPlan) => {
    if (plan.slug === 'free') return;
    setErrorMessage(null);
    setStatusMessage(null);
    setProcessingSlug(plan.slug);

    try {
      const order = await billingService.createRazorpayOrder(plan.slug, cycle);

      if (isMockMode || !window.Razorpay) {
        // In mock preview mode, simulate the server-side verification handshake
        const verify = await billingService.verifyRazorpayPayment({
          razorpay_order_id: order.order_id,
          razorpay_payment_id: `pay_mock_${Date.now()}`,
          razorpay_signature: 'mock_signature_verified_on_backend',
        });
        if (verify.verified) {
          setStatusMessage(
            `Preview: "${plan.name}" (${cycle}) order created and verified via backend contract.`
          );
          await load();
        }
        return;
      }

      const checkout = new window.Razorpay({
        key: order.key_id,
        amount: order.amount,
        currency: order.currency,
        name: 'LaunchGrow',
        description: `${order.plan_name} (${cycle}) subscription`,
        order_id: order.order_id,
        handler: async (resp: {
          razorpay_order_id: string;
          razorpay_payment_id: string;
          razorpay_signature: string;
        }) => {
          try {
            await billingService.verifyRazorpayPayment(resp);
            setStatusMessage(`Payment verified on server. "${plan.name}" plan is now active.`);
            await load();
          } catch (err) {
            setErrorMessage(
              err instanceof Error ? err.message : 'Server-side payment verification failed.'
            );
          }
        },
        theme: { color: '#1E1B4B' },
      });
      checkout.open();
    } catch (err) {
      setErrorMessage(err instanceof Error ? err.message : 'Unable to start Razorpay checkout.');
    } finally {
      setProcessingSlug(null);
    }
  };

  return (
    <div className="space-y-6">
      <PageHeader
        title="Subscription & billing"
        description="Manage your LaunchGrow plan, Razorpay payments, and refund history."
        action={
          <div className="inline-flex rounded-md border border-border bg-secondary/50 p-1">
            {(['monthly', 'yearly'] as const).map((c) => (
              <button
                key={c}
                type="button"
                onClick={() => setCycle(c)}
                className={cn(
                  'rounded px-3 py-1.5 text-xs font-medium capitalize transition-colors',
                  cycle === c
                    ? 'bg-background text-navy-900 shadow-subtle'
                    : 'text-muted-foreground hover:text-foreground'
                )}
              >
                {c}
              </button>
            ))}
          </div>
        }
      />

      {statusMessage && (
        <div className="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
          {statusMessage}
        </div>
      )}
      {errorMessage && (
        <div className="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-destructive">
          {errorMessage}
        </div>
      )}

      {/* Plans Grid */}
      <div className="grid gap-4 lg:grid-cols-3">
        {plans.map((plan) => {
          const price = cycle === 'yearly' ? plan.price_yearly_cents : plan.price_monthly_cents;
          const isCurrent = subscription?.plan_slug === plan.slug;
          const features = Array.isArray(plan.features_json)
            ? plan.features_json
            : typeof plan.features_json === 'string'
              ? (JSON.parse(plan.features_json) as string[])
              : [];

          return (
            <Card key={plan.id} className={cn(isCurrent && 'border-indigo-400')}>
              <CardHeader>
                <div className="flex items-center justify-between">
                  <CardTitle className="text-lg">{plan.name}</CardTitle>
                  {isCurrent && <Badge variant="accent">Current plan</Badge>}
                </div>
                <CardDescription>{plan.description}</CardDescription>
              </CardHeader>
              <CardContent className="space-y-4">
                <div>
                  <span className="text-3xl font-semibold text-navy-900">
                    {price === 0 ? 'Free' : formatMoney(price, plan.currency)}
                  </span>
                  {price > 0 && (
                    <span className="text-xs text-muted-foreground"> / {cycle === 'yearly' ? 'yr' : 'mo'}</span>
                  )}
                </div>

                <div className="space-y-1.5 text-xs text-muted-foreground border-t border-border pt-3">
                  <p>Max products: <span className="font-semibold text-foreground">{plan.max_products}</span></p>
                  <p>Max team members: <span className="font-semibold text-foreground">{plan.max_team_members}</span></p>
                  <p>Featured credits/mo: <span className="font-semibold text-foreground">{plan.featured_credits_monthly}</span></p>
                </div>

                <ul className="space-y-1.5 text-sm">
                  {features.map((feat) => (
                    <li key={feat} className="flex items-center gap-2 text-muted-foreground">
                      <Check className="h-3.5 w-3.5 shrink-0 text-indigo-600" />
                      <span>{feat}</span>
                    </li>
                  ))}
                </ul>

                <Button
                  className="w-full"
                  variant={isCurrent ? 'outline' : 'default'}
                  disabled={isCurrent || plan.slug === 'free' || processingSlug === plan.slug}
                  onClick={() => handleUpgrade(plan)}
                >
                  {isCurrent
                    ? 'Active'
                    : plan.slug === 'free'
                      ? 'Included'
                      : processingSlug === plan.slug
                        ? 'Creating order...'
                        : `Upgrade to ${plan.name}`}
                </Button>
              </CardContent>
            </Card>
          );
        })}
      </div>

      <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
        <ShieldCheck className="h-4 w-4 text-indigo-600" />
        Razorpay orders are created and signatures verified strictly on the PHP backend. Secret keys never touch the browser.
      </p>

      {/* Payments & Refunds */}
      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2 text-base">
              <CreditCard className="h-4 w-4 text-indigo-600" />
              Payment history
            </CardTitle>
          </CardHeader>
          <CardContent className="space-y-2">
            {payments.length === 0 ? (
              <p className="text-sm text-muted-foreground">No payments recorded yet.</p>
            ) : (
              payments.map((p) => (
                <div key={p.id} className="flex items-center justify-between rounded-md border border-border p-3 text-sm">
                  <div>
                    <p className="font-medium text-navy-900">{p.description ?? 'Subscription payment'}</p>
                    <p className="text-xs text-muted-foreground">
                      {new Date(p.created_at).toLocaleDateString()} · {p.provider ?? 'razorpay'}
                    </p>
                  </div>
                  <div className="text-right">
                    <p className="font-semibold text-navy-900">{formatMoney(p.amount_cents, p.currency)}</p>
                    <Badge variant={p.status === 'succeeded' ? 'success' : 'outline'}>{p.status}</Badge>
                  </div>
                </div>
              ))
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">Refund records</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2">
            {refunds.length === 0 ? (
              <p className="text-sm text-muted-foreground">No refunds recorded.</p>
            ) : (
              refunds.map((r) => (
                <div key={r.id} className="flex items-center justify-between rounded-md border border-border p-3 text-sm">
                  <div>
                    <p className="font-medium text-navy-900">{r.provider_refund_id}</p>
                    <p className="text-xs text-muted-foreground">{r.reason ?? 'Webhook refund processed'}</p>
                  </div>
                  <div className="text-right">
                    <p className="font-semibold">{formatMoney(r.amount_cents, r.currency)}</p>
                    <Badge variant="outline">{r.status}</Badge>
                  </div>
                </div>
              ))
            )}
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
