import { NavLink } from 'react-router-dom';
import { BarChart3, FileText, ListChecks, Search, ScrollText, Users, Activity, ShieldCheck } from 'lucide-react';
import useAuth from '../../../hooks/useAuth/useAuth';
import useI18n from '../../../hooks/useI18n/useI18n';

const ITEMS = [
  { to: '/dashboard', key: 'nav.dashboard', icon: BarChart3, perm: 'analytics.view' },
  { to: '/documents', key: 'nav.documents', icon: FileText, perm: 'documents.view' },
  { to: '/assignments', key: 'nav.assignments', icon: ListChecks, perm: 'assignments.view' },
  { to: '/search', key: 'nav.search', icon: Search, perm: 'search.use' },
  { to: '/audit', key: 'nav.audit', icon: ScrollText, perm: 'audit.view' },
  { to: '/users', key: 'nav.users', icon: Users, perm: 'admin.manage' },
  { to: '/system', key: 'nav.system', icon: Activity, perm: 'admin.manage' },
];

export default function Sidebar() {
  const { can } = useAuth();
  const { t } = useI18n();

  return (
    <aside className="hidden w-60 shrink-0 flex-col bg-ink text-slate-300 md:flex">
      <div className="flex items-center gap-2.5 px-5 py-5">
        <span className="grid h-9 w-9 place-items-center rounded-lg bg-brand-600 text-white"><ShieldCheck className="h-5 w-5" /></span>
        <div>
          <p className="text-base font-semibold leading-tight text-white">{t('app.name')}</p>
          <p className="text-[11px] leading-tight text-slate-400">Акимат · документооборот</p>
        </div>
      </div>
      <nav className="mt-2 flex-1 space-y-1 px-3">
        {ITEMS.filter((i) => can(i.perm)).map(({ to, key, icon: Icon }) => (
          <NavLink
            key={to}
            to={to}
            className={({ isActive }) => `flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ${isActive ? 'bg-brand-700 text-white' : 'hover:bg-white/5 hover:text-white'}`}
          >
            <Icon className="h-[18px] w-[18px]" /> {t(key)}
          </NavLink>
        ))}
      </nav>
      <p className="px-5 py-4 text-[11px] text-slate-500">Данные обрабатываются в закрытом контуре</p>
    </aside>
  );
}
