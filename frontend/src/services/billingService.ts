import { apiClient } from './api/client';
import { tokenStorage } from './authService';

export interface SubscriptionPlan {
  id: number;
  slug: 'free' | 'pro' | 'business' | string;
  name: string;
  description: string;
  price_monthly_cents: number;
  price_yearly_cents: number;
  currency: string;
  max_products: number;
  max_team_members: number;
  featured_credits_monthly: number;
  features_json?: string[] | string;
}

export interface ActiveSubscription {
  id: number;
  plan_slug: string;
  plan_name: string;
  billing_cycle: 'monthly' | 'yearly';
  status: string;
  max_products: number;
  max_team_members: number;
  featured_credits_monthly: number;
  current_period_end?: string | null;
}

export interface PaymentRecord {
  id: number;
  amount_cents: number;
  currency: string;
  status: 'pending' | 'succeeded' | 'failed' | 'refunded';
  provider?: string | null;
  description?: string | null;
  paid_at?: string | null;
  created_at: string;
}

export interface RefundRecord {
  id: number;
  payment_id: number;
  provider_refund_id: string;
  amount_cents: number;
  currency: string;
  reason?: string | null;
  status: string;
  created_at: string;
}

export interface RazorpayOrderResponse {
  order_id: string;
  amount: number;
  currency: string;
  key_id: string;
  plan_name: string;
  billing_cycle: 'monthly' | 'yearly';
}

export const billingService = {
  async listPlans(): Promise<SubscriptionPlan[]> {
    const res = await apiClient.request<SubscriptionPlan[]>('/plans');
    return res.data;
  },

  async currentSubscription(): Promise<ActiveSubscription | null> {
    const res = await apiClient.request<ActiveSubscription | null>('/tenant/subscription', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async listPayments(): Promise<PaymentRecord[]> {
    const res = await apiClient.request<PaymentRecord[]>('/tenant/payments', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async listRefunds(): Promise<RefundRecord[]> {
    const res = await apiClient.request<RefundRecord[]>('/tenant/refunds', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async createRazorpayOrder(
    planSlug: string,
    billingCycle: 'monthly' | 'yearly'
  ): Promise<RazorpayOrderResponse> {
    const res = await apiClient.request<RazorpayOrderResponse>('/tenant/billing/razorpay/order', {
      method: 'POST',
      body: { plan_slug: planSlug, billing_cycle: billingCycle },
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async verifyRazorpayPayment(payload: {
    razorpay_order_id: string;
    razorpay_payment_id: string;
    razorpay_signature: string;
  }): Promise<{ verified: boolean; subscription_id?: number; status?: string }> {
    const res = await apiClient.request<{ verified: boolean; subscription_id?: number; status?: string }>(
      '/tenant/billing/razorpay/verify',
      {
        method: 'POST',
        body: payload,
        authToken: tokenStorage.get(),
      }
    );
    return res.data;
  },
};
