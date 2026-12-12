# Member 4 – Budget API + LogRocket monitoring

## 1. Budget API

Only **admin** and **accountant** can use these routes. A student gets 403, and a logged-out user gets 401.

| Method | URL | What it does |
|---|---|---|
| GET | `/api/budgets?year=2026&month=3&category=Utilities` | List budget lines (all filters optional) |
| POST | `/api/budgets` | Add a line `{ category, year, month, planned, spent?, notes? }` |
| GET | `/api/budgets/{id}` | One line |
| PUT | `/api/budgets/{id}` | Change a line (send only the fields that change) |
| DELETE | `/api/budgets/{id}` | Delete a line |
| GET | `/api/budgets/summary?year=2026` | **All chart data, already grouped by the server** |

Categories: `Ingredients, Equipment, Salaries, Utilities, Marketing, Maintenance`.
Rule: one line per category per month. A duplicate gets a 422 with the message *"This category already has a budget for that month."*

Each budget line comes back with `remaining`, `usedPercent` and `overBudget`, which the server calculates.

### What `/api/budgets/summary` returns

```json
{
  "year": 2026,
  "totals": { "planned": 642000, "spent": 604805, "remaining": 37195, "usedPercent": 94.2, "lines": 72, "overBudgetLines": 14 },
  "byCategory":    { "labels": ["Ingredients", "..."], "planned": [...], "spent": [...] },
  "byMonth":       { "labels": ["Jan", "...", "Dec"],  "planned": [...], "spent": [...] },
  "spendingShare": { "labels": ["Ingredients", "..."], "values": [22.6, ...] },
  "overBudget":    [ { "category": "Utilities", "monthLabel": "Apr", "planned": 3000, "spent": 3150, ... } ],
  "storeRevenue":  { "labels": ["Jan", "..."], "values": [...], "total": 0 }
}
```

| Chart on the budget page | Data to use |
|---|---|
| Bar chart: planned vs spent per category | `byCategory` |
| Line chart: planned vs spent per month | `byMonth` |
| Doughnut: share of spending | `spendingShare` |
| Table: over-budget lines | `overBudget` |
| Line: store income per month (from Member 2's confirmed and delivered orders) | `storeRevenue` |
| Cards at the top | `totals` |

Demo data: `php artisan migrate:fresh --seed` adds 72 lines for 2026 (6 categories × 12 months). The numbers are fixed, so everyone sees the same charts.

### Angular: connecting the budget page

```ts
// budget.service.ts
import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';

const API = 'http://localhost:8000/api';

@Injectable({ providedIn: 'root' })
export class BudgetService {
  private http = inject(HttpClient);

  summary(year = 2026) {
    return this.http.get<any>(`${API}/budgets/summary`, { params: { year }, withCredentials: true });
  }
  list(filters: { year?: number; month?: number; category?: string } = {}) {
    return this.http.get<any>(`${API}/budgets`, { params: filters as any, withCredentials: true });
  }
  add(line: any)               { return this.http.post<any>(`${API}/budgets`, line, { withCredentials: true }); }
  update(id: number, ch: any)  { return this.http.put<any>(`${API}/budgets/${id}`, ch, { withCredentials: true }); }
  remove(id: number)           { return this.http.delete<any>(`${API}/budgets/${id}`, { withCredentials: true }); }
}
```

```ts
// in the budget component (Chart.js example)
this.budget.summary(2026).subscribe(s => {
  new Chart('categoryChart', {
    type: 'bar',
    data: { labels: s.byCategory.labels, datasets: [
      { label: 'Planned', data: s.byCategory.planned },
      { label: 'Spent',   data: s.byCategory.spent },
    ]},
  });
  new Chart('monthChart', {
    type: 'line',
    data: { labels: s.byMonth.labels, datasets: [
      { label: 'Planned', data: s.byMonth.planned },
      { label: 'Spent',   data: s.byMonth.spent },
    ]},
  });
  new Chart('shareChart', {
    type: 'doughnut',
    data: { labels: s.spendingShare.labels, datasets: [{ data: s.spendingShare.values }] },
  });
});
```

## 2. LogRocket (in the Angular app)

1. Create a free account at logrocket.com, create a project and copy the **App ID** (it looks like `abc123/chefshop`).
2. `npm install logrocket`
3. In `src/main.ts`, **before** `bootstrapApplication(...)`:

```ts
import LogRocket from 'logrocket';
LogRocket.init('YOUR_APP_ID/chefshop', {
  network: {
    // never send passwords to LogRocket
    requestSanitizer: req => (req.url.includes('/login') || req.url.includes('/register') ? { ...req, body: undefined } : req),
  },
});
```

4. After a successful login, and on app start if `/api/profile` returns a user:

```ts
LogRocket.identify(String(user.id), { name: user.name, role: user.role });
```

5. Custom events for the metrics. Add one line at each place:

```ts
LogRocket.track('Login Failed');                                   // in the login error handler
LogRocket.track('Order Placed', { total: res.order.total });       // after POST /orders succeeds
LogRocket.track('Budget Line Added', { category: line.category }); // after POST /budgets succeeds
```

### The 3 metrics (LogRocket → Metrics → New metric), all saved to one dashboard called "ChefShop"

| # | Metric | Type in LogRocket | Why it matters |
|---|---|---|---|
| 1 | **Page load time** of `/store` and `/budget` | Performance → Page load time, filter URL | Shows whether the API-backed pages stay fast |
| 2 | **Error rate**: sessions with a JS error or a network error (4xx/5xx from `/api`) | Errors → Sessions with errors / Network error rate | Catches broken calls between Angular and Laravel |
| 3 | **Checkout conversion**: funnel *Visited /store → Visited /cart → Custom event "Order Placed"* | Funnel / Conversion | Shows how many students who open the store actually buy |

Extra (optional): count of custom event "Login Failed" per day.

For the dashboard screenshot: click through the app for a few minutes (log in, add to cart, check out, add a budget line, cause one wrong login), wait about 5 minutes, then open the dashboard.

## 3. Testing

```
php artisan test --filter=BudgetApiTest
```

There are 14 feature tests. They cover 401/403 per role, create/read/update/delete, validation, the one-line-per-month rule (on create and on update), filters, the summary totals and every chart array, empty years, and store revenue that counts only confirmed and delivered orders.
