import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';

export default function CropsPage() {
  const [categories, setCategories] = useState<any[]>([]);
  useEffect(() => { apiGet('/crop-categories', { per_page: 100 }).then(d => setCategories(d.data || d || [])).catch(()=>{}); }, []);
  const catOpts = categories.map(c => ({ value: c.id, label: c.name }));

  return (
    <div className="space-y-6">
      <CrudPage
        title="تصنيفات المحاصيل"
        subtitle="إدارة أنواع وتصنيفات المحاصيل الزراعية"
        endpoint="/crop-categories"
        fields={[
          { name:'name', label:'اسم التصنيف', required:true },
          { name:'slug', label:'المعرف (slug)', required:true, placeholder:'grains' },
          { name:'description', label:'الوصف', type:'textarea', colSpan:2 },
        ]}
      />

      <CrudPage
        title="المحاصيل"
        subtitle="سجل المحاصيل الزراعية المعتمدة في النظام"
        endpoint="/crops"
        fields={[
          { name:'name', label:'اسم المحصول', required:true },
          { name:'name_en', label:'الاسم بالإنجليزية' },
          { name:'crop_category_id', label:'التصنيف', type:'select', required:true, options:catOpts, render:(_:any,row:any)=>row.category?.name || '—' },
          { name:'variety', label:'الصنف' },
          { name:'unit', label:'الوحدة', required:true, placeholder:'كجم / طن' },
          { name:'shelf_life_days', label:'مدة الصلاحية (يوم)', type:'number' },
          { name:'is_active', label:'نشط', type:'select', options:[{value:1,label:'نعم'},{value:0,label:'لا'}], render:(v:any)=>v ? <span className="badge badge-green">نشط</span> : <span className="badge badge-gray">غير نشط</span> },
          { name:'description', label:'الوصف', type:'textarea', colSpan:2 },
        ]}
        transformPayload={(p)=>{ p.is_active = p.is_active === 1 || p.is_active === '1' || p.is_active === true; return p; }}
      />
    </div>
  );
}
