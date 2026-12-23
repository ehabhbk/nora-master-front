import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';

export default function ProductionPage() {
  const [farms, setFarms] = useState<any[]>([]);
  const [crops, setCrops] = useState<any[]>([]);
  const [seasons, setSeasons] = useState<any[]>([]);
  useEffect(() => {
    apiGet('/farms', { per_page: 200 }).then(d=>setFarms(d.data||d||[])).catch(()=>{});
    apiGet('/crops', { per_page: 200 }).then(d=>setCrops(d.data||d||[])).catch(()=>{});
    apiGet('/seasons', { per_page: 100 }).then(d=>setSeasons(d.data||d||[])).catch(()=>{});
  }, []);
  return (
    <CrudPage
      title="سجلات الإنتاج الزراعي"
      subtitle="تسجيل ومتابعة كميات الإنتاج والمواسم والحالة"
      endpoint="/production-records"
      fields={[
        { name:'farm_id', label:'المزرعة', type:'select', required:true, options:farms.map(f=>({value:f.id,label:f.name})), render:(_:any,r:any)=>r.farm?.name||'—' },
        { name:'crop_id', label:'المحصول', type:'select', required:true, options:crops.map(c=>({value:c.id,label:c.name})), render:(_:any,r:any)=>r.crop?.name||'—' },
        { name:'season_id', label:'الموسم', type:'select', options:seasons.map(s=>({value:s.id,label:`${s.name} ${s.year_label||''}`})), render:(_:any,r:any)=>r.season?`${r.season.name} ${r.season.year_label||''}`:'—' },
        { name:'planting_date', label:'تاريخ الزراعة', type:'date' },
        { name:'harvest_date', label:'تاريخ الحصاد', type:'date' },
        { name:'planted_area', label:'المساحة المزروعة', type:'number' },
        { name:'expected_quantity', label:'الكمية المتوقعة', type:'number' },
        { name:'actual_quantity', label:'الكمية الفعلية', type:'number' },
        { name:'unit', label:'الوحدة', placeholder:'طن / كجم' },
        { name:'estimated_cost', label:'التكلفة التقديرية', type:'number' },
        { name:'quality_grade', label:'جودة المحصول', type:'select', options:[{value:'A',label:'A'},{value:'B',label:'B'},{value:'C',label:'C'},{value:'D',label:'D'}] },
        { name:'status', label:'الحالة', type:'select', options:[{value:'planned',label:'مخطط'},{value:'planted',label:'مزروع'},{value:'growing',label:'نمو'},{value:'harvested',label:'تم الحصاد'},{value:'cancelled',label:'ملغي'}], render:(v:string)=>({planned:'مخطط',planted:'مزروع',growing:'نمو',harvested:'تم الحصاد',cancelled:'ملغي'} as any)[v]||v },
        { name:'notes', label:'ملاحظات', type:'textarea', colSpan:2 },
      ]}
    />
  );
}
