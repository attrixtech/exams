# thrumble.exams — Complete Feature Guide

> **Product Suite:** Thrumble  
> **Project Name:** `thrumble.exams`  
> **Category:** Online MCQ Examination, Instant Practice & Automated Assessment Platform  
> **Tech Stack:** Laravel 12 • PHP 8.2+ • Tailwind CSS • Alpine.js • DomPDF • MySQL / MariaDB  

---

## 1. Executive Overview

**thrumble.exams** is a full-featured online Multiple-Choice Question (MCQ) examination and instant-practice portal under the **Thrumble** product suite. It combines two distinct assessment experiences inside one unified platform:

1. **Instant Answer Practice Mode:** Students verify answers question-by-question via AJAX with immediate green/red visual feedback, marks awarded, optional post-reveal answer locking, and detailed conceptual explanations.
2. **Standard Timed Assessment Mode:** Institutions conduct formal timed exams with server-enforced countdown timers, automatic submission upon expiry, hidden answer keys until final submission, optional negative marking, randomized question/option shuffling, and tab-switch integrity monitoring.

### Ideal Target Business in India
- **Coaching Institutes & Test-Prep Academies** (IT certifications, aptitude, SSC/banking/campus placement prep, competitive practice batches)
- **Colleges, Universities & Training Centers** (semester quizzes, lab evaluations, departmental MCQs)
- **Corporate L&D & Skill Assessment Teams** (onboarding tests, compliance MCQs, technical screening)
- **EdTech Publishers & Bootcamps** (self-paced instant-practice banks paired with verified PDF scorecards)

### Core Value Proposition
- **Dual-Mode Flexibility:** Run low-stakes self-paced learning quizzes and high-stakes timed exams from the same question bank.
- **Zero-Manual Grading:** Automatic server-side evaluation for single-choice, multiple-choice, and true/false questions—including negative marking and non-negative score flooring (`>= 0`).
- **Bulk Content Authoring:** Import questions in bulk via CSV with automatic category creation and a downloadable sample template.
- **Instant Credibility:** Generate downloadable landscape A4 PDF scorecards/certificates (`barryvdh/laravel-dompdf`) with deterministic verification IDs (`EXM-00001-XXXXXX`), backed by exam leaderboards and CSV result exports.

### Quick Codebase Metrics

| Metric | Count / Details | Source Verified |
| :--- | :--- | :--- |
| **Logical Modules** | **9** (Auth & Users, Categories, Question Bank + CSV, Exam Builder, Student Catalog, Dual-Mode Runner, Scoring & PDF, Leaderboards & Exports, Bookmarks & Moderation) | `app/Http/Controllers/`, `app/Services/` |
| **Eloquent Models** | **9** (`User`, `Category`, `Exam`, `Question`, `Option`, `ExamAttempt`, `AttemptAnswer`, `Bookmark`, `QuestionReport`) + `exam_question` pivot | `app/Models/` |
| **Database Migrations** | **12** (3 Laravel core tables + 9 domain schema migrations) | `database/migrations/` |
| **Routes** | **60** application routes (**45** in `routes/web.php` + **15** in `routes/auth.php`), plus Laravel `/up` health check | `routes/web.php`, `routes/auth.php`, `bootstrap/app.php` |
| **User Roles** | **3** (`admin`, `examiner`, `student`) | `users.role` enum, `EnsureUserHasRole` |
| **Seeded Subjects / Exams** | **8** Categories, **8** Exams (5 Instant Answer, 3 Timed), **39** Questions | `DatabaseSeeder`, `SubjectExamsSeeder` |
| **Frontend & PDF** | Blade + Tailwind CSS v3 + `@tailwindcss/forms` + Alpine.js v3 + `barryvdh/laravel-dompdf` | `package.json`, `composer.json` |

---

## 2. Technology Stack & Architecture

Verified directly from `composer.json`, `package.json`, `bootstrap/app.php`, and `config/`:

