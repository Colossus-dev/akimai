import { Link } from 'react-router-dom';
import EmptyState from '../../../../components/ui/EmptyState';
import RiskBar from '../../../../components/ui/RiskBar';
import { fmtDate } from '../../../../lib/format';

export default function RiskList({ items }) {
  if (!items?.length) return <EmptyState title="Рисков не обнаружено" hint="Оценка считается раз в час для активных поручений." />;
  return (
    <ul className="divide-y divide-slate-100">
      {items.map((r) => (
        <li key={r.id} className="flex items-center justify-between gap-3 px-5 py-3">
          <div className="min-w-0">
            <Link to={`/documents/${r.document_id}`} className="text-sm font-medium text-brand-700 hover:underline">{r.number}</Link>
            <p className="truncate text-xs text-slate-600">{r.subject}</p>
            <p className="truncate text-xs text-slate-400">{r.assignee} · срок {fmtDate(r.due_date)}</p>
          </div>
          <RiskBar value={Number(r.risk_score)} />
        </li>
      ))}
    </ul>
  );
}
