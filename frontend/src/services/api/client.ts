import { HttpApiAdapter } from './httpAdapter';
import { MockApiAdapter } from './mockAdapter';
import type { ApiAdapter } from './types';

const baseUrl = import.meta.env.VITE_API_BASE_URL ?? '/api/v1';

// In production builds, NEVER allow the development mock adapter to run.
const useMock = !import.meta.env.PROD && import.meta.env.VITE_API_MODE === 'mock';

export const apiClient: ApiAdapter = useMock
  ? new MockApiAdapter()
  : new HttpApiAdapter(baseUrl);

export const isMockMode = apiClient.mode === 'mock';
