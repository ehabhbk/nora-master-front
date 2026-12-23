import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import {
  LayoutDashboard, Users, Sprout, Warehouse, Store, TrendingUp, Brain, BarChart3,
  Bell, Settings, LogOut, Menu, X, Leaf, MapPin, ClipboardList, LineChart, Droplets, FileText, Database
} from 'lucide-react';
import { useEffect, useState } from 'react';
import api from '../services/api';

const navItems = [
  { to: '/dashboard', label: 'لوحة التحكم', icon: LayoutDashboard, roles: [] },
  { to: '/users', label: 'إدارة المستخدمين', icon: Users, roles: ['admin'] },
  { to: '/farmers', label: 'المزارعون', icon: Users, roles: ['admin','authority','researcher'] },
  { to: '/farms', label: 'المزارع', icon: MapPin, roles: ['admin','authority','farmer','researcher'] },
  { to: '/crops', label: 'المحاصيل', icon: Sprout, roles: [] },
  { to: '/production', label: 'الإنتاج الزراعي', icon: Leaf, roles: ['admin','authority','farmer','researcher'] },
  { to: '/inventory', label: 'المخزون', icon: Warehouse, roles: ['admin','authority','farmer','trader'] },
  { to: '/markets', label: 'الأسواق', icon: Store, roles: [] },
  { to: '/prices', label: 'أسعار الأسواق', icon: TrendingUp, roles: [] },
  { to: '/sales', label: 'المبيعات', icon: LineChart, roles: ['admin','authority','trader','researcher'] },
  { to: '/demand', label: 'العرض والطلب', icon: BarChart3, roles: ['admin','authority','trader','researcher','farmer'] },
  { to: '/forecasting', label: 'التنبؤ بالطلب', icon: Brain, roles: ['admin','authority','researcher','farmer'] },
  { to: '/surveys', label: 'استبيانات المستهلكين', icon: ClipboardList, roles: ['admin','authority','researcher','consumer'] },
  { to: '/recommendations', label: 'التوصيات الذكية', icon: FileText, roles: [] },
  { to: '/reports', label: 'التقارير', icon: BarChart3, roles: ['admin','authority','researcher','trader'] },
  { to: '/data-quality', label: 'جودة البيانات', icon: Database, roles: ['admin','authority','researcher'] },
  { to: '/notifications', label: 'الإشعارات', icon: Bell, roles: [] },
  { to: '/settings', label: 'إعدادات النظام', icon: Settings, roles: ['admin'] },
];

export default function AppLayout() {
  const { user, logout, hasRole } = useAuth();
  const nav = useNavigate();
  const [open, setOpen] = useState(false);
  const [unread, setUnread] = useState(0);

  useEffect(() => {
    api.get('/notifications?unread=1&per_page=1').then(r => {
      const d = r.data; setUnread(d.total ?? (d.data?.length || 0));
    }).catch(()=>{});
  }, []);

  const visible = navItems.filter(i => i.roles.length === 0 || hasRole(...i.roles));

  const onLogout = async () => { await logout(); nav('/login'); };

  const roleLabel = (slug?: string) => ({admin:'مدير النظام',authority:'جهة زراعية',farmer:'مزارع',trader:'تاجر',researcher:'باحث',consumer:'مستهلك'} as any)[slug||''] || 'مستخدم';

  return (
    <div className="min-h-screen bg-[#f6faf7] text-gray-800" dir="rtl">
      <div className="flex min-h-screen">
        {/* Sidebar */}
        <aside className={`fixed inset-y-0 right-0 z-40 w-72 bg-white border-l border-gray-200 transform transition-transform lg:static lg:translate-x-0 ${open ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'}`}>
          <div className="h-full flex flex-col">
            <div className="px-5 py-5 border-b border-gray-100 flex items-center gap-3">
              <div className="w-11 h-11 rounded-xl bg-green-700 text-white flex items-center justify-center shadow-sm">
                <Sprout size={22} />
              </div>
              <div>
                <div className="font-extrabold text-green-900 text-lg leading-tight">رسالة نورة</div>
                <div className="text-[11px] text-gray-500">الذكاء التسويقي والتنبؤ الزراعي</div>
              </div>
              <button className="mr-auto lg:hidden p-2" onClick={()=>setOpen(false)}><X size={18}/></button>
            </div>

            <nav className="flex-1 overflow-y-auto p-3 space-y-1">
              {visible.map(item => {
                const Icon = item.icon;
                return (
                  <NavLink key={item.to} to={item.to} onClick={()=>setOpen(false)}
                    className={({isActive}) => `flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition ${isActive ? 'bg-green-50 text-green-800' : 'text-gray-600 hover:bg-gray-50'}`}>
                    <Icon size={18} />
                    <span>{item.label}</span>
                    {item.to === '/notifications' && unread > 0 && <span className="mr-auto bg-red-500 text-white text-[10px] px-1.5 py-0.5 rounded-full min-w-5 text-center">{unread}</span>}
                  </NavLink>
                );
              })}
            </nav>

            <div className="p-4 border-t border-gray-100">
              <div className="bg-green-50 rounded-xl p-3 mb-3">
                <div className="font-bold text-sm text-green-900 truncate">{user?.name}</div>
                <div className="text-xs text-green-700">{roleLabel(user?.role_slugs?.[0])}</div>
              </div>
              <button onClick={onLogout} className="w-full flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold text-red-700 hover:bg-red-50">
                <LogOut size={18} /> تسجيل الخروج
              </button>
            </div>
          </div>
        </aside>

        {open && <div className="fixed inset-0 bg-black/30 z-30 lg:hidden" onClick={()=>setOpen(false)} />}

        {/* Main */}
        <div className="flex-1 min-w-0">
          <header className="sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-gray-200">
            <div className="px-4 sm:px-6 py-3 flex items-center gap-3">
              <button className="lg:hidden p-2 rounded-lg hover:bg-gray-100" onClick={()=>setOpen(true)}><Menu size={20}/></button>
              <div className="flex-1 min-w-0">
                <div className="text-sm text-gray-500">نظام الذكاء التسويقي والتنبؤ بالطلب الزراعي</div>
                <div className="font-bold text-gray-800 truncate">مرحباً، {user?.name}</div>
              </div>
              <button onClick={() => { nav('/notifications'); }} className="relative p-2 rounded-lg hover:bg-gray-100 text-gray-600">
                <Bell size={20} />
                {unread > 0 && <span className="absolute top-1 left-1 w-2.5 h-2.5 bg-red-500 rounded-full"></span>}
              </button>
              <div className="hidden sm:flex items-center gap-2 bg-amber-50 text-amber-800 px-3 py-1.5 rounded-lg text-xs font-bold border border-amber-100">
                <Droplets size={14} /> موسم ٢٠٢٦
              </div>
            </div>
          </header>
          <main className="p-4 sm:p-6">
            <Outlet />
          </main>
        </div>
      </div>
    </div>
  );
}
