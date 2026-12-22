import { createContext, useCallback, useEffect, useMemo, useState } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import * as authApi from '../../api/auth';
import { tokenStore } from '../../api/client';

export const AuthContext = createContext(null);

export default function AuthProvider({ children }) {
  const qc = useQueryClient();
  const [user, setUser] = useState(null);
  const [booting, setBooting] = useState(!!tokenStore.get());

  const reset = useCallback(() => {
    tokenStore.clear();
    setUser(null);
    qc.clear();
  }, [qc]);

  useEffect(() => {
    if (!tokenStore.get()) return;
    authApi.me().then(setUser).catch(reset).finally(() => setBooting(false));
  }, [reset]);

  useEffect(() => {
    window.addEventListener('auth:expired', reset);
    return () => window.removeEventListener('auth:expired', reset);
  }, [reset]);

  const login = useCallback(async (email, password) => {
    const { token, user: u } = await authApi.login(email, password);
    tokenStore.set(token);
    setUser(u.data ?? u);
  }, []);

  const logout = useCallback(async () => {
    try { await authApi.logout(); } catch { /* токен уже недействителен */ }
    reset();
  }, [reset]);

  const value = useMemo(() => ({
    user, booting, login, logout,
    can: (perm) => !!user?.permissions?.includes(perm),
  }), [user, booting, login, logout]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
