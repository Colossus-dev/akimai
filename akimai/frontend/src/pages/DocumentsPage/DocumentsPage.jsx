import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useInfiniteQuery } from '@tanstack/react-query';
import { Plus } from 'lucide-react';
import { listDocuments } from '../../api/documents';
import Button from '../../components/ui/Button';
import Card from '../../components/ui/Card';
import ErrorNote from '../../components/ui/ErrorNote';
import LoadMore from '../../components/ui/LoadMore';
import PageHeader from '../../components/ui/PageHeader';
import Spinner from '../../components/ui/Spinner';
import useAuth from '../../hooks/useAuth/useAuth';
import useDebounce from '../../hooks/useDebounce/useDebounce';
import DocumentFilters from './components/DocumentFilters';
import DocumentsTable from './components/DocumentsTable';

export default function DocumentsPage() {
  const { can } = useAuth();
  const [filters, setFilters] = useState({ q: '', direction: '', status: '', department_id: '' });
  const q = useDebounce(filters.q);
  const params = Object.fromEntries(Object.entries({ ...filters, q }).filter(([, v]) => v));

  // Реестр грузится порциями по курсору: открытие страницы стоит одинаково и на 1 000, и на 1 000 000 записей
  const query = useInfiniteQuery({
    queryKey: ['documents', params],
    queryFn: ({ pageParam }) => listDocuments({ ...params, cursor: pageParam ?? undefined }),
    initialPageParam: null,
    getNextPageParam: (last) => last.meta?.next_cursor ?? undefined,
  });
  const rows = query.data?.pages.flatMap((p) => p.data) ?? [];

  return (
    <>
      <PageHeader title="Документы" subtitle="Единый реестр входящих, исходящих и внутренних документов"
        actions={can('documents.create') && <Link to="/documents/new"><Button icon={Plus}>Новый документ</Button></Link>} />
      <Card padded={false}>
        <div className="border-b border-slate-100 p-4"><DocumentFilters value={filters} onChange={setFilters} /></div>
        {query.isLoading ? <Spinner /> : <DocumentsTable rows={rows} />}
        <div className="px-4"><ErrorNote error={query.error} /></div>
        <LoadMore query={query} />
      </Card>
    </>
  );
}
