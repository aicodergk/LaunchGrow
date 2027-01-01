import { apiClient } from './api/client';
import type { AuthResponse, User } from '@/types';

const TOKEN_STORAGE_KEY = 'launchgrow_auth_token';

export const tokenStorage = {
  get: (): string | null => localStorage.getItem(TOKEN_STORAGE_KEY),
  set: (token: string): void => localStorage.setItem(TOKEN_STORAGE_KEY, token),
  clear: (): void => localStorage.removeItem(TOKEN_STORAGE_KEY),
};

export const authService = {
  async login(email: string, password: string): Promise<AuthResponse> {
    const res = await apiClient.request<AuthResponse>('/auth/login', {
      method: 'POST',
      body: { email, password },
    });
    return res.data;
  },

  async register(name: string, email: string, password: string): Promise<AuthResponse> {
    const res = await apiClient.request<AuthResponse>('/auth/register', {
      method: 'POST',
      body: { name, email, password },
    });
    return res.data;
  },

  async logout(): Promise<void> {
    await apiClient.request('/auth/logout', { method: 'POST' });
    tokenStorage.clear();
  },

  async me(token: string): Promise<User> {
    const res = await apiClient.request<User | { user: User }>('/auth/me', {
      method: 'GET',
      authToken: token,
    });
    // Support both session API shape ({ user, organizations, csrf_token }) and mock shape (User)
    if (res.data && typeof res.data === 'object' && 'user' in res.data) {
      return res.data.user;
    }
    return res.data as User;
  },
};
