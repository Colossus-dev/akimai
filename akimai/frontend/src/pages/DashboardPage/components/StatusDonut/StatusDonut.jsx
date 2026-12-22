import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from 'recharts';
import EmptyState from '../../../../components/ui/EmptyState';
import useI18n from '../../../../hooks/useI18n/useI18n';

const COLORS = { new: '#94a3b8', assigned: '#3b82f6', in_progress: '#8b5cf6', review: '#f59e0b', done: '#10b981', overdue: '#ef4444', cancelled: '#cbd5e1' };

export default function StatusDonut({ counts }) {
  const { t } = useI18n();
  const data = Object.entries(counts ?? {}).map(([k, v]) => ({ key: k, name: t(`status.${k}`), value: Number(v) })).filter((d) => d.value > 0);
  if (!data.length) return <EmptyState title="Поручений пока нет" />;
  return (
    <div>
      <div className="h-44">
        <ResponsiveContainer>
          <PieChart><Pie data={data} dataKey="value" innerRadius={48} outerRadius={72} paddingAngle={2}>{data.map((d) => <Cell key={d.key} fill={COLORS[d.key]} />)}</Pie><Tooltip /></PieChart>
        </ResponsiveContainer>
      </div>
      <ul className="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs">
        {data.map((d) => <li key={d.key} className="flex items-center justify-between"><span className="flex items-center gap-1.5"><i className="h-2 w-2 rounded-full" style={{ background: COLORS[d.key] }} />{d.name}</span><b className="tabular-nums">{d.value}</b></li>)}
      </ul>
    </div>
  );
}
