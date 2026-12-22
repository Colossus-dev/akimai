import { useRef } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Download, FileText, Upload } from 'lucide-react';
import { addVersion, downloadFile } from '../../../../api/documents';
import Button from '../../../../components/ui/Button';
import Card from '../../../../components/ui/Card';
import ErrorNote from '../../../../components/ui/ErrorNote';
import useAuth from '../../../../hooks/useAuth/useAuth';
import { fmtDateTime, fmtSize } from '../../../../lib/format';

export default function FilesCard({ doc }) {
  const qc = useQueryClient();
  const { can } = useAuth();
  const input = useRef(null);
  const upload = useMutation({ mutationFn: (f) => addVersion(doc.id, f), onSuccess: () => qc.invalidateQueries({ queryKey: ['document', String(doc.id)] }) });
  const dl = useMutation({ mutationFn: (f) => downloadFile(doc.id, f) });

  return (
    <Card title="Файлы и версии" actions={can('documents.create') && <>
      <Button variant="secondary" size="sm" icon={Upload} loading={upload.isPending} onClick={() => input.current?.click()}>Версия</Button>
      <input ref={input} type="file" className="hidden" onChange={(e) => e.target.files[0] && upload.mutate(e.target.files[0])} />
    </>}>
      <ul className="space-y-2">
        {(doc.files ?? []).map((f) => (
          <li key={f.id} className="flex items-center gap-3 rounded-lg border border-slate-200 p-2.5">
            <FileText className="h-5 w-5 shrink-0 text-slate-400" />
            <div className="min-w-0 flex-1">
              <p className="truncate text-sm font-medium text-slate-800">{f.original_name}</p>
              <p className="text-xs text-slate-400">v{f.version} · {fmtSize(f.size)} · {fmtDateTime(f.created_at)}</p>
            </div>
            <Button variant="ghost" size="sm" icon={Download} loading={dl.isPending && dl.variables?.id === f.id} onClick={() => dl.mutate(f)} aria-label="Скачать" />
          </li>
        ))}
      </ul>
      <div className="mt-3 space-y-2"><ErrorNote error={upload.error || dl.error} /></div>
    </Card>
  );
}
