import { useEffect, useState } from 'react';
import api from '../services/api';
import { EmptyState } from '../components/UI';
import { RefreshCw, ShieldCheck } from 'lucide-react';

export default function DataQualityPage() {
  const [reports, setReports] = useState<any[]>([]);
  const [loading, setLoading] = useState(false);
  const load = async () => { setLoading(true); try { const r = await api.get('/data-quality?per_page=50'); setReports(r.data.data||r.data||[]); } finally { setLoading(false); } };
  useEffect(()=>{ load(); },[]);
  const evaluate = async () => { setLoading(true); try { await api.post('/data-quality/evaluate'); await load(); } finally { setLoading(false); } };
  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between gap-3">
        <div><h1 className="page-title">جودة البيانات واكتمالها</h1><p className="page-sub">مراقبة اكتمال البيانات، القيم المفقودة، والتكرارات</p></div>
        <button className="btn btn-primary" onClick={evaluate}><RefreshCw size={16}/> تشغيل تقييم الجودة</button>
      </div>
      <div className="card p-4">
        <div className="table-wrap">
          <table>
            <thead><tr><th>الكيان</th><th>إجمالي السجلات</th><th>السجلات المكتملة</th><th>قيم مفقودة</th><th>مكررات</th><th>الاكتمال</th><th>الحالة</th><th>التاريخ</th></tr></thead>
            <tbody>
              {reports.map((r:any)=> (
                <tr key={r.id}>
                  <td className="font-medium">{r.entity_type}</td>
                  <td>{r.total_records}</td>
                  <td>{r.complete_records}</td>
                  <td>{r.missing_values}</td>
                  <td>{r.duplicate_records}</td>
                  <td>
                    <div className="flex items-center gap-2">
                      <div className="w-24 h-2 bg-gray-100 rounded-full overflow-hidden"><div className="h-full bg-green-600 rounded-full" style={{width:`${r.completeness_percent}%`}} /></div>
                      <span className="text-sm">{r.completeness_percent}%</span>
                    </div>
                  </td>
                  <td>{r.status==='good'?<span className="badge badge-green">جيد</span>:r.status==='warning'?<span className="badge badge-yellow">تحذير</span>:<span className="badge badge-red">حرج</span>}</td>
                  <td className="text-xs text-gray-500">{r.generated_at ? new Date(r.generated_at).toLocaleString('ar-EG') : '—'}</td>
                </tr>
              ))}
              {!loading && reports.length===0 && <tr><td colSpan={8}><EmptyState text="لا توجد تقارير جودة بعد. اضغط تشغيل تقييم الجودة." /></td></tr>}
            </tbody>
          </table>
        </div>
      </div>
      <div className="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-800 flex gap-2">
        <ShieldCheck size={18} className="mt-0.5 shrink-0" />
        <div>يحسب النظام الاكتمال بناءً على الحقول الأساسية لكل كيان، ويكتشف القيم المفقودة والتكرارات المحتملة. استخدم هذه المؤشرات لتحسين جودة قرارات التنبؤ والتقارير.</div>
      </div>
    </div>
  );
}
