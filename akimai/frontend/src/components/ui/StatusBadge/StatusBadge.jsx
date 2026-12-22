import Badge from '../Badge';
import useI18n from '../../../hooks/useI18n/useI18n';
import { ASSIGNMENT_STATUS, DOCUMENT_STATUS, PRIORITY, DIRECTION } from '../../../lib/labels';

const MAPS = { assignment: ASSIGNMENT_STATUS, document: DOCUMENT_STATUS, priority: PRIORITY, direction: DIRECTION };

/** <StatusBadge kind="assignment" value="overdue" /> */
export default function StatusBadge({ kind, value }) {
  const { t } = useI18n();
  const item = MAPS[kind]?.[value];
  if (!item) return <Badge>{String(value ?? '—')}</Badge>;
  return <Badge tone={item.tone}>{t(item.key)}</Badge>;
}
