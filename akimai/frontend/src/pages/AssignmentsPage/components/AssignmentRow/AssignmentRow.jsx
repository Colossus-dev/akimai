import RiskBar from '../../../../components/ui/RiskBar';
import StatusBadge from '../../../../components/ui/StatusBadge';
import { dueLabel, fmtDate } from '../../../../lib/format';

export default function AssignmentRow({ a, onOpen }) {
  const open = ['new', 'assigned', 'in_progress', 'review', 'overdue'].includes(a.status);
  return (
    <li>
      <button onClick={() => onOpen(a.id)} className="grid w-full grid-cols-[1fr_auto] items-center gap-4 px-5 py-3.5 text-left hover:bg-slate-50 md:grid-cols-[1fr_180px_140px_110px_130px]">
        <div className="min-w-0">
          <p className="text-sm font-medium text-brand-700">{a.document?.number}</p>
          <p className="truncate text-sm text-slate-700">{a.document?.subject}</p>
        </div>
        <div className="hidden min-w-0 md:block"><p className="truncate text-sm text-slate-800">{a.assignee?.name}</p><p className="truncate text-xs text-slate-400">{a.department?.name?.replace(/^Отдел\s+/i, '')}</p></div>
        <div className="hidden md:block"><p className="text-sm text-slate-800">{fmtDate(a.due_date)}</p>{open && <p className={`text-xs ${a.days_left < 0 ? 'font-medium text-red-600' : 'text-slate-400'}`}>{dueLabel(a.days_left)}</p>}</div>
        <div className="hidden md:block">{open ? <RiskBar value={a.risk_score} /> : <StatusBadge kind="priority" value={a.priority} />}</div>
        <div className="justify-self-end"><StatusBadge kind="assignment" value={a.status} /></div>
      </button>
    </li>
  );
}
