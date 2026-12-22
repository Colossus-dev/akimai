import { useState } from 'react';
import { useInfiniteQuery } from '@tanstack/react-query';
import { Plus } from 'lucide-react';
import { listUsers } from '../../api/misc';
import Badge from '../../components/ui/Badge';
import Button from '../../components/ui/Button';
import Card from '../../components/ui/Card';
import LoadMore from '../../components/ui/LoadMore';
import PageHeader from '../../components/ui/PageHeader';
import Spinner from '../../components/ui/Spinner';
import useDebounce from '../../hooks/useDebounce/useDebounce';
import UserFormModal from './components/UserFormModal';

export default function UsersPage() {
  const [q, setQ] = useState('');
  const [editing, setEditing] = useState(null);   // null | {} (новый) | user
  const dq = useDebounce(q);
  const query = useInfiniteQuery({
    queryKey: ['admin-users', dq],
    queryFn: ({ pageParam }) => listUsers({ q: dq || undefined, page: pageParam }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.links?.next ? new URL(last.links.next, window.location.origin).searchParams.get('page') : undefined),
  });
  const rows = query.data?.pages.flatMap((p) => p.data) ?? [];

  return (
    <>
      <PageHeader title="Пользователи и роли" subtitle="Управление доступом: роль, отдел и уровень допуска" actions={<Button icon={Plus} onClick={() => setEditing({})}>Пользователь</Button>} />
      <Card padded={false}>
        <div className="border-b border-slate-100 p-4"><input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Поиск по имени или почте…" className="w-full max-w-sm rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-brand-500" /></div>
        {query.isLoading ? <Spinner /> : (
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-4 py-2.5">Сотрудник</th><th className="px-4 py-2.5">Отдел</th><th className="px-4 py-2.5">Роль</th><th className="px-4 py-2.5">Допуск</th><th className="px-4 py-2.5">Статус</th></tr></thead>
            <tbody className="divide-y divide-slate-100">
              {rows.map((u) => (
                <tr key={u.id} onClick={() => setEditing(u)} className="cursor-pointer hover:bg-slate-50">
                  <td className="px-4 py-2.5"><p className="font-medium text-slate-800">{u.name}</p><p className="text-xs text-slate-400">{u.email}</p></td>
                  <td className="px-4 py-2.5 text-slate-600">{u.department?.name?.replace(/^Отдел\s+/i, '') ?? '—'}</td>
                  <td className="px-4 py-2.5"><Badge tone="blue">{u.role.name}</Badge></td>
                  <td className="px-4 py-2.5 text-slate-600">{u.clearance}</td>
                  <td className="px-4 py-2.5"><Badge tone={u.status === 'active' ? 'green' : 'red'}>{u.status === 'active' ? 'Активен' : 'Заблокирован'}</Badge></td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
        <LoadMore query={query} />
      </Card>
      {editing && <UserFormModal user={editing} onClose={() => setEditing(null)} />}
    </>
  );
}