| Layer | Technology / Package | Version / Configuration |
| :--- | :--- | :--- |
| **Backend Framework** | PHP & Laravel Framework | PHP `^8.2`, `laravel/framework` `^12.0` |
| **Authentication Scaffolding** | Laravel Breeze | `laravel/breeze` `^2.4` (session-based `web` guard, Eloquent `users` provider) |
| **RBAC Middleware** | Custom Role Middleware | `App\Http\Middleware\EnsureUserHasRole` aliased as `'role'` in `bootstrap/app.php` |
| **Scoring Service** | Dedicated Service Layer | `App\Services\ExamScoringService` (transactional attempt lifecycle & scoring) |
| **PDF Generation** | Laravel DomPDF | `barryvdh/laravel-dompdf` `^3.1` (`Pdf::loadView(...)->setPaper('a4', 'landscape')`) |
| **Frontend Styling** | Tailwind CSS + Forms Plugin | `tailwindcss` `^3.1.0`, `@tailwindcss/forms` `^0.5.2`, `@tailwindcss/vite` `^4.0.0`, `autoprefixer` `^10.4.2`, `postcss` `^8.4.31` |
| **Frontend Interactivity** | Alpine.js + Axios | `alpinejs` `^3.4.2`, `axios` `^1.11.0` (plus native `fetch` in exam runner) |
| **Asset Bundler** | Vite | `vite` `^7.0.7`, `laravel-vite-plugin` `^2.0.0` |
| **Typography** | Bunny Fonts | `Plus Jakarta Sans` (400, 500, 600, 700, 800) |
| **Database** | MySQL / MariaDB (or SQLite) | Configured via `.env`; `Schema::defaultStringLength(191)` in `AppServiceProvider` for MySQL index compatibility; `DB::transaction` for atomic writes |
| **Session, Cache & Queue** | Database Drivers (default `.env.example`) | `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database` |
| **Testing & Code Quality** | PHPUnit, Mockery, Pint, Pail | `phpunit/phpunit` `^11.5.50`, `laravel/pint` `^1.24`, `laravel/pail` `^1.2.2`, `mockery/mockery` `^1.6` |

### Architectural Highlights
- **Server-Authoritative Timing & Scoring:** Even though Alpine.js renders a live countdown timer and instant feedback UI in the browser, `ExamScoringService` enforces `expires_at` deadlines, valid option filtering, answer locking, and mark calculations strictly on the server.
- **Immutable Question Snapshot per Attempt:** When an attempt starts, the active question IDs (shuffled if configured) are stored in `exam_attempts.question_order` (JSON), and `total_marks` is snapshotted on the attempt so subsequent edits to the exam or question bank do not corrupt active attempts.
- **Deterministic Option Shuffling:** In `Student\ExamController::take()`, when `shuffle_options` is enabled, options are shuffled deterministically using `crc32($attempt->id . '-' . $question->id)` so page reloads during an attempt preserve option order (A, B, C, D) for the student.

---

## 3. User Roles & Access Control

### Roles & Guards
- **Guard:** `web` session guard (`config/auth.php`) backed by `App\Models\User`.
- **Roles (`users.role` enum):** `admin`, `examiner`, `student` (default on registration: `student`).
- **Middleware:** `auth` (authenticated routes) and `role:admin,examiner` / `role:admin` (`EnsureUserHasRole`).
- **Active Flag Check:** `EnsureUserHasRole` verifies `$user && $user->is_active && in_array($user->role, $roles, true)`, returning HTTP `403 Unauthorized access.` if inactive or unauthorized.

### Role Permission Matrix

| Capability / Area | Guest | Student (`student`) | Examiner (`examiner`) | Admin (`admin`) |
| :--- | :---: | :---: | :---: | :---: |
| Landing Page & Featured Exams Preview (`/`) | Yes | Yes | Yes | Yes |
| Register, Login, Password Reset, Email Verification | Yes | Yes | Yes | Yes |
| Profile Settings (Name, Email, Password, Delete Account) | No | Yes | Yes | Yes |
| Student Exam Dashboard, Search, Filters & History (`/dashboard`) | No | Yes | Yes | Yes |
| Start/Resume Exam, Take Exam, Submit, View Result & PDF | No | Own attempts | Own attempts + can view any result/PDF | Own attempts + can view any result/PDF |
| View Exam Leaderboard (`/exams/{slug}/leaderboard`) | No | If `show_leaderboard=true` | Always (even if hidden) | Always (even if hidden) |
| Bookmark Questions & Report Question Issues | No | Yes | Yes | Yes |
| Admin Dashboard (`/admin/dashboard`) | No | No (`403`) | Yes | Yes |
| Category CRUD (`/admin/categories`) | No | No (`403`) | Yes | Yes |
| Question Bank CRUD & Bulk CSV Import (`/admin/questions`) | No | No (`403`) | Yes | Yes |
| Exam Builder, Question Sync, Results & CSV Export (`/admin/exams`) | No | No (`403`) | Yes | Yes |
| Question Report Moderation (`/admin/reports`) | No | No (`403`) | Yes | Yes |
| User Role & Active Status Management (`/admin/users`) | No | No (`403`) | No (`403`) | **Yes (Admin Only)** |

