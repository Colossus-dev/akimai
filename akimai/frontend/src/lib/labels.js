// Соответствие значений из API → ключ перевода и цветовой тон бейджа
export const ASSIGNMENT_STATUS = {
  new: { key: 'status.new', tone: 'slate' }, assigned: { key: 'status.assigned', tone: 'blue' },
  in_progress: { key: 'status.in_progress', tone: 'violet' }, review: { key: 'status.review', tone: 'amber' },
  done: { key: 'status.done', tone: 'green' }, overdue: { key: 'status.overdue', tone: 'red' }, cancelled: { key: 'status.cancelled', tone: 'slate' },
};
export const DOCUMENT_STATUS = {
  draft: { key: 'dstatus.draft', tone: 'slate' }, recognizing: { key: 'dstatus.recognizing', tone: 'blue' },
  awaiting_confirmation: { key: 'dstatus.awaiting_confirmation', tone: 'amber' }, registered: { key: 'dstatus.registered', tone: 'green' },
  in_execution: { key: 'dstatus.in_execution', tone: 'violet' }, closed: { key: 'dstatus.closed', tone: 'slate' },
};
export const PRIORITY = {
  0: { key: 'priority.0', tone: 'slate' }, 1: { key: 'priority.1', tone: 'blue' },
  2: { key: 'priority.2', tone: 'amber' }, 3: { key: 'priority.3', tone: 'red' },
};
export const DIRECTION = {
  incoming: { key: 'dir.incoming', tone: 'blue' }, outgoing: { key: 'dir.outgoing', tone: 'violet' }, internal: { key: 'dir.internal', tone: 'slate' },
};
export const DOC_TYPES = {
  citizen_appeal: 'Обращение гражданина', official_request: 'Запрос', instruction: 'Поручение вышестоящего органа',
  order: 'Приказ / постановление', report: 'Отчёт / информация', letter: 'Письмо',
};
export const DOC_PRIORITY = { low: 'Низкий', normal: 'Обычный', high: 'Высокий', urgent: 'Срочный' };
export const CONFIDENTIALITY = { 0: 'Открытый', 1: 'Для служебного пользования', 2: 'Ограниченный доступ', 3: 'Строго ограниченный' };
export const AUDIT_ACTIONS = {
  login: 'Вход', logout: 'Выход', login_failed: 'Неудачный вход', login_locked: 'Вход заблокирован', create: 'Создание',
  register: 'Регистрация', view: 'Просмотр', download: 'Скачивание', status: 'Смена статуса', due_date_change: 'Перенос срока',
  recognize: 'Распознавание', export: 'Выгрузка', update: 'Изменение', comment: 'Комментарий', overdue: 'Просрочка', query: 'Поиск',
  new_version: 'Новая версия', route_suggested: 'Рекомендация AI',
};
