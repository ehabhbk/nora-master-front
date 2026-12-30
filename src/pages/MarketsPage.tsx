import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import { apiGet } from '../hooks/useCrud';

export default function MarketsPage() {
  const [regions, setRegions] = useState<any[]>([]);
  useEffect(() => { apiGet('/regions', { per_page: 200 }).then(d => setRegions(d.data || d || [])).catch(() => {}); }, []);
  const state = regions.find(r => r.type === 'state');
  const stateId = state?.id;

  return (
    <div className="space-y-6">
      <div className="card p-4 border-green-100 bg-green-50/60 text-sm text-green-900 leading-6">
        <strong>النطاق الحصري: الولاية الشمالية فقط.</strong> تشمل المحليات: دنقلا، مروي، الدبة، تنقاسي، العباسية، القولد، وما يُضاف تابعاً لها.
        لا يمكن إضافة ولاية أخرى ولا سوق خارج محليات الولاية الشمالية.
      </div>

      <CrudPage
        title="محليات ومناطق الولاية الشمالية"
        subtitle="إدارة محليات الولاية الشمالية والمناطق التابعة لها"
        endpoint="/regions"
        isRowEditable={(row) => row.code !== 'NS'}
        fields={[
          { name: 'name', label: 'اسم المحلية / المنطقة', required: true },
          { name: 'code', label: 'الرمز' },
          { name: 'type', label: 'النوع', type: 'select', required: true, options: [{ value: 'locality', label: 'محلية' }, { value: 'zone', label: 'منطقة تابعة' }], render: (v: string) => ({ state: 'ولاية', locality: 'محلية', zone: 'منطقة' } as any)[v] || v },
          { name: 'parent_id', label: 'تتبع لـ', type: 'select', required: true, options: regions.map(r => ({ value: r.id, label: r.name })), render: (_: any, r: any) => r.parent?.name || '—' },
          { name: 'latitude', label: 'خط العرض', type: 'number' },
          { name: 'longitude', label: 'خط الطول', type: 'number' },
          { name: 'is_active', label: 'نشط', type: 'select', options: [{ value: 1, label: 'نعم' }, { value: 0, label: 'لا' }], render: (v: any) => v ? 'نعم' : 'لا' },
        ]}
        transformPayload={(p) => {
          p.is_active = p.is_active === 1 || p.is_active === '1' || p.is_active === true;
          p.type = p.type || 'locality';
          if (!p.parent_id && stateId) p.parent_id = stateId;
          return p;
        }}
      />
      <CrudPage
        title="أسواق الولاية الشمالية"
        subtitle="سوق دنقلا، سوق مروي، سوق الدبة، سوق تنقاسي، سوق العباسية، سوق القولد"
        endpoint="/markets"
        fields={[
          { name: 'name', label: 'اسم السوق', required: true },
          { name: 'code', label: 'الرمز' },
          { name: 'region_id', label: 'المحلية', type: 'select', required: true, options: regions.filter(r => r.type !== 'state').map(r => ({ value: r.id, label: r.name })), render: (_: any, r: any) => r.region?.name || '—' },
          { name: 'location', label: 'الموقع' },
          { name: 'type', label: 'نوع السوق', type: 'select', required: true, options: [{ value: 'wholesale', label: 'جملة' }, { value: 'retail', label: 'تجزئة' }, { value: 'mixed', label: 'مختلط' }], render: (v: string) => ({ wholesale: 'جملة', retail: 'تجزئة', mixed: 'مختلط' } as any)[v] || v },
          { name: 'manager_name', label: 'اسم المسؤول' },
          { name: 'contact_phone', label: 'هاتف التواصل' },
          { name: 'is_active', label: 'نشط', type: 'select', options: [{ value: 1, label: 'نعم' }, { value: 0, label: 'لا' }], render: (v: any) => v ? 'نعم' : 'لا' },
        ]}
        transformPayload={(p) => { p.is_active = p.is_active === 1 || p.is_active === '1' || p.is_active === true; return p; }}
      />
    </div>
  );
}
