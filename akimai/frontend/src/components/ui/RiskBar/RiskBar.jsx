export default function RiskBar({ value }) {
  if (value == null) return <span className="text-xs text-slate-300">—</span>;
  const pct = Math.round(value * 100);
  const tone = pct >= 70 ? 'text-red-600' : pct >= 40 ? 'text-amber-600' : 'text-emerald-600';
  const bar = pct >= 70 ? 'bg-red-500' : pct >= 40 ? 'bg-amber-500' : 'bg-emerald-500';
  return (
    <div className="flex items-center gap-2" title="Вероятность просрочки (AI)">
      <div className="h-1.5 w-14 overflow-hidden rounded-full bg-slate-100"><div className={`h-full ${bar}`} style={{ width: `${pct}%` }} /></div>
      <span className={`text-xs font-medium tabular-nums ${tone}`}>{pct}%</span>
    </div>
  );
}
