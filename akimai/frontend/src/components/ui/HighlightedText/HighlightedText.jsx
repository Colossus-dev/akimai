/** Подсветка найденных слов. Бэкенд помечает совпадения как [[слово]] — отрисовываем без dangerouslySetInnerHTML (защита от XSS). */
export default function HighlightedText({ text = '' }) {
  const parts = String(text).split(/(\[\[.*?\]\])/g);
  return (
    <>
      {parts.map((p, i) => (p.startsWith('[[') && p.endsWith(']]') ? <mark key={i}>{p.slice(2, -2)}</mark> : <span key={i}>{p}</span>))}
    </>
  );
}
