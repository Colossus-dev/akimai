import { useQuery } from '@tanstack/react-query';
import { Download, RefreshCw } from 'lucide-react';
import { exportAssignmentsCsv, getSummary } from '../../api/misc';
import Button from '../../components/ui/Button';
import Card from '../../components/ui/Card';
import ErrorNote from '../../components/ui/ErrorNote';
import PageHeader from '../../components/ui/PageHeader';
import Spinner from '../../components/ui/Spinner';
import { fmtDateTime } from '../../lib/format';
import ActivityChart from './components/ActivityChart';
import KpiGrid from './components/KpiGrid';
import OverdueByDepartmentChart from './components/OverdueByDepartmentChart';
import RiskList from './components/RiskList';
import StatusDonut from './components/StatusDonut';
import TopTopics from './components/TopTopics';
import WorkloadList from './components/WorkloadList';

export default function DashboardPage() {
  const q = useQuery({ queryKey: ['summary'], queryFn: getSummary, refetchInterval: 60_000 });
  const d = q.data;

  return (
    <>
      <PageHeader
        title="Сводка руководителя"
        subtitle={d ? `Обновлено: ${fmtDateTime(d.generated_at)}` : 'Исполнительская дисциплина и работа с документами'}
        actions={<>
          <Button variant="secondary" icon={RefreshCw} loading={q.isFetching} onClick={() => q.refetch()}>Обновить</Button>
          <Button variant="secondary" icon={Download} onClick={exportAssignmentsCsv}>Выгрузить CSV</Button>
        </>}
      />
      {q.isLoading && <Spinner />}
      <ErrorNote error={q.error} />
      {d && (
        <div className="space-y-5">
          <KpiGrid kpi={d.kpi} />
          <div className="grid gap-5 lg:grid-cols-3">
            <Card title="Динамика за 30 дней" subtitle="Зарегистрировано документов и исполнено поручений" className="lg:col-span-2"><ActivityChart data={d.dynamics} /></Card>
            <Card title="Поручения по статусам"><StatusDonut counts={d.status_counts} /></Card>
          </div>
          <div className="grid gap-5 lg:grid-cols-2">
            <Card title="Просрочки по отделам" subtitle="Где исполнительская дисциплина хуже всего"><OverdueByDepartmentChart data={d.overdue_by_department} /></Card>
            <Card title="Под риском просрочки" subtitle="Оценка AI: что может сорваться в ближайшее время" padded={false}><RiskList items={d.risk_top} /></Card>
          </div>
          <div className="grid gap-5 lg:grid-cols-2">
            <Card title="Загрузка исполнителей" subtitle="Активные поручения"><WorkloadList items={d.workload} /></Card>
            <Card title="Темы обращений за 30 дней"><TopTopics items={d.top_topics} /></Card>
          </div>
        </div>
      )}
    </>
  );
}
