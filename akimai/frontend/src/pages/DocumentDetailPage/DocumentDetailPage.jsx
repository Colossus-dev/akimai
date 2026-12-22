import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { ArrowLeft, Plus } from 'lucide-react';
import { getDocument } from '../../api/documents';
import AssignmentCreateModal from '../../components/domain/AssignmentCreateModal';
import AssignmentDetailModal from '../../components/domain/AssignmentDetailModal';
import RecognitionReview from '../../components/domain/RecognitionReview';
import Button from '../../components/ui/Button';
import ErrorNote from '../../components/ui/ErrorNote';
import Spinner from '../../components/ui/Spinner';
import StatusBadge from '../../components/ui/StatusBadge';
import useAuth from '../../hooks/useAuth/useAuth';
import AssignmentsCard from './components/AssignmentsCard';
import DocumentInfoCard from './components/DocumentInfoCard';
import FilesCard from './components/FilesCard';
import HistoryCard from './components/HistoryCard';

export default function DocumentDetailPage() {
  const { id } = useParams();
  const { can } = useAuth();
  const [creating, setCreating] = useState(false);
  const [openAsg, setOpenAsg] = useState(null);
  const q = useQuery({ queryKey: ['document', id], queryFn: () => getDocument(id) });

  if (q.isLoading) return <Spinner />;
  if (q.error) return <ErrorNote error={q.error} />;
  const doc = q.data.data;
  const history = q.data.history ?? [];
  const needsReview = doc.status === 'awaiting_confirmation' && can('documents.register');
  const canAssign = can('assignments.assign') && ['registered', 'in_execution'].includes(doc.status);

  return (
    <>
      <Link to="/documents" className="mb-3 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-800"><ArrowLeft className="h-4 w-4" /> К реестру</Link>
      <div className="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
          <div className="flex flex-wrap items-center gap-2"><h1 className="text-xl font-semibold text-slate-900">{doc.number ?? 'Документ без номера'}</h1><StatusBadge kind="document" value={doc.status} /><StatusBadge kind="direction" value={doc.direction} /></div>
          <p className="mt-1 max-w-3xl text-sm text-slate-600">{doc.subject}</p>
        </div>
        {canAssign && <Button icon={Plus} onClick={() => setCreating(true)}>Поручение</Button>}
      </div>

      {needsReview ? (
        <RecognitionReview document={doc} onRegistered={() => q.refetch()} />
      ) : (
        <div className="grid gap-5 lg:grid-cols-[1fr_360px]">
          <div className="space-y-5">
            <DocumentInfoCard doc={doc} />
            <AssignmentsCard items={doc.assignments ?? []} onOpen={setOpenAsg} />
          </div>
          <div className="space-y-5">
            <FilesCard doc={doc} />
            <HistoryCard items={history} />
          </div>
        </div>
      )}

      <AssignmentCreateModal open={creating} onClose={() => setCreating(false)} document={doc} />
      {openAsg && <AssignmentDetailModal id={openAsg} onClose={() => setOpenAsg(null)} />}
    </>
  );
}
