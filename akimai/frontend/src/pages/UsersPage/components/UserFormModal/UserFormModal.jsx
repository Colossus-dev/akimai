import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { createUser, getLookups, updateUser } from '../../../../api/misc';
import Button from '../../../../components/ui/Button';
import ErrorNote from '../../../../components/ui/ErrorNote';
import Input from '../../../../components/ui/Input';
import Modal from '../../../../components/ui/Modal';
import Select from '../../../../components/ui/Select';

export default function UserFormModal({ user, onClose }) {
  const qc = useQueryClient();
  const isNew = !user.id;
  const { data: lk } = useQuery({ queryKey: ['lookups'], queryFn: getLookups, staleTime: 300_000 });
  const [f, setF] = useState({
    name: user.name ?? '', email: user.email ?? '', password: '', position: user.position ?? '',
    department_id: user.department?.id ?? '', role_id: user.role?.id ?? '', clearance: user.clearance ?? 1, status: user.status ?? 'active',
  });
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });

  const save = useMutation({
    mutationFn: () => {
      const body = { ...f, department_id: f.department_id || null, role_id: Number(f.role_id), clearance: Number(f.clearance) };
      if (!isNew) { delete body.email; if (!body.password) delete body.password; }
      return isNew ? createUser(body) : updateUser(user.id, body);
    },
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['admin-users'] }); onClose(); },
  });

  return (
    <Modal open onClose={onClose} title={isNew ? 'Новый пользователь' : user.name} size="lg"
      footer={<><Button variant="secondary" onClick={onClose}>Отмена</Button><Button loading={save.isPending} onClick={() => save.mutate()}>Сохранить</Button></>}>
      <div className="grid gap-4 sm:grid-cols-2">
        <Input className="sm:col-span-2" label="ФИО" value={f.name} onChange={set('name')} />
        <Input label="Эл. почта" type="email" value={f.email} onChange={set('email')} disabled={!isNew} />
        <Input label={isNew ? 'Пароль (мин. 10 символов)' : 'Новый пароль (необязательно)'} type="password" autoComplete="new-password" value={f.password} onChange={set('password')} />
        <Input className="sm:col-span-2" label="Должность" value={f.position} onChange={set('position')} />
        <Select label="Отдел" value={f.department_id} onChange={set('department_id')} placeholder="—" options={(lk?.departments ?? []).map((d) => ({ value: d.id, label: d.name }))} />
        <Select label="Роль" value={f.role_id} onChange={set('role_id')} placeholder="Выберите" options={(lk?.roles ?? []).map((r) => ({ value: r.id, label: r.name }))} />
        <Select label="Уровень допуска" value={f.clearance} onChange={set('clearance')} options={[0, 1, 2, 3].map((v) => ({ value: v, label: String(v) }))} />
        {!isNew && <Select label="Статус" value={f.status} onChange={set('status')} options={[{ value: 'active', label: 'Активен' }, { value: 'blocked', label: 'Заблокирован' }]} />}
        <div className="sm:col-span-2"><ErrorNote error={save.error} /></div>
      </div>
    </Modal>
  );
}
