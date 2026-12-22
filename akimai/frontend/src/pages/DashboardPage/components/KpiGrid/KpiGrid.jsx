import { AlertTriangle, CheckCircle2, FileText, ListChecks, Sparkles, Timer } from 'lucide-react';
import StatCard from '../../../../components/ui/StatCard';
import { fmtMinutes, fmtPct } from '../../../../lib/format';

export default function KpiGrid({ kpi }) {
  return (
    <div className="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
      <StatCard label="Документов за месяц" value={kpi.docs_month} icon={FileText} hint={`${kpi.pending_registration} ждут регистрации`} />
      <StatCard label="Активные поручения" value={kpi.active} icon={ListChecks} tone="violet" />
      <StatCard label="Просрочено" value={kpi.overdue} icon={AlertTriangle} tone="red" hint={kpi.active ? `${fmtPct((kpi.overdue / kpi.active) * 100)} от активных` : undefined} />
      <StatCard label="Исполнено в срок" value={fmtPct(kpi.on_time_rate)} icon={CheckCircle2} tone="green" hint="за 90 дней" />
      <StatCard label="Регистрация" value={fmtMinutes(kpi.avg_registration_min)} icon={Timer} tone="amber" hint="в среднем на документ" />
      <StatCard label="AI угадал отдел" value={fmtPct(kpi.ai_accept_rate)} icon={Sparkles} hint={`исправлений: ${kpi.routing_corrections ?? 0} за 30 дн.`} />
    </div>
  );
}
