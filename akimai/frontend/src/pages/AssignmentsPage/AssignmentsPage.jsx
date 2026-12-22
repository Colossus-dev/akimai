import { useState } from 'react';
import { useInfiniteQuery } from '@tanstack/react-query';
import { listAssignments } from '../../api/assignments';
import AssignmentDetailModal from '../../components/domain/AssignmentDetailModal';
import Card from '../../components/ui/Card';
import EmptyState from '../../components/ui/EmptyState';
import ErrorNote from '../../components/ui/ErrorNote';
import LoadMore from '../../components/ui/LoadMore';
import PageHeader from '../../components/ui/PageHeader';
import Spinner from '../../components/ui/Spinner';
import useAuth from '../../hooks/useAuth/useAuth';
import AssignmentRow from './components/AssignmentRow';

const STATUS_FILTERS = [['', 'Активные'], ['overdue', 'Просроченные'], ['review', 'На согласовании'], ['done', 'Выполненные'], ['all', 'Все']];

export default function AssignmentsPage() {
  const { can } = useAuth();
  const scopes = [['mine', 'Мои']];
  if (can('assignments.approve')) scopes.push(['department', 'Мой отдел']);
  if (can('assignments.view_all')) scopes.push(['all', 'Все по акимату']);

  const [scope, setScope] = useState(scopes[scopes.length > 1 && !can('assignments.work') ? 1 : 0][0]);
  const [status, setStatus] = useState('');
  const [openId, setOpenId] = useState(null);

  const params = { scope, ...(status ? { status } : {}) };
  const query = useInfiniteQuery({
    queryKey: ['assignments', params],
    queryFn: ({ pageParam }) => listAssignments({ ...params, cursor: pageParam ?? undefined }),
    initialPageParam: null,
    getNextPageParam: (last) => last.meta?.next_cursor ?? undefined,
  });
  const rows = query.data?.pages.flatMap((p) => p.data) ?? [];

  return (
    <>
      <PageHeader title="Поручения" subtitle="Контроль исполнения: сроки, статусы и риск просрочки" />
      <Card padded={false}>
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
          <div className="flex rounded-lg bg-slate-100 p-1 text-sm">
            {scopes.map(([k, label]) => <button key={k} onClick={() => setScope(k)} className={`rounded-md px-3 py-1 font-medium ${scope === k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'}`}>{label}</button>)}
          </div>
          <div className="flex flex-wrap gap-1.5">
            {STATUS_FILTERS.map(([k, label]) => <button key={k} onClick={() => setStatus(k)} className={`rounded-full border px-3 py-1 text-xs font-medium ${status === k ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 text-slate-600 hover:bg-slate-50'}`}>{label}</button>)}
          </div>
        </div>
        {query.isLoading ? <Spinner /> : rows.length === 0 ? <EmptyState title="Поручений нет" hint="Здесь появятся назначенные вам поручения." /> : (
          <ul className="divide-y divide-slate-100">{rows.map((a) => <AssignmentRow key={a.id} a={a} onOpen={setOpenId} />)}</ul>
        )}
        <div className="px-4"><ErrorNote error={query.error} /></div>
        <LoadMore query={query} />
      </Card>
      {openId && <AssignmentDetailModal id={openId} onClose={() => setOpenId(null)} />}
    </>
  );
}