### Ownership & Isolation Rules
- `Student\ExamController::authorizeAttempt()` blocks any user from taking, saving answers, flagging, logging tab switches, or submitting another user's `ExamAttempt` (`403`).
- `result()` and `certificate()` allow access only to the attempt owner or users where `$user->isExaminer()` (`admin` or `examiner`).
- `Admin\UserController::update()` prevents an admin from demoting themselves (`if ($user->id === $request->user()->id && $data['role'] !== 'admin')`).

---

## 4. Detailed Module-by-Module Feature Breakdown

### 4.1 Authentication, Profile & User Management
- **Authentication Flows (`routes/auth.php`):**
  - Registration (`RegisteredUserController`), Login with rate limiting (`LoginRequest`: max 5 failed attempts per `email|ip` before `Lockout` event), Logout, Forgot/Reset Password, Password Confirmation, Email Verification (`signed`, `throttle:6,1`), and Password Update.
- **Self-Service Profile (`ProfileController`):**
  - Update `name` and `email` (resets `email_verified_at` to `null` if email changes).
  - Change password and self-delete account (requires `current_password` confirmation in `userDeletion` error bag).
- **Admin User Directory (`Admin\UserController`):**
  - Paginated user listing (`20/page`) displaying name, email, total exam attempts count (`withCount('attempts')`), role selector (`student`, `examiner`, `admin`), and `is_active` toggle.
  - Inline role and active status updates via `PATCH /admin/users/{user}` with self-demotion guard.

### 4.2 Category & Subject Management (`Admin\CategoryController`)
- **Listing:** Paginated (`15/page`) alphabetical list of categories showing `exams_count` and `questions_count`.
- **Creation & Slug Generation:** Validates unique `name` (max 120 chars), optional `description` (max 500 chars), and `is_active` boolean (defaults to `true`); auto-generates `slug` via `Str::slug($name)` both in controller and `Category::creating` boot hook.
- **Update & Deletion:** Supports `PUT/PATCH` validation (unique ignoring self) and `DELETE` (cascade-deletes linked exams; sets `questions.category_id` to `NULL` via `nullOnDelete()`).

### 4.3 Question Bank & Bulk CSV Import (`Admin\QuestionController`)
- **Question Types Supported:**
  - `single_choice`: Radio selection in runner; server enforces at most 1 selected option (`count($cleanSelected) > 1` trims to first ID).
  - `multiple_choice`: Checkbox selection in runner; exact-set match required (`$selected === $correctIds`) for marks.
  - `true_false`: Radio selection (typically 2 options: True / False).
- **Question Metadata & Validation:**
  - `category_id` (nullable), `question_text` (required), `question_image` (optional image upload up to `2048 KB`, stored in `storage/app/public/questions`), `difficulty` (`easy`, `medium`, `hard`), `marks` (`0.25` to `100`), `negative_marks` (`0` to `50`), `explanation` (shown in Instant Answer mode & post-exam review), and `is_active` flag.
- **Dynamic Option Builder (Alpine.js):**
  - Starts with 4 blank options on create; `+ Add Option` and `Remove` (enforces minimum 2 options); multi-checkbox `correct_options[]` (at least 1 required, option text max 1000 chars).
- **Filtering & Search:**
  - Filter Question Bank (`15/page`) by `search` (LIKE on `question_text`), `category_id`, `difficulty`, and `type` (note: controller supports `type` query filter; UI exposes search, category, difficulty).
