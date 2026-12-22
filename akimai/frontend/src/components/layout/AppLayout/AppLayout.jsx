import { Suspense } from 'react';
import { Outlet } from 'react-router-dom';
import Sidebar from '../Sidebar';
import Topbar from '../Topbar';
import Spinner from '../../ui/Spinner';

export default function AppLayout() {
  return (
    <div className="flex h-full">
      <Sidebar />
      <div className="flex min-w-0 flex-1 flex-col">
        <Topbar />
        <main className="flex-1 overflow-y-auto p-5 lg:p-7">
          <div className="mx-auto max-w-7xl">
            <Suspense fallback={<Spinner />}><Outlet /></Suspense>
          </div>
        </main>
      </div>
    </div>
  );
}
