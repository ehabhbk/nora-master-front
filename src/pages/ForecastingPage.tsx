import { useEffect, useState } from 'react';
import api from '../services/api';
import { EmptyState } from '../components/UI';
import { Brain, Play , Trash2, Eye } from 'lucide-react';
import { ResponsiveContainer, LineChart, Line, XAxis, YAxis, Tooltip, CartesianGrid, Legend } from 'recharts';

export default function ForecastingPage() {
  const [crops, setCrops] = useState<any[]>([]);
  const [regions, setRegions] = useState<any[]>([]);
  const [markets, setMarkets] = useState<any[]>([]);
  const [forecasts, setForecasts] = useState<any[]>([]);
  const [loading, setLoading] = useState(false);
  const [form, setForm] = useState({ crop_id:'', region_id:'', market_id:'', model_type:'moving_average', period_start:'2025-09-01', period_end:'2026-04-30', horizon_days:'30', notes:'' });
  const [selected, setSelected] = useState<any>(null);
  const [error, setError] = useState('');

  const load = async () => {
    setLoading(true);
    try { const r = await api.get('/forecasts', { params: { per_page: 50 } }); setForecasts(r.data.data || r.data || []); } finally { setLoading(false); }
  };
  useEffect(() => { Promise.all([api.get('/crops?per_page=200'), api.get('/regions?per_page=200'), api.get('/markets?per_page=200')]).then(([c,r,m])=>{ setCrops(c.data.data||c.data||[]); setRegions(r.data.data||r.data||[]); setMarkets(m.data.data||m.data||[]); }); load(); }, []);

  const submit = async (e: React.FormEvent) => {
    e.preventDefault(); setError('');
    try {
      const payload: any = {...form}; if(!payload.region_id) delete payload.region_id; if(!payload.market_id) delete payload.market_id; if(!payload.notes) delete payload.notes;
      const { data } = await api.post('/forecasts', payload);
      setSelected(data);
      load();
    } catch (err:any) { setError(err?.response?.data?.message || 'تعذر تشغيل التنبؤ'); }
  };

  const openForecast = async (id:number) => { const {data} = await api.get(`/forecasts/${id}`); setSelected(data); };
  const remove = async (id:number) => { if(!confirm('حذف هذا التنبؤ؟')) return; await api.delete(`/forecasts/${id}`); if(selected?.id===id) setSelected(null); load(); };

  return (
    <div className="space-y-6">
      <div>
        <h1 className="page-title">التنبؤ بالطلب الزراعي</h1>
        <p className="page-sub">تحليل البيانات التاريخية وتقدير الطلب المستقبلي (نتائج تقديرية وليست قيماً حقيقية عند نقص البيانات)</p>
      </div>

      <div className="grid lg:grid-cols-3 gap-4">
        <div className="card p-5 lg:col-span-1">
          <h3 className="font-bold text-gray-800 mb-4 flex items-center gap-2"><Brain size={18} className="text-green-700"/> إعداد نموذج التنبؤ</h3>
          {error && <div className="mb-3 bg-red-50 text-red-700 rounded-lg p-3 text-sm">{error}</div>}
          <form onSubmit={submit} className="space-y-3">
            <div><label className="label">المحصول</label><select className="input" value={form.crop_id} onChange={e=>setForm({...form,crop_id:e.target.value})} required><option value="">اختر المحصول</option>{crops.map(c=><option key={c.id} value={c.id}>{c.name}</option>)}</select></div>
            <div><label className="label">المنطقة (اختياري)</label><select className="input" value={form.region_id} onChange={e=>setForm({...form,region_id:e.target.value})}><option value="">كل المناطق</option>{regions.map(r=><option key={r.id} value={r.id}>{r.name}</option>)}</select></div>
            <div><label className="label">السوق (اختياري)</label><select className="input" value={form.market_id} onChange={e=>setForm({...form,market_id:e.target.value})}><option value="">كل الأسواق</option>{markets.map(m=><option key={m.id} value={m.id}>{m.name}</option>)}</select></div>
            <div><label className="label">النموذج</label><select className="input" value={form.model_type} onChange={e=>setForm({...form,model_type:e.target.value})}>
              <option value="moving_average">Moving Average (متوسط متحرك)</option>
              <option value="exponential_smoothing">Exponential Smoothing (تمهيد أسي)</option>
              <option value="arima">ARIMA (مبسط / تجريبي)</option>
            </select></div>
            <div className="grid grid-cols-2 gap-3">
              <div><label className="label">من تاريخ</label><input className="input" type="date" value={form.period_start} onChange={e=>setForm({...form,period_start:e.target.value})} required /></div>
              <div><label className="label">إلى تاريخ</label><input className="input" type="date" value={form.period_end} onChange={e=>setForm({...form,period_end:e.target.value})} required /></div>
            </div>
            <div><label className="label">أفق التنبؤ (أيام)</label><input className="input" type="number" min={7} max={365} value={form.horizon_days} onChange={e=>setForm({...form,horizon_days:e.target.value})} /></div>
            <button className="btn btn-primary w-full justify-center"><Play size={16}/> تشغيل التنبؤ</button>
          </form>
          <p className="text-xs text-gray-500 mt-3 leading-5">يعتمد النموذج على سجلات الطلب والمبيعات التاريخية. عند نقص البيانات سيعرض النظام حالة "بيانات غير كافية" ولن يعرض تنبؤاً مضللاً.</p>
        </div>

        <div className="card p-5 lg:col-span-2">
          <h3 className="font-bold text-gray-800 mb-4">نتيجة التنبؤ</h3>
          {!selected && <EmptyState text="اختر تنبؤاً أو قم بتشغيل نموذج جديد لعرض النتائج." />}
          {selected && (
            <div className="space-y-4">
              <div className="flex flex-wrap gap-2 items-center">
                <span className="badge badge-green">{selected.crop?.name}</span>
                <span className="badge badge-gray">{selected.model_type}</span>
                <span className={`badge ${selected.status==='completed'?'badge-green':selected.status==='insufficient_data'?'badge-yellow':'badge-red'}`}>
                  {selected.status==='completed'?'مكتمل':selected.status==='insufficient_data'?'بيانات غير كافية':selected.status}
                </span>
                {selected.parameters?.trend && <span className="badge badge-yellow">{selected.parameters.trend}</span>}
              </div>
              {selected.notes && <div className="text-sm bg-amber-50 border border-amber-100 text-amber-800 rounded-xl p-3">{selected.notes}</div>}

              {selected.results?.length > 0 ? (
                <>
                  <div className="h-72">
                    <ResponsiveContainer width="100%" height="100%">
                      <LineChart data={selected.results}>
                        <CartesianGrid strokeDasharray="3 3" />
                        <XAxis dataKey="target_date" tick={{fontSize:10}} />
                        <YAxis tick={{fontSize:10}} />
                        <Tooltip />
                        <Legend />
                        <Line type="monotone" dataKey="predicted_demand" name="الطلب المتوقع" stroke="#15803d" strokeWidth={2.5} dot={false} />
                        <Line type="monotone" dataKey="upper_bound" name="الحد الأعلى" stroke="#d4a017" strokeDasharray="4 4" dot={false} />
                        <Line type="monotone" dataKey="lower_bound" name="الحد الأدنى" stroke="#94a3b8" strokeDasharray="4 4" dot={false} />
                      </LineChart>
                    </ResponsiveContainer>
                  </div>
                  <div className="table-wrap">
                    <table>
                      <thead><tr><th>التاريخ</th><th>الطلب المتوقع</th><th>الحد الأدنى</th><th>الحد الأعلى</th><th>الثقة</th></tr></thead>
                      <tbody>
                        {selected.results.slice(0,15).map((r:any)=>(<tr key={r.id}><td>{r.target_date}</td><td className="font-semibold">{r.predicted_demand}</td><td>{r.lower_bound}</td><td>{r.upper_bound}</td><td>{r.confidence_percent}%</td></tr>))}
                      </tbody>
                    </table>
                  </div>
                </>
              ) : (
                <EmptyState text="لا توجد نتائج تنبؤية. السبب غالباً نقص البيانات التاريخية." />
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
            <thead><tr><th>المحصول</th><th>النموذج</th><th>الفترة</th><th>الأفق</th><th>الحالة</th><th>إجراءات</th></tr></thead>
            <tbody>
              {forecasts.map((f:any)=> (
                <tr key={f.id}>
                  <td>{f.crop?.name || '—'}</td>
                  <td>{f.model_type}</td>
                  <td className="text-xs text-gray-600">{f.period_start} ? {f.period_end}</td>
                  <td>{f.horizon_days} يوم</td>
                  <td>{f.status==='completed'?<span className="badge badge-green">مكتمل</span>:f.status==='insufficient_data'?<span className="badge badge-yellow">بيانات غير كافية</span>:<span className="badge badge-gray">{f.status}</span>}</td>
                  <td>
                    <div className="flex gap-2">
                      <button className="p-2 rounded-lg hover:bg-gray-100 text-blue-700" onClick={()=>openForecast(f.id)}><Eye size={16}/></button>
                      <button className="p-2 rounded-lg hover:bg-red-50 text-red-600" onClick={()=>remove(f.id)}><Trash2 size={16}/></button>
                    </div>
                  </td>
                </tr>
              ))}
              {forecasts.length===0 && <tr><td colSpan={6}><EmptyState text="لا توجد تنبؤات بعد" /></td></tr>}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}

