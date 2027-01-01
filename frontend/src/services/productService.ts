import { apiClient } from './api/client';
import { tokenStorage } from './authService';
import type {
  AlternativeGroup,
  CreateProductInput,
  Product,
  ProductQuery,
  RankingPeriod,
  Review,
  Tag,
} from '@/types';

export const productService = {
  async list(query: ProductQuery = {}): Promise<Product[]> {
    const res = await apiClient.request<Product[]>('/products', {
      query: {
        category: query.category,
        q: query.q,
        pricing: query.pricing,
        page: query.page,
      },
    });
    return res.data;
  },

  async getBySlug(slug: string): Promise<Product> {
    const res = await apiClient.request<Product>(`/products/${encodeURIComponent(slug)}`);
    return res.data;
  },

  async rankings(period: RankingPeriod): Promise<Product[]> {
    const res = await apiClient.request<Product[]>(`/rankings/${period}`);
    return res.data;
  },

  async tags(): Promise<Tag[]> {
    const res = await apiClient.request<Tag[]>('/tags');
    return res.data;
  },

  async compare(slugs: string[]): Promise<Product[]> {
    const res = await apiClient.request<Product[]>('/products/compare', {
      query: { slugs: slugs.join(',') },
    });
    return res.data;
  },

  async alternativesDirectory(): Promise<AlternativeGroup[]> {
    const res = await apiClient.request<AlternativeGroup[]>('/alternatives');
    return res.data;
  },

  async productAlternatives(slug: string): Promise<Product[]> {
    const res = await apiClient.request<Product[]>(
      `/products/${encodeURIComponent(slug)}/alternatives`
    );
    return res.data;
  },

  async listReviews(productId: number): Promise<Review[]> {
    const res = await apiClient.request<Review[]>(`/products/${productId}/reviews`);
    return res.data;
  },

  async submitReview(
    productId: number,
    payload: { rating: number; title: string; body: string; pros?: string; cons?: string }
  ): Promise<{ id: number }> {
    const res = await apiClient.request<{ id: number }>(`/products/${productId}/reviews`, {
      method: 'POST',
      body: payload,
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async toggleBookmark(productId: number): Promise<{ bookmarked: boolean }> {
    const res = await apiClient.request<{ bookmarked: boolean }>('/users/me/bookmarks/toggle', {
      method: 'POST',
      body: { entity_type: 'product', entity_id: productId },
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async toggleUpvote(launchId: number): Promise<{ upvoted: boolean; upvotes_count?: number; votes_count?: number }> {
    const res = await apiClient.request<{ upvoted: boolean; upvotes_count?: number; votes_count?: number }>(
      `/launches/${launchId}/vote`,
      {
        method: 'POST',
        authToken: tokenStorage.get(),
      }
    );
    return {
      upvoted: res.data.upvoted,
      upvotes_count: res.data.upvotes_count ?? res.data.votes_count,
      votes_count: res.data.votes_count ?? res.data.upvotes_count,
    };
  },

  async submitLaunchpadProduct(input: CreateProductInput): Promise<Product> {
    const res = await apiClient.request<Product>('/tenant/products', {
      method: 'POST',
      body: input,
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async updateProduct(id: number, input: Partial<CreateProductInput>): Promise<{ updated: boolean }> {
    const res = await apiClient.request<{ updated: boolean }>(`/tenant/products/${id}`, {
      method: 'PUT',
      body: input,
      authToken: tokenStorage.get(),
    });
    return res.data;
  },

  async deleteProduct(id: number): Promise<{ deleted: boolean }> {
    const res = await apiClient.request<{ deleted: boolean }>(`/tenant/products/${id}`, {
      method: 'DELETE',
      authToken: tokenStorage.get(),
    });
    return res.data;
  },
};
