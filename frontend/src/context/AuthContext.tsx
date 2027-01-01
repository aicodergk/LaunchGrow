import { createContext, useContext, useEffect, useState, type ReactNode } from 'react';
import { authService, tokenStorage } from '@/services/authService';
import type { User } from '@/types';

interface AuthContextValue {
  user: User | null;
  token: string | null;
  isLoading: boolean;
  isAuthenticated: boolean;
  login: (email: string, password: string) => Promise<void>;
  register: (name: string, email: string, password: string) => Promise<void>;
  logout: () => void;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [token, setToken] = useState<string | null>(() => tokenStorage.get());
  const [isLoading, setIsLoading] = useState<boolean>(Boolean(tokenStorage.get()));

  useEffect(() => {
    const existingToken = tokenStorage.get();
    if (!existingToken) {
      setIsLoading(false);
      return;
    }

    let cancelled = false;
    authService
      .me(existingToken)
      .then((profile) => {
        if (!cancelled) {
          setUser(profile);
          setToken(existingToken);
        }
      })
      .catch(() => {
        if (!cancelled) {
          tokenStorage.clear();
          setUser(null);
          setToken(null);
        }
      })
      .finally(() => {
        if (!cancelled) {
          setIsLoading(false);
        }
      });

    return () => {
      cancelled = true;
    };
  }, []);

  const login = async (email: string, password: string) => {
    const result = await authService.login(email, password);
    const sessionMarker = result.token || 'session_active';
    tokenStorage.set(sessionMarker);
    setToken(sessionMarker);
    setUser(result.user);
  };

  const register = async (name: string, email: string, password: string) => {
    const result = await authService.register(name, email, password);
    const sessionMarker = result.token || 'session_active';
    tokenStorage.set(sessionMarker);
    setToken(sessionMarker);
    setUser(result.user);
  };

  const logout = () => {
    authService.logout().catch(() => {});
    tokenStorage.clear();
    setToken(null);
    setUser(null);
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        isLoading,
        isAuthenticated: Boolean(user && token),
        login,
        register,
        logout,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return ctx;
}
