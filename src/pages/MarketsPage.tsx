import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';

export default function MarketsPage() {
  const [regions, setRegions] = useState<any[]>([]);
  useEffect(() => { apiGet('/regions', { per_page: 200 }).then(d=>setRegions(d.data||d||[])).catch(()=>{}); }, []);
  return (
    <div className="space-y-6">
      <CrudPage
        title="المناطق"
        subtitle="إدارة الولايات والمحليات والمناطق الزراعية"
        endpoint="/regions"
        fields={[
          { name:'name', label:'اسم المنطقة', required:true },
          { name:'code', label:'الرمز' },
          { name:'type', label:'النوع', type:'select', required:true, options:[{value:'state',label:'ولاية'},{value:'locality',label:'محلية'},{value:'zone',label:'منطقة'}], render:(v:string)=>({state:'ولاية',locality:'محلية',zone:'منطقة'} as any)[v]||v },
          { name:'parent_id', label:'تتبع لـ (منطقة أب)', type:'select', options:regions.map(r=>({value:r.id,label:r.name})), render:(_:any,r:any)=>r.parent?.name||'—' },
          { name:'latitude', label:'خط العرض', type:'number' },
          { name:'longitude', label:'خط الطول', type:'number' },
          { name:'is_active', label:'نشط', type:'select', options:[{value:1,label:'نعم'},{value:0,label:'لا'}], render:(v:any)=>v?'نعم':'لا' },
        ]}
        transformPayload={(p)=>{ p.is_active = p.is_active === 1 || p.is_active === '1' || p.is_active === true; return p; }}
      />
      <CrudPage
        title="الأسواق"
        subtitle="سجل الأسواق الزراعية ومواقعها"
        endpoint="/markets"
        fields={[
          { name:'name', label:'اسم السوق', required:true },
          { name:'code', label:'الرمز' },
          { name:'region_id', label:'المنطقة', type:'select', required:true, options:regions.map(r=>({value:r.id,label:r.name})), render:(_:any,r:any)=>r.region?.name||'—' },
          { name:'location', label:'الموقع' },
          { name:'type', label:'نوع السوق', type:'select', required:true, options:[{value:'wholesale',label:'جملة'},{value:'retail',label:'تجزئة'},{value:'mixed',label:'مختلط'}], render:(v:string)=>({wholesale:'جملة',retail:'تجزئة',mixed:'مختلط'} as any)[v]||v },
          { name:'manager_name', label:'اسم المسؤول' },
          { name:'contact_phone', label:'هاتف التواصل' },
          { name:'is_active', label:'نشط', type:'select', options:[{value:1,label:'نعم'},{value:0,label:'لا'}], render:(v:any)=>v?'نعم':'لا' },
        ]}
        transformPayload={(p)=>{ p.is_active = p.is_active === 1 || p.is_active === '1' || p.is_active === true; return p; }}
      />
    </div>
  );
}