- **Automatic Exam Mark Recalculation:**
  - Updating or deleting a question automatically loops through `$question->exams` and calls `$exam->recalculateTotalMarks()` inside a DB transaction; deletes old `question_image` from `public` disk when replaced or deleted.
- **Bulk CSV Import & Sample Template:**
  - `GET /admin/questions/sample-csv`: Streams `sample-questions-import.csv` with 12 columns: `category, question_text, type, difficulty, marks, negative_marks, option_1, option_2, option_3, option_4, correct_options, explanation`.
  - `POST /admin/questions/import`: Accepts `.csv` or `.txt` up to `2048 KB`. Validates header (`>= 11` columns), skips blank rows, auto-creates missing `Category` records (`Category::firstOrCreate`), validates `type` (defaults to `single_choice`) and `difficulty` (defaults to `medium`), parses comma-separated 1-based `correct_options` (e.g., `1` or `1,3`), creates up to 4 non-empty options inside a single `DB::transaction()`, and reports exact count imported.

### 4.4 Exam Builder & Question Assignment (`Admin\ExamController`)
- **Exam Configuration Fields:**
  - `title` (max 200), auto-generated unique `slug` (`Str::slug($title) . '-' . Str::random(5)`), `category_id`, `description`, `instructions` (rendered with preserved line breaks on exam intro screen).
  - **Timing & Passing:** `duration_minutes` (`0` to `600`, where `0` = untimed practice), `pass_percentage` (`0` to `100`), `max_attempts` (`1` to `100`, or `null` for unlimited).
  - **Exam Mode:** `instant_answer` vs `standard`.
  - **Behavior Toggles:**
    - `lock_after_instant_reveal` (locks question after "Check Answer" in Instant Answer mode)
    - `allow_negative_marking` (applies each question's `negative_marks` on wrong answers)
    - `shuffle_questions` (randomizes `question_order` per attempt)
    - `shuffle_options` (deterministically shuffles options per attempt & question)
    - `show_leaderboard` (enables student access to leaderboard)
    - `is_published` (controls visibility on landing page and student dashboard)
    - `starts_at` / `ends_at` (optional schedule window validated in controller & checked by `Exam::isCurrentlyAvailable()`)
- **Question Assignment (`admin.exams.questions`):**
  - Lists active questions (`20/page`) with search and category filter; saves checked `question_ids[]` with sequential `sort_order` (`1..N`) via `$exam->questions()->sync($syncData)` and calls `$exam->recalculateTotalMarks()`.

### 4.5 Student Exam Catalog & Availability Enforcement (`Student\DashboardController`, `Student\ExamController`)
- **Public Landing Page (`/`):** Displays hero split-preview of Instant Answer Mode, feature highlights, 3-step workflow, and top 6 latest published exams (`withCount('questions')`).
- **Student Dashboard (`/dashboard`):**
  - Mode tabs (`All Exams`, `Instant Answer`, `Timed Assessments`), keyword search (`title` or `description`), and Category filter (`9/page` paginated grid).
  - **In-Progress Resume Banner:** Surfaces any `in_progress` attempts with relative start time (`started_at->diffForHumans()`) and a direct `Resume Now` button.
- **Exam Pre-Start Screen (`/exams/{exam:slug}`):**
  - Unauthenticated guests are redirected to login; unpublished exams return `404` for students (visible to examiners/admins).
  - Displays mode badge, active question count, duration, pass mark %, negative marking badge, instructions, previous attempts table, and availability check:
    - `isCurrentlyAvailable()` checks `is_published`, `starts_at`, and `ends_at`.
    - Requires at least 1 active question (`questions_count > 0`).
    - Enforces `max_attempts` unless resuming an existing `in_progress` attempt.

### 4.6 Dual-Mode Interactive Exam Runner (`Student\ExamController`, `ExamScoringService`, `take.blade.php`)
- **Attempt Initialization (`startOrResumeAttempt`):**
  - Checks for existing `in_progress` attempt: if expired, auto-finalizes it (`timed_out`) and creates a fresh attempt; if still active, resumes it seamlessly.
  - Snapshots active question IDs (shuffled if `shuffle_questions` is enabled), computes `total_marks`, sets `expires_at = now()->addMinutes($duration_minutes)` (or `null` if untimed), increments `attempt_number`, and records client `ip_address`.
- **Interactive Runner UI (Alpine.js):**
  - **Live Progress Bar:** Dynamically tracks `answeredCount() / questions.length` and percentage completion.
  - **Countdown Timer (Timed Exams):** Counts down `remainingSeconds`; turns badge from `bg-slate-900` to `bg-red-600` when `<= 120` seconds remain; auto-submits `#submit-exam-form` when reaching `00:00`.
  - **Lettered Option Cards (`A, B, C, ...`):** Supports radio (single-choice / true-false) and checkbox (multiple-choice) inputs, plus optional `question_image` display.
  - **Auto-Save on Selection:** Every click immediately sends `POST /attempts/{attempt}/answer` (throttled at `120 requests/min`) with `check_instant: false`. If the attempt has expired server-side, returns `422 { expired: true, redirect }` and redirects to the result page.
  - **Instant Answer Verification (`instant_answer` mode):**
    - Clicking **Check Answer** sends `check_instant: true`.
    - Server evaluates selection, persists `is_correct`, `marks_awarded`, and sets `instant_revealed = true`.
    - UI highlights correct options in emerald green (`✓ Correct`), wrong selections in red (`✕ Wrong`), displays `Marks Awarded` and the `Explanation` box.
    - If `lock_after_instant_reveal` is enabled, subsequent attempts to change that question are blocked both in UI and server-side (`locked: true`).
  - **Standard Mode Secrecy (`standard` mode):**
    - `saveAnswer()` intentionally withholds `correct_option_ids` and `explanation` (returns only `{ locked: false, mode: 'standard', saved: true, selected_option_ids }`), even if a client manipulates `check_instant: true` in the payload (verified by automated tests).
  - **Sticky 5-Column Question Palette:** Color-coded states:
    - **Indigo (`bg-indigo-600`):** Current question
    - **Emerald (`bg-emerald-500`):** Instant-revealed & correct
    - **Red (`bg-red-500`):** Instant-revealed & wrong
    - **Purple (`bg-purple-500`):** Marked for review (`POST /attempts/{attempt}/flag`)
    - **Light Green (`bg-emerald-100`):** Answered (not yet revealed)
    - **Slate (`bg-slate-100`):** Unanswered
  - **Anti-Cheat Tab-Switch Tracking:** Listens to `document.visibilitychange`; when `document.hidden` becomes true, posts to `POST /attempts/{attempt}/tab-switch` to atomically increment `exam_attempts.tab_switch_count` and displays a live amber Integrity Notice banner.

### 4.7 Auto-Scoring Engine & Result Review (`ExamScoringService::finalizeAttempt`)
- **Transactional Finalization:** Runs inside `DB::transaction()`:
  - Iterates over `attempt->question_order` to sum `total_marks`, evaluate each question via `Question::evaluateSelection()`, and count `correct_count`, `wrong_count`, and `unanswered_count`.
  - **Negative Marking Rule:** Unanswered questions always yield `is_correct = null` and `marks_awarded = 0.00`. Wrong answers deduct `question.negative_marks` only when `exam.allow_negative_marking` is `true`.
  - **Score Flooring:** Final score is floored at `0.0` (`max(0.0, round($score, 2))`), preventing negative total exam scores.
  - **Pass Determination:** `percentage = ($totalMarks > 0) ? round(($score / $totalMarks) * 100, 2) : 0.00`; `is_passed = $percentage >= (float) $exam->pass_percentage`.
  - **Status Lifecycle:** `in_progress` → `completed` (manual submit) or `timed_out` (server expiry / auto-submit; `submitted_at` set to `expires_at` when timed out).
- **Detailed Result Page (`/attempts/{attempt}/result`):**
  - Displays Pass/Not Passed hero banner, percentage, score/total marks, duration (`MM:SS`), Correct/Wrong/Skipped breakdown, and question-by-question answer review with color-coded options, marks per question, explanations, and one-click bookmarking.

### 4.8 Bookmarks & Question Reporting (`Student\BookmarkController`, `Admin\ReportController`)
- **Revision Bookmarks (`/bookmarks`):**
  - Students can toggle bookmarks inline during an exam (AJAX) or from the post-exam review page (form POST).
  - `/bookmarks` renders a paginated (`12/page`) flashcard-style revision list with category/difficulty badges and an Alpine.js **Reveal Answer & Explanation** toggle per question.
- **Question Issue Reporting & Moderation:**
  - During an exam, students can click **Report** to open a modal with preset reasons (`Wrong answer key`, `Typo or unclear wording`, `Outdated information`, `Other`) and optional details (`max:1000`), creating a `pending` `QuestionReport`.
  - Admins/Examiners view pending counts on the Admin Dashboard and moderate reports at `/admin/reports` (`pending` → `resolved` or `dismissed`), with direct links to edit the reported question.

---

## 5. Dashboards, Analytics, Reports & Exports

### Student Dashboard KPIs (`Student\DashboardController`)
- **Completed:** Total attempts with status `completed` or `timed_out`.
- **Exams Passed:** Count of attempts where `is_passed = true`.
- **Avg Score:** Mean `percentage` across completed/timed-out attempts (rounded to 1 decimal place).
- **Bookmarks:** Total bookmarked questions for the user.
- **Recent Exam History Table:** Last 5 completed attempts with visual progress bar, PASS/FAIL badge, relative timestamp, `Review` link, and `PDF` scorecard download link.

### Admin & Examiner Dashboard KPIs (`Admin\AdminDashboardController`)
- **Students:** Total users with `role = 'student'`.
- **Exams (Published):** Total exams and published exam count.
- **Question Bank:** Total questions across all categories.
- **Attempts / Pass Rate:** Total finalized attempts and overall pass percentage (`avg('is_passed') * 100`, rounded to 1 decimal).
- **Pending Reports Alert:** Highlighted banner when `pending_reports > 0`, linking directly to `/admin/reports`.
- **Recent Exam Submissions Table:** Latest 10 finalized attempts across all students.

### Leaderboards (`/exams/{exam:slug}/leaderboard`)
- Enabled per exam via `show_leaderboard` (examiners/admins can always view).
- Ranks top **25** finalized attempts (`completed` or `timed_out`) ordered by highest `score` descending, then shortest completion duration (`duration_seconds`) ascending.
- Highlights the logged-in student's own row(s).

### Downloadable PDF Scorecards & Certificates (`/attempts/{attempt}/certificate`)
- Powered by `barryvdh/laravel-dompdf` (`A4` landscape).
- Renders `student.exams.certificate-pdf`:
  - Title adapts dynamically: **"Certificate of Achievement"** (if passed) or **"Exam Result Summary"** (if not passed).
  - Displays student name, exam title, category, PASS/NOT PASSED status, score (`score / total_marks`), percentage, correct/wrong counts, time taken (`MM:SS`), submission timestamp, and a deterministic **Verification ID**:
    - Format: `EXM-{5-digit padded attempt ID}-{6-char uppercase MD5 hash of id|user_id|started_at}` (e.g., `EXM-00012-A4F91C`).
  - Filename: `scorecard-{verificationCode}.pdf`.

### Admin Exam Results & CSV Exports
- **Results Viewer (`/admin/exams/{exam}/results`):** Paginated (`20/page`) attempt table displaying student name/email, attempt status, score, percentage, PASS/FAIL badge, `tab_switch_count` integrity metric, and link to full answer review.
- **Results CSV Export (`/admin/exams/{exam}/results/export`):** Streams `exam-{slug}-results.csv` ordered by highest score with columns: `Attempt ID, Student, Email, Score, Total Marks, Percentage, Passed, Correct, Wrong, Unanswered, Tab Switches, Submitted At`.
- **Sample Question Import CSV (`/admin/questions/sample-csv`):** Streams `sample-questions-import.csv` template for bulk question authoring.

---

## 6. Indian Business & Compliance Features

Based on a strict audit of the codebase:
- **No Indian statutory billing, tax, or KYC features are implemented.** Specifically, there is no currency/INR (`₹`) formatting, GST/CGST/SGST/IGST calculation, HSN/SAC codes, payment gateway/UPI/NEFT/Cash/Cheque modules, Aadhaar/PAN fields, or WhatsApp/SMS notification hooks.
- **Applicable Indian EdTech / Institutional Readiness:**
  - **Competitive Exam Conventions:** Native support for **negative marking** per question (standard in Indian competitive exams like JEE, NEET, GATE, UPSC, SSC, and banking tests), **Mark for Review** question palette states, **tab-switch integrity counters**, and **score + time-taken tie-breaking** on leaderboards.
  - **XAMPP / Shared-Hosting MySQL Compatibility:** `Schema::defaultStringLength(191)` configured in `AppServiceProvider` for older MySQL/MariaDB setups common in Indian institutions and labs, plus `README.md` documentation tailored for XAMPP / phpMyAdmin deployment.

---

## 7. Data Model & Core Entities

| Model | Table | Key Columns & Types | Relationships |
| :--- | :--- | :--- | :--- |
| **`User`** | `users` | `id`, `name`, `email` (unique), `password`, `role` (`admin`/`examiner`/`student`), `phone` (nullable), `avatar` (nullable), `is_active` (bool) | `hasMany` `ExamAttempt`, `Bookmark`, `QuestionReport` |
| **`Category`** | `categories` | `id`, `name` (unique), `slug` (unique), `description`, `is_active` (bool) | `hasMany` `Exam`, `Question` |
| **`Exam`** | `exams` | `id`, `category_id`, `created_by`, `title`, `slug` (unique), `description`, `instructions`, `duration_minutes` (`0`=untimed), `total_marks` (decimal 8,2), `pass_percentage` (decimal 5,2), `mode` (`instant_answer`/`standard`), `lock_after_instant_reveal`, `allow_negative_marking`, `shuffle_questions`, `shuffle_options`, `max_attempts`, `show_leaderboard`, `starts_at`, `ends_at`, `is_published` | `belongsTo` `Category`, `User` (`creator`); `belongsToMany` `Question` (via `exam_question` with `sort_order`); `hasMany` `ExamAttempt` |
| **`Question`** | `questions` | `id`, `category_id` (nullable), `created_by`, `question_text`, `question_image`, `type` (`single_choice`/`multiple_choice`/`true_false`), `difficulty` (`easy`/`medium`/`hard`), `marks` (decimal 6,2), `negative_marks` (decimal 6,2), `explanation`, `is_active` (bool) | `belongsTo` `Category`, `User` (`creator`); `hasMany` `Option`, `Bookmark`, `QuestionReport`; `belongsToMany` `Exam` |
| **`Option`** | `options` | `id`, `question_id`, `option_text`, `option_image` (nullable), `is_correct` (bool), `sort_order` | `belongsTo` `Question` |
| **`ExamAttempt`** | `exam_attempts` | `id`, `exam_id`, `user_id`, `attempt_number`, `question_order` (JSON array), `started_at`, `expires_at`, `submitted_at`, `status` (`in_progress`/`completed`/`timed_out`), `score`, `total_marks`, `percentage`, `is_passed`, `correct_count`, `wrong_count`, `unanswered_count`, `tab_switch_count`, `ip_address` | `belongsTo` `Exam`, `User`; `hasMany` `AttemptAnswer` |
| **`AttemptAnswer`** | `attempt_answers` | `id`, `exam_attempt_id`, `question_id`, `selected_option_ids` (JSON array), `is_correct` (nullable bool), `marks_awarded`, `is_marked_for_review`, `instant_revealed`, `answered_at` | `belongsTo` `ExamAttempt`, `Question` (unique per `exam_attempt_id, question_id`) |
| **`Bookmark`** | `bookmarks` | `id`, `user_id`, `question_id`, `notes` (nullable) | `belongsTo` `User`, `Question` (unique per `user_id, question_id`) |
| **`QuestionReport`** | `question_reports` | `id`, `user_id`, `question_id`, `reason`, `details`, `status` (`pending`/`resolved`/`dismissed`) | `belongsTo` `User`, `Question` |

---

## 8. APIs, Automation & Integrations

- **REST / External API:** None. There is no `routes/api.php`, Sanctum, or Passport integration.
- **Internal AJAX / JSON Endpoints (Session + CSRF Protected):**
  - `POST /attempts/{attempt}/answer` (`attempts.answer`, throttled at `120` requests/minute) — saves answer selection and optionally returns instant verification + explanation.
  - `POST /attempts/{attempt}/flag` (`attempts.flag`) — toggles `is_marked_for_review`.
  - `POST /attempts/{attempt}/tab-switch` (`attempts.tab-switch`) — increments `tab_switch_count`.
  - `POST /questions/{question}/bookmark` (`questions.bookmark`) — toggles bookmark (supports both JSON and form redirect).
  - `POST /questions/{question}/report` (`questions.report`) — submits question issue report (supports both JSON and form redirect).
- **Console Commands & Scheduled Tasks:** Only Laravel's default `inspire` closure in `routes/console.php`; no custom Artisan commands, queued jobs, mailables, or cron schedules.
- **Health Endpoint:** `GET /up` configured in `bootstrap/app.php`.
- **Multi-Branch / Multi-Tenant:** Not implemented (single-tenant portal).

---

## 9. Deployment & Hosting Readiness

### Compatibility with Thrumble Managed Hosting & XAMPP
- **Database Support:** Works out-of-the-box with **MySQL / MariaDB** (recommended and documented for XAMPP/phpMyAdmin in `README.md`, with `Schema::defaultStringLength(191)` pre-configured). See note below regarding SQLite compatibility on the leaderboard route.
- **Zero-Build / Standard PHP Requirements:** PHP `^8.2`, standard Laravel extensions (PDO, GD/Imagick for DomPDF if images are used, mbstring, openssl, tokenizer, xml, fileinfo). No Redis, Horizon, or external microservice dependencies—sessions, cache, and queues all default to the `database` driver in `.env.example`.
- **Storage Link:** Run `php artisan storage:link` so uploaded `question_image` files in `storage/app/public/questions/` are served via `/storage/...`.
- **Pre-Built Seeders & Demo Accounts (`php artisan migrate --seed`):**
  - **Demo Accounts** (all use password `password`):
    - Admin: `admin@thrumble.exams`
    - Examiner: `examiner@thrumble.exams`
    - Student: `student@thrumble.exams`
  - **Demo Catalog:** Seeds 8 subject categories and 8 published exams (`Laravel & PHP`, `Database & MySQL`, `General Knowledge`, `History`, `Basic Mathematics`, `English Grammar`, `Computer Science`, `Digital Marketing`) with 39 MCQs and explanations.
- **Composer Setup Script:** `composer run setup` automates `composer install`, `.env` copy, `key:generate`, `migrate --force`, `npm install`, and `npm run build`.
- **Test Suite:** Includes Laravel Breeze auth/profile tests plus custom feature tests in `tests/Feature/ExamPortalTest.php` and `tests/Feature/ThrumbleExamsTest.php` covering instant-answer locking, standard-mode key hiding, negative marking, RBAC, PDF scorecard download, and bookmark toggling.

### Implementation Notes & Observed Gaps
1. **Leaderboard MySQL Dependency:** `Student\ExamController::leaderboard()` uses `TIMESTAMPDIFF(SECOND, started_at, submitted_at)`, which works on MySQL/MariaDB but is not valid SQLite syntax. Deployments should use MySQL/MariaDB (or replace with a DB-agnostic expression if SQLite is used in production).
2. **Schema Fields Without Admin/User Form Inputs:**
   - `exams.starts_at` and `exams.ends_at` are validated in `Admin\ExamController` and enforced in `Exam::isCurrentlyAvailable()`, but `admin/exams/create.blade.php` and `edit.blade.php` do not yet include date/time input fields for them.
   - `admin/categories/index.blade.php` supports adding and deleting categories, while `Admin\CategoryController::update()` has no corresponding Edit form in the Blade view.
   - `admin/questions/edit.blade.php` does not include a file input for `question_image` (though `create.blade.php` and `QuestionController::update()` both support it).
   - `options.option_image`, `bookmarks.notes`, `users.phone`, and `users.avatar` exist in migrations/models but do not yet have UI inputs in views.
3. **Inactive Account Enforcement Scope:** `users.is_active` is checked in `EnsureUserHasRole` (blocking inactive `admin` or `examiner` users from `/admin/*`), while Breeze login (`LoginRequest`) and student routes (`auth` middleware) do not currently check `is_active` for `student` accounts.
4. **Duplicate Feature Test Files:** `tests/Feature/ExamPortalTest.php` and `tests/Feature/ThrumbleExamsTest.php` contain identical test methods.
