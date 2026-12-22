import { useState } from 'react';
import { useMutation } from '@tanstack/react-query';
import { createDocument } from '../../../../api/documents';
import Button from '../../../../components/ui/Button';
import Card from '../../../../components/ui/Card';
import ErrorNote from '../../../../components/ui/ErrorNote';
import FileDropzone from '../../../../components/ui/FileDropzone';
import Select from '../../../../components/ui/Select';
import { CONFIDENTIALITY } from '../../../../lib/labels';

export default function UploadForm({ onCreated }) {
  const [file, setFile] = useState(null);
  const [direction, setDirection] = useState('incoming');
  const [confidentiality, setConfidentiality] = useState('1');
  const [progress, setProgress] = useState(0);

  const upload = useMutation({
    mutationFn: () => {
      const fd = new FormData();
      fd.append('file', file); fd.append('direction', direction); fd.append('confidentiality', confidentiality);
      return createDocument(fd, setProgress);
    },
    onSuccess: onCreated,
  });

  return (
    <Card className="mx-auto max-w-2xl">
      <div className="space-y-5">
        <FileDropzone file={file} onFile={setFile} />
        <div className="grid gap-4 sm:grid-cols-2">
          <Select label="Тип документа" value={direction} onChange={(e) => setDirection(e.target.value)}
            options={[{ value: 'incoming', label: 'Входящий' }, { value: 'outgoing', label: 'Исходящий' }, { value: 'internal', label: 'Внутренний' }]} />
          <Select label="Конфиденциальность" value={confidentiality} onChange={(e) => setConfidentiality(e.target.value)}
            options={Object.entries(CONFIDENTIALITY).map(([value, label]) => ({ value, label }))} />
        </div>
        {upload.isPending && <div className="h-1.5 overflow-hidden rounded-full bg-slate-100"><div className="h-full bg-brand-600 transition-all" style={{ width: `${progress}%` }} /></div>}
        <ErrorNote error={upload.error} />
        <Button disabled={!file} loading={upload.isPending} onClick={() => upload.mutate()}>Загрузить и распознать</Button>
      </div>
    </Card>
  );
}
