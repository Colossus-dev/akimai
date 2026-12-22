import { useEffect, useMemo, useRef, useState } from 'react';
import { useMutation, useQuery } from '@tanstack/react-query';
import { AlertTriangle, CheckCircle2, Sparkles, UserCheck } from 'lucide-react';
import { registerDocument, suggestRoute } from '../../../api/documents';
import { getLookups } from '../../../api/misc';
import { CONFIDENTIALITY, DOC_PRIORITY, DOC_TYPES } from '../../../lib/labels';
import Button from '../../ui/Button';
import Card from '../../ui/Card';
import ConfidenceBar from '../../ui/ConfidenceBar';
import ErrorNote from '../../ui/ErrorNote';
import Input from '../../ui/Input';
import Select from '../../ui/Select';
import Spinner from '../../ui/Spinner';

const optionsOf = (obj) => Object.entries(obj).map(([value, label]) => ({ value, label }));

/**
 * Проверка и подтверждение реквизитов канцелярией (AK-001).
 * AI только предзаполняет и рекомендует; регистрирует и выбирает отдел человек.
 */
export default function RecognitionReview({ document: doc, onRegistered }) {
  const fields = doc.extracted?.fields ?? {};
  const { data: lookups } = useQuery({ queryKey: ['lookups'], queryFn: getLookups, staleTime: 300_000 });
  const sugg = useQuery({
    queryKey: ['route', doc.id],
    queryFn: () => suggestRoute(doc.id),
    enabled: doc.ocr_status !== 'pending',
    retry: false,
  });

  const [form, setForm] = useState({
    subject: doc.subject ?? '', sender: '', recipient: '', doc_date: '', deadline: '',
    doc_type: '', department_id: '', priority: 'normal', topic: '', confidentiality: String(doc.confidentiality ?? 1),
  });
  const filled = useRef(false);

  // Предзаполнение один раз, когда пришли и реквизиты, и рекомендация
  useEffect(() => {
    if (filled.current || sugg.isLoading) return;
    filled.current = true;
    const v = (k) => fields[k]?.value ?? '';
    const s = sugg.data;
    setForm((f) => ({
      ...f,
      subject: f.subject || v('subject'), sender: v('sender'), recipient: v('recipient'),
      doc_date: v('doc_date'), deadline: v('deadline'),
      doc_type: s?.doc_type?.[0]?.value ?? '', department_id: String(s?.department?.[0]?.id ?? ''),
      priority: s?.priority?.value ?? 'normal', topic: s?.topic ?? '',
    }));
  }, [sugg.isLoading, sugg.data]); // eslint-disable-line react-hooks/exhaustive-deps

  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));
  const save = useMutation({
    mutationFn: () => registerDocument(doc.id, Object.fromEntries(Object.entries(form).map(([k, v]) => [k, v === '' ? null : v]))),
    onSuccess: onRegistered,
  });

  const depts = useMemo(() => (lookups?.departments ?? []).filter((d) => d.slug !== 'chancellery'), [lookups]);
  const low = (k) => fields[k]?.value && fields[k].confidence < 0.6;
  const s = sugg.data;
  const top = s?.department?.[0];

  return (
    <div className="grid gap-5 lg:grid-cols-[1fr_340px]">
      <Card title="Реквизиты документа" subtitle={doc.extracted?.method ? `Распознано: ${doc.extracted.method}, стр.: ${doc.extracted.pages ?? '—'}` : 'Заполните вручную'}>
        {doc.ocr_status === 'failed' && <div className="mb-4"><ErrorNote>Автоматическое распознавание не удалось — заполните реквизиты вручную. {doc.extracted?.error}</ErrorNote></div>}
        {(doc.extracted?.warnings ?? []).map((w) => <div key={w} className="mb-3 flex gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800"><AlertTriangle className="h-4 w-4 shrink-0" />{w}</div>)}
        <div className="grid gap-4 sm:grid-cols-2">
          <Input className="sm:col-span-2" label="Тема *" value={form.subject} onChange={set('subject')} hint={low('subject') ? 'Распознано неуверенно — проверьте' : undefined} />
          <Input label="Отправитель" value={form.sender} onChange={set('sender')} hint={low('sender') ? 'Распознано неуверенно — проверьте' : undefined} />
          <Input label="Адресат" value={form.recipient} onChange={set('recipient')} />
          <Input type="date" label="Дата документа" value={form.doc_date} onChange={set('doc_date')} />
          <Input type="date" label="Срок исполнения" value={form.deadline} onChange={set('deadline')} />
          <Select label="Тип документа" value={form.doc_type} onChange={set('doc_type')} placeholder="Не указан" options={optionsOf(DOC_TYPES)} />
          <Select label="Приоритет" value={form.priority} onChange={set('priority')} options={optionsOf(DOC_PRIORITY)} />
          <Select label="Ответственный отдел *" value={form.department_id} onChange={set('department_id')} placeholder="Выберите отдел" options={depts.map((d) => ({ value: d.id, label: d.name }))} />
          <Select label="Конфиденциальность" value={form.confidentiality} onChange={set('confidentiality')} options={optionsOf(CONFIDENTIALITY)} />
          <Input className="sm:col-span-2" label="Тема (тег)" value={form.topic} onChange={set('topic')} />
        </div>
        <div className="mt-5 space-y-3">
          <ErrorNote error={save.error} />
          <Button icon={CheckCircle2} loading={save.isPending} disabled={!form.subject || !form.department_id} onClick={() => save.mutate()}>Подтвердить и зарегистрировать</Button>
        </div>
      </Card>

      <Card title="Рекомендация AI" subtitle="Подсказка модели. Решение принимаете вы." className="h-fit">
        {sugg.isLoading && <Spinner label="Анализ документа…" className="py-6" />}
        {sugg.isError && <p className="text-sm text-slate-500">{sugg.error?.response?.data?.message ?? 'Рекомендация недоступна.'} Выберите отдел вручную.</p>}
        {s && (
          <div className="space-y-4">
            <div className="space-y-2">
              {s.department.map((d, i) => (
                <button key={d.slug} type="button" onClick={() => setForm((f) => ({ ...f, department_id: String(d.id) }))}
                  className={`w-full rounded-lg border p-3 text-left transition ${String(d.id) === form.department_id ? 'border-brand-500 bg-brand-50' : 'border-slate-200 hover:bg-slate-50'}`}>
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-sm font-medium text-slate-800">{i === 0 && <Sparkles className="mr-1 inline h-3.5 w-3.5 text-brand-600" />}{d.name}</span>
                  </div>
                  <div className="mt-1.5"><ConfidenceBar value={d.confidence} /></div>
                </button>
              ))}
            </div>
            {top?.suggested_assignee && (
              <div className="flex items-start gap-2 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                <UserCheck className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                <span>Исполнитель на следующем шаге: <b>{top.suggested_assignee.name}</b> — наименьшая загрузка в отделе ({top.suggested_assignee.open_count} активных поручений).</span>
              </div>
            )}
            <p className="text-[11px] text-slate-400">Модель {s.model_version}. Ваш выбор сохраняется и используется для улучшения рекомендаций.</p>
          </div>
        )}
      </Card>
    </div>
  );
}
