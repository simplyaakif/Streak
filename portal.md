# Portal — Feature Inventory

An institute management system (Ace Institute) built on Laravel 12, Livewire 3 and Filament 4. The app has two staff-facing admin surfaces:

| Panel | URL prefix | Tech | Auth / guard |
|---|---|---|---|
| **Main Admin Panel** | `/admin` | Blade + Livewire (many screens embed Filament tables/forms) | `auth` + `staff_only` middleware, permission gates (`*_access`, `*_create`, …) |
| **Streak Panel** (Filament) | `/streak` | Filament 4 panel `app` (`AppPanelProvider`) | Filament login + `Authenticate` |

There is also a separate **Student Filament panel** (`/student`) and a legacy **Student/Guardian portal** (`/st`), plus a public online registration page and a small REST API. These are listed at the end for completeness.

---

## 1. Main Admin Panel (`/admin`)

Navigation comes from `resources/views/components/admin/menu.blade.php`. Each item is gated by a permission.

### 1.1 Dashboard — `admin.home`
- Today's and this month's query count, new admissions, sales (paid recoveries) and expenses.
- Sales split into **admission amount** (installment #1) vs **recovery amount** (later installments), daily and monthly.
- Monthly sales split into **Ace sales** vs **individual/"sale skip" batch sales**.
- Recent 5 queries, admissions and expenses.
- The logged-in user's open tasks, with a "mark as done" shortcut (`admin.task_done`).
- Charts: daily queries, admissions and more (Laravel Charts).

### 1.2 Query Management (leads / enquiries)
- **Queries Status dashboard** (`queries.dashboard`): counts for today, this week, this month and last month, plus the 10 latest queries.
- **Follow Ups** (`queries.follow`): queries from the last 3 months whose latest timeline status still needs a follow-up, sorted by follow-up date and bucketed into overdue, today, tomorrow and future.
- **All Queries** (`queries.index`): table with delete, quick view, edit and **add timeline entry** (status + follow-up date/time).
- **Create / Edit Query**: course interest, contact details and media uploads. Sends a `NewQueryNotification` when created.

### 1.3 Online Registration — `online-registration.index`
- Lists submissions from the public `/online-register` form: name, father name, CNIC/passport, Pakistan and WhatsApp mobile, email, address, campus, courses, mode of learning, reference, status.
- Filters: campus, course, mode of learning.
- Actions: **Update status**, **View status history**, delete (single and bulk).

### 1.4 Student Management
- **Student Status dashboard** (`students.dashboard/{date?}`): admissions per day, week, month and previous month for any chosen date, plus the latest 10 students.
- **Classrooms** (`students.classrooms`, `students.classroom/{batch}`): every batch with its active students.
- **All Admissions** (`students.index`): student list with edit and delete.
- **Create Admission**: student profile and media, enrolment in one or more batches, an installment/recovery plan (add or remove installments), an auto-created student user account with login details emailed (`StudentUserDetailsMail`), and an admission SMS and email (`StudentAdmissionNotification`).
- **Student Edit / Show**:
  - Profile: name, father name, CNIC/passport, DOB, gender, nationality, mobile.
  - Linked user account editing.
  - **Add Batch** to an existing student.
  - Per-batch admissions: edit status and session dates, **edit installments/recoveries**, **re-generate unpaid recoveries**, special-batch flag, delete.
  - Student's attendance history (date, day, status, taken by).
  - Student's home tasks: view, edit, delete.
- **Generate Student Card**: menu item only, not implemented.
- **Certificates** (`certificates.index`):
  - Table of admissions with filters for batch, course, certificate status and delivered-date range.
  - Actions: **Generate Certificate**, **View Certificate** (rendered in the browser as a PDF with jsPDF), **Mark as Delivered**, **Edit Delivery Date**, **View Student**.

### 1.5 Academic Management
- **Departments**: CRUD with media.
- **Manage Courses**: CRUD with a featured image. Table filters: duration, created date.
- **Manage Batches**: CRUD covering course, class time, student limit, content, featured image and the "sale skip" flag. Table filters: course, created date.
- **Batch Attendances** (`student-attendances`): take attendance per batch (`showAttendance`, `submit`) and browse records filtered by batch, date and taken-by.
- **Lesson Planner** (`lessons.index`): lessons per batch and instructor, filtered by batch, instructor and date. Create and edit.
- **Home Work** (`home-task.index`): home tasks per batch and instructor with due date/time, filtered by batch, instructor and date.
- **Academics Status**: menu item only, not implemented.

### 1.6 Notifications
Menu items only, none implemented: Notifications Status, Send SMS or Email, Search Records, SMS Templates, Email Templates.

### 1.7 Finance Management
- **Finance Status dashboard** (`finance.dashboard/{date?}`): for any month, paid recoveries per **account** (bank/cash channel) and per **batch** (total and count).
- **Recoveries** (`recovery.index`):
  - KPIs: amount due today, due this month, overdue, and future dues.
  - Recovery table showing student, father name, contact, batch, amount, due date, paid-on date, account, slip/transaction #, admission status.
  - Filters: paid, special, special students, batch, account, due-date range, paid-on range, status, show all.
  - **Pay** action (record a payment against an account with a slip #) and a link to the student.
  - Add or remove installments and edit recovery schedules.
- **Incomes**: create, edit and delete other income (type, amount, date, paid by, account, user, remarks).
- **Expenses**:
  - Fields: type, amount, paid by (employee), paid to, vendor, account, due date, paid flag.
  - Filters: paid, vendor, vendor type, due-date and paid-on ranges.
  - Actions: **Pay now**, edit, delete, bulk delete.
- **Expense Vendors**: manage vendors and their types.
- **Accounts**: create bank and cash accounts.
- Recoveries, Incomes and Expenses post to the double-entry **ledger** automatically (`PostsToLedger` trait). That ledger feeds the Streak reports.

### 1.8 Employee Management
- **Manage Employee**: CRUD covering name, designation, email, mobile, gender and DOB. Single and bulk delete. Creating an employee sends an `EmployeeCreateNotification` email.
- **Employee Attendance**: menu item only, not implemented.

### 1.9 Task Management
- **Statuses**: CRUD.
- **Tags**: CRUD.
- **Tasks**: CRUD with media, assignee, status and tag, plus a "done" shortcut.
- **Task Calendar**: tasks laid out on a calendar.

### 1.10 Reports — `reports.index`
A placeholder page with a month picker and no real content yet. The real financial reports are in the Streak panel (§2.5).

### 1.11 Institution Calendar — `system-calendars.index`
An interactive calendar of institute events. Click a day to create an event, click an event to view, edit or delete it, and drag events to reschedule them. Students see it at `/st/calendar`.

### 1.12 Communication Hub
- **SMS Center** (`sms.index`): shows the remaining LifetimeSMS credit balance and hosts the SMS Livewire screen.

### 1.13 Online Classes (Streaming)
- `stream/online-class/{batch}`: launches an Agora live classroom for a batch, with RTM token generation.
- `stream/start-online-class/{batch}`: fires `OnlineClassStartNotificationEvent` to tell the batch's students a class has started.

### 1.14 Useful Links — `useful-links`
Categorised links (title, URL, category). Create, edit, delete, and filter by category.

### 1.15 User Management & System
- **Users**: CRUD and **impersonation** (`Route::impersonate()`).
- **Roles**: CRUD with permissions.
- **Permissions**: CRUD.
- **Audit Log**: view the audit trail (`Auditable` trait) with single and bulk delete.
- **Settings**: key/value settings CRUD.
- **Profile**: update profile information and password.

### 1.16 Cross-cutting
- **Global search** (Livewire `GlobalSearch`).
- **Spotlight command palette** (Ctrl/Cmd + K) with shortcuts to Dashboard, Expenses, Query Follow-ups and SMS Hub.
- **Excel export** (`ExcelExport`, `ModelExport`) for tables.
- Media uploads on many models (Spatie Media Library).
- Notification channels: mail, SMS (`SmsChannel` → LifetimeSMS) and WhatsApp (`EvoChannel` → Evolution API).

---

## 2. Streak Panel — Filament (`/streak`)

Panel `app` (`app/Providers/Filament/AppPanelProvider.php`), Cyan theme, with a Filament login screen. The dashboard has the default Account and Filament Info widgets. Resources live in `app/Filament/Resources` and pages in `app/Filament/Pages`.

### 2.1 Query Management
| Resource | Features |
|---|---|
| **Queries** (`QueryResource`) | List, create, edit, soft-delete with a Trashed filter, bulk delete |

### 2.2 Students Management
| Resource | Features |
|---|---|
| **Students** (`StudentResource`) | List, create, edit, Trashed filter, bulk delete |
| **Admissions** (`BatchStudentResource`) | Enrolment of a student in a batch: batch, student, session start and end, batch status. List, create, edit, bulk delete |

### 2.3 Academic Management
| Resource | Features |
|---|---|
| **Courses** (`CourseResource`) | CRUD. Filters: Trashed, duration, created-at range. Bulk delete |
| **Batches** (`BatchResource`) | CRUD, Trashed filter, bulk delete |
| **Lessons** (`LessonResource`) | Title, short and long description, date, instructor, batch. CRUD |
| **WhatsApp Responses** (`WhatsappResponseResource`) | Automated WhatsApp reply sequences for online registrations. Each one is a builder of **text** or **media** blocks (message, delay, file, caption), linked to **courses** or **batches**. When someone registers online for a linked course, the sequence is sent through the Evolution API |

### 2.4 Finance Management
| Resource | Features |
|---|---|
| **Accounts** (`AccountResource`) | Title, type, account number, opening amount, overseer, active flag. **Current balance** column calculated from the ledger |
| **Recoveries** (`RecoveryResource`) | Student fee installments: batch, student, amount, due date, paid, installment #, paid-on date, account, slip #. Filters: due-date range, paid-on range, paid status, batch. Edit, bulk delete |
| **Incomes** (`IncomeResource`) | Type, amount, paid-on date, paid by, account, user, remarks. CRUD |
| **Expenses** (`ExpenseResource`) | Type, amount, paid-on date, paid by (employee), paid to, vendor, due date, account, paid flag. CRUD |
| **Transfers** (`TransferResource`) | Move money between accounts: from, to, amount, date, note, created by. List and create |
| **Ledger** (`JournalEntryResource`) | Read-only journal entries: date, description, source type (Recovery, Income, Expense, Transfer), lines |

### 2.5 Reports (Filament pages)
| Page | Slug | Source |
|---|---|---|
| **Profit & Loss** | `reports/profit-and-loss` | `App\Support\Reports\ProfitAndLossReport` |
| **Balance Sheet** | `reports/balance-sheet` | `BalanceSheetReport` |
| **Cash Flow** | `reports/cash-flow` | `CashFlowReport` |
| **AP / AR Aging** | `reports/aging` | `AgingReport` (unpaid expenses as payables, unpaid recoveries as receivables, in age buckets) |

### 2.6 Users Management
| Resource | Features |
|---|---|
| **Users** (`UserResource`) | CRUD, Trashed filter, bulk delete |
| **Roles** (`RoleResource`) | CRUD, plus a **Permissions relation manager** to attach and detach permissions |
| **Permissions** (`PermissionResource`) | CRUD, Trashed filter, bulk delete |

---

## 3. Other Surfaces (for reference)

### 3.1 Student Filament Panel (`/student`)
- Branded "Ace Institute", Sky theme, SPA mode.
- Dashboard widget showing **Enrolled Courses** and **Completed Courses** (the second is hard-coded to 0).
- **Fee** resource: the logged-in student's own recoveries (course, amount, due date, paid-on date, payment channel, status). Read-only list and view.

### 3.2 Legacy Student/Guardian Portal (`/st`)
Dashboard, my courses, course detail, class lesson view, homework view, support tickets (issues), discussions, joining a live online class, and the institute calendar.

### 3.3 Public
- `/online-register`: public registration form. It creates an `OnlineRegistration`, sends a mail and WhatsApp notification, and sends the course's WhatsApp response sequence.
- `/online-information`: information page.

### 3.4 REST API (`/api/v1`, no auth middleware)
- `users`, `queries`, `courses` and `students`: full apiResource, plus media upload endpoints.
- `ar/recent-admissions` and `ar/alums`.
- `/api/qr`: alias of the queries apiResource.

---

## 4. Observations Relevant to MCP Work
- Business logic mostly lives inside Livewire components and Filament resources. There is no service or action layer, so MCP tools will need to call models directly or have logic pulled out into actions first.
- The ledger (`PostsToLedger`, `JournalEntry`, `App\Support\Reports\*`) is the cleanest base for finance tools: balances, P&L, aging and cash flow.
- Good candidates for read tools: query follow-ups, recovery dues and overdue amounts, admissions stats, finance per account and per batch, attendance, and certificate status.
- Good candidates for write tools: create query or timeline entry, record a recovery payment, create an expense or income, transfer between accounts, mark a certificate delivered, update an online registration's status.
- `laravel/mcp` (v0) is already installed.
- Security: Agora app credentials are hard-coded in `Admin\StreamingController`, and the `/api/v1` routes have no auth middleware. Both should be fixed before any MCP server exposes this data.
