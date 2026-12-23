import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';

export default function InventoryPage() {
  const [farms, setFarms] = useState<any[]>([]);
  const [markets, setMarkets] = useState<any[]>([]);
  const [crops, setCrops] = useState<any[]>([]);
  useEffect(() => {
    apiGet('/farms', { per_page: 200 }).then(d=>setFarms(d.data||d||[])).catch(()=>{});
    apiGet('/markets', { per_page: 200 }).then(d=>setMarkets(d.data||d||[])).catch(()=>{});
    apiGet('/crops', { per_page: 200 }).then(d=>setCrops(d.data||d||[])).catch(()=>{});
  }, []);
  return (
    <CrudPage
      title="إدارة المخزون"
      subtitle="متابعة كميات المحاصيل المخزنة في المزارع والأسواق"
      endpoint="/inventory-records"
      fields={[
        { name:'crop_id', label:'المحصول', type:'select', required:true, options:crops.map(c=>({value:c.id,label:c.name})), render:(_:any,r:any)=>r.crop?.name||'—' },
        { name:'farm_id', label:'المزرعة', type:'select', options:farms.map(f=>({value:f.id,label:f.name})), render:(_:any,r:any)=>r.farm?.name||'—' },
        { name:'market_id', label:'السوق', type:'select', options:markets.map(m=>({value:m.id,label:m.name})), render:(_:any,r:any)=>r.market?.name||'—' },
        { name:'quantity', label:'الكمية', type:'number', required:true },
        { name:'reserved_quantity', label:'الكمية المحجوزة', type:'number' },
        { name:'unit', label:'الوحدة' },
        { name:'storage_location', label:'موقع التخزين' },
        { name:'last_updated_date', label:'تاريخ آخر تحديث', type:'date' },
        { name:'status', label:'الحالة', type:'select', options:[{value:'available',label:'متاح'},{value:'low',label:'منخفض'},{value:'out_of_stock',label:'نفد'},{value:'damaged',label:'تالف'}], render:(v:string)=>{const m:any={available:['متاح','badge-green'],low:['منخفض','badge-yellow'],out_of_stock:['نفد','badge-red'],damaged:['تالف','badge-red']}; const x=m[v]||[v,'badge-gray']; return <span className={`badge ${x[1]}`}>{x[0]}</span>;} },
        { name:'notes', label:'ملاحظات', type:'textarea', colSpan:2 },
      ]}
    />
  );
}
