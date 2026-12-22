import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { CalendarClock, Send } from 'lucide-react';
import { addComment, getAssignment, updateAssignment } from '../../../api/assignments';
import useAuth from '../../../hooks/useAuth/useAuth';
import { dueLabel, fmtDate, fmtDateTime } from '../../../lib/format';
import Button from '../../ui/Button';
import ErrorNote from '../../ui/ErrorNote';
import Input from '../../ui/Input';
import Modal from '../../ui/Modal';
import RiskBar from '../../ui/RiskBar';
import Spinner from '../../ui/Spinner';
import StatusBadge from '../../ui/StatusBadge';
import Textarea from '../../ui/Textarea';

export default function AssignmentDetailModal({ id, onClose }) {
  const qc = useQueryClient();
  const { user, can } = useAuth();
  const { data: a, isLoading } = useQuery({ queryKey: ['assignment', id], queryFn: () => getAssignment(id), enabled: !!id });
  const [result, setResult] = useState('');
  const [comment, setComment] = useState('');
  const [due, setDue] = useState({ open: false, date: '', reason: '' });

  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['assignment', id] });
    qc.invalidateQueries({ queryKey: ['assignments'] });
    qc.invalidateQueries({ queryKey: ['document'] });
  };
  const patch = useMutation({ mutationFn: (body) => updateAssignment(id, body), onSuccess: () => { setDue({ open: false, date: '', reason: '' }); refresh(); } });
  const post = useMutation({ mutationFn: () => addComment(id, comment), onSuccess: () => { setComment(''); refresh(); } });

  const involved = a && (a.assignee?.id === user.id || a.creator?.id === user.id || a.participants?.some((p) => p.id === user.id));
  const approver = can('assignments.approve');
  const open = a && ['new', 'assigned', 'in_progress', 'review', 'overdue'].includes(a.status);
  const resultText = result || a?.result_text || '';

  return (
    <Modal open={!!id} onClose={onClose} title={a ? `Поручение № ${a.id}` : 'Поручение'} size="xl">
      {isLoading || !a ? <Spinner /> : (
        <div className="grid gap-6 md:grid-cols-[1fr_300px]">
          <div className="space-y-5">
            <div>
              <Link to={`/documents/${a.document.id}`} onClick={onClose} className="text-sm font-semibold text-brand-700 hover:underline">{a.document.number}</Link>
              <p className="text-sm text-slate-700">{a.document.subject}</p>
            </div>
            {a.instructions && <div><p className="mb-1 text-xs font-medium uppercase text-slate-400">Содержание</p><p className="whitespace-pre-line text-sm text-slate-700">{a.instructions}</p></div>}

            {open && (involved || approver) && ['assigned', 'new', 'in_progress', 'overdue'].includes(a.status) && (
              <Textarea label="Результат исполнения" value={resultText} onChange={(e) => setResult(e.target.value)} placeholder="Опишите, что сделано. Без результата передать на согласование нельзя." />
            )}
            {a.status === 'review' && a.result_text && <div className="rounded-lg bg-amber-50 p-3"><p className="text-xs font-medium text-amber-800">Результат на согласовании</p><p className="mt-1 text-sm text-slate-700">{a.result_text}</p></div>}
            {a.status === 'done' && a.result_text && <div className="rounded-lg bg-emerald-50 p-3"><p className="text-xs font-medium text-emerald-800">Результат исполнения</p><p className="mt-1 text-sm text-slate-700">{a.result_text}</p></div>}

            <ErrorNote error={patch.error} />
            <div className="flex flex-wrap gap-2">
              {['assigned', 'new', 'overdue'].includes(a.status) && (involved || approver) && <Button loading={patch.isPending} onClick={() => patch.mutate({ status: 'in_progress' })}>Взять в работу</Button>}
              {['in_progress', 'overdue'].includes(a.status) && (involved || approver) && <Button loading={patch.isPending} onClick={() => patch.mutate({ status: 'review', result_text: resultText })}>Передать на согласование</Button>}
              {a.status === 'review' && approver && <>
                <Button loading={patch.isPending} onClick={() => patch.mutate({ status: 'done' })}>Принять результат</Button>
                <Button variant="secondary" onClick={() => patch.mutate({ status: 'in_progress' })}>Вернуть на доработку</Button>
              </>}
              {open && approver && <Button variant="secondary" icon={CalendarClock} onClick={() => setDue({ ...due, open: !due.open, date: a.due_date })}>Перенести срок</Button>}
              {open && approver && <Button variant="ghost" onClick={() => window.confirm('Отменить поручение?') && patch.mutate({ status: 'cancelled' })}>Отменить</Button>}
            </div>

            {due.open && (
              <div className="grid gap-3 rounded-lg border border-slate-200 p-3 sm:grid-cols-[160px_1fr_auto]">
                <Input type="date" label="Новый срок" value={due.date} onChange={(e) => setDue({ ...due, date: e.target.value })} />
                <Input label="Причина (обязательно)" value={due.reason} onChange={(e) => setDue({ ...due, reason: e.target.value })} />
                <Button className="self-end" disabled={due.reason.length < 5} loading={patch.isPending} onClick={() => patch.mutate({ due_date: due.date, reason: due.reason })}>Сохранить</Button>
              </div>
            )}

            <div>
              <p className="mb-2 text-xs font-medium uppercase text-slate-400">Обсуждение</p>
              <ul className="space-y-2">
                {(a.comments ?? []).map((c) => (
                  <li key={c.id} className="rounded-lg bg-slate-50 px-3 py-2">
                    <p className="text-xs text-slate-500"><b className="text-slate-700">{c.user?.name}</b> · {fmtDateTime(c.created_at)}</p>
                    <p className="mt-0.5 text-sm text-slate-700">{c.body}</p>
                  </li>
                ))}
                {!a.comments?.length && <li className="text-sm text-slate-400">Комментариев пока нет</li>}
              </ul>
              <div className="mt-3 flex gap-2">
                <input value={comment} onChange={(e) => setComment(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && comment.trim() && post.mutate()}
                  placeholder="Написать комментарий…" className="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-brand-500" />
                <Button icon={Send} variant="secondary" disabled={!comment.trim()} loading={post.isPending} onClick={() => post.mutate()} />
              </div>
            </div>
          </div>

          <aside className="space-y-4 rounded-xl bg-slate-50 p-4 text-sm">
            <Row label="Статус"><StatusBadge kind="assignment" value={a.status} /></Row>
            <Row label="Приоритет"><StatusBadge kind="priority" value={a.priority} /></Row>
            <Row label="Срок"><span className="font-medium">{fmtDate(a.due_date)}</span>{open && <span className={`block text-xs ${a.days_left < 0 ? 'text-red-600' : 'text-slate-500'}`}>{dueLabel(a.days_left)}</span>}</Row>
            <Row label="Исполнитель">{a.assignee?.name}<span className="block text-xs text-slate-500">{a.assignee?.position}</span></Row>
            {a.participants?.length > 0 && <Row label="Соисполнители">{a.participants.map((p) => p.name).join(', ')}</Row>}
            <Row label="Поручил">{a.creator?.name}</Row>
            {a.risk_score != null && open && (
              <Row label="Риск просрочки (AI)">
                <RiskBar value={a.risk_score} />
                <ul className="mt-1 list-disc pl-4 text-xs text-slate-500">{(a.risk_factors ?? []).map((f) => <li key={f.factor}>{f.factor}</li>)}</ul>
              </Row>
            )}
            {a.completed_at && <Row label="Исполнено">{fmtDateTime(a.completed_at)}</Row>}
          </aside>
        </div>
      )}
    </Modal>
  );
}

function Row({ label, children }) {
  return <div><p className="mb-0.5 text-[11px] font-medium uppercase tracking-wide text-slate-400">{label}</p><div className="text-slate-800">{children}</div></div>;
}
