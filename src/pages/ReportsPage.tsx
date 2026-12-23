import { useEffect, useState } from 'react';
import api from '../services/api';
import { EmptyState } from '../components/UI';
import { Download, Printer, Filter } from 'lucide-react';
import { ResponsiveContainer, BarChart, Bar, XAxis, YAxis, Tooltip, CartesianGrid, Legend } from 'recharts';

const tabs = [
  { key:'production', label:'إنتاج زراعي' },
  { key:'prices', label:'الأسعار' },
  { key:'supply-demand', label:'العرض والطلب' },
  { key:'forecast', label:'التنبؤ' },
  { key:'consumers', label:'المستهلكون' },
  { key:'data-quality', label:'جودة البيانات' },
  { key:'markets', label:'أداء الأسواق' },
  { key:'regions-comparison', label:'مقارنة المناطق' },
];

export default function ReportsPage() {
  const [tab, setTab] = useState('production');
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(false);
  const [filters, setFilters] = useState({ from:'', to:'', crop_id:'', region_id:'', market_id:'' });
  const [crops, setCrops] = useState<any[]>([]);
  const [regions, setRegions] = useState<any[]>([]);
  const [markets, setMarkets] = useState<any[]>([]);

  useEffect(()=>{ Promise.all([api.get('/crops?per_page=200'),api.get('/regions?per_page=200'),api.get('/markets?per_page=200')]).then(([c,r,m])=>{ setCrops(c.data.data||c.data||[]); setRegions(r.data.data||r.data||[]); setMarkets(m.data.data||m.data||[]); }).catch(()=>{}); },[]);

  const load = async () => {
    setLoading(true);
    try {
      const params: any = {};
      Object.entries(filters).forEach(([k,v])=>{ if(v) params[k]=v; });
      const r = await api.get(`/reports/${tab}`, { params });
      setData(r.data);
    } finally { setLoading(false); }
  };
  useEffect(()=>{ load(); }, [tab]);

  const exportCSV = () => {
    const rows = data?.rows || data?.by_crop || data?.items || data?.top_crops || [];
    if (!rows.length) return alert('لا توجد بيانات للتصدير');
    const keys = Object.keys(rows[0]).filter(k => typeof rows[0][k] !== 'object');
    const csv = [keys.join(','), ...rows.map((r:any)=>keys.map(k=>JSON.stringify(r[k] ?? '')).join(','))].join('\n');
    const blob = new Blob(['\ufeff'+csv], {type:'text/csv;charset=utf-8;'});
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = `report-${tab}.csv`; a.click();
  };

  const printReport = () => window.print();

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 className="page-title">التقارير والإحصائيات</h1>
          <p className="page-sub">تقارير تحليلية قابلة للعرض والتصدير والطباعة</p>
        </div>
        <div className="flex gap-2">
          <button className="btn btn-outline" onClick={exportCSV}><Download size={16}/> تصدير Excel/CSV</button>
          <button className="btn btn-outline" onClick={printReport}><Printer size={16}/> طباعة / PDF</button>
        </div>
      </div>

      <div className="card p-3 flex flex-wrap gap-2">
        {tabs.map(t => <button key={t.key} onClick={()=>setTab(t.key)} className={`px-3 py-2 rounded-lg text-sm font-semibold ${tab===t.key?'bg-green-700 text-white':'bg-gray-50 text-gray-700 hover:bg-gray-100'}`}>{t.label}</button>)}
      </div>

      <div className="card p-4">
        <div className="flex flex-wrap gap-3 items-end mb-4">
          <div><label className="label">من</label><input type="date" className="input" value={filters.from} onChange={e=>setFilters({...filters,from:e.target.value})} /></div>
          <div><label className="label">إلى</label><input type="date" className="input" value={filters.to} onChange={e=>setFilters({...filters,to:e.target.value})} /></div>
          <div><label className="label">المحصول</label><select className="input" value={filters.crop_id} onChange={e=>setFilters({...filters,crop_id:e.target.value})}><option value="">الكل</option>{crops.map(c=><option key={c.id} value={c.id}>{c.name}</option>)}</select></div>
          <div><label className="label">المنطقة</label><select className="input" value={filters.region_id} onChange={e=>setFilters({...filters,region_id:e.target.value})}><option value="">الكل</option>{regions.map(r=><option key={r.id} value={r.id}>{r.name}</option>)}</select></div>
          <div><label className="label">السوق</label><select className="input" value={filters.market_id} onChange={e=>setFilters({...filters,market_id:e.target.value})}><option value="">الكل</option>{markets.map(m=><option key={m.id} value={m.id}>{m.name}</option>)}</select></div>
          <button className="btn btn-primary" onClick={load}><Filter size={16}/> تطبيق</button>
        </div>

        {loading && <div className="text-sm text-gray-500">جاري تحميل التقرير...</div>}
        {!loading && data && (
          <div className="space-y-4">
            {data.summary && (
              <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                {Object.entries(data.summary).map(([k,v]:any)=> (
                  <div key={k} className="bg-gray-50 rounded-xl p-3 border border-gray-100">
                    <div className="text-xs text-gray-500 mb-1">{k}</div>
                    <div className="font-bold text-gray-900">{typeof v === 'number' ? v.toLocaleString('ar-EG') : String(v)}</div>
                  </div>
                ))}
              </div>
            )}

            {(tab==='production' || tab==='prices' || tab==='supply-demand') && (data.by_crop||[]).length > 0 && (
              <div className="h-72">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={data.by_crop}>
                    <CartesianGrid strokeDasharray="3 3" />
                    <XAxis dataKey="crop" tick={{fontSize:11}} />
                    <YAxis tick={{fontSize:11}} />
                    <Tooltip /><Legend />
                    {tab==='production' && <><Bar dataKey="expected" name="متوقع" fill="#d4a017" /><Bar dataKey="actual" name="فعلي" fill="#15803d" /></>}
                    {tab==='prices' && <><Bar dataKey="avg_price" name="متوسط السعر" fill="#15803d" /><Bar dataKey="max_price" name="أعلى سعر" fill="#dc2626" /></>}
                    {tab==='supply-demand' && <><Bar dataKey="demand" name="الطلب" fill="#d4a017" /><Bar dataKey="supply" name="العرض" fill="#15803d" /></>}
                  </BarChart>
                </ResponsiveContainer>
              </div>
            )}

            {tab==='regions-comparison' && (data.rows||[]).length > 0 && (
              <div className="h-72">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={data.rows}>
                    <CartesianGrid strokeDasharray="3 3" /><XAxis dataKey="region" tick={{fontSize:11}} /><YAxis tick={{fontSize:11}} /><Tooltip /><Legend />
                    <Bar dataKey="production" name="الإنتاج" fill="#15803d" />
                    <Bar dataKey="demand" name="الطلب" fill="#d4a017" />
                  </BarChart>
                </ResponsiveContainer>
              </div>
            )}

            <div className="table-wrap">
              <table>
                <thead><tr>{Object.keys((data.rows||data.by_crop||data.top_crops||[])[0] || {}).filter(k=>typeof ((data.rows||data.by_crop||data.top_crops||[])[0]||{})[k] !== 'object').slice(0,10).map(k=><th key={k}>{k}</th>)}</tr></thead>
                <tbody>
                  {(data.rows||data.by_crop||data.top_crops||[]).slice(0,100).map((row:any,i:number)=> (
                    <tr key={i}>
                      {Object.keys(row).filter(k=>typeof row[k] !== 'object').slice(0,10).map(k=><td key={k}>{String(row[k] ?? '—')}</td>)}
                    </tr>
                  ))}
                  {(!(data.rows||data.by_crop||data.top_crops||[]).length) && <tr><td colSpan={10}><EmptyState text="لا توجد بيانات لهذا التقرير" /></td></tr>}
                </tbody>
              </table>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}

