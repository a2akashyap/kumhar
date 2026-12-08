import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { api, tokenStore } from '../lib/api.js';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  // "ready" flips once we know whether a stored token is still valid.
  const [ready, setReady] = useState(() => !tokenStore.get());

  useEffect(() => {
    if (!tokenStore.get()) return;
    api('/me')
      .then((res) => setUser(res.data))
      .catch(() => tokenStore.clear())
      .finally(() => setReady(true));
  }, []);

  useEffect(() => {
    const onUnauthorized = () => setUser(null);
    window.addEventListener('bs:unauthorized', onUnauthorized);
    return () => window.removeEventListener('bs:unauthorized', onUnauthorized);
  }, []);

  const login = useCallback(async ({ mobile, password, remember }) => {
    const res = await api('/login', { method: 'POST', body: { mobile, password } });
    tokenStore.set(res.token, remember);
    setUser(res.user);
    return res.user;
  }, []);

  const register = useCallback(async (values) => {
    const res = await api('/register', { method: 'POST', body: values });
    tokenStore.set(res.token, true);
    setUser(res.user);
    return res.user;
  }, []);

  const updateProfile = useCallback(async (values) => {
    const res = await api('/me', { method: 'PUT', body: values });
    setUser(res.data);
    return res.data;
  }, []);

  const logout = useCallback(async () => {
    try { await api('/logout', { method: 'POST' }); } catch { /* token may already be invalid */ }
    tokenStore.clear();
    setUser(null);
  }, []);

  const value = useMemo(() => ({ user, ready, login, register, updateProfile, logout }), [user, ready, login, register, updateProfile, logout]);
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export const useAuth = () => useContext(AuthContext);
