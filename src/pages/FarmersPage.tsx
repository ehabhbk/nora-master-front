import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';

export default function FarmersPage() {
  const [regions, setRegions] = useState<any[]>([]);
  useEffect(() => { apiGet('/regions',{per_page:200}).then(d=>setRegions(d.data||d||[])).catch(()=>{}); }, []);
  return (
    <CrudPage title="إدارة المزارعين" subtitle="سجل المزارعين وربطهم بالمناطق والمستخدمين"
      endpoint="/farmers"
      fields={[
        { name:'full_name', label:'الاسم الكامل', required:true },
        { name:'national_id', label:'رقم الهوية' },
        { name:'phone', label:'الهاتف' },
        { name:'region_id', label:'المنطقة', type:'select', options:regions.map(r=>({value:r.id,label:r.name})), render:(_:any,r:any)=>r.region?.name||'—' },
        { name:'gender', label:'الجنس', type:'select', options:[{value:'male',label:'ذكر'},{value:'female',label:'أنثى'}], render:(v:string)=>v==='male'?'ذكر':v==='female'?'أنثى':'—' },
        { name:'birth_date', label:'تاريخ الميلاد', type:'date' },
        { name:'experience_years', label:'سنوات الخبرة', type:'number' },
        { name:'status', label:'الحالة', type:'select', options:[{value:'active',label:'نشط'},{value:'inactive',label:'غير نشط'}], render:(v:string)=>v==='active'?<span className="badge badge-green">نشط</span>:<span className="badge badge-gray">غير نشط</span> },
        { name:'address', label:'العنوان', colSpan:2 },
      ]}
    />
  );
}
