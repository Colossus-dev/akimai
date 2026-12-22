import { Bar, BarChart, CartesianGrid, Legend, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import EmptyState from '../../../../components/ui/EmptyState';

const short = (n) => n.replace(/^Отдел\s+/i, '').replace(/^Юридический отдел/, 'Юридический').slice(0, 26);

export default function OverdueByDepartmentChart({ data }) {
  if (!data?.length) return <EmptyState title="Нет данных" />;
  const rows = data.map((d) => ({ name: short(d.name), Просрочено: d.overdue, 'В работе': Math.max(0, d.active - d.overdue) }));
  return (
    <div style={{ height: Math.max(220, rows.length * 34) }}>
      <ResponsiveContainer>
        <BarChart data={rows} layout="vertical" margin={{ left: 8, right: 12 }}>
          <CartesianGrid strokeDasharray="3 3" horizontal={false} stroke="#e2e8f0" />
          <XAxis type="number" allowDecimals={false} tick={{ fontSize: 11 }} />
          <YAxis type="category" dataKey="name" width={150} tick={{ fontSize: 11 }} />
          <Tooltip /><Legend wrapperStyle={{ fontSize: 12 }} />
          <Bar dataKey="Просрочено" stackId="a" fill="#ef4444" />
          <Bar dataKey="В работе" stackId="a" fill="#93c5fd" radius={[0, 4, 4, 0]} />
        </BarChart>
      </ResponsiveContainer>
    </div>
  );
}
