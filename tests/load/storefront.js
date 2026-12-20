// Нагрузка на витрину: главная, категория, товар, поиск.
import http from 'k6/http';
import { check, sleep, group } from 'k6';

const BASE = __ENV.BASE || 'http://localhost:8059';
const VUS = Number(__ENV.VUS || 10);

export const options = {
  vus: VUS,
  duration: __ENV.DURATION || '30s',
  thresholds: { http_req_failed: ['rate<0.01'] },
};

const q = '&language=en-gb';

export default function () {
  const pid = 101 + Math.floor(Math.random() * 16);
  const cat = 101 + Math.floor(Math.random() * 4);
  group('home', () => check(http.get(`${BASE}/`), { '200': (r) => r.status === 200 }));
  group('category', () => check(http.get(`${BASE}/index.php?route=product/category${q}&path=${cat}`), { '200': (r) => r.status === 200 }));
  group('product', () => check(http.get(`${BASE}/index.php?route=product/product${q}&product_id=${pid}`), { '200': (r) => r.status === 200 }));
  group('search', () => check(http.get(`${BASE}/index.php?route=product/search${q}&search=%D0%BA%D1%80%D0%BE%D1%81%D1%81%D0%BE%D0%B2%D0%BA%D0%B8`), { '200': (r) => r.status === 200 }));
  sleep(0.5);
}
