/** value: 0..1 — уверенность модели. Цвет подсказывает, насколько можно доверять рекомендации. */
export default function ConfidenceBar({ value = 0 }) {
  const pct = Math.round(value * 100);
  const color = pct >= 75 ? 'bg-emerald-500' : pct >= 45 ? 'bg-amber-500' : 'bg-red-400';
  return (
    <div className="flex items-center gap-2" title={`Уверенность модели: ${pct}%`}>
      <div className="h-1.5 w-20 overflow-hidden rounded-full bg-slate-100"><div className={`h-full ${color}`} style={{ width: `${pct}%` }} /></div>
      <span className="w-9 text-right text-xs tabular-nums text-slate-500">{pct}%</span>
    </div>
  );
}
