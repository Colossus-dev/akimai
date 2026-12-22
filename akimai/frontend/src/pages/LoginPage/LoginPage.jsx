import { useState } from 'react';
import { Navigate } from 'react-router-dom';
import { FileSearch, ShieldCheck, Sparkles, Timer } from 'lucide-react';
import { errorMessage } from '../../api/client';
import Button from '../../components/ui/Button';
import ErrorNote from '../../components/ui/ErrorNote';
import Input from '../../components/ui/Input';
import useAuth from '../../hooks/useAuth/useAuth';
import useI18n from '../../hooks/useI18n/useI18n';

const DEMO = import.meta.env.VITE_DEMO_MODE === 'true';
const DEMO_ACCOUNTS = [
  ['Аким (руководитель)', 'akim@akimat.local'], ['Канцелярия', 'chancellery@akimat.local'],
  ['Начальник отдела ЖКХ', 'head.housing@akimat.local'], ['Исполнитель', 'housing.1@akimat.local'],
  ['Аналитик', 'analyst@akimat.local'], ['Администратор', 'admin@akimat.local'],
];

export default function LoginPage() {
  const { user, login } = useAuth();
  const { t, lang, setLang } = useI18n();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  if (user) return <Navigate to="/" replace />;

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true); setError('');
    try { await login(email, password); } catch (err) { setError(errorMessage(err)); } finally { setBusy(false); }
  };

  return (
    <div className="grid min-h-full lg:grid-cols-[1.1fr_1fr]">
      <div className="relative hidden flex-col justify-between overflow-hidden bg-ink p-12 text-white lg:flex">
        <div className="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-brand-700/30 blur-3xl" />
        <div className="relative flex items-center gap-3"><span className="grid h-11 w-11 place-items-center rounded-xl bg-brand-600"><ShieldCheck className="h-6 w-6" /></span><span className="text-2xl font-semibold">{t('app.name')}</span></div>
        <div className="relative max-w-md space-y-8">
          <h1 className="text-3xl font-semibold leading-tight">{t('app.tagline')}</h1>
          {[[Sparkles, 'AI-регистрация', 'Распознаёт скан, извлекает реквизиты и подсказывает отдел — решает человек'],
            [Timer, 'Контроль сроков', 'Статусы, напоминания и прогноз риска просрочки по каждому поручению'],
            [FileSearch, 'Поиск по смыслу', 'Находит документы по содержанию, а не только по номеру']].map(([Icon, title, text]) => (
            <div key={title} className="flex gap-4"><Icon className="mt-1 h-5 w-5 shrink-0 text-brand-200" /><div><p className="font-medium">{title}</p><p className="text-sm text-slate-400">{text}</p></div></div>
          ))}
        </div>
        <p className="relative text-xs text-slate-500">Данные обрабатываются во внутреннем контуре. Все действия фиксируются в журнале.</p>
      </div>

      <div className="flex items-center justify-center p-8">
        <form onSubmit={submit} className="w-full max-w-sm space-y-5">
          <div className="flex items-start justify-between">
            <div><h2 className="text-2xl font-semibold text-slate-900">{t('login.title')}</h2><p className="mt-1 text-sm text-slate-500">Используйте служебную учётную запись</p></div>
            <button type="button" onClick={() => setLang(lang === 'ru' ? 'kk' : 'ru')} className="rounded-md border border-slate-200 px-2 py-1 text-xs font-semibold uppercase text-slate-500">{lang === 'ru' ? 'қаз' : 'рус'}</button>
          </div>
          <Input label={t('login.email')} type="email" autoComplete="username" required value={email} onChange={(e) => setEmail(e.target.value)} />
          <Input label={t('login.password')} type="password" autoComplete="current-password" required value={password} onChange={(e) => setPassword(e.target.value)} />
          <ErrorNote>{error}</ErrorNote>
          <Button type="submit" loading={busy} className="w-full">{t('login.submit')}</Button>

          {DEMO && (
            <div className="border-t border-slate-200 pt-4">
              <p className="mb-2 text-xs font-medium uppercase tracking-wide text-slate-400">Демо-доступ (пароль: Akimai#2026)</p>
              <div className="grid grid-cols-2 gap-2">
                {DEMO_ACCOUNTS.map(([label, mail]) => (
                  <button type="button" key={mail} onClick={() => { setEmail(mail); setPassword('Akimai#2026'); }}
                    className="rounded-lg border border-slate-200 px-2.5 py-2 text-left text-xs text-slate-600 hover:border-brand-500 hover:bg-brand-50">{label}</button>
                ))}
              </div>
            </div>
          )}
        </form>
      </div>
    </div>
  );
}
