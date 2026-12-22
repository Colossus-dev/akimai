import Button from '../Button';

export default function LoadMore({ query, label = 'Показать ещё' }) {
  if (!query.hasNextPage) return null;
  return (
    <div className="flex justify-center border-t border-slate-100 p-3">
      <Button variant="secondary" size="sm" loading={query.isFetchingNextPage} onClick={() => query.fetchNextPage()}>{label}</Button>
    </div>
  );
}
