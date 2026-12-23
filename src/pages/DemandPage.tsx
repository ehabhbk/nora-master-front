import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';
import api from '../services/api';
import { ResponsiveContainer, BarChart, Bar, XAxis, YAxis, Tooltip, CartesianGrid, Legend } from 'recharts';

export default function DemandPage() {
  const [crops, setCrops] = useState<any[]>([]);
  const [markets, setMarkets] = useState<any[]>([]);
  const [regions, setRegions] = useState<any[]>([]);
  const [analysis, setAnalysis] = useState<any>(null);
  useEffect(() => {
    Promise.all([apiGet('/crops',{per_page:200}), apiGet('/markets',{per_page:200}), apiGet('/regions',{per_page:200})]).then(([c,m,r])=>{
      setCrops(c.data||c||[]); setMarkets(m.data||m||[]); setRegions(r.data||r||[]);
    }).catch(()=>{});
    api.get('/supply-demand/analysis').then(r=>setAnalysis(r.data)).catch(()=>{});
  }, []);

  return (
    <div className="space-y-6">
      <div>
        <h1 className="page-title">تحليل العرض والطلب</h1>
        <p className="page-sub">مقارنة الطلب والعرض واكتشاف الفجوات والمحاصيل الحرجة</p>
      </div>

      <div className="grid sm:grid-cols-3 gap-4">
        <div className="card p-4"><div className="text-sm text-gray-500">محاصيل تعاني نقص عرض</div><div className="text-2xl font-extrabold text-red-600 mt-1">{analysis?.summary?.shortage_count ?? 0}</div></div>
        <div className="card p-4"><div className="text-sm text-gray-500">محاصيل بفائض عرض</div><div className="text-2xl font-extrabold text-amber-600 mt-1">{analysis?.summary?.surplus_count ?? 0}</div></div>
        <div className="card p-4"><div className="text-sm text-gray-500">محاصيل متوازنة</div><div className="text-2xl font-extrabold text-green-700 mt-1">{analysis?.summary?.balanced_count ?? 0}</div></div>
      </div>

      <div className="card p-4">
        <h3 className="font-bold text-gray-800 mb-4">فجوة العرض والطلب حسب المحصول</h3>
        <div className="h-80">
          <ResponsiveContainer width="100%" height="100%">
            <BarChart data={analysis?.items || []}>
              <CartesianGrid strokeDasharray="3 3" />
              <XAxis dataKey="crop_name" tick={{fontSize:11}} />
              <YAxis tick={{fontSize:11}} />
              <Tooltip />
              <Legend />
              <Bar dataKey="demand_qty" name="الطلب" fill="#d4a017" radius={[6,6,0,0]} />
              <Bar dataKey="supplied_qty" name="المعروض" fill="#15803d" radius={[6,6,0,0]} />
              <Bar dataKey="stock_qty" name="المخزون" fill="#0ea5e9" radius={[6,6,0,0]} />
            </BarChart>
          </ResponsiveContainer>
        </div>
        <div className="table-wrap mt-4">
          <table>
            <thead><tr><th>المحصول</th><th>الطلب</th><th>المعروض</th><th>المخزون</th><th>الفجوة</th><th>الحالة</th></tr></thead>
            <tbody>
              {(analysis?.items||[]).map((r:any)=> (
                <tr key={r.crop_id}>
                  <td className="font-medium">{r.crop_name}</td>
                  <td>{r.demand_qty}</td>
                  <td>{r.supplied_qty}</td>
                  <td>{r.stock_qty}</td>
                  <td className={r.gap>0?'text-red-600 font-bold':r.gap<0?'text-amber-700 font-bold':'text-green-700 font-bold'}>{r.gap}</td>
                  <td>{r.status==='shortage'?<span className="badge badge-red">نقص</span>:r.status==='surplus'?<span className="badge badge-yellow">فائض</span>:<span className="badge badge-green">متوازن</span>}</td>
                </tr>
              ))}
              {(!analysis?.items || analysis.items.length===0) && <tr><td colSpan={6} className="text-center text-gray-500 py-6">لا توجد بيانات كافية</td></tr>}
            </tbody>
          </table>
        </div>
      </div>

      <CrudPage title="سجلات الطلب" subtitle="تسجيل بيانات الطلب حسب المحصول والمنطقة والفترة"
        endpoint="/demand-records"
        fields={[
          { name:'crop_id', label:'المحصول', type:'select', required:true, options:crops.map(c=>({value:c.id,label:c.name})), render:(_:any,r:any)=>r.crop?.name||'—' },
          { name:'region_id', label:'المنطقة', type:'select', options:regions.map(r=>({value:r.id,label:r.name})), render:(_:any,r:any)=>r.region?.name||'—' },
          { name:'market_id', label:'السوق', type:'select', options:markets.map(m=>({value:m.id,label:m.name})), render:(_:any,r:any)=>r.market?.name||'—' },
          { name:'period_start', label:'بداية الفترة', type:'date', required:true },
          { name:'period_end', label:'نهاية الفترة', type:'date', required:true },
          { name:'demand_quantity', label:'كمية الطلب', type:'number', required:true },
          { name:'supplied_quantity', label:'الكمية المعروضة', type:'number' },
          { name:'unit', label:'الوحدة' },
          { name:'demand_level', label:'مستوى الطلب', type:'select', options:[{value:'low',label:'منخفض'},{value:'medium',label:'متوسط'},{value:'high',label:'مرتفع'},{value:'critical',label:'حرج'}], render:(v:string)=>({low:'منخفض',medium:'متوسط',high:'مرتفع',critical:'حرج'} as any)[v]||v },
          { name:'source_type', label:'مصدر البيانات', placeholder:'sales / survey / market' },
          { name:'notes', label:'ملاحظات', type:'textarea', colSpan:2 },
        ]}
      />
    </div>
  );
}
