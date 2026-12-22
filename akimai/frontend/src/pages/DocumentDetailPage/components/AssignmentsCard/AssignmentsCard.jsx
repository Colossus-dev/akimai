import Card from '../../../../components/ui/Card';
import EmptyState from '../../../../components/ui/EmptyState';
import StatusBadge from '../../../../components/ui/StatusBadge';
import { dueLabel, fmtDate } from '../../../../lib/format';

export default function AssignmentsCard({ items, onOpen }) {
  return (
    <Card title="Поручения" subtitle={`${items.length} по документу`} padded={false}>
      {!items.length ? <EmptyState title="Поручений пока нет" hint="Руководитель отдела назначит исполнителя после регистрации." /> : (
        <ul className="divide-y divide-slate-100">
          {items.map((a) => (
            <li key={a.id}>
              <button onClick={() => onOpen(a.id)} className="flex w-full items-center justify-between gap-3 px-5 py-3 text-left hover:bg-slate-50">
                <div className="min-w-0"><p className="truncate text-sm font-medium text-slate-800">{a.assignee?.name}</p><p className="truncate text-xs text-slate-500">{a.department?.name}</p></div>
                <div className="flex shrink-0 items-center gap-3 text-right">
                  <div className="text-xs text-slate-500">{fmtDate(a.due_date)}{a.days_left != null && <span className={`block ${a.days_left < 0 ? 'text-red-600' : ''}`}>{dueLabel(a.days_left)}</span>}</div>
                  <StatusBadge kind="assignment" value={a.status} />
                </div>
              </button>
            </li>
          ))}
        </ul>
      )}
    </Card>
  );
}
