import { apiClient } from './api/client';
import { tokenStorage } from './authService';

export interface Organization {
  id: number;
  name: string;
  slug: string;
  description?: string | null;
  website_url?: string | null;
  status: string;
  role_slugs?: string;
}

export interface OrgMember {
  member_id: number;
  user_id: number;
  name: string;
  username: string;
  email: string;
  status: string;
  role_slugs: string;
  joined_at: string;
}

export interface OrgInvitation {
  id: number;
  email: string;
  role_slug: string;
  role_name: string;
  status: string;
  invited_by_name: string;
  created_at: string;
}

export interface RolePermissionRow {
  role_slug: string;
  role_name: string;
  permission_slug: string;
  module: string;
}

export interface ActivityLogItem {
  id: number;
  action: string;
  entity_type?: string | null;
  actor_name?: string | null;
  actor_email?: string | null;
  created_at: string;
}

export const workspaceService = {
  async listOrganizations(): Promise<Organization[]> {
    const res = await apiClient.request<Organization[]>('/organizations', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async createOrganization(name: string, description?: string): Promise<Organization> {
    const res = await apiClient.request<Organization>('/organizations', {
      method: 'POST',
      body: { name, description },
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async switchOrganization(organizationId: number) {
    const res = await apiClient.request<{ organization: Organization; roles: string[]; permissions: string[] }>(
      '/organizations/switch',
      {
        method: 'POST',
        body: { organization_id: organizationId },
        authToken: tokenStorage.get(),
      }
    );
    return res.data;
  },

  async currentOrganization() {
    const res = await apiClient.request<{ organization: Organization; roles: string[]; permissions: string[] }>(
      '/tenant/organization',
      { authToken: tokenStorage.get() }
    );
    return res.data;
  },

  async updateOrganization(payload: { name: string; description?: string; website_url?: string }) {
    const res = await apiClient.request<Organization>('/tenant/organization', {
      method: 'PUT',
      body: payload,
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async listMembers(): Promise<OrgMember[]> {
    const res = await apiClient.request<OrgMember[]>('/tenant/members', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async updateMemberRole(memberId: number, roleSlug: string) {
    const res = await apiClient.request<{ updated: boolean }>(`/tenant/members/${memberId}/role`, {
      method: 'PUT',
      body: { role_slug: roleSlug },
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async removeMember(memberId: number) {
    const res = await apiClient.request<{ removed: boolean }>(`/tenant/members/${memberId}`, {
      method: 'DELETE',
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async listInvitations(): Promise<OrgInvitation[]> {
    const res = await apiClient.request<OrgInvitation[]>('/tenant/invitations', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async createInvitation(email: string, roleSlug: string): Promise<OrgInvitation> {
    const res = await apiClient.request<OrgInvitation>('/tenant/invitations', {
      method: 'POST',
      body: { email, role_slug: roleSlug },
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async revokeInvitation(id: number) {
    const res = await apiClient.request<{ revoked: boolean }>(`/tenant/invitations/${id}`, {
      method: 'DELETE',
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async getPermissions(): Promise<RolePermissionRow[]> {
    const res = await apiClient.request<RolePermissionRow[]>('/tenant/permissions', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async listActivityLogs(): Promise<ActivityLogItem[]> {
    const res = await apiClient.request<ActivityLogItem[]>('/tenant/activity-logs', {
      authToken: tokenStorage.get(),
    });
    return res.data;
  },
};
