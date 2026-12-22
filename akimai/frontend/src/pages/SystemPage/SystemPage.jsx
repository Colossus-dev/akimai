import { useQuery } from '@tanstack/react-query';
import { CheckCircle2, XCircle } from 'lucide-react';
import { getSystem } from '../../api/misc';
import Card from '../../components/ui/Card';
import ErrorNote from '../../components/ui/ErrorNote';
import PageHeader from '../../components/ui/PageHeader';
import Spinner from '../../components/ui/Spinner';

function Status({ name, s, detail }) {
  const ok = s?.ok;
  return (
    <div className="flex items-center justify-between rounded-lg border border-slate-200 p-3.5">
      <div className="flex items-center gap-3">{ok ? <CheckCircle2 className="h-5 w-5 text-emerald-500" /> : <XCircle className="h-5 w-5 text-red-500" />}<div><p className="text-sm font-medium text-slate-800">{name}</p><p className="text-xs text-slate-400">{ok ? detail : s?.error ?? 'недоступен'}</p></div></div>
      {s?.ms != null && <span className="text-xs tabular-nums text-slate-400">{s.ms} мс</span>}
    </div>
  );
}

export default function SystemPage() {
  const q = useQuery({ queryKey: ['system'], queryFn: getSystem, refetchInterval: 10_000 });
  const d = q.data;
  return (
    <>
      <PageHeader title="Состояние системы" subtitle="Обновляется каждые 10 секунд" />
      {q.isLoading && <Spinner />}
      <ErrorNote error={q.error} />
      {d && (
        <div className="space-y-5">
          <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <Status name="PostgreSQL" s={d.database} detail={d.database.version?.split(' ').slice(0, 2).join(' ')} />
            <Status name="Redis" s={d.redis} detail="кэш и очереди" />
            <Status name="Хранилище файлов" s={d.storage} detail="S3 / MinIO" />
            <Status name="ML-сервис" s={d.ml} detail={d.ml?.models ? `${d.ml.models.classifier} · ${d.ml.models.embeddings}` : ''} />
          </div>
          <Card title="Очереди" subtitle={`Horizon: ${d.horizon} · упавших задач: ${d.failed_jobs}`} padded={false}>
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-2.5">Очередь</th><th className="px-5 py-2.5">В ожидании</th><th className="px-5 py-2.5">Ожидание, с</th><th className="px-5 py-2.5">Процессов</th></tr></thead>
              <tbody className="divide-y divide-slate-100">
                {d.queues.length === 0 && <tr><td className="px-5 py-4 text-slate-400" colSpan={4}>Horizon не запущен или очередей нет</td></tr>}
                {d.queues.map((qq) => <tr key={qq.name}><td className="px-5 py-2.5 font-medium">{qq.name}</td><td className="px-5 py-2.5 tabular-nums">{qq.length}</td><td className="px-5 py-2.5 tabular-nums">{qq.wait}</td><td className="px-5 py-2.5 tabular-nums">{qq.processes}</td></tr>)}
              </tbody>
            </table>
          </Card>
          <Card title="Объём данных">
            <dl className="grid grid-cols-2 gap-4 md:grid-cols-4">
              {[['Документов', d.counts.documents], ['Фрагментов в индексе', d.counts.chunks], ['Поручений', d.counts.assignments], ['Записей журнала', d.counts.audit_rows]].map(([l, v]) => (
                <div key={l}><dt className="text-xs text-slate-400">{l}</dt><dd className="text-xl font-semibold tabular-nums text-slate-900">{Number(v).toLocaleString('ru-RU')}</dd></div>
              ))}
            </dl>
          </Card>
        </div>
      )}
    </>
  );
}
