import { Link } from 'react-router-dom';
import EmptyState from '../../components/ui/EmptyState';

export default function NotFoundPage() {
  return <EmptyState title="Страница не найдена" action={<Link to="/" className="text-sm font-medium text-brand-700 hover:underline">На главную</Link>} />;
}
