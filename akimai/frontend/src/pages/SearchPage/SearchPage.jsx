import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Search, Sparkles } from 'lucide-react';
import { search } from '../../api/misc';
import Card from '../../components/ui/Card';
import EmptyState from '../../components/ui/EmptyState';
import ErrorNote from '../../components/ui/ErrorNote';
import PageHeader from '../../components/ui/PageHeader';
import Spinner from '../../components/ui/Spinner';
import SearchResultItem from './components/SearchResultItem';

const EXAMPLES = ['ремонт дороги и освещения', 'жалобы на отопление', 'выделение земельного участка', 'поддержка фермеров', 'ВХ-2026'];

export default function SearchPage() {
  const [input, setInput] = useState('');
  const [term, setTerm] = useState('');
  const q = useQuery({ queryKey: ['search', term], queryFn: () => search({ q: term }), enabled: term.length >= 2 });
  const go = (v) => { setInput(v); setTerm(v.trim()); };

  return (
    <>
      <PageHeader title="Поиск по документам" subtitle="По номеру, словам и смыслу. Результаты ограничены вашими правами доступа." />
      <form onSubmit={(e) => { e.preventDefault(); go(input); }} className="mb-5 flex gap-2">
        <label className="relative flex-1">
          <Search className="pointer-events-none absolute left-3.5 top-3 h-5 w-5 text-slate-400" />
          <input autoFocus value={input} onChange={(e) => setInput(e.target.value)} placeholder="Например: ремонт дороги, отопление в доме, номер документа…"
            className="w-full rounded-xl border border-slate-300 bg-white py-3 pl-11 pr-4 text-sm shadow-sm outline-none focus:ring-2 focus:ring-brand-500" />
        </label>
        <button className="rounded-xl bg-brand-700 px-6 text-sm font-medium text-white hover:bg-brand-800">Найти</button>
      </form>

      {!term && (
        <div className="flex flex-wrap items-center gap-2 text-sm text-slate-500">Попробуйте:
          {EXAMPLES.map((e) => <button key={e} onClick={() => go(e)} className="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs hover:border-brand-500 hover:text-brand-700">{e}</button>)}
        </div>
      )}
      {q.isFetching && <Spinner label="Ищем…" />}
      <ErrorNote error={q.error} />
      {q.data && !q.isFetching && (
        <Card padded={false}>
          <div className="flex items-center justify-between border-b border-slate-100 px-5 py-3 text-xs text-slate-500">
            <span>Найдено: <b>{q.data.items.length}</b> · {q.data.took_ms} мс</span>
            {q.data.semantic ? <span className="inline-flex items-center gap-1 text-brand-700"><Sparkles className="h-3.5 w-3.5" /> Поиск по смыслу включён</span> : <span className="text-amber-600">Смысловой поиск временно недоступен — показан текстовый</span>}
          </div>
          {q.data.items.length === 0 ? <EmptyState title="Ничего не найдено" hint="Попробуйте другие слова или уберите уточнения." /> : (
            <ul className="divide-y divide-slate-100">{q.data.items.map((r) => <SearchResultItem key={r.id} r={r} />)}</ul>
          )}
        </Card>
      )}
    </>
  );
}
