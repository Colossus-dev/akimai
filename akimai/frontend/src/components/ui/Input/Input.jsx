export default function Input({ label, error, hint, className = '', ...rest }) {
  return (
    <label className={`block text-sm ${className}`}>
      {label && <span className="mb-1 block font-medium text-slate-700">{label}</span>}
      <input {...rest} className={`w-full rounded-lg border px-3 py-2 text-sm shadow-sm outline-none transition focus:ring-2 focus:ring-brand-500 ${error ? 'border-red-400' : 'border-slate-300'} disabled:bg-slate-50`} />
      {hint && !error && <span className="mt-1 block text-xs text-slate-500">{hint}</span>}
      {error && <span className="mt-1 block text-xs text-red-600">{error}</span>}
    </label>
  );
}
