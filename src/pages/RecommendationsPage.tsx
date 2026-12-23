import { useEffect, useState } from 'react';
import api from '../services/api';
import { EmptyState } from '../components/UI';
import { Sparkles } from 'lucide-react';

export default function RecommendationsPage() {
  const [items, setItems] = useState<any[]>([]);
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState('');

  const load = async () => { setLoading(true); try { const r = await api.get('/recommendations?per_page=50'); setItems(r.data.data||r.data||[]); } finally { setLoading(false); } };
  useEffect(()=>{ load(); },[]);

  const generate = async () => { setMessage(''); const r = await api.post('/recommendations/generate'); setMessage(r.data.message + ` (${r.data.count})`); load(); };
  const setStatus = async (id:number, status:string) => { await api.patch(`/recommendations/${id}/status`, {status}); load(); };

  const priorityBadge = (p:string) => p==='high'?<span className="badge badge-red">عالية</span>:p==='medium'?<span className="badge badge-yellow">متوسطة</span>:<span className="badge badge-gray">منخفضة</span>;
  const statusLabel = (s:string) => ({new:'جديدة',seen:'مقروءة',acted:'تم التنفيذ',dismissed:'تم التجاهل'} as any)[s] || s;

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 className="page-title">التوصيات الذكية</h1>
          <p className="page-sub">توصيات مبنية على مؤشرات العرض والطلب والأسعار والمخزون</p>
        </div>
        <button className="btn btn-primary" onClick={generate}><Sparkles size={16}/> توليد توصيات من البيانات</button>
      </div>
      {message && <div className="bg-green-50 border border-green-100 text-green-800 rounded-xl p-3 text-sm">{message}</div>}

      <div className="grid gap-4">
        {items.map((r:any) => (
          <div key={r.id} className="card p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2 mb-2">
                  {priorityBadge(r.priority)}
                  <span className="badge badge-gray">{r.type}</span>
                  <span className="text-xs text-gray-500">الحالة: {statusLabel(r.status)}</span>
                  {r.crop?.name && <span className="text-xs text-green-700 font-semibold">المحصول: {r.crop.name}</span>}
                </div>
                <h3 className="font-bold text-gray-900 mb-1">{r.title}</h3>
                <p className="text-sm text-gray-600 leading-6">{r.message}</p>
                {r.evidence && (
                  <div className="mt-3 bg-gray-50 rounded-lg p-3 text-xs text-gray-600">
                    <span className="font-semibold text-gray-700">الدليل/المؤشرات: </span>
                    {Object.entries(r.evidence).map(([k,v]:any)=> <span key={k} className="inline-block ml-3"><span className="text-gray-500">{k}:</span> <b>{String(v)}</b></span>)}
                  </div>
                )}
              </div>
              <div className="flex gap-2 shrink-0">
                <select className="input text-sm py-2" value={r.status} onChange={e=>setStatus(r.id, e.target.value)}>
                  <option value="new">جديدة</option>
                  <option value="seen">مقروءة</option>
                  <option value="acted">تم التنفيذ</option>
                  <option value="dismissed">تجاهل</option>
                </select>
              </div>
            </div>
          </div>
        ))}
        {!loading && items.length===0 && <div className="card"><EmptyState text="لا توجد توصيات حالياً. اضغط «توليد توصيات من البيانات»." /></div>}
      </div>
    </div>
  );
}

