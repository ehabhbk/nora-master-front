import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { Sprout, LogIn } from 'lucide-react';

export default function LoginPage() {
  const { login } = useAuth();
  const nav = useNavigate();
  const [email, setEmail] = useState('admin@noura.local');
  const [password, setPassword] = useState('password');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(''); setLoading(true);
    try {
      await login(email, password);
      nav('/dashboard');
    } catch (err: any) {
      setError(err?.response?.data?.message || 'تعذر تسجيل الدخول. يرجى التحقق من البريد وكلمة المرور.');
    } finally { setLoading(false); }
  };

  return (
    <div className="min-h-screen bg-gradient-to-bl from-green-900 via-green-800 to-green-700 flex items-center justify-center p-4" dir="rtl">
      <div className="w-full max-w-5xl grid lg:grid-cols-2 gap-6 items-stretch">
        <div className="hidden lg:flex flex-col justify-center text-white p-10">
          <div className="w-16 h-16 rounded-2xl bg-white/15 flex items-center justify-center mb-6"><Sprout size={34} /></div>
          <h1 className="text-4xl font-extrabold mb-4 leading-tight">رسالة نورة</h1>
          <p className="text-green-100 text-lg leading-8 mb-8">نظام الذكاء التسويقي والتنبؤ بالطلب الزراعي. يجمع بيانات الإنتاج والأسواق والمستهلكين لدعم القرارات الزراعية ورفع كفاءة سلاسل الإمداد الغذائي.</p>
          <div className="grid grid-cols-2 gap-3 text-sm">
            {['تحليل الإنتاج والمخزون','مقارنة أسعار الأسواق','التنبؤ بالطلب الزراعي','توصيات مبنية على البيانات'].map(t => (
              <div key={t} className="bg-white/10 rounded-xl px-4 py-3 border border-white/10">{t}</div>
            ))}
          </div>
        </div>

        <div className="bg-white rounded-2xl shadow-2xl p-8">
          <div className="flex items-center gap-3 mb-6 lg:hidden">
            <div className="w-11 h-11 rounded-xl bg-green-700 text-white flex items-center justify-center"><Sprout size={22}/></div>
            <div>
              <div className="font-extrabold text-green-900 text-xl">رسالة نورة</div>
              <div className="text-xs text-gray-500">نظام الذكاء التسويقي والتنبؤ الزراعي</div>
            </div>
          </div>
          <h2 className="text-2xl font-extrabold text-gray-900 mb-1">تسجيل الدخول</h2>
          <p className="text-gray-500 mb-6 text-sm">أدخل بيانات حسابك للوصول إلى لوحة التحكم</p>

          {error && <div className="mb-4 bg-red-50 text-red-700 border border-red-100 rounded-xl px-4 py-3 text-sm">{error}</div>}

          <form onSubmit={submit} className="space-y-4">
            <div>
              <label className="label">البريد الإلكتروني</label>
              <input className="input" type="email" value={email} onChange={e=>setEmail(e.target.value)} required placeholder="name@example.com" />
            </div>
            <div>
              <label className="label">كلمة المرور</label>
              <input className="input" type="password" value={password} onChange={e=>setPassword(e.target.value)} required placeholder="••••••••" />
            </div>
            <button disabled={loading} className="btn btn-primary w-full justify-center py-3 text-base">
              <LogIn size={18} /> {loading ? 'جاري الدخول...' : 'دخول'}
            </button>
          </form>

          <div className="mt-6 text-sm text-gray-600 text-center">
            ليس لديك حساب؟ <Link to="/register" className="text-green-700 font-bold hover:underline">إنشاء حساب جديد</Link>
          </div>

          <div className="mt-6 border-t pt-4">
            <div className="text-xs text-gray-500 mb-2 font-semibold">حسابات تجريبية (كلمة المرور: password)</div>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
              {[
                ['admin@noura.local','مدير'],
                ['farmer@noura.local','مزارع'],
                ['trader@noura.local','تاجر'],
                ['researcher@noura.local','باحث'],
              ].map(([em,role]) => (
                <button key={em} type="button" onClick={()=>{setEmail(em); setPassword('password');}} className="text-right px-3 py-2 rounded-lg bg-gray-50 hover:bg-green-50 border border-gray-100">
                  <span className="font-semibold text-gray-700">{role}:</span> <span className="text-gray-500">{em}</span>
                </button>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
