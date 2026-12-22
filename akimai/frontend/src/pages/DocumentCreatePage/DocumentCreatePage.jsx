import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Loader2, ScanText } from 'lucide-react';
import { getDocument } from '../../api/documents';
import RecognitionReview from '../../components/domain/RecognitionReview';
import Button from '../../components/ui/Button';
import Card from '../../components/ui/Card';
import PageHeader from '../../components/ui/PageHeader';
import UploadForm from './components/UploadForm';

/** Шаг 1: загрузка файла → шаг 2: ожидание OCR → шаг 3: проверка реквизитов и регистрация. */
export default function DocumentCreatePage() {
  const nav = useNavigate();
  const [docId, setDocId] = useState(null);
  const [waited, setWaited] = useState(0);
  const [manual, setManual] = useState(false);

  // Опрос раз в 2 с, пока документ распознаётся (максимум 3 минуты)
  const q = useQuery({
    queryKey: ['document-draft', docId],
    queryFn: () => getDocument(docId).then((r) => r.data),
    enabled: !!docId,
    refetchInterval: (query) => (query.state.data?.ocr_status === 'pending' && waited < 180 ? 2000 : false),
  });
  useEffect(() => {
    if (!docId) return undefined;
    const id = setInterval(() => setWaited((w) => w + 1), 1000);
    return () => clearInterval(id);
  }, [docId]);

  const doc = q.data;
  const processing = docId && !manual && (!doc || (doc.ocr_status === 'pending' && waited < 180));

  return (
    <>
      <PageHeader title="Новый документ" subtitle="Загрузите скан или файл — система распознает реквизиты, а вы подтвердите" />
      {!docId && <UploadForm onCreated={(d) => setDocId(d.id)} />}
      {processing && (
        <Card>
          <div className="flex flex-col items-center gap-3 py-12 text-center">
            <span className="relative grid h-14 w-14 place-items-center rounded-full bg-brand-50 text-brand-700"><ScanText className="h-7 w-7" /><Loader2 className="absolute h-14 w-14 animate-spin text-brand-200" /></span>
            <p className="font-medium text-slate-800">Распознаём документ…</p>
            <p className="max-w-sm text-sm text-slate-500">Извлекаем текст, реквизиты и определяем подходящий отдел. Обычно это занимает несколько секунд ({waited} с).</p>
            {waited > 30 && <Button variant="secondary" size="sm" onClick={() => setManual(true)}>Не ждать — заполнить вручную</Button>}
          </div>
        </Card>
      )}
      {docId && doc && !processing && <RecognitionReview document={doc} onRegistered={(d) => nav(`/documents/${d.id}`)} />}
    </>
  );
}
