import EmptyState from '../../../../components/ui/EmptyState';

export default function TopTopics({ items }) {
  if (!items?.length) return <EmptyState title="Нет данных" />;
  const max = Math.max(...items.map((i) => i.c), 1);
  return (
    <ul className="space-y-2.5">
      {items.map((i) => (
        <li key={i.topic} className="grid grid-cols-[1fr_auto] items-center gap-3">
          <div><p className="text-sm text-slate-700">{i.topic}</p><div className="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-violet-500" style={{ width: `${(i.c / max) * 100}%` }} /></div></div>
          <b className="text-sm tabular-nums text-slate-600">{i.c}</b>
        </li>
      ))}
    </ul>
  );
}
