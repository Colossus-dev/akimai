// Нагрузочный тест: k6 run -e BASE_URL=http://localhost:8080 tests/load/registry.js
// Профиль: 200 одновременных пользователей — просмотр реестра, поручений, дашборда и поиск.
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = __ENV.BASE_URL || 'http://localhost:8080';
const USERS = ['akim@akimat.local', 'chancellery@akimat.local', 'head.housing@akimat.local', 'housing.1@akimat.local'];
const PASSWORD = __ENV.DEMO_PASSWORD || 'Akimai#2026';
const QUERIES = ['ремонт дороги', 'отопление', 'земельный участок', 'бюджет', 'школа', 'ВХ-2026'];

export const options = {
  scenarios: {
    mixed: { executor: 'ramping-vus', startVUs: 10, stages: [
      { duration: '30s', target: 100 }, { duration: '1m', target: 200 }, { duration: '30s', target: 0 }] },
  },
  thresholds: { http_req_failed: ['rate<0.01'], http_req_duration: ['p(95)<800'] },
};

export function setup() {
  // логинимся заранее: лимит nginx на вход (10/мин) не должен искажать тест
  return USERS.map((email) => {
    const r = http.post(`${BASE}/api/auth/login`, JSON.stringify({ email, password: PASSWORD }), { headers: { 'Content-Type': 'application/json' } });
    return r.json('token');
  });
}

export default function (tokens) {
  const token = tokens[__VU % tokens.length];
  const h = { headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' } };
  const pick = Math.random();

  let r;
  if (pick < 0.4) r = http.get(`${BASE}/api/documents`, h);
  else if (pick < 0.7) r = http.get(`${BASE}/api/assignments`, h);
  else if (pick < 0.85) r = http.get(`${BASE}/api/search?q=${encodeURIComponent(QUERIES[Math.floor(Math.random() * QUERIES.length)])}`, h);
  else r = http.get(`${BASE}/api/analytics/summary`, h);

  check(r, { 'status 200/403': (x) => x.status === 200 || x.status === 403 });
  sleep(1 + Math.random() * 2);
}
