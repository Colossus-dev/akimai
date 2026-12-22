import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Bell } from 'lucide-react';
import { getNotifications, readNotifications } from '../../../api/misc';
import { fmtDateTime } from '../../../lib/format';

export default function NotificationBell() {
  const qc = useQueryClient();
  const [open, setOpen] = useState(false);
  // Лёгкий опрос раз в 30 с, пока вкладка активна. Для масштаба позже — WebSocket (Reverb).
  const { data } = useQuery({ queryKey: ['notifications'], queryFn: getNotifications, refetchInterval: 30000 });
  const markRead = useMutation({ mutationFn: readNotifications, onSuccess: () => qc.invalidateQueries({ queryKey: ['notifications'] }) });
  const unread = data?.unread ?? 0;

  return (
    <div className="relative">
      <button onClick={() => setOpen((o) => !o)} className="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Уведомления">
        <Bell className="h-5 w-5" />
        {unread > 0 && <span className="absolute -right-0.5 -top-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-red-500 px-1 text-[10px] font-semibold text-white">{unread > 9 ? '9+' : unread}</span>}
      </button>
      {open && (
        <>
          <div className="fixed inset-0 z-40" onClick={() => setOpen(false)} />
          <div className="absolute right-0 z-50 mt-2 w-96 rounded-xl border border-slate-200 bg-white shadow-xl">
            <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3">
              <p className="text-sm font-semibold">Уведомления</p>
              {unread > 0 && <button onClick={() => markRead.mutate()} className="text-xs text-brand-700 hover:underline">Прочитать все</button>}
            </div>
            <ul className="max-h-96 divide-y divide-slate-100 overflow-y-auto">
              {(data?.data ?? []).length === 0 && <li className="px-4 py-8 text-center text-sm text-slate-400">Новых уведомлений нет</li>}
              {(data?.data ?? []).map((n) => (
                <li key={n.id} className={n.read_at ? '' : 'bg-brand-50/60'}>
                  <Link to={`/documents/${n.document_id}`} onClick={() => setOpen(false)} className="block px-4 py-3 hover:bg-slate-50">
                    <p className="text-sm text-slate-800">{n.message}</p>
                    <p className="mt-0.5 text-xs text-slate-400">{fmtDateTime(n.created_at)}</p>
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        </>
      )}
    </div>
  );
}
