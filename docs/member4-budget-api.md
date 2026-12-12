# Member 4 – Department budget API

The API matches the Milestone 1 Angular budget page: income and expense entries for the
**Kitchen**, **Catering** and **Store** departments.

Only **admin** and **accountant** can use these routes. A student gets 403, and a logged-out user gets 401.

| Method | URL | What it does |
|---|---|---|
| GET | `/api/budget/entries?department=Kitchen&type=expense` | List entries (both filters optional) |
| POST | `/api/budget/entries` | Add `{ department, type, description, amount }` |
| GET | `/api/budget/entries/{id}` | One entry |
| PUT | `/api/budget/entries/{id}` | Change an entry (send only the fields that change) |
| DELETE | `/api/budget/entries/{id}` | Delete an entry |
| GET | `/api/budget/summary` | Totals + one row per department, **calculated by the server** (used by the charts) |

`type` is `income` or `expense`, and `amount` must be more than 0. Validation errors come back as 422.

## `/api/budget/summary`

```json
{
  "totals": { "income": 57000, "expenses": 33700, "balance": 23300 },
  "byDepartment": [
    { "department": "Kitchen",  "income": 18000, "expenses": 11700, "profit": 6300 },
    { "department": "Catering", "income": 25000, "expenses": 14000, "profit": 11000 },
    { "department": "Store",    "income": 14000, "expenses": 8000,  "profit": 6000 }
  ]
}
```

The server sums the amounts in one SQL query (`SUM(amount) GROUP BY department, type`).

## Demo data
`php artisan migrate:fresh --seed` adds the same 8 entries the Milestone 1 page showed, so the numbers match.

## Tests
`php artisan test --filter=BudgetApiTest`: 10 feature tests. They cover 401/403 per role, add/read/update/delete, validation, filters, the summary numbers, the summary after add and delete, and an empty database.

## LogRocket
LogRocket lives in the Angular app (`src/app/core/monitoring/`). See `MEMBER4_README.md` in the frontend repo.
