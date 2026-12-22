const dtf = new Intl.DateTimeFormat('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' });
const dttf = new Intl.DateTimeFormat('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });

export const fmtDate = (v) => (v ? dtf.format(new Date(v)) : '—');
export const fmtDateTime = (v) => (v ? dttf.format(new Date(v)) : '—');
export const fmtPct = (v) => (v == null ? '—' : `${Number(v).toFixed(v % 1 === 0 ? 0 : 1)}%`);
export const fmtSize = (b) => (b > 1048576 ? `${(b / 1048576).toFixed(1)} МБ` : `${Math.max(1, Math.round(b / 1024))} КБ`);

export function fmtMinutes(m) {
  if (m == null) return '—';
  if (m < 60) return `${Math.round(m)} мин`;
  return `${(m / 60).toFixed(1)} ч`;
}

/** «просрочено на 3 дн.», «сегодня», «через 5 дн.» */
export function dueLabel(daysLeft) {
  if (daysLeft == null) return '';
  if (daysLeft < 0) return `просрочено на ${-daysLeft} дн.`;
  if (daysLeft === 0) return 'срок сегодня';
  return `осталось ${daysLeft} дн.`;
}
