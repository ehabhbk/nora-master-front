import { useEffect, useState } from 'react';
import api from '../services/api';
import { Modal, EmptyState } from '../components/UI';
import { Plus , BarChart3 } from 'lucide-react';

export default function SurveysPage() {
  const [surveys, setSurveys] = useState<any[]>([]);
  const [loading, setLoading] = useState(false);
  const [open, setOpen] = useState(false);
  const [view, setView] = useState<any>(null);
  const [results, setResults] = useState<any>(null);
  const [form, setForm] = useState<any>({ title:'', description:'', status:'active', start_date:'', end_date:'', questions:[{question_text:'', type:'text', is_required:false, options:''}] });
  const [error, setError] = useState('');

  const load = async () => { setLoading(true); try { const r = await api.get('/surveys?per_page=50'); setSurveys(r.data.data||r.data||[]); } finally { setLoading(false); } };
  useEffect(()=>{ load(); },[]);

  const addQ = () => setForm((p:any)=>({...p, questions:[...p.questions, {question_text:'', type:'text', is_required:false, options:''}]}));
  const setQ = (i:number, k:string, v:any) => setForm((p:any)=>{ const qs=[...p.questions]; qs[i]={...qs[i],[k]:v}; return {...p, questions:qs}; });

  const save = async (e:React.FormEvent) => {
    e.preventDefault(); setError('');
    try {
      const payload = {...form, questions: form.questions.filter((q:any)=>q.question_text.trim()).map((q:any,i:number)=>({
        question_text:q.question_text, type:q.type, is_required:!!q.is_required, order:i,
        options: ['single_choice','multiple_choice','scale'].includes(q.type) ? (typeof q.options==='string' ? q.options.split(',').map((s:string)=>s.trim()).filter(Boolean) : q.options) : null
      }))};
      await api.post('/surveys', payload);
      setOpen(false); setForm({ title:'', description:'', status:'active', start_date:'', end_date:'', questions:[{question_text:'', type:'text', is_required:false, options:''}] }); load();
    } catch (err:any) { setError(err?.response?.data?.message || 'تعذر الحفظ'); }
  };

  const openResults = async (s:any) => { const r = await api.get(`/surveys/${s.id}/results`); setResults(r.data); setView(s); };

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between gap-3">
        <div>
          <h1 className="page-title">استبيانات المستهلكين</h1>
          <p className="page-sub">قياس تفضيلات المستهلكين واحتياجاتهم الشرائية</p>
        </div>
        <button className="btn btn-primary" onClick={()=>setOpen(true)}><Plus size={16}/> إنشاء استبيان</button>
      </div>

      <div className="card p-4">
        <div className="table-wrap">
          <table>
            <thead><tr><th>العنوان</th><th>الفترة</th><th>الحالة</th><th>الأسئلة</th><th>الاستجابات</th><th>إجراءات</th></tr></thead>
            <tbody>
              {surveys.map(s=> (
                <tr key={s.id}>
                  <td><div className="font-medium">{s.title}</div><div className="text-xs text-gray-500">{s.description}</div></td>
                  <td className="text-xs text-gray-600">{s.start_date || '—'} ? {s.end_date || '—'}</td>
                  <td>{s.status==='active'?<span className="badge badge-green">نشط</span>:s.status==='closed'?<span className="badge badge-gray">مغلق</span>:<span className="badge badge-yellow">مسودة</span>}</td>
                  <td>{s.questions_count ?? '—'}</td>
                  <td>{s.responses_count ?? '—'}</td>
                  <td>
                    <div className="flex gap-2">
                      <button className="p-2 rounded-lg hover:bg-gray-100 text-blue-700" onClick={()=>openResults(s)} title="النتائج"><BarChart3 size={16}/></button>
                    </div>
                  </td>
                </tr>
              ))}
              {!loading && surveys.length===0 && <tr><td colSpan={6}><EmptyState text="لا توجد استبيانات" /></td></tr>}
            </tbody>
          </table>
        </div>
      </div>

      <Modal title="إنشاء استبيان" open={open} onClose={()=>setOpen(false)} wide>
        {error && <div className="mb-3 bg-red-50 text-red-700 rounded-lg p-3 text-sm">{error}</div>}
        <form onSubmit={save} className="space-y-4">
          <div><label className="label">عنوان الاستبيان</label><input className="input" value={form.title} onChange={e=>setForm({...form,title:e.target.value})} required /></div>
          <div><label className="label">الوصف</label><textarea className="input" rows={2} value={form.description} onChange={e=>setForm({...form,description:e.target.value})} /></div>
          <div className="grid sm:grid-cols-3 gap-3">
            <div><label className="label">الحالة</label><select className="input" value={form.status} onChange={e=>setForm({...form,status:e.target.value})}><option value="draft">مسودة</option><option value="active">نشط</option><option value="closed">مغلق</option></select></div>
            <div><label className="label">تاريخ البدء</label><input className="input" type="date" value={form.start_date} onChange={e=>setForm({...form,start_date:e.target.value})} /></div>
            <div><label className="label">تاريخ الانتهاء</label><input className="input" type="date" value={form.end_date} onChange={e=>setForm({...form,end_date:e.target.value})} /></div>
          </div>
          <div>
            <div className="flex items-center justify-between mb-2"><label className="label mb-0">الأسئلة</label><button type="button" className="text-sm text-green-700 font-semibold" onClick={addQ}>+ إضافة سؤال</button></div>
            <div className="space-y-3">
              {form.questions.map((q:any,i:number)=>(
                <div key={i} className="border border-gray-200 rounded-xl p-3 grid sm:grid-cols-2 gap-3">
                  <div className="sm:col-span-2"><label className="label">نص السؤال {i+1}</label><input className="input" value={q.question_text} onChange={e=>setQ(i,'question_text',e.target.value)} required /></div>
                  <div><label className="label">نوع السؤال</label><select className="input" value={q.type} onChange={e=>setQ(i,'type',e.target.value)}><option value="text">نصي</option><option value="single_choice">اختيار واحد</option><option value="multiple_choice">اختيارات متعددة</option><option value="scale">مقياس</option><option value="number">رقمي</option></select></div>
                  <div><label className="label">خيارات (مفصولة بفاصلة)</label><input className="input" value={q.options} onChange={e=>setQ(i,'options',e.target.value)} placeholder="مثال: القمح, الذرة, الطماطم" /></div>
                </div>
              ))}
            </div>
          </div>
          <div className="flex gap-2"><button className="btn btn-primary">حفظ الاستبيان</button><button type="button" className="btn btn-outline" onClick={()=>setOpen(false)}>إلغاء</button></div>
        </form>
      </Modal>

      <Modal title={`نتائج الاستبيان: ${view?.title || ''}`} open={!!results} onClose={()=>{setResults(null); setView(null);}} wide>
        {results && (
          <div className="space-y-4">
            {(results.results||[]).map((r:any)=> (
              <div key={r.question_id} className="border border-gray-100 rounded-xl p-4">
                <div className="font-semibold text-gray-800 mb-1">{r.question_text}</div>
                <div className="text-xs text-gray-500 mb-2">عدد الاستجابات: {r.responses_count} | النوع: {r.type}</div>
                {typeof r.summary === 'object' && !Array.isArray(r.summary) && r.summary.avg !== undefined ? (
                  <div className="text-sm text-gray-700">المتوسط: <b>{r.summary.avg}</b> — الأدنى: {r.summary.min} — الأعلى: {r.summary.max}</div>
                ) : typeof r.summary === 'object' && r.summary.samples ? (
                  <ul className="text-sm text-gray-700 list-disc pr-5 space-y-1">{(r.summary.samples||[]).map((s:string,i:number)=><li key={i}>{s}</li>)}</ul>
                ) : (
                  <div className="flex flex-wrap gap-2">
                    {Object.entries(r.summary || {}).map(([k,v]:any)=> (<span key={k} className="badge badge-gray">{k}: {v}</span>))}
                    {Object.keys(r.summary||{}).length===0 && <span className="text-sm text-gray-500">لا توجد بيانات</span>}
                  </div>
                )}
              </div>
            ))}
          </div>
        )}
      </Modal>
    </div>
  );
}

