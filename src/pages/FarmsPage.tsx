import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';

export default function FarmsPage() {
  const [farmers, setFarmers] = useState<any[]>([]);
  const [regions, setRegions] = useState<any[]>([]);
  useEffect(() => { Promise.all([apiGet('/farmers',{per_page:200}), apiGet('/regions',{per_page:200})]).then(([f,r])=>{ setFarmers(f.data||f||[]); setRegions(r.data||r||[]); }).catch(()=>{}); }, []);
  return (
    <CrudPage title="إدارة المزارع" subtitle="تسجيل بيانات المزارع ومواقعها ومساحاتها"
      endpoint="/farms"
      fields={[
        { name:'name', label:'اسم المزرعة', required:true },
        { name:'farmer_id', label:'المزارع', type:'select', required:true, options:farmers.map(f=>({value:f.id,label:f.full_name})), render:(_:any,r:any)=>r.farmer?.full_name||'—' },
        { name:'region_id', label:'المنطقة', type:'select', options:regions.map(r=>({value:r.id,label:r.name})), render:(_:any,r:any)=>r.region?.name||'—' },
        { name:'location', label:'الموقع' },
        { name:'total_area', label:'المساحة الكلية (هكتار)', type:'number' },
        { name:'cultivated_area', label:'المساحة المزروعة', type:'number' },
        { name:'soil_type', label:'نوع التربة' },
        { name:'irrigation_type', label:'نوع الري' },
        { name:'status', label:'الحالة', type:'select', options:[{value:'active',label:'نشطة'},{value:'inactive',label:'غير نشطة'}], render:(v:string)=>v==='active'?<span className="badge badge-green">نشطة</span>:<span className="badge badge-gray">غير نشطة</span> },
      ]}
    />
  );
}
