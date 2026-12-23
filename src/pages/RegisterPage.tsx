import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { Sprout, ArrowLeft } from 'lucide-react';
import { apiGet } from '../hooks/useCrud';
import type { Region } from '../types';

export default function RegisterPage() {
  const { register } = useAuth();
  const [regions, setRegions] = useState<Region[]>([]);
  const [form, setForm] = useState({ name:'', email:'', phone:'', organization:'', region_id:'', role:'farmer', password:'', password_confirmation:'' });
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  useEffect(() => { apiGet('/public/regions', { per_page: 100 }).then(d => setRegions(d.data || d)).catch(()=>{}); }, []);
  const set = (k: string, v: string) => setForm(p => ({ ...p, [k]: v }));

  const submit = async (e: React.FormEvent) => {
    e.preventDefault(); setError(''); setLoading(true);
    try {
      const payload: any = { ...form };
      if (!payload.region_id) delete payload.region_id;
      if (!payload.organization) delete payload.organization;
      if (!payload.phone) delete payload.phone;
      await register(payload);
      window.location.href = '/dashboard';
    } catch (err: any) {
      const msg = err?.response?.data?.message;
      const errors = err?.response?.data?.errors;
      setError(msg || (errors ? Object.values(errors).flat().join(' ') : 'تعذر إنشاء الحساب'));
    } finally { setLoading(false); }
  };

  return (
    <div className="min-h-screen bg-[#f6faf7] flex items-center justify-center p-4" dir="rtl">
      <div className="w-full max-w-2xl bg-white rounded-2xl shadow-sm border border-gray-200 p-8">
        <div className="flex items-center gap-3 mb-6">
          <div className="w-11 h-11 rounded-xl bg-green-700 text-white flex items-center justify-center"><Sprout size={22}/></div>
          <div>
            <div className="font-extrabold text-green-900 text-xl">رسالة نورة</div>
            <div className="text-xs text-gray-500">إنشاء حساب جديد</div>
          </div>
        </div>

        {error && <div className="mb-4 bg-red-50 text-red-700 border border-red-100 rounded-xl px-4 py-3 text-sm">{error}</div>}
        <form onSubmit={submit} className="grid sm:grid-cols-2 gap-4">
          <div className="sm:col-span-2">
            <label className="label">الاسم الكامل</label>
            <input className="input" value={form.name} onChange={e=>set('name',e.target.value)} required />
          </div>
          <div>
            <label className="label">البريد الإلكتروني</label>
            <input className="input" type="email" value={form.email} onChange={e=>set('email',e.target.value)} required />
          </div>
          <div>
            <label className="label">رقم الهاتف</label>
            <input className="input" value={form.phone} onChange={e=>set('phone',e.target.value)} />
          </div>
          <div>
            <label className="label">نوع الحساب</label>
            <select className="input" value={form.role} onChange={e=>set('role',e.target.value)}>
              <option value="farmer">مزارع</option>
              <option value="trader">تاجر</option>
              <option value="consumer">مستهلك</option>
              <option value="authority">جهة زراعية</option>
              <option value="researcher">باحث / محلل</option>
            </select>
          </div>
          <div>
            <label className="label">المنطقة</label>
            <select className="input" value={form.region_id} onChange={e=>set('region_id',e.target.value)}>
              <option value="">اختر المنطقة (اختياري)</option>
              {regions.map(r => <option key={r.id} value={r.id}>{r.name}</option>)}
            </select>
          </div>
          <div className="sm:col-span-2">
            <label className="label">الجهة / المؤسسة (اختياري)</label>
            <input className="input" value={form.organization} onChange={e=>set('organization',e.target.value)} />
          </div>
          <div>
            <label className="label">كلمة المرور</label>
            <input className="input" type="password" value={form.password} onChange={e=>set('password',e.target.value)} required minLength={6} />
          </div>
          <div>
            <label className="label">تأكيد كلمة المرور</label>
            <input className="input" type="password" value={form.password_confirmation} onChange={e=>set('password_confirmation',e.target.value)} required />
          </div>
          <div className="sm:col-span-2 flex items-center gap-3 pt-2">
            <button disabled={loading} className="btn btn-primary">{loading ? 'جاري الإنشاء...' : 'إنشاء الحساب'}</button>
            <Link to="/login" className="btn btn-outline"><ArrowLeft size={16}/> العودة للدخول</Link>
          </div>
        </form>
        <p className="mt-4 text-xs text-gray-500">ملاحظة: حساب مدير النظام يتم إنشاؤه من قبل الإدارة (لا يمكن اختياره من التسجيل العام).</p>
      </div>
    </div>
  );
}

