import { lazy } from 'react';
import { Navigate, Route, Routes } from 'react-router-dom';
import AppLayout from '../../components/layout/AppLayout';
import ProtectedRoute from '../../components/layout/ProtectedRoute';
import useAuth from '../../hooks/useAuth/useAuth';

// Каждая страница — отдельный чанк: пользователь скачивает только то, что открывает
const LoginPage = lazy(() => import('../../pages/LoginPage'));
const DashboardPage = lazy(() => import('../../pages/DashboardPage'));
const DocumentsPage = lazy(() => import('../../pages/DocumentsPage'));
const DocumentCreatePage = lazy(() => import('../../pages/DocumentCreatePage'));
const DocumentDetailPage = lazy(() => import('../../pages/DocumentDetailPage'));
const AssignmentsPage = lazy(() => import('../../pages/AssignmentsPage'));
const SearchPage = lazy(() => import('../../pages/SearchPage'));
const AuditPage = lazy(() => import('../../pages/AuditPage'));
const UsersPage = lazy(() => import('../../pages/UsersPage'));
const SystemPage = lazy(() => import('../../pages/SystemPage'));
const NotFoundPage = lazy(() => import('../../pages/NotFoundPage'));

/** Стартовая страница зависит от роли */
function Home() {
  const { user, can } = useAuth();
  if (!user) return <Navigate to="/login" replace />;
  const target = can('analytics.view') ? '/dashboard' : can('documents.view') ? '/documents' : can('admin.manage') ? '/system' : '/assignments';
  return <Navigate to={target} replace />;
}

export default function AppRoutes() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route element={<ProtectedRoute />}>
        <Route element={<AppLayout />}>
          <Route path="/" element={<Home />} />
          <Route element={<ProtectedRoute permission="analytics.view" />}><Route path="/dashboard" element={<DashboardPage />} /></Route>
          <Route element={<ProtectedRoute permission="documents.view" />}>
            <Route path="/documents" element={<DocumentsPage />} />
            <Route path="/documents/:id" element={<DocumentDetailPage />} />
          </Route>
          <Route element={<ProtectedRoute permission="documents.create" />}><Route path="/documents/new" element={<DocumentCreatePage />} /></Route>
          <Route element={<ProtectedRoute permission="assignments.view" />}><Route path="/assignments" element={<AssignmentsPage />} /></Route>
          <Route element={<ProtectedRoute permission="search.use" />}><Route path="/search" element={<SearchPage />} /></Route>
          <Route element={<ProtectedRoute permission="audit.view" />}><Route path="/audit" element={<AuditPage />} /></Route>
          <Route element={<ProtectedRoute permission="admin.manage" />}>
            <Route path="/users" element={<UsersPage />} />
            <Route path="/system" element={<SystemPage />} />
          </Route>
          <Route path="*" element={<NotFoundPage />} />
        </Route>
      </Route>
    </Routes>
  );
}
