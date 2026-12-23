import { createContext, useContext, useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import api from '../services/api';
import type { User } from '../types';

type AuthCtx = {
  user: User | null;
  token: string | null;
  loading: boolean;
  login: (email: string, password: string) => Promise<void>;
  register: (payload: any) => Promise<void>;
  logout: () => Promise<void>;
  refresh: () => Promise<void>;
  hasRole: (...roles: string[]) => boolean;
};

const Ctx = createContext<AuthCtx>(null as any);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(() => {
    const raw = localStorage.getItem('noura_user');
    return raw ? JSON.parse(raw) : null;
  });
  const [token, setToken] = useState<string | null>(() => localStorage.getItem('noura_token'));
  const [loading, setLoading] = useState(true);

  const persist = (t: string | null, u: User | null) => {
    setToken(t); setUser(u);
    if (t) localStorage.setItem('noura_token', t); else localStorage.removeItem('noura_token');
    if (u) localStorage.setItem('noura_user', JSON.stringify(u)); else localStorage.removeItem('noura_user');
  };

  const refresh = async () => {
    if (!localStorage.getItem('noura_token')) { setLoading(false); return; }
    try {
      const { data } = await api.get('/auth/me');
      persist(localStorage.getItem('noura_token'), data.user);
    } catch {
      persist(null, null);
    } finally { setLoading(false); }
  };

  useEffect(() => { refresh(); }, []);

  const login = async (email: string, password: string) => {
    const { data } = await api.post('/auth/login', { email, password });
    persist(data.token, data.user);
  };

  const register = async (payload: any) => {
    const { data } = await api.post('/auth/register', payload);
    persist(data.token, data.user);
  };

  const logout = async () => {
    try { await api.post('/auth/logout'); } catch {}
    persist(null, null);
  };

  const hasRole = (...roles: string[]) => {
    if (!user) return false;
    const slugs = user.role_slugs || [];
    return roles.some(r => slugs.includes(r));
  };

  return <Ctx.Provider value={{ user, token, loading, login, register, logout, refresh, hasRole }}>{children}</Ctx.Provider>;
}

export const useAuth = () => useContext(Ctx);
