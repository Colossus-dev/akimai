import { useQuery } from '@tanstack/react-query';
import { Search } from 'lucide-react';
import { getLookups } from '../../../../api/misc';
import Select from '../../../../components/ui/Select';

const DIRECTIONS = [{ value: 'incoming', label: 'Входящие' }, { value: 'outgoing', label: 'Исходящие' }, { value: 'internal', label: 'Внутренние' }];
const STATUSES = [
  { value: 'awaiting_confirmation', label: 'Ждут проверки' }, { value: 'registered', label: 'Зарегистрированы' },
  { value: 'in_execution', label: 'На исполнении' }, { value: 'closed', label: 'Закрыты' },
];

export default function DocumentFilters({ value, onChange }) {
  const { data } = useQuery({ queryKey: ['lookups'], queryFn: getLookups, staleTime: 300_000 });
  const set = (k) => (e) => onChange({ ...value, [k]: e.target.value });

  return (
    <div className="grid gap-3 md:grid-cols-[1.4fr_1fr_1fr_1.4fr]">
      <label className="relative block">
        <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
        <input value={value.q} onChange={set('q')} placeholder="Номер или тема…" className="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:ring-2 focus:ring-brand-500" />
      </label>
      <Select value={value.direction} onChange={set('direction')} placeholder="Все типы" options={DIRECTIONS} />
      <Select value={value.status} onChange={set('status')} placeholder="Все статусы" options={STATUSES} />
      <Select value={value.department_id} onChange={set('department_id')} placeholder="Все отделы" options={(data?.departments ?? []).map((d) => ({ value: d.id, label: d.name }))} />
    </div>
  );
}
