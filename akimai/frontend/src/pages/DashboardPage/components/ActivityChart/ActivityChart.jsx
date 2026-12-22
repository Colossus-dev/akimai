import { Area, AreaChart, CartesianGrid, Legend, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

export default function ActivityChart({ data }) {
  const rows = (data ?? []).map((d) => ({ day: d.day, Зарегистрировано: d.registered, Исполнено: d.completed }));
  return (
    <div className="h-64">
      <ResponsiveContainer>
        <AreaChart data={rows} margin={{ left: -16, right: 8 }}>
          <CartesianGrid strokeDasharray="3 3" stroke="#e2e8f0" />
          <XAxis dataKey="day" tick={{ fontSize: 11 }} interval={4} />
          <YAxis allowDecimals={false} tick={{ fontSize: 11 }} />
          <Tooltip /><Legend wrapperStyle={{ fontSize: 12 }} />
          <Area type="monotone" dataKey="Зарегистрировано" stroke="#2563eb" fill="#2563eb" fillOpacity={0.15} strokeWidth={2} />
          <Area type="monotone" dataKey="Исполнено" stroke="#10b981" fill="#10b981" fillOpacity={0.15} strokeWidth={2} />
        </AreaChart>
      </ResponsiveContainer>
    </div>
  );
}
