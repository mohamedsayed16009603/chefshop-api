# Member 3 – Student fees + staff payroll API

Both features match the Milestone 1 Angular pages. All routes are under `/api` and need a login (401 otherwise).

## Fees (`fee_invoices` table)

| Who | Method | URL | What it does |
|---|---|---|---|
| admin, accountant, student | GET | `/api/fees?status=unpaid` | List invoices + totals. **A student only gets their own** |
| admin, accountant, student | GET | `/api/fees/{id}` | One invoice (a student gets 403 for someone else's) |
| admin, accountant | GET | `/api/fees/students` | Students for the "Create invoice" form |
| admin, accountant | POST | `/api/fees` | Create `{ studentUsername, module, amount, dueDate }` (always unpaid) |
| admin, accountant | PUT | `/api/fees/{id}` | Change an invoice (send only the fields that change) |
| admin, accountant | POST | `/api/fees/{id}/pay` | Mark paid. **The server sets `paidOn` to today**; paying twice gives 422 |
| admin, accountant | DELETE | `/api/fees/{id}` | Delete an invoice |

The totals (`billed`, `paid`, `outstanding`) are summed by the database over the invoices the user may see.

## Payroll (`staff_members` table)

Admin + accountant only (a student gets 403).

| Method | URL | What it does |
|---|---|---|
| GET | `/api/payroll/staff` | Staff list with `netPay` per person + `totalNet` |
| POST | `/api/payroll/staff` | Add `{ name, job, baseSalary, allowances?, deductions? }` |
| GET | `/api/payroll/staff/{id}` | One staff member |
| PUT | `/api/payroll/staff/{id}` | Change salary, allowances or deductions |
| DELETE | `/api/payroll/staff/{id}` | Remove from payroll |
| GET | `/api/payroll/report?month=2026-12` | **Monthly JSON salary report, generated on the server** |

Net pay = base salary + allowances − deductions, always calculated on the server.
Deductions larger than salary + allowances are refused with 422, and nothing is saved.

### Report example (`/api/payroll/report?month=2026-12`)

```json
{
  "school": "ChefShop Culinary School",
  "month": "2026-12",
  "generatedAt": "2026-12-12T22:30:00+02:00",
  "generatedBy": "accountant",
  "staff": [
    { "name": "Chef Omar Nabil", "job": "Chef", "baseSalary": 15000, "allowances": 3000, "deductions": 1500, "netPay": 16500 }
  ],
  "totals": { "staffCount": 3, "baseSalaries": 37000, "allowances": 5500, "deductions": 3300 },
  "totalNetPay": 39200
}
```

## Demo data
`php artisan migrate:fresh --seed` adds the same 4 invoices and 3 staff members as the Milestone 1 pages.
It also adds two extra students: **mona / stud123** and **karim / stud123**.

## Tests
`php artisan test --filter=FeesPayroll`: 19 feature tests (11 fees, 8 payroll). They cover 401/403 per role,
students seeing only their own invoices, CRUD, validation, mark paid, net pay, and the JSON report.
