import { Link } from 'react-router-dom';
import Badge from '../../../../components/ui/Badge';
import HighlightedText from '../../../../components/ui/HighlightedText';
import StatusBadge from '../../../../components/ui/StatusBadge';
import { fmtDate } from '../../../../lib/format';

export default function SearchResultItem({ r }) {
  return (
    <li>
      <Link to={`/documents/${r.id}`} className="block px-5 py-4 hover:bg-slate-50">
        <div className="flex flex-wrap items-center gap-2">
          <span className="text-sm font-semibold text-brand-700">{r.number ?? 'без номера'}</span>
          <StatusBadge kind="document" value={r.status} />
          {r.matched_by.includes('text') && <Badge tone="slate">слова</Badge>}
          {r.matched_by.includes('semantic') && <Badge tone="violet">смысл{r.similarity ? ` ${Math.round(r.similarity * 100)}%` : ''}</Badge>}
        </div>
        <p className="mt-1 text-sm font-medium text-slate-900">{r.subject}</p>
        <p className="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-600"><HighlightedText text={r.snippet} /></p>
        <p className="mt-1.5 text-xs text-slate-400">{[r.sender, r.department?.name, fmtDate(r.doc_date)].filter(Boolean).join(' · ')}</p>
      </Link>
    </li>
  );
}
