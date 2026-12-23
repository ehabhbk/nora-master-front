import { useEffect, useState } from 'react';
import CrudPage from '../components/CrudPage';
import api from '../services/api';

export default function UsersPage() {
  const [roles, setRoles] = useState<any[]>([]);
  useEffect(()=>{ api.get('/roles').then(r=>setRoles(r.data||[])).catch(()=>{}); },[]);
  const roleOptions = roles.map(r=>({value:r.slug,label:r.name}));
  return (
    <CrudPage title="إدارة المستخدمين" subtitle="إنشاء المستخدمين وتعيين الأدوار والصلاحيات"
      endpoint="/users"
      fields={[
        { name:'name', label:'الاسم', required:true },
        { name:'email', label:'البريد الإلكتروني', required:true, type:'email' },
        { name:'phone', label:'الهاتف' },
        { name:'status', label:'الحالة', type:'select', options:[{value:'active',label:'نشط'},{value:'inactive',label:'غير نشط'},{value:'suspended',label:'موقوف'}], render:(v:string)=>({active:'نشط',inactive:'غير نشط',suspended:'موقوف'} as any)[v]||v },
        { name:'organization', label:'الجهة/المؤسسة' },
        { name:'password', label:'كلمة المرور (عند الإنشاء/التغيير)', type:'password', hideInTable:true },
        { name:'role_slugs', label:'الدور', type:'select', options:roleOptions, render:(_:any,r:any)=>(r.roles||[]).map((x:any)=>x.name).join('، ') || '—', hideInTable:false },
      ]}
      transformPayload={(p)=>{ if(p.role_slugs && typeof p.role_slugs === 'string') p.role_slugs = [p.role_slugs]; if(!p.password) delete p.password; return p; }}
    />
  );
}
