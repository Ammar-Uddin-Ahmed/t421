import { useQueryClient } from '@tanstack/react-query';
import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

import { setAuthToken, setUnauthorizedHandler } from '@/api/client';
import { Api } from '@/api/endpoints';
import type { RegisterParentInput, User } from '@/api/types';
import { tokenStorage } from '@/lib/storage';
import { wipeOfflineData } from '@/lib/offline';

type RegisterInput = Parameters<typeof Api.register>[0];

type AuthState = {
  status: 'loading' | 'signedOut' | 'signedIn';
  user: User | null;
  login: (email: string, password: string) => Promise<void>;
  register: (input: RegisterInput) => Promise<void>;
  registerParent: (input: RegisterParentInput) => Promise<void>;
  logout: () => Promise<void>;
  updateProfile: (input: Parameters<typeof Api.updateMe>[0]) => Promise<User>;
  refreshUser: () => Promise<void>;
  /** Kids hand-over: this device switches to another account the server just issued a token for. */
  switchAccount: (token: string, user: User) => Promise<void>;
  /** Replaces the cached user (optimistic settings updates and rollbacks). */
  setUserLocal: (user: User) => void;
};

const AuthContext = createContext<AuthState | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const qc = useQueryClient();
  const [status, setStatus] = useState<AuthState['status']>('loading');
  const [user, setUser] = useState<User | null>(null);

  const signOutLocal = useCallback(async () => {
    setAuthToken(null);
    await tokenStorage.clear();
    // F-096: offline packs and queued progress belong to the account; never leave them on a shared device.
    await wipeOfflineData();
    setUser(null);
    setStatus('signedOut');
    qc.clear();
  }, [qc]);

  // Restore session on launch.
  useEffect(() => {
    let cancelled = false;
    (async () => {
      const token = await tokenStorage.get();
      if (!token) {
        if (!cancelled) setStatus('signedOut');
        return;
      }
      setAuthToken(token);
      try {
        const me = await Api.me();
        if (cancelled) return;
        setUser(me);
        setStatus('signedIn');
      } catch (e: any) {
        if (cancelled) return;
        if (e?.status === 401) {
          await signOutLocal();
        } else {
          // Offline or server down: keep the token, show the app; screens show their own error states.
          setUser({ id: 0, name: '', email: '', role: 'student', phone: null, locale: 'en', country: null, timezone: null, initials: '' });
          setStatus('signedIn');
        }
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [signOutLocal]);

  useEffect(() => {
    setUnauthorizedHandler(() => {
      void signOutLocal();
    });
    return () => setUnauthorizedHandler(null);
  }, [signOutLocal]);

  const acceptToken = useCallback(async (token: string, u: User) => {
    setAuthToken(token);
    await tokenStorage.set(token);
    qc.clear();
    setUser(u);
    setStatus('signedIn');
  }, [qc]);

  const login = useCallback(async (email: string, password: string) => {
    const res = await Api.login(email, password);
    await acceptToken(res.token, res.user);
  }, [acceptToken]);

  const register = useCallback(async (input: RegisterInput) => {
    const res = await Api.register(input);
    await acceptToken(res.token, res.user);
  }, [acceptToken]);

  const registerParent = useCallback(async (input: RegisterParentInput) => {
    const res = await Api.registerParent(input);
    await acceptToken(res.token, res.user);
  }, [acceptToken]);

  const logout = useCallback(async () => {
    try {
      await Api.logout();
    } catch {
      // token may already be invalid; still clear locally
    }
    await signOutLocal();
  }, [signOutLocal]);

  const updateProfile = useCallback(async (input: Parameters<typeof Api.updateMe>[0]) => {
    const u = await Api.updateMe(input);
    setUser(u);
    return u;
  }, []);

  const refreshUser = useCallback(async () => {
    const u = await Api.me();
    setUser(u);
  }, []);

  const value = useMemo(
    () => ({ status, user, login, register, registerParent, logout, updateProfile, refreshUser, switchAccount: acceptToken, setUserLocal: setUser }),
    [status, user, login, register, registerParent, logout, updateProfile, refreshUser, acceptToken],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthState {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider');
  return ctx;
}
