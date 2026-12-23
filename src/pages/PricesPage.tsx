import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';
import api from '../services/api';
import { ResponsiveContainer, LineChart, Line, XAxis, YAxis, Tooltip, CartesianGrid, Legend } from 'recharts';

export default function PricesPage() {
  const [markets, setMarkets] = useState<any[]>([]);
  const [crops, setCrops] = useState<any[]>([]);
  const [compareCrop, setCompareCrop] = useState('');
  const [comparison, setComparison] = useState<any>(null);
  useEffect(() => {
    apiGet('/markets', { per_page: 200 }).then(d=>setMarkets(d.data||d||[])).catch(()=>{});
    apiGet('/crops', { per_page: 200 }).then(d=>setCrops(d.data||d||[])).catch(()=>{});
  }, []);
  useEffect(() => {
    if (!compareCrop && crops.length) setCompareCrop(String(crops[0].id));
  }, [crops]);
  useEffect(() => {
    if (!compareCrop) return;
    api.get('/market-prices-analytics/compare', { params: { crop_id: compareCrop, days: 120 } }).then(r=>setComparison(r.data)).catch(()=>{});
  }, [compareCrop]);

  return (
    <div className="space-y-6">
      <div>
        <h1 className="page-title">أسعار الأسواق</h1>
        <p className="page-sub">تسجيل ومراقبة أسعار المحاصيل ومقارنة الأسواق</p>
      </div>

      <div className="card p-4">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
          <h3 className="font-bold text-gray-800">مقارنة الأسعار بين الأسواق</h3>
          <select className="input max-w-xs" value={compareCrop} onChange={e=>setCompareCrop(e.target.value)}>
            <option value="">اختر المحصول</option>
            {crops.map(c=><option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
        </div>
        {comparison && (
          <>
            <div className="grid sm:grid-cols-3 gap-3 mb-4">
              <div className="bg-green-50 border border-green-100 rounded-xl p-3">
                <div className="text-xs text-green-700 mb-1">أفضل سوق (أقل/أفضل سعر شراء)</div>
                <div className="font-bold text-green-900">{comparison.summary?.best_market?.market_name || '—'}</div>
                <div className="text-sm text-green-700">{comparison.summary?.best_market?.latest_price ?? '—'}</div>
              </div>
              <div className="bg-amber-50 border border-amber-100 rounded-xl p-3">
                <div className="text-xs text-amber-700 mb-1">أعلى سوق سعراً</div>
                <div className="font-bold text-amber-900">{comparison.summary?.highest_market?.market_name || '—'}</div>
                <div className="text-sm text-amber-700">{comparison.summary?.highest_market?.latest_price ?? '—'}</div>
              </div>
              <div className="bg-gray-50 border border-gray-100 rounded-xl p-3">
                <div className="text-xs text-gray-600 mb-1">عدد الأسواق المقارنة</div>
                <div className="font-bold text-gray-900">{comparison.summary?.markets_count ?? 0}</div>
              </div>
            </div>
            <div className="h-72">
              <ResponsiveContainer width="100%" height="100%">
                <LineChart data={(comparison.series||[]).filter((s:any)=>String(s.crop) === String(crops.find(c=>String(c.id)===String(compareCrop))?.name))}>
                  <CartesianGrid strokeDasharray="3 3" />
                  <XAxis dataKey="date" tick={{fontSize:11}} />
                  <YAxis tick={{fontSize:11}} />
                  <Tooltip />
                  <Legend />
                  <Line type="monotone" dataKey="retail_price" name="سعر التجزئة" stroke="#15803d" dot={false} />
                  <Line type="monotone" dataKey="wholesale_price" name="سعر الجملة" stroke="#d4a017" dot={false} />
                </LineChart>
              </ResponsiveContainer>
            </div>
            <div className="table-wrap mt-4">
              <table>
                <thead><tr><th>السوق</th><th>آخر سعر</th><th>السعر السابق</th><th>نسبة التغير</th><th>متوسط</th><th>أدنى</th><th>أعلى</th></tr></thead>
                <tbody>
                  {(comparison.markets||[]).map((m:any,i:number)=>(
                    <tr key={i}>
                      <td>{m.market_name}</td>
                      <td>{m.latest_price}</td>
                      <td>{m.previous_price ?? '—'}</td>
                      <td className={m.change_percent>0?'text-red-600 font-semibold':m.change_percent<0?'text-green-700 font-semibold':''}>{m.change_percent!=null?`${m.change_percent}%`:'—'}</td>
                      <td>{m.average_price}</td>
                      <td>{m.min_price}</td>
                      <td>{m.max_price}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </>
        )}
      </div>

      <CrudPage
        title="سجل الأسعار"
        subtitle="إدخال ومتابعة أسعار الجملة والتجزئة"
        endpoint="/market-prices"
        fields={[
          { name:'market_id', label:'السوق', type:'select', required:true, options:markets.map(m=>({value:m.id,label:m.name})), render:(_:any,r:any)=>r.market?.name||'—' },
          { name:'crop_id', label:'المحصول', type:'select', required:true, options:crops.map(c=>({value:c.id,label:c.name})), render:(_:any,r:any)=>r.crop?.name||'—' },
          { name:'price_date', label:'تاريخ السعر', type:'date', required:true },
          { name:'wholesale_price', label:'سعر الجملة', type:'number' },
          { name:'retail_price', label:'سعر التجزئة', type:'number' },
          { name:'min_price', label:'أدنى سعر', type:'number' },
          { name:'max_price', label:'أعلى سعر', type:'number' },
          { name:'currency', label:'العملة', placeholder:'SDG' },
          { name:'unit', label:'الوحدة', placeholder:'كجم / طن' },
          { name:'price_trend', label:'الاتجاه', type:'select', options:[{value:'up',label:'ارتفاع'},{value:'down',label:'انخفاض'},{value:'stable',label:'مستقر'}], render:(v:string)=>v==='up'?<span className="badge badge-red">ارتفاع</span>:v==='down'?<span className="badge badge-green">انخفاض</span>:v==='stable'?<span className="badge badge-gray">مستقر</span>:'—' },
          { name:'change_percent', label:'نسبة التغير %', type:'number' },
          { name:'notes', label:'ملاحظات', type:'textarea', colSpan:2 },
        ]}
      />
    </div>
  );
}
