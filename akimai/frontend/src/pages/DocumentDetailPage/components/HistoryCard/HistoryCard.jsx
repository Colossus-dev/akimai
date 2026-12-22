import Card from '../../../../components/ui/Card';
import { fmtDateTime } from '../../../../lib/format';
import { AUDIT_ACTIONS } from '../../../../lib/labels';

export default function HistoryCard({ items }) {
  return (
    <Card title="История действий">
      <ol className="relative space-y-4 border-l border-slate-200 pl-4">
        {items.map((h) => (
          <li key={h.id} className="relative">
            <i className="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-brand-500 ring-4 ring-white" />
            <p className="text-sm text-slate-800">{AUDIT_ACTIONS[h.action] ?? h.action}{h.meta?.to ? `: ${h.meta.from ?? ''} → ${h.meta.to}` : ''}</p>
            <p className="text-xs text-slate-400">{h.user?.name ?? 'Система'} · {fmtDateTime(h.created_at)}</p>
          </li>
        ))}
        {!items.length && <li className="text-sm text-slate-400">Записей пока нет</li>}
      </ol>
    </Card>
  );
}
