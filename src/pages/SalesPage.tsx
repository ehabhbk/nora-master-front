import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';

export default function SalesPage() {
  const [crops, setCrops] = useState<any[]>([]);
  const [markets, setMarkets] = useState<any[]>([]);
  const [farms, setFarms] = useState<any[]>([]);
  useEffect(() => { Promise.all([apiGet('/crops',{per_page:200}), apiGet('/markets',{per_page:200}), apiGet('/farms',{per_page:200})]).then(([c,m,f])=>{ setCrops(c.data||c||[]); setMarkets(m.data||m||[]); setFarms(f.data||f||[]); }).catch(()=>{}); }, []);
  return (
    <CrudPage title="سجلات المبيعات" subtitle="تسجيل عمليات البيع والشراء ومتابعة حركة السوق"
      endpoint="/sales-records"
      fields={[
        { name:'crop_id', label:'المحصول', type:'select', required:true, options:crops.map(c=>({value:c.id,label:c.name})), render:(_:any,r:any)=>r.crop?.name||'—' },
        { name:'market_id', label:'السوق', type:'select', options:markets.map(m=>({value:m.id,label:m.name})), render:(_:any,r:any)=>r.market?.name||'—' },
        { name:'farm_id', label:'المزرعة', type:'select', options:farms.map(f=>({value:f.id,label:f.name})), render:(_:any,r:any)=>r.farm?.name||'—' },
        { name:'sale_type', label:'نوع البيع', type:'select', required:true, options:[{value:'wholesale',label:'جملة'},{value:'retail',label:'تجزئة'},{value:'direct',label:'مباشر'}], render:(v:string)=>({wholesale:'جملة',retail:'تجزئة',direct:'مباشر'} as any)[v]||v },
        { name:'sale_date', label:'تاريخ البيع', type:'date', required:true },
        { name:'quantity', label:'الكمية', type:'number', required:true },
        { name:'unit', label:'الوحدة' },
        { name:'unit_price', label:'سعر الوحدة', type:'number', required:true },
        { name:'total_price', label:'الإجمالي', type:'number', required:true },
        { name:'currency', label:'العملة', placeholder:'SDG' },
        { name:'status', label:'الحالة', type:'select', options:[{value:'pending',label:'معلق'},{value:'completed',label:'مكتمل'},{value:'cancelled',label:'ملغي'}], render:(v:string)=>v==='completed'?<span className="badge badge-green">مكتمل</span>:v==='pending'?<span className="badge badge-yellow">معلق</span>:<span className="badge badge-gray">ملغي</span> },
        { name:'notes', label:'ملاحظات', type:'textarea', colSpan:2 },
      ]}
    />
  );
}
