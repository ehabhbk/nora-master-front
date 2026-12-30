import { useEffect, useState } from 'react';
import api from '../services/api';
import { Modal, EmptyState } from './UI';
import { Plus, Pencil, Trash2, Search } from 'lucide-react';

type Field = {
  name: string; label: string; type?: string; required?: boolean; options?: {value:any; label:string}[];
  placeholder?: string; colSpan?: number; render?: (value:any, row:any)=>any; hideInForm?: boolean; hideInTable?: boolean;
};

export default function CrudPage({
  title, subtitle, endpoint, fields, canEdit = true, transformPayload, queryParams, renderActions, isRowEditable
}: {
  title: string; subtitle?: string; endpoint: string; fields: Field[];
  canEdit?: boolean; transformPayload?: (p:any)=>any; queryParams?: any; renderActions?: (row:any, reload:()=>void)=>any;
  isRowEditable?: (row:any)=>boolean;
}) {
  const [rows, setRows] = useState<any[]>([]);
  const [meta, setMeta] = useState<any>(null);
  const [loading, setLoading] = useState(false);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [open, setOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [form, setForm] = useState<any>({});
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);

  const load = async () => {
    setLoading(true);
    try {
      const { data } = await api.get(endpoint, { params: { search, page, per_page: 15, ...(queryParams||{}) } });
      if (Array.isArray(data)) { setRows(data); setMeta(null); } else { setRows(data.data || []); setMeta(data); }
    } catch (e:any) { setError(e?.response?.data?.message || 'تعذر تحميل البيانات'); }
    finally { setLoading(false); }
  };

  useEffect(() => { load(); }, [page, search]);

  const openCreate = () => { setEditing(null); const init:any={}; fields.forEach(f=>{ if(f.type==='checkbox') init[f.name]=false; else init[f.name]=''; }); setForm(init); setError(''); setOpen(true); };
  const openEdit = (row:any) => { setEditing(row); const init:any={}; fields.forEach(f=>{ init[f.name]= row[f.name] ?? (f.type==='checkbox'?false:''); }); setForm(init); setError(''); setOpen(true); };

  const save = async (e: React.FormEvent) => {
    e.preventDefault(); setSaving(true); setError('');
    try {
      const payload = transformPayload ? transformPayload({...form}) : {...form};
      Object.keys(payload).forEach(k => { if (payload[k] === '') payload[k] = null; });
      if (editing) await api.put(`${endpoint}/${editing.id}`, payload);
      else await api.post(endpoint, payload);
      setOpen(false); load();
    } catch (err:any) {
      const errs = err?.response?.data?.errors;
      setError(err?.response?.data?.message || (errs ? Object.values(errs).flat().join(' | ') : 'حدث خطأ أثناء الحفظ'));
    } finally { setSaving(false); }
  };

  const remove = async (row:any) => {
    if (!confirm('هل أنت متأكد من الحذف؟')) return;
    await api.delete(`${endpoint}/${row.id}`); load();
  };

  const tableFields = fields.filter(f => !f.hideInTable);

  return (
    <div className="space-y-4">
      <div className="flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
        <div>
          <h1 className="page-title">{title}</h1>
          {subtitle && <p className="page-sub">{subtitle}</p>}
        </div>
        {canEdit && <button onClick={openCreate} className="btn btn-primary self-start"><Plus size={16}/> إضافة جديد</button>}
      </div>

      <div className="card p-4">
        <div className="flex items-center gap-3 mb-4">
          <div className="relative flex-1 max-w-md">
            <Search size={16} className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400" />
            <input className="input pr-9" placeholder="بحث..." value={search} onChange={e=>{setPage(1); setSearch(e.target.value);}} />
          </div>
          {loading && <span className="text-sm text-gray-500">جاري التحميل...</span>}
        </div>

        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                {tableFields.map(f => <th key={f.name}>{f.label}</th>)}
                {canEdit && <th>إجراءات</th>}
              </tr>
            </thead>
            <tbody>
              {rows.map(row => (
                <tr key={row.id}>
                  {tableFields.map(f => (
                    <td key={f.name}>
                      {f.render ? f.render(row[f.name], row) : (typeof row[f.name] === 'boolean' ? (row[f.name] ? 'نعم' : 'لا') : (row[f.name] ?? '—'))}
                    </td>
                  ))}
                  {canEdit && (
                    <td>
                      <div className="flex items-center gap-2">
                        {renderActions?.(row, load)}
                        {isRowEditable && !isRowEditable(row) ? (
                          <span className="badge badge-green">النطاق الأساسي</span>
                        ) : (
                          <>
                            <button onClick={()=>openEdit(row)} className="p-2 rounded-lg hover:bg-gray-100 text-blue-700"><Pencil size={16}/></button>
                            <button onClick={()=>remove(row)} className="p-2 rounded-lg hover:bg-red-50 text-red-600"><Trash2 size={16}/></button>
                          </>
                        )}
                      </div>
                    </td>
                  )}
                </tr>
              ))}
              {!loading && rows.length === 0 && <tr><td colSpan={tableFields.length + (canEdit?1:0)}><EmptyState text="لا توجد بيانات" /></td></tr>}
            </tbody>
          </table>
        </div>

        {meta && meta.last_page > 1 && (
          <div className="flex items-center justify-between mt-4 text-sm">
            <div className="text-gray-500">صفحة {meta.current_page} من {meta.last_page} (إجمالي {meta.total})</div>
            <div className="flex gap-2">
              <button className="btn btn-outline" disabled={meta.current_page<=1} onClick={()=>setPage(p=>p-1)}>السابق</button>
              <button className="btn btn-outline" disabled={meta.current_page>=meta.last_page} onClick={()=>setPage(p=>p+1)}>التالي</button>
            </div>
          </div>
        )}
      </div>

      <Modal title={editing ? `تعديل: ${title}` : `إضافة: ${title}`} open={open} onClose={()=>setOpen(false)} wide>
        {error && <div className="mb-4 bg-red-50 text-red-700 border border-red-100 rounded-xl px-4 py-3 text-sm">{error}</div>}
        <form onSubmit={save} className="grid sm:grid-cols-2 gap-4">
          {fields.filter(f=>!f.hideInForm).map(f => (
            <div key={f.name} className={f.colSpan === 2 ? 'sm:col-span-2' : ''}>
              <label className="label">{f.label}{f.required ? ' *' : ''}</label>
              {f.type === 'select' ? (
                <select className="input" value={form[f.name] ?? ''} onChange={e=>setForm((p:any)=>({...p,[f.name]:e.target.value}))} required={f.required}>
                  <option value="">اختر...</option>
                  {(f.options||[]).map(o => <option key={String(o.value)} value={o.value}>{o.label}</option>)}
                </select>
              ) : f.type === 'textarea' ? (
                <textarea className="input" rows={3} value={form[f.name] ?? ''} onChange={e=>setForm((p:any)=>({...p,[f.name]:e.target.value}))} required={f.required} placeholder={f.placeholder} />
              ) : f.type === 'checkbox' ? (
                <label className="inline-flex items-center gap-2 text-sm"><input type="checkbox" checked={!!form[f.name]} onChange={e=>setForm((p:any)=>({...p,[f.name]:e.target.checked}))} /> {f.label}</label>
              ) : (
                <input className="input" type={f.type || 'text'} value={form[f.name] ?? ''} onChange={e=>setForm((p:any)=>({...p,[f.name]:e.target.value}))} required={f.required} placeholder={f.placeholder} />
              )}
            </div>
          ))}
          <div className="sm:col-span-2 flex gap-2 pt-2">
            <button disabled={saving} className="btn btn-primary">{saving ? 'جاري الحفظ...' : 'حفظ'}</button>
            <button type="button" onClick={()=>setOpen(false)} className="btn btn-outline">إلغاء</button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
