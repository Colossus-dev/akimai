import { useNavigate } from 'react-router-dom';
import EmptyState from '../../../../components/ui/EmptyState';
import StatusBadge from '../../../../components/ui/StatusBadge';
import { fmtDate } from '../../../../lib/format';

export default function DocumentsTable({ rows }) {
  const nav = useNavigate();
  if (!rows.length) return <EmptyState title="Документов не найдено" hint="Измените фильтры или загрузите новый документ." />;

  return (
    <div className="overflow-x-auto">
      <table className="w-full text-left text-sm">
        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
          <tr><th className="px-4 py-2.5">Номер</th><th className="px-4 py-2.5">Тема</th><th className="px-4 py-2.5">Отправитель</th><th className="px-4 py-2.5">Отдел</th><th className="px-4 py-2.5">Дата</th><th className="px-4 py-2.5">Статус</th></tr>
        </thead>
        <tbody className="divide-y divide-slate-100">
          {rows.map((d) => (
            <tr key={d.id} onClick={() => nav(`/documents/${d.id}`)} className="cursor-pointer hover:bg-slate-50">
              <td className="whitespace-nowrap px-4 py-3 font-medium text-brand-700">{d.number ?? <span className="text-slate-400">без номера</span>}<div className="mt-0.5"><StatusBadge kind="direction" value={d.direction} /></div></td>
              <td className="max-w-md px-4 py-3 text-slate-800"><p className="line-clamp-2">{d.subject ?? '—'}</p></td>
              <td className="max-w-[14rem] truncate px-4 py-3 text-slate-600">{d.sender ?? '—'}</td>
              <td className="px-4 py-3 text-slate-600">{d.department?.name?.replace(/^Отдел\s+/i, '') ?? '—'}</td>
              <td className="whitespace-nowrap px-4 py-3 text-slate-600">{fmtDate(d.doc_date)}</td>
              <td className="px-4 py-3"><StatusBadge kind="document" value={d.status} /></td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
