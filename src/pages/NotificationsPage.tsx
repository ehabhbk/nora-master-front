import { useEffect, useState } from 'react';
import api from '../services/api';
import { EmptyState } from '../components/UI';
import { BellCheck } from 'lucide-react';

export default function NotificationsPage() {
  const [items, setItems] = useState<any[]>([]);
  const load = async () => { const r = await api.get('/notifications?per_page=50'); setItems(r.data.data||r.data||[]); };
  useEffect(()=>{ load(); },[]);
  const markAll = async () => { await api.post('/notifications/read-all'); load(); };
  const markOne = async (id:number) => { await api.post(`/notifications/${id}/read`); load(); };
  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between gap-3">
        <div><h1 className="page-title">الإشعارات</h1><p className="page-sub">تنبيهات النظام وتحديثات البيانات والتوصيات</p></div>
        <button className="btn btn-outline" onClick={markAll}><BellCheck size={16}/> تعليم الكل كمقروء</button>
      </div>
      <div className="card divide-y divide-gray-100">
        {items.map(n => (
          <div key={n.id} className={`p-4 flex gap-3 ${n.is_read ? '' : 'bg-green-50/40'}`}>
            <div className={`w-2.5 h-2.5 rounded-full mt-2 ${n.is_read ? 'bg-gray-300' : 'bg-green-600'}`} />
            <div className="flex-1 min-w-0">
              <div className="flex items-center justify-between gap-2">
                <div className="font-semibold text-gray-800">{n.title}</div>
                <div className="text-xs text-gray-400">{new Date(n.created_at).toLocaleString('ar-EG')}</div>
              </div>
              <p className="text-sm text-gray-600 mt-1">{n.message}</p>
              {!n.is_read && <button className="text-xs text-green-700 font-semibold mt-2" onClick={()=>markOne(n.id)}>تعليم كمقروء</button>}
            </div>
          </div>
        ))}
        {items.length===0 && <EmptyState text="لا توجد إشعارات" />}
      </div>
    </div>
  );
}
