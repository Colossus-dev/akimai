const TONES = { brand: 'bg-brand-50 text-brand-700', red: 'bg-red-50 text-red-600', green: 'bg-emerald-50 text-emerald-600', amber: 'bg-amber-50 text-amber-600', violet: 'bg-violet-50 text-violet-600' };

export default function StatCard({ label, value, hint, icon: Icon, tone = 'brand' }) {
  return (
    <div className="flex items-start justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
      <div>
        <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p>
        <p className="mt-1.5 text-2xl font-semibold text-slate-900">{value}</p>
        {hint && <p className="mt-1 text-xs text-slate-400">{hint}</p>}
      </div>
      {Icon && <span className={`rounded-lg p-2 ${TONES[tone]}`}><Icon className="h-5 w-5" /></span>}
    </div>
  );
}
