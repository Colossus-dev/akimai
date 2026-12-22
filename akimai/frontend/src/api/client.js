import axios from 'axios';

const TOKEN_KEY = 'akimai.token';   // sessionStorage: токен исчезает при закрытии вкладки
export const tokenStore = {
  get: () => sessionStorage.getItem(TOKEN_KEY),
  set: (t) => sessionStorage.setItem(TOKEN_KEY, t),
  clear: () => sessionStorage.removeItem(TOKEN_KEY),
};

const client = axios.create({ baseURL: '/api', headers: { Accept: 'application/json' }, timeout: 60000 });

client.interceptors.request.use((cfg) => {
  const t = tokenStore.get();
  if (t) cfg.headers.Authorization = `Bearer ${t}`;
  return cfg;
});

client.interceptors.response.use(
  (r) => r,
  (err) => {
    // 401 вне формы входа = сессия истекла или завершена по неактивности
    if (err.response?.status === 401 && !err.config.url.includes('/auth/login')) {
      tokenStore.clear();
      window.dispatchEvent(new Event('auth:expired'));
    }
    return Promise.reject(err);
  },
);

/** Достаёт человекочитаемое сообщение из ответа Laravel (в т.ч. ошибки валидации). */
export function errorMessage(err, fallback = 'Что-то пошло не так. Попробуйте ещё раз.') {
  const d = err?.response?.data;
  if (d?.errors) return Object.values(d.errors).flat().join(' ');
  return d?.message || (err?.code === 'ERR_NETWORK' ? 'Нет связи с сервером.' : fallback);
}

export default client;
