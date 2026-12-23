import { useEffect, useState } from 'react';
import api from '../services/api';

export default function SettingsPage() {
  const [settings, setSettings] = useState<any[]>([]);
  const [saving, setSaving] = useState(false);
  const [msg, setMsg] = useState('');

  useEffect(()=>{ api.get('/system-settings').then(r=>setSettings(r.data||[])).catch(()=>{}); },[]);

  const update = (key:string, value:string) => setSettings(prev => prev.map(s => s.key===key?{...s,value}:s));
  const save = async () => {
    setSaving(true); setMsg('');
    try { const r = await api.put('/system-settings', { settings }); setSettings(r.data||[]); setMsg('تم حفظ الإعدادات'); }
    finally { setSaving(false); }
  };

  return (
    <div className="space-y-6">
      <div>
        <h1 className="page-title">إعدادات النظام</h1>
        <p className="page-sub">إدارة الإعدادات العامة للنظام</p>
      </div>
      <div className="card p-5 max-w-3xl">
        {msg && <div className="mb-4 bg-green-50 text-green-800 border border-green-100 rounded-xl p-3 text-sm">{msg}</div>}
        <div className="space-y-4">
          {settings.map(s => (
            <div key={s.key}>
              <label className="label">{s.description || s.key}</label>
              <input className="input" value={s.value ?? ''} onChange={e=>update(s.key, e.target.value)} />
              <div className="text-xs text-gray-400 mt-1">{s.key}</div>
            </div>
          ))}
          {settings.length===0 && <div className="text-sm text-gray-500">لا توجد إعدادات. يمكن إضافتها من قاعدة البيانات.</div>}
        </div>
        <div className="mt-5">
          <button className="btn btn-primary" onClick={save} disabled={saving}>{saving?'جاري الحفظ...':'حفظ الإعدادات'}</button>
        </div>
      </div>

      <div className="card p-5 max-w-3xl">
        <h3 className="font-bold text-gray-800 mb-3">بيانات الدخول التجريبية</h3>
        <div className="text-sm text-gray-600 space-y-1">
          <div>مدير: <b>admin@noura.local</b> / password</div>
          <div>جهة زراعية: <b>authority@noura.local</b> / password</div>
          <div>مزارع: <b>farmer@noura.local</b> / password</div>
          <div>تاجر: <b>trader@noura.local</b> / password</div>
          <div>باحث: <b>researcher@noura.local</b> / password</div>
          <div>مستهلك: <b>consumer@noura.local</b> / password</div>
        </div>
      </div>
    </div>
  );
}
