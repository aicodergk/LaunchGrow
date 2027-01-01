import { apiClient } from './api/client';
import type { Category } from '@/types';

export const categoryService = {
  async list(): Promise<Category[]> {
    const res = await apiClient.request<Category[]>('/categories');
    return res.data;
  },
};
