import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../services/api';
import { StatCard } from '../components/UI';
import { Users, MapPin, Sprout, TrendingUp, Store, BarChart3, AlertTriangle, Activity } from 'lucide-react';
import { ResponsiveContainer, LineChart, Line, XAxis, YAxis, Tooltip, CartesianGrid, BarChart, Bar, Legend } from 'recharts';


export default function DashboardPage() {
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => { api.get('/dashboard').then(r => setData(r.data)).finally(()=>setLoading(false)); }, []);

  if (loading) return <div className="text-gray-500">جاري تحميل لوحة التحكم...</div>;
  if (!data) return <div className="text-red-600">تعذر تحميل البيانات.</div>;

  const k = data.kpis || {};
  const c = data.charts || {};

  return (
    <div className="space-y-6">
      <div>
        <h1 className="page-title">لوحة التحكم الرئيسية</h1>
        <p className="page-sub">نظرة شاملة على الإنتاج والأسواق والطلب والتنبؤات</p>
      </div>

      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard label="المزارعون" value={k.farmers} icon={<Users size={20}/>} tone="green" />
        <StatCard label="المزارع" value={k.farms} icon={<MapPin size={20}/>} tone="green" />
        <StatCard label="المحاصيل المسجلة" value={k.crops} icon={<Sprout size={20}/>} tone="amber" />
        <StatCard label="إجمالي الإنتاج" value={Number(k.total_production||0).toLocaleString('ar-EG')} icon={<Activity size={20}/>} tone="blue" sub="وحدة (حسب السجلات)" />
        <StatCard label="الأسواق المسجلة" value={k.markets} icon={<Store size={20}/>} tone="green" />
        <StatCard label="متوسط الأسعار" value={Number(k.avg_price||0).toLocaleString('ar-EG')} icon={<TrendingUp size={20}/>} tone="amber" sub="عملة محلية" />
        <StatCard label="فجوة العرض والطلب" value={Number(k.supply_demand_gap||0).toLocaleString('ar-EG')} icon={<BarChart3 size={20}/>} tone={k.supply_demand_gap > 0 ? 'red' : 'green'} sub={k.supply_demand_gap > 0 ? 'نقص في المعروض' : 'فائض/توازن'} />
        <StatCard label="جودة البيانات" value={`${k.data_completeness || 0}%`} icon={<AlertTriangle size={20}/>} tone={k.data_completeness >= 90 ? 'green' : 'amber'} sub={`قيم مفقودة: ${k.missing_data_alerts || 0}`} />
      </div>

      <div className="grid lg:grid-cols-2 gap-4">
        <div className="card p-4">
          <h3 className="font-bold text-gray-800 mb-4">تغير متوسط الأسعار (شهري)</h3>
          <div className="h-72">
            <ResponsiveContainer width="100%" height="100%">
              <LineChart data={c.price_trend || []}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis dataKey="month" tick={{fontSize:11}} />
                <YAxis tick={{fontSize:11}} />
                <Tooltip />
                <Line type="monotone" dataKey="avg_price" name="متوسط السعر" stroke="#15803d" strokeWidth={2.5} dot={{r:3}} />
              </LineChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="card p-4">
          <h3 className="font-bold text-gray-800 mb-4">حجم الإنتاج حسب المحصول</h3>
          <div className="h-72">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={c.production_by_crop || []}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis dataKey="name" tick={{fontSize:11}} />
                <YAxis tick={{fontSize:11}} />
                <Tooltip />
                <Bar dataKey="value" name="الإنتاج" fill="#16a34a" radius={[6,6,0,0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="card p-4">
          <h3 className="font-bold text-gray-800 mb-4">العرض مقابل الطلب</h3>
          <div className="h-72">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={c.supply_demand || []}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis dataKey="name" tick={{fontSize:11}} />
                <YAxis tick={{fontSize:11}} />
                <Tooltip />
                <Legend />
                <Bar dataKey="demand" name="الطلب" fill="#d4a017" radius={[6,6,0,0]} />
                <Bar dataKey="supply" name="العرض" fill="#15803d" radius={[6,6,0,0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="card p-4">
          <h3 className="font-bold text-gray-800 mb-4">مقارنة أسعار الأسواق</h3>
          <div className="h-72">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={c.market_comparison || []} layout="vertical" margin={{right:20,left:10}}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis type="number" tick={{fontSize:11}} />
                <YAxis dataKey="name" type="category" tick={{fontSize:11}} width={110} />
                <Tooltip />
                <Bar dataKey="avg_price" name="متوسط السعر" fill="#0ea5e9" radius={[0,6,6,0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>
      </div>

      <div className="grid lg:grid-cols-3 gap-4">
        <div className="card p-4 lg:col-span-1">
          <h3 className="font-bold text-gray-800 mb-4">المحاصيل الأكثر طلباً</h3>
          <div className="space-y-3">
            {(k.most_demanded || []).map((item: any, i: number) => (
              <div key={i} className="flex items-center justify-between gap-3">
                <div className="flex items-center gap-2 min-w-0">
                  <span className="w-7 h-7 rounded-lg bg-green-100 text-green-800 flex items-center justify-center text-xs font-bold">{i+1}</span>
                  <span className="text-sm font-medium truncate">{item.crop || '—'}</span>
                </div>
                <span className="text-sm text-gray-600 font-semibold">{Number(item.value||0).toLocaleString('ar-EG')}</span>
              </div>
            ))}
            {(!k.most_demanded || k.most_demanded.length === 0) && <div className="text-sm text-gray-500">لا توجد بيانات كافية</div>}
          </div>
        </div>

        <div className="card p-4 lg:col-span-1">
          <h3 className="font-bold text-gray-800 mb-4">التغير الموسمي للطلب</h3>
          <div className="h-64">
            <ResponsiveContainer width="100%" height="100%">
              <LineChart data={c.seasonal_demand || []}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis dataKey="month" tick={{fontSize:10}} />
                <YAxis tick={{fontSize:10}} />
                <Tooltip />
                <Line type="monotone" dataKey="demand_qty" name="الطلب" stroke="#d4a017" strokeWidth={2.5} />
              </LineChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="card p-4 lg:col-span-1">
          <h3 className="font-bold text-gray-800 mb-4">آخر التوصيات</h3>
          <div className="space-y-3">
            {(data.recent_recommendations || []).map((r: any) => (
              <div key={r.id} className="border border-gray-100 rounded-xl p-3">
                <div className="flex items-center gap-2 mb-1">
                  <span className={`badge ${r.priority==='high'?'badge-red':r.priority==='medium'?'badge-yellow':'badge-gray'}`}>{r.priority==='high'?'عالية':r.priority==='medium'?'متوسطة':'منخفضة'}</span>
                  <span className="text-xs text-gray-400">{r.type}</span>
                </div>
                <div className="text-sm font-semibold text-gray-800">{r.title}</div>
                <div className="text-xs text-gray-500 mt-1 line-clamp-2">{r.message}</div>
              </div>
            ))}
            {(!data.recent_recommendations || data.recent_recommendations.length === 0) && <div className="text-sm text-gray-500">لا توجد توصيات بعد</div>}
            <Link to="/recommendations" className="text-sm text-green-700 font-semibold hover:underline inline-block">عرض كل التوصيات ?</Link>
          </div>
        </div>
      </div>
    </div>
  );
}



