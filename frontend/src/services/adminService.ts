import { apiClient } from './api/client';
import { tokenStorage } from './authService';

export interface AdminOverviewMetrics {
  users_count: number;
  organizations_count: number;
  products_count: number;
  launches_count: number;
  pending_launches_count: number;
  votes_count: number;
  reviews_count: number;
  active_subscriptions_count: number;
  payments_count: number;
  gross_revenue_cents: number;
  refunded_cents: number;
  net_revenue_cents: number;
  mrr_cents: number;
  categories_count: number;
  active_deals_count: number;
  discussions_count: number;
  open_reports_count: number;
}

export interface AdminUserRow {
  id: number;
  name: string;
  username: string;
  email: string;
  is_super_admin: number;
  status: string;
  created_at: string;
}

export interface AdminOrgRow {
  id: number;
  name: string;
  slug: string;
  owner_email: string;
  members_count: number;
  products_count: number;
  status: string;
}

export interface AdminReportRow {
  id: number;
  entity_type: string;
  entity_id: number;
  reason: string;
  status: string;
  reporter_email: string;
  created_at: string;
}

export interface AdminAuditLogRow {
  id: number;
  action: string;
  entity_type?: string | null;
  actor_email?: string | null;
  ip_address?: string | null;
  created_at: string;
}

export interface PlatformSettingRow {
  setting_key: string;
  setting_value: string;
  value_type: string;
  description?: string | null;
}

export const adminService = {
  async overview(): Promise<AdminOverviewMetrics> {
    const res = await apiClient.request<AdminOverviewMetrics>('/admin/overview', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async users(): Promise<AdminUserRow[]> {
    const res = await apiClient.request<AdminUserRow[]>('/admin/users', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async organizations(): Promise<AdminOrgRow[]> {
    const res = await apiClient.request<AdminOrgRow[]>('/admin/organizations', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async reports(): Promise<AdminReportRow[]> {
    const res = await apiClient.request<AdminReportRow[]>('/admin/reports', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async resolveReport(id: number, status: 'reviewing' | 'resolved' | 'dismissed') {
    return apiClient.request(`/admin/reports/${id}`, {
      method: 'PUT',
      body: { status },
      authToken: tokenStorage.get(),
    });
  },

  async auditLogs(): Promise<AdminAuditLogRow[]> {
    const res = await apiClient.request<AdminAuditLogRow[]>('/admin/audit-logs', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async settings(): Promise<PlatformSettingRow[]> {
    const res = await apiClient.request<PlatformSettingRow[]>('/admin/settings', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async updateSetting(key: string, value: string) {
    return apiClient.request(`/admin/settings/${encodeURIComponent(key)}`, {
      method: 'PUT',
      body: { setting_value: value },
      authToken: tokenStorage.get(),
    });
  },

  async recalculateRankings(periodType: 'daily' | 'weekly' | 'monthly' | 'yearly') {
    return apiClient.request('/admin/rankings/recalculate', {
      method: 'POST',
      body: { period_type: periodType },
      authToken: tokenStorage.get(),
    });
  },
};
