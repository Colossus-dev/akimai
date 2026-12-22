import { useEffect, useMemo, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { createAssignment } from '../../../api/assignments';
import { getLookups } from '../../../api/misc';
import useAuth from '../../../hooks/useAuth/useAuth';
import Button from '../../ui/Button';
import ErrorNote from '../../ui/ErrorNote';
import Input from '../../ui/Input';
import Modal from '../../ui/Modal';
import Select from '../../ui/Select';
import Textarea from '../../ui/Textarea';

const PRIORITIES = [{ value: 0, label: 'Низкий' }, { value: 1, label: 'Обычный' }, { value: 2, label: 'Высокий' }, { value: 3, label: 'Срочный' }];
const plusDays = (n) => new Date(Date.now() + n * 864e5).toISOString().slice(0, 10);

export default function AssignmentCreateModal({ open, onClose, document: doc }) {
  const qc = useQueryClient();
  const { user, can } = useAuth();
  const { data: lookups } = useQuery({ queryKey: ['lookups'], queryFn: getLookups, staleTime: 300_000, enabled: open });

  const [form, setForm] = useState({ assignee_id: '', due_date: plusDays(7), priority: 1, instructions: '', participant_ids: [] });
  useEffect(() => { if (open) setForm((f) => ({ ...f, due_date: doc?.deadline ?? plusDays(7), assignee_id: '', participant_ids: [] })); }, [open, doc?.deadline]);

  // Руководитель отдела назначает в своём отделе; руководство — по всему акимату (сначала сотрудники отдела документа)
  const candidates = useMemo(() => {
    const all = lookups?.users ?? [];
    const scoped = can('assignments.view_all') ? all : all.filter((u) => u.department_id === user.department?.id);
    const deptId = doc?.department?.id;
    return [...scoped].sort((a, b) => Number(b.department_id === deptId) - Number(a.department_id === deptId) || a.name.localeCompare(b.name));
  }, [lookups, can, user, doc]);

  const create = useMutation({
    mutationFn: () => createAssignment({ ...form, document_id: doc.id, assignee_id: Number(form.assignee_id), priority: Number(form.priority) }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['document', String(doc.id)] }); qc.invalidateQueries({ queryKey: ['assignments'] }); onClose(); },
  });
  const toggle = (id) => setForm((f) => ({ ...f, participant_ids: f.participant_ids.includes(id) ? f.participant_ids.filter((x) => x !== id) : [...f.participant_ids, id] }));

  return (
    <Modal open={open} onClose={onClose} title="Новое поручение" size="lg"
      footer={<><Button variant="secondary" onClick={onClose}>Отмена</Button><Button loading={create.isPending} disabled={!form.assignee_id || !form.due_date} onClick={() => create.mutate()}>Назначить</Button></>}>
      <div className="space-y-4">
        <p className="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600"><b>{doc?.number}</b> · {doc?.subject}</p>
        <div className="grid gap-4 sm:grid-cols-2">
          <Select className="sm:col-span-2" label="Исполнитель *" value={form.assignee_id} onChange={(e) => setForm({ ...form, assignee_id: e.target.value })}
            placeholder="Выберите сотрудника" options={candidates.map((u) => ({ value: u.id, label: `${u.name} — ${u.position ?? ''}` }))} />
          <Input type="date" label="Срок исполнения *" min={plusDays(0)} value={form.due_date} onChange={(e) => setForm({ ...form, due_date: e.target.value })} />
          <Select label="Приоритет" value={form.priority} onChange={(e) => setForm({ ...form, priority: e.target.value })} options={PRIORITIES} />
        </div>
        <Textarea label="Содержание поручения" value={form.instructions} onChange={(e) => setForm({ ...form, instructions: e.target.value })} placeholder="Что именно нужно сделать и какой результат ожидается" />
        <div>
          <p className="mb-1 text-sm font-medium text-slate-700">Соисполнители</p>
          <div className="grid max-h-32 grid-cols-2 gap-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
            {candidates.filter((u) => String(u.id) !== String(form.assignee_id)).slice(0, 40).map((u) => (
              <label key={u.id} className="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" checked={form.participant_ids.includes(u.id)} onChange={() => toggle(u.id)} />{u.name}</label>
            ))}
          </div>
        </div>
        <ErrorNote error={create.error} />
      </div>
    </Modal>
  );
}
