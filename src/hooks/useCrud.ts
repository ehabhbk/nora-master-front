import { useState } from 'react';
import api from '../services/api';

export function useCrud<T = any>(endpoint: string) {
  const [items, setItems] = useState<T[]>([]);
  const [meta, setMeta] = useState<any>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);

  const load = async (params: any = {}) => {
    setLoading(true); setError('');
    try {
      const { data } = await api.get(endpoint, { params: { page, search, per_page: 15, ...params } });
      if (Array.isArray(data)) { setItems(data); setMeta(null); }
      else { setItems(data.data || []); setMeta(data); }
    } catch (e: any) {
      setError(e?.response?.data?.message || 'تعذر تحميل البيانات');
    } finally { setLoading(false); }
  };

  return { items, setItems, meta, loading, error, setError, search, setSearch, page, setPage, load };
}

export async function apiGet(url: string, params?: any) { return (await api.get(url, { params })).data; }
export async function apiPost(url: string, payload?: any) { return (await api.post(url, payload)).data; }
export async function apiPut(url: string, payload?: any) { return (await api.put(url, payload)).data; }
export async function apiDelete(url: string) { return (await api.delete(url)).data; }
