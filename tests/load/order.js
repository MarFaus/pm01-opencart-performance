// Оформление заказа: задачи в запросе (sync) или в очереди Redis (async).
// RATE задаёт постоянный поток заказов в секунду; без RATE каждый из VUS шлёт запросы без пауз.
import http from 'k6/http';
import { check } from 'k6';

const BASE = __ENV.BASE || 'http://localhost:8059';
const MODE = __ENV.MODE || 'async';
const RATE = Number(__ENV.RATE || 0);
const DURATION = __ENV.DURATION || '20s';

export const options = RATE
  ? { scenarios: { orders: { executor: 'constant-arrival-rate', rate: RATE, timeUnit: '1s', duration: DURATION, preAllocatedVUs: 20, maxVUs: 50 } } }
  : { vus: Number(__ENV.VUS || 10), duration: DURATION };

export default function () {
  const r = http.get(`${BASE}/bench/order.php?mode=${MODE}`);
  check(r, { 'ok': (x) => x.status === (MODE === 'sync' ? 200 : 202) });
}
