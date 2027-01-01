import { apiClient } from './api/client';
import { tokenStorage } from './authService';

export interface Discussion {
  id: number;
  topic: string;
  title: string;
  slug: string;
  body: string;
  likes_count: number;
  comments_count: number;
  author_name: string;
  author_username: string;
  created_at: string;
  is_liked?: boolean;
  is_bookmarked?: boolean;
}

export interface CommentItem {
  id: number;
  parent_id?: number | null;
  entity_type: string;
  entity_id: number;
  body: string;
  likes_count: number;
  author_name: string;
  author_username: string;
  created_at: string;
}

export interface CollectionItem {
  id: number;
  name: string;
  slug: string;
  description?: string | null;
  items_count: number;
  curator_name: string;
  curator_username: string;
}

export interface MakerProfile {
  id: number;
  name: string;
  username: string;
  headline?: string | null;
  bio?: string | null;
  location?: string | null;
  website_url?: string | null;
  maker_tagline?: string | null;
  specialty?: string | null;
  is_verified?: number | boolean;
  products_launched_count: number;
  followers_count: number;
  is_following?: boolean;
}

export const communityService = {
  async listDiscussions(topic?: string): Promise<Discussion[]> {
    const res = await apiClient.request<Discussion[]>('/discussions', {
      query: { topic },
    });
    return res.data;
  },

  async createDiscussion(payload: { title: string; body: string; topic: string }): Promise<{ id: number }> {
    const res = await apiClient.request<{ id: number }>('/discussions', {
      method: 'POST',
      body: payload,
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async listComments(entityType: string, entityId: number): Promise<CommentItem[]> {
    const res = await apiClient.request<CommentItem[]>(`/comments/${entityType}/${entityId}`);
    return res.data;
  },

  async createComment(payload: {
    entity_type: string;
    entity_id: number;
    body: string;
    parent_id?: number | null;
  }): Promise<{ id: number }> {
    const res = await apiClient.request<{ id: number }>('/comments', {
      method: 'POST',
      body: payload,
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async toggleLike(entityType: 'discussion' | 'comment' | 'review', entityId: number) {
    const res = await apiClient.request<{ liked: boolean; likes_count: number }>('/likes/toggle', {
      method: 'POST',
      body: { entity_type: entityType, entity_id: entityId },
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async toggleBookmark(entityType: 'product' | 'launch' | 'discussion' | 'deal', entityId: number) {
    const res = await apiClient.request<{ bookmarked: boolean }>('/users/me/bookmarks/toggle', {
      method: 'POST',
      body: { entity_type: entityType, entity_id: entityId },
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async listCollections(): Promise<CollectionItem[]> {
    const res = await apiClient.request<CollectionItem[]>('/collections');
    return res.data;
  },

  async createCollection(name: string, description?: string): Promise<{ id: number }> {
    const res = await apiClient.request<{ id: number }>('/collections', {
      method: 'POST',
      body: { name, description, is_public: true },
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async getMakerProfile(username: string): Promise<MakerProfile> {
    const res = await apiClient.request<MakerProfile>(`/makers/${encodeURIComponent(username)}`);
    return res.data;
  },

  async toggleFollow(userId: number): Promise<{ following: boolean; followers_count: number }> {
    const res = await apiClient.request<{ following: boolean; followers_count: number }>(
      `/users/${userId}/follow`,
      {
        method: 'POST',
        authToken: tokenStorage.get(),
      }
    );
    return res.data;
  },

  async submitReport(payload: {
    entity_type: string;
    entity_id: number;
    reason: string;
    details?: string;
  }) {
    const res = await apiClient.request<{ id: number }>('/reports', {
      method: 'POST',
      body: payload,
      authToken: tokenStorage.get(),
    });
    return res.data;
  },
};
