import { Navigate, Outlet } from 'react-router-dom';
import useAuth from '../../../hooks/useAuth/useAuth';
import Spinner from '../../ui/Spinner';

/** Без токена → /login. С параметром permission — ещё и проверка права (иначе на стартовую страницу роли). */
export default function ProtectedRoute({ permission }) {
  const { user, booting, can } = useAuth();
  if (booting) return <Spinner className="h-full" />;
  if (!user) return <Navigate to="/login" replace />;
  if (permission && !can(permission)) return <Navigate to="/" replace />;
  return <Outlet />;
}
