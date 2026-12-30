import { useEffect, useState } from 'react';
import api from '../services/api';
import { EmptyState } from '../components/UI';
import { Brain, Play, Trash2, Eye, Info, TrendingUp, ShieldCheck } from 'lucide-react';
import { ResponsiveContainer, LineChart, Line, XAxis, YAxis, Tooltip, CartesianGrid, Legend } from 'recharts';

const MONTH_NAMES = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

function defaultDates() {
  const now = new Date();
  const start = new Date(now.getFullYear(), now.getMonth() - 23, 1);
  const fmt = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  return { start: fmt(start), end: fmt(now) };
}

export default function ForecastingPage() {
  const [crops, setCrops] = useState<any[]>([]);
  const [regions, setRegions] = useState<any[]>([]);
  const [markets, setMarkets] = useState<any[]>([]);
  const [forecasts, setForecasts] = useState<any[]>([]);
  const [loading, setLoading] = useState(false);
  const [form, setForm] = useState(() => ({
    crop_id: '', region_id: '', market_id: '', model_type: 'multifactor_ridge',
    period_start: defaultDates().start, period_end: defaultDates().end, horizon_days: '90', notes: '',
  }));
  const [selected, setSelected] = useState<any>(null);
  const [error, setError] = useState('');

  const load = async () => {
    setLoading(true);
    try { const r = await api.get('/forecasts', { params: { per_page: 50 } }); setForecasts(r.data.data || r.data || []); } finally { setLoading(false); }
  };
  useEffect(() => {
    Promise.all([api.get('/crops?per_page=200'), api.get('/regions?per_page=200'), api.get('/markets?per_page=200')])
      .then(([c, r, m]) => { setCrops(c.data.data || c.data || []); setRegions(r.data.data || r.data || []); setMarkets(m.data.data || m.data || []); });
    load();
  }, []);

  const submit = async (e: React.FormEvent) => {
    e.preventDefault(); setError('');
    try {
      const payload: any = { ...form };
      if (!payload.region_id) delete payload.region_id;
      if (!payload.market_id) delete payload.market_id;
      if (!payload.notes) delete payload.notes;
      const { data } = await api.post('/forecasts', payload);
      setSelected(data);
      load();
    } catch (err: any) { setError(err?.response?.data?.message || 'تعذر تشغيل التنبؤ'); }
  };

  const openForecast = async (id: number) => { const { data } = await api.get(`/forecasts/${id}`); setSelected(data); };
  const remove = async (id: number) => {
    if (!confirm('حذف هذا التنبؤ؟')) return;
    await api.delete(`/forecasts/${id}`);
    if (selected?.id === id) setSelected(null);
    load();
  };

  const params = selected?.parameters || {};
  const input = selected?.input_summary || {};
  const weights = params.feature_weights || [];

  return (
    <div className="space-y-6">
      <div>
        <h1 className="page-title">التنبؤ بالطلب الزراعي — تنقيب البيانات متعدد العوامل</h1>
        <p className="page-sub">الولاية الشمالية فقط | يجمع حركة السوق في العام السابق والموسم والأمطار والمناخ والأسعار والعرض والطلب، مع تحقق زمني وفترات ثقة</p>
      </div>

      <div className="card p-4 border-green-100 bg-green-50/60">
        <div className="flex items-start gap-3">
          <Info size={18} className="text-green-700 mt-0.5 shrink-0" />
          <div className="text-sm text-green-900 leading-6">
            <span className="font-bold">الخوارزمية المعتمدة: </span>
            استخراج سمات زمنية ومناخية وسوقية من ٢٤ شهراً → توحيد المقاييس (z-score) → انحدار <strong>Ridge</strong> متعدد العوامل لتقدير أوزان كل عامل →
            <strong> تحقق زمني (Backtest)</strong> باستبعاد آخر الأشهر → تصحيح اتجاه البقايا (Holt مخمَّد) → فترات ثقة تتسع مع الأفق.
            يُعرض «معامل التفسير R²» و«أوزان العوامل» لكل تنبؤ، ولا تُعرض أي أرقام عند عدم كفاية البيانات.
          </div>
        </div>
      </div>

      <div className="grid lg:grid-cols-3 gap-4">
        <div className="card p-5 lg:col-span-1">
          <h3 className="font-bold text-gray-800 mb-4 flex items-center gap-2"><Brain size={18} className="text-green-700" /> إعداد نموذج التنبؤ</h3>
          {error && <div className="mb-3 bg-red-50 text-red-700 rounded-lg p-3 text-sm">{error}</div>}
          <form onSubmit={submit} className="space-y-3">
            <div><label className="label">المحصول</label><select className="input" value={form.crop_id} onChange={e => setForm({ ...form, crop_id: e.target.value })} required><option value="">اختر المحصول</option>{crops.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}</select></div>
            <div><label className="label">المحلية (اختياري)</label><select className="input" value={form.region_id} onChange={e => setForm({ ...form, region_id: e.target.value })}><option value="">كل محليات الولاية الشمالية</option>{regions.map(r => <option key={r.id} value={r.id}>{r.name}</option>)}</select></div>
            <div><label className="label">السوق (اختياري)</label><select className="input" value={form.market_id} onChange={e => setForm({ ...form, market_id: e.target.value })}><option value="">كل أسواق الولاية الشمالية</option>{markets.map(m => <option key={m.id} value={m.id}>{m.name}</option>)}</select></div>
            <div>
              <label className="label">الخوارزمية</label>
              <select className="input" value={form.model_type} onChange={e => setForm({ ...form, model_type: e.target.value })}>
                <option value="multifactor_ridge">تنقيب متعدد العوامل (Ridge موسمي + تصحيح البقايا)</option>
              </select>
            </div>
            <div className="grid grid-cols-2 gap-3">
              <div><label className="label">من تاريخ</label><input className="input" type="date" value={form.period_start} onChange={e => setForm({ ...form, period_start: e.target.value })} required /></div>
              <div><label className="label">إلى تاريخ</label><input className="input" type="date" value={form.period_end} onChange={e => setForm({ ...form, period_end: e.target.value })} required /></div>
            </div>
            <div><label className="label">أفق التنبؤ (أيام)</label><input className="input" type="number" min={7} max={365} value={form.horizon_days} onChange={e => setForm({ ...form, horizon_days: e.target.value })} /></div>
            <button className="btn btn-primary w-full justify-center"><Play size={16} /> تشغيل التنبؤ</button>
          </form>
          <p className="text-xs text-gray-500 mt-3 leading-5">يلزم ١٢ شهراً تاريخياً على الأقل مع ٦ أشهر من العام السابق وعاملين من (الأسعار / الأمطار والمناخ / العرض)؛ وإلا يُرجع النظام «بيانات غير كافية» دون أرقام مضللة. المخرجات تقديرية شهرية وليست قيماً حقيقية.</p>
        </div>

        <div className="card p-5 lg:col-span-2">
          <h3 className="font-bold text-gray-800 mb-4">نتيجة التنبؤ وتفسير العوامل</h3>
          {!selected && <EmptyState text="اختر تنبؤاً من السجل أو قم بتشغيل نموذج جديد لعرض النتائج." />}
          {selected && (
            <div className="space-y-4">
              <div className="flex flex-wrap gap-2 items-center">
                <span className="badge badge-green">{selected.crop?.name}</span>
                <span className="badge badge-gray">{selected.market?.name || selected.region?.name || 'كل الولاية الشمالية'}</span>
                <span className="badge badge-gray">Ridge متعدد العوامل</span>
                <span className={`badge ${selected.status === 'completed' ? 'badge-green' : selected.status === 'insufficient_data' ? 'badge-yellow' : 'badge-red'}`}>
                  {selected.status === 'completed' ? 'مكتمل' : selected.status === 'insufficient_data' ? 'بيانات غير كافية' : selected.status}
                </span>
                {params.trend && <span className="badge badge-yellow">{params.trend}</span>}
                {params.r2 !== undefined && <span className="badge badge-green">R² = {params.r2}</span>}
                {params.backtest?.mape !== undefined && <span className="badge badge-gray">خطأ التحقق MAPE = {params.backtest.mape}%</span>}
              </div>
              {selected.notes && <div className="text-sm bg-amber-50 border border-amber-100 text-amber-800 rounded-xl p-3 leading-6">{selected.notes}</div>}

              {weights.length > 0 && (
                <div className="border rounded-xl p-4">
                  <h4 className="font-bold text-sm text-gray-800 mb-3 flex items-center gap-2"><TrendingUp size={16} className="text-green-700" /> أوزان العوامل المستخرجة من البيانات (تأثير نسبي)</h4>
                  <div className="space-y-2">
                    {weights.map((w: any) => (
                      <div key={w.key} className="grid grid-cols-[1fr_140px_46px] sm:grid-cols-[1fr_180px_60px] items-center gap-2 text-xs">
                        <span className="text-gray-700 truncate">{w.label} <span className="text-gray-400">({w.direction})</span></span>
                        <div className="h-2 bg-gray-100 rounded-full overflow-hidden"><div className="h-full bg-green-600 rounded-full" style={{ width: `${Math.min(100, w.weight)}%` }} /></div>
                        <span className="text-left font-semibold text-gray-700">{w.weight}%</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              {params.backtest && (
                <div className="border rounded-xl p-4 bg-gray-50 text-xs text-gray-700 space-y-1">
                  <div className="font-bold flex items-center gap-2 text-gray-800"><ShieldCheck size={16} className="text-green-700" /> التحقق الزمني (Backtest)</div>
                  <div>تدريب: {params.backtest.train_from} ← {params.backtest.train_to} | اختبار: {params.backtest.test_from} ← {params.backtest.test_to} ({params.backtest.holdout_months} أشهر)</div>
                  <div>متوسط الخطأ النسبي MAPE: <strong>{params.backtest.mape}%</strong> | معامل التفسير على الاختبار R²: <strong>{params.backtest.r2}</strong></div>
                  <div>التغطية: {input.months} شهراً | أشهر العام السابق: {input.yoy_months} | الأسعار: {input.price_months} | الطقس: {input.weather_months} | العرض: {input.supply_months}</div>
                </div>
              )}

              {params.season_index && (
                <div className="border rounded-xl p-3 text-xs">
                  <div className="font-bold text-gray-800 mb-2">المؤشر الموسمي المستخرج (متوسط الطلب لكل شهر ÷ المتوسط العام)</div>
                  <div className="grid grid-cols-6 sm:grid-cols-12 gap-1 text-center">
                    {Object.entries(params.season_index).map(([m, v]: any) => (
                      <div key={m} className="bg-green-50 rounded-lg py-1.5">
                        <div className="text-gray-500">{MONTH_NAMES[Number(m) - 1]?.slice(0, 3)}</div>
                        <div className="font-bold text-green-800">{v}</div>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              {selected.results?.length > 0 ? (
                <>
                  <div className="h-72">
                    <ResponsiveContainer width="100%" height="100%">
                      <LineChart data={selected.results}>
                        <CartesianGrid strokeDasharray="3 3" />
                        <XAxis dataKey="target_date" tick={{ fontSize: 10 }} />
                        <YAxis tick={{ fontSize: 10 }} />
                        <Tooltip />
                        <Legend />
                        <Line type="monotone" dataKey="predicted_demand" name="الطلب المقدَّر" stroke="#15803d" strokeWidth={2.5} dot={false} />
                        <Line type="monotone" dataKey="upper_bound" name="الحد الأعلى" stroke="#d4a017" strokeDasharray="4 4" dot={false} />
                        <Line type="monotone" dataKey="lower_bound" name="الحد الأدنى" stroke="#94a3b8" strokeDasharray="4 4" dot={false} />
                      </LineChart>
                    </ResponsiveContainer>
                  </div>
                  <div className="table-wrap">
                    <table>
                      <thead><tr><th>الشهر المستهدف</th><th>الطلب المقدَّر</th><th>الحد الأدنى</th><th>الحد الأعلى</th><th>الثقة</th><th>تفسير العامل</th></tr></thead>
                      <tbody>
                        {selected.results.slice(0, 15).map((r: any) => (
                          <tr key={r.id}>
                            <td>{r.target_date}</td><td className="font-semibold">{r.predicted_demand} {r.unit}</td>
                            <td>{r.lower_bound}</td><td>{r.upper_bound}</td><td>{r.confidence_percent}%</td>
                            <td className="text-xs text-gray-600">{r.notes}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </>
              ) : (
                <EmptyState text="لا توجد نتائج تنبؤية. السبب غالباً نقص البيانات التاريخية أو غياب العوامل المطلوبة." />
              )}
            </div>
          )}
        </div>
      </div>

      <div className="card p-4">
        <div className="flex items-center justify-between mb-4">
          <h3 className="font-bold text-gray-800">سجل التنبؤات</h3>
          {loading && <span className="text-sm text-gray-500">جاري التحميل...</span>}
        </div>
        <div className="table-wrap">
          <table>
            <thead><tr><th>المحصول</th><th>الخوارزمية</th><th>الفترة</th><th>الأفق</th><th>R²</th><th>الحالة</th><th>إجراءات</th></tr></thead>
            <tbody>
              {forecasts.map((f: any) => (
                <tr key={f.id}>
                  <td>{f.crop?.name || '—'}</td>
                  <td className="text-xs">Ridge متعدد العوامل</td>
                  <td className="text-xs text-gray-600">{f.period_start} إلى {f.period_end}</td>
                  <td>{f.horizon_days} يوم</td>
                  <td>{f.parameters?.r2 ?? '—'}</td>
                  <td>{f.status === 'completed' ? <span className="badge badge-green">مكتمل</span> : f.status === 'insufficient_data' ? <span className="badge badge-yellow">بيانات غير كافية</span> : <span className="badge badge-gray">{f.status}</span>}</td>
                  <td>
                    <div className="flex gap-2">
                      <button className="p-2 rounded-lg hover:bg-gray-100 text-blue-700" onClick={() => openForecast(f.id)}><Eye size={16} /></button>
                      <button className="p-2 rounded-lg hover:bg-red-50 text-red-600" onClick={() => remove(f.id)}><Trash2 size={16} /></button>
                    </div>
                  </td>
                </tr>
              ))}
              {forecasts.length === 0 && <tr><td colSpan={7}><EmptyState text="لا توجد تنبؤات بعد" /></td></tr>}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
