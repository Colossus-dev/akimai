import EmptyState from '../../../../components/ui/EmptyState';

export default function WorkloadList({ items }) {
  if (!items?.length) return <EmptyState title="Нет данных" />;
  const max = Math.max(...items.map((i) => i.active), 1);
  return (
    <ul className="space-y-3">
      {items.map((i) => (
        <li key={i.id}>
          <div className="flex items-baseline justify-between text-sm"><span className="font-medium text-slate-800">{i.name}</span><span className="tabular-nums text-slate-500">{i.active}{i.overdue > 0 && <b className="ml-1 text-red-600">({i.overdue} просроч.)</b>}</span></div>
          <p className="truncate text-xs text-slate-400">{i.department}</p>
          <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-brand-500" style={{ width: `${(i.active / max) * 100}%` }} /></div>
        </li>
      ))}
    </ul>
  );
}
