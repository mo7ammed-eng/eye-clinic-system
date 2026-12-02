export const API_URL = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api/v1';

type ApiError = { status: number; data: any };

export function getToken() { if (typeof window === 'undefined') return null; return localStorage.getItem('token'); }
export function setToken(token: string) { if (typeof window !== 'undefined') localStorage.setItem('token', token); }
export function clearToken() { if (typeof window !== 'undefined') localStorage.removeItem('token'); }

export async function api<T = any>(path: string, options: RequestInit = {}): Promise<T> {
  const token = getToken();
  const headers: Record<string, string> = { Accept: 'application/json', ...(options.headers as Record<string, string> || {}) };
  const isForm = typeof FormData !== 'undefined' && options.body instanceof FormData;
  if (!isForm && options.body && !headers['Content-Type']) headers['Content-Type'] = 'application/json';
  if (token) headers['Authorization'] = `Bearer ${token}`;
  const res = await fetch(`${API_URL}${path}`, { ...options, headers, cache: 'no-store' });
  const text = await res.text();
  let data: any = null;
  try { data = text ? JSON.parse(text) : null; } catch { data = text; }
  if (!res.ok) throw { status: res.status, data } as ApiError;
  return data as T;
}

export function getErrorMessage(err: unknown) {
  const e = err as ApiError;
  if (e?.data?.message) return e.data.message;
  if (e?.data?.errors) return Object.values(e.data.errors).flat().join(' ');
  return 'Unexpected error. Please try again.';
}
