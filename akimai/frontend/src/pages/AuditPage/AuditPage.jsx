import { useState } from 'react';
import { useInfiniteQuery } from '@tanstack/react-query';
import { listAudit } from '../../api/misc';
import Card from '../../components/ui/Card';
import EmptyState from '../../components/ui/EmptyState';
import Input from '../../components/ui/Input';
import LoadMore from '../../components/ui/LoadMore';
import PageHeader from '../../components/ui/PageHeader';
import Select from '../../components/ui/Select';
import Spinner from '../../components/ui/Spinner';
import { fmtDateTime } from '../../lib/format';
import { AUDIT_ACTIONS } from '../../lib/labels';

const ENTITIES = [['document', 'Документы'], ['assignment', 'Поручения'], ['user', 'Пользователи'], ['search', 'Поиск'], ['report', 'Отчёты']];

export default function AuditPage() {
  const [f, setF] = useState({ entity_type: '', action: '', date_from: '' });
  const params = Object.fromEntries(Object.entries(f).filter(([, v]) => v));
  const query = useInfiniteQuery({
    queryKey: ['audit', params],
    queryFn: ({ pageParam }) => listAudit({ ...params, cursor: pageParam ?? undefined }),
    initialPageParam: null,
    getNextPageParam: (last) => last.meta?.next_cursor ?? undefined,
  });
  const rows = query.data?.pages.flatMap((p) => p.data) ?? [];

  return (
    <>
      <PageHeader title="Журнал действий" subtitle="Кто, что и когда сделал в системе. Записи нельзя изменить из интерфейса." />
      <Card padded={false}>
        <div className="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-3">
          <Select value={f.entity_type} onChange={(e) => setF({ ...f, entity_type: e.target.value })} placeholder="Все объекты" options={ENTITIES.map(([value, label]) => ({ value, label }))} />
          <Select value={f.action} onChange={(e) => setF({ ...f, action: e.target.value })} placeholder="Все действия" options={Object.entries(AUDIT_ACTIONS).map(([value, label]) => ({ value, label }))} />
          <Input type="date" value={f.date_from} onChange={(e) => setF({ ...f, date_from: e.target.value })} />
        </div>
        {query.isLoading ? <Spinner /> : rows.length === 0 ? <EmptyState /> : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-4 py-2.5">Время</th><th className="px-4 py-2.5">Пользователь</th><th className="px-4 py-2.5">Действие</th><th className="px-4 py-2.5">Объект</th><th className="px-4 py-2.5">Детали</th><th className="px-4 py-2.5">IP</th></tr></thead>
              <tbody className="divide-y divide-slate-100">
                {rows.map((r) => (
                  <tr key={r.id}>
                    <td className="whitespace-nowrap px-4 py-2.5 text-slate-500">{fmtDateTime(r.created_at)}</td>
                    <td className="px-4 py-2.5 text-slate-800">{r.user?.name ?? 'Система'}</td>
                    <td className="px-4 py-2.5 font-medium">{AUDIT_ACTIONS[r.action] ?? r.action}</td>
                    <td className="px-4 py-2.5 text-slate-600">{r.entity_type}{r.entity_id ? ` #${r.entity_id}` : ''}</td>
                    <td className="max-w-xs truncate px-4 py-2.5 text-xs text-slate-500" title={r.meta ? JSON.stringify(r.meta) : ''}>{r.meta ? JSON.stringify(r.meta) : ''}</td>
                    <td className="px-4 py-2.5 text-xs text-slate-400">{r.ip}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        <LoadMore query={query} />
      </Card>
    </>
  );
}
