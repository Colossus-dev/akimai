import { LogOut } from 'lucide-react';
import NotificationBell from '../NotificationBell';
import useAuth from '../../../hooks/useAuth/useAuth';
import useI18n from '../../../hooks/useI18n/useI18n';

export default function Topbar() {
  const { user, logout } = useAuth();
  const { lang, setLang, t } = useI18n();

  return (
    <header className="flex h-14 shrink-0 items-center justify-between border-b border-slate-200 bg-white px-5">
      <p className="hidden text-sm text-slate-500 sm:block">{user.department?.name}</p>
      <div className="ml-auto flex items-center gap-3">
        <div className="flex overflow-hidden rounded-lg border border-slate-200 text-xs font-semibold">
          {['ru', 'kk'].map((l) => (
            <button key={l} onClick={() => setLang(l)} className={`px-2.5 py-1.5 uppercase ${lang === l ? 'bg-brand-700 text-white' : 'text-slate-500 hover:bg-slate-50'}`}>{l === 'kk' ? 'қаз' : 'рус'}</button>
          ))}
        </div>
        <NotificationBell />
        <div className="text-right leading-tight">
          <p className="text-sm font-medium text-slate-800">{user.name}</p>
          <p className="text-xs text-slate-500">{user.role.name}</p>
        </div>
        <button onClick={logout} title={t('common.logout')} className="rounded-lg p-2 text-slate-500 hover:bg-slate-100"><LogOut className="h-5 w-5" /></button>
      </div>
    </header>
  );
}
