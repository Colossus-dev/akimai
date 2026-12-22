import { useState } from 'react';
import Card from '../../../../components/ui/Card';
import { fmtDate, fmtDateTime } from '../../../../lib/format';
import { CONFIDENTIALITY, DOC_PRIORITY, DOC_TYPES } from '../../../../lib/labels';

function Field({ label, children }) {
  return <div><dt className="text-[11px] font-medium uppercase tracking-wide text-slate-400">{label}</dt><dd className="mt-0.5 text-sm text-slate-800">{children || '—'}</dd></div>;
}

export default function DocumentInfoCard({ doc }) {
  const [full, setFull] = useState(false);
  return (
    <Card title="Реквизиты">
      <dl className="grid gap-4 sm:grid-cols-2">
        <Field label="Тема">{doc.subject}</Field>
        <Field label="Тип">{DOC_TYPES[doc.doc_type]}</Field>
        <Field label="Отправитель">{doc.sender}</Field>
        <Field label="Адресат">{doc.recipient}</Field>
        <Field label="Дата документа">{fmtDate(doc.doc_date)}</Field>
        <Field label="Срок исполнения">{doc.deadline ? fmtDate(doc.deadline) : null}</Field>
        <Field label="Ответственный отдел">{doc.department?.name}</Field>
        <Field label="Приоритет">{DOC_PRIORITY[doc.priority]}</Field>
        <Field label="Тематика">{doc.topic}</Field>
        <Field label="Конфиденциальность">{CONFIDENTIALITY[doc.confidentiality]}</Field>
        <Field label="Зарегистрировал">{doc.registrar ? `${doc.registrar.name}, ${fmtDateTime(doc.registered_at)}` : null}</Field>
        <Field label="Язык">{doc.language === 'kk' ? 'Қазақша' : doc.language === 'ru' ? 'Русский' : null}</Field>
      </dl>
      {doc.ocr_excerpt && (
        <div className="mt-5 border-t border-slate-100 pt-4">
          <button onClick={() => setFull(!full)} className="text-xs font-medium text-brand-700 hover:underline">{full ? 'Скрыть распознанный текст' : 'Показать распознанный текст'}</button>
          {full && <pre className="mt-2 max-h-80 overflow-auto whitespace-pre-wrap rounded-lg bg-slate-50 p-3 text-xs leading-relaxed text-slate-700">{doc.ocr_excerpt}</pre>}
        </div>
      )}
    </Card>
  );
}
