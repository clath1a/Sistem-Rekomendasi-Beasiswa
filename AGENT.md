# AGENT.md

## Project overview

This repository is **Bertsi** (*Sistem Rekomendasi Beasiswa S1 Terpersonalisasi*), a thesis project combining rule-based eligibility filtering with **IndoBERT `[CLS]` embedding + Cosine Similarity**. It consists of two parts:

- `web/` — Laravel app (MySQL): authentication, role management (`user` & `admin`), 6-step student questionnaire, rule-based candidate pre-filtering, recommendation display, scholarship details, and admin management.
- `recsys/` — Python FastAPI recommendation engine: loads the active fine-tuned IndoBERT model (`indobert_base_48_combination`), extracts 768-dimensional L2-normalized `[CLS]` vectors, computes Cosine Similarity, and handles web crawling & retraining.

**Strict Separation of Responsibilities:**
- Laravel handles user interaction, validation, rule-based pre-filtering, score combination, and MySQL persistence (`users`, `beasiswa`, `rekomendasi`).
- Python handles NLP tokenization, IndoBERT embedding, Cosine Similarity scoring, crawling, and model retraining.
- Never run web crawling during student questionnaire submission; crawling is strictly an admin action.

## Connected documentation

Read these guides before making any changes or running a code audit:

- `DESIGN.md` — UI/UX design system, reusable CSS architecture (`web/resources/css/app.css`), and Blade template cleanliness rules
- `web/AGENTS.md` — Laravel routes, controllers, models, migrations, UI (if present)
- `recsys/AGENTS.md` — Python service, ranking logic, model pipeline (if present)

---

## How to work (workflow)

Follow this order for every task. Do not skip steps.

1. **Understand** — Read the relevant files first. Never guess how existing code works.
2. **Plan** — For anything touching more than one file, state a short plan (files to change, why, risks) before editing.
3. **Ask when unclear** — If requirements are ambiguous or a decision is hard to undo (schema change, payload change, deleting data), ask. Do not pick silently.
4. **Change small** — Make the smallest change that solves the problem. One concern per change.
5. **Verify** — Run syntax checks (`php -l`), build assets if CSS changed (`npm run build`), and clear Blade view cache (`php artisan view:clear`).
6. **Report** — Summarize in simple Indonesian: what was checked/changed, which files, and what was verified.

---

## Rules against "vibe coding" & overly advanced Laravel/PHP/UI

The codebase must look like clean, standard, human-written undergraduate thesis code—easy to read, explain, and trace line by line.

### 1. Keep PHP & Laravel simple and standard (No over-engineering)
- **No enterprise/abstract patterns.** Do NOT introduce Repository interfaces, DTOs, Action classes, custom Service Providers, Events/Listeners, Jobs/Queues, Traits, or custom Blade directives. Stick to standard Laravel `Routes -> Controller -> Service/Model -> Blade View`.
- **No overly clever PHP syntax.**
  - Prefer clear `foreach` loops and explicit `if / else` blocks over deeply chained `Collection` pipelines (`->map()->filter()->flatMap()->reduce()`).
  - Avoid deeply nested ternary operators (`$a ? ($b ? $c : $d) : $e`), complex `match` blocks, arrow functions (`fn() =>`), or magic dynamic properties.
  - Use standard Eloquent (`where`, `whereIn`, `orderBy`, `delete`, `create`) instead of raw SQL (`DB::raw`, `whereRaw`) unless strictly necessary.
- **Keep Controllers straightforward.** Validate request input (`$request->validate([...])` with clear Indonesian messages), call the service or model, and return `view(...)` or `redirect()->with(...)`.
- **Delete dead code immediately.** Remove commented-out blocks, unused `use` imports, unused controller methods, and unused `data-*` attributes.

### 2. Keep UI & Blade templates clean and aligned with thesis design
- **No heavy PHP inside `.blade.php`.** Do NOT write multi-line `@php ... @endphp` data transformations, regex, or database queries inside Blade files. Prepare variables in the Controller or Service first.
- **Mandatory CSS reusability (`web/resources/css/app.css`).**
  - Keep `.blade.php` files focused on clean HTML structure and simple Blade directives (`@if`, `@foreach`, `@error`, `{{ ... }}`).
  - Never pile 15–25 Tailwind utility classes onto repeated elements. Use the reusable classes in `web/resources/css/app.css` (e.g., `.page-container`, `.surface-card`, `.banner-card`, `.section-tag`, `.section-title`, `.form-label`, `.form-input-lg`, `.option-card`, `.option-card-active`, `.nav-link`, `.filter-pill`, `.reason-badge`, `.table-head`, `.btn-edit-sm`) or existing `<x-...>` components (`<x-card>`, `<x-button>`, `<x-input>`, `<x-select>`, `<x-textarea>`, `<x-page-header>`).
- **Simple Vanilla JavaScript only.**
  - Do NOT add external JS frameworks or libraries (no Alpine.js, jQuery, SweetAlert, Chart.js, etc.).
  - Use straightforward DOM methods (`document.getElementById`, `querySelectorAll`, `addEventListener`, `classList.toggle('hidden')`) instead of injecting long utility class strings in JS.
- **No unrequested "AI SaaS" UI bloat.** Do not invent extra dashboard widgets, fake statistics, decorative animations, or unrequested pages that deviate from the thesis UI.

### 3. Stay strictly within project scope
- **Do not invent files, functions, routes, columns, env vars, or library APIs.** Check the repo first.
- **Single Active Model (`indobert_base_48_combination`).** Do not add multi-model switching UI, model metadata tables, or model-switching endpoints.

---

## Code audit & review protocol (Pengecekan Ulang)

When asked to review, audit, or check existing Laravel/UI code, evaluate the files against these 4 criteria and report findings clearly in Indonesian:

1. **Thesis & Business Flow Alignment:**
   - Does it preserve the 2 roles (`siswa` vs `admin`) and protect admin routes?
   - Does the 6-step questionnaire validate required fields per step and support pre-filled editing?
   - Does `RecommendationService` overwrite only the user's latest session in `rekomendasi` (`delete()` old rows for that `users_id` before inserting new ones) rather than stacking duplicate history?
2. **Code Simplicity & Readability (Anti-Advance Check):**
   - Flag any overly complex PHP/Laravel constructs, nested ternaries, long Collection chains, or fat controllers that can be simplified into plain `if/else`, `foreach`, or small helper methods.
   - Flag unused variables, unused imports, or dead code.
3. **Blade & CSS Cleanliness:**
   - Flag bloated inline Tailwind class strings that should use `web/resources/css/app.css` classes or `<x-...>` components.
   - Flag business logic or `@php` blocks inside `.blade.php` views.
   - Check that user-facing labels, buttons, empty states, and validation/flash messages are in clear, consistent Indonesian.
4. **Basic Security & Form Validation:**
   - Check `@csrf` on all forms, proper input validation rules, safe URL handling on external scholarship links, and null checks when recommendation results or optional scholarship fields (e.g., poster, deadline) are empty.

---

## Conventions

### Language
- **English** for code, file names, function/variable names, database columns, and CSS class names.
- **Indonesian** for all user-facing text: labels, buttons, validation messages, flash notifications, empty states, and comments explaining thesis domain rules.

### Naming
- PHP/Laravel: `camelCase` for methods and variables, `PascalCase` for classes
- Python: `snake_case` for functions, variables, and modules
- CSS reusable classes (`app.css`): `kebab-case` (e.g., `.page-container`, `.surface-card`, `.option-card-active`)
- Database tables and columns: `snake_case`

### General coding principles
- **Clarity over cleverness.** Code should be immediately understandable without mental gymnastics.
- **One function, one job.** Keep methods short and focused.
- **Early returns.** Guard edge cases at the top of functions to avoid deep nesting (max 2–3 levels).
- **Descriptive names.** Use `calculateSimilarityScore()` instead of `calc()`; `$scholarships` instead of `$data2`.
- **Named constants.** Put thresholds (`MIN_SCORE_THRESHOLD`, `MAX_RECOMMENDATIONS`) in class constants instead of magic numbers.

---

## Core business flow & database rules (must stay intact)

1. **Auth & Roles (`users` table):** Student (`role = user`) registers or logs in; `admin` manages scholarships, crawling, and retraining.
2. **6-Step Questionnaire (`QuestionnaireController`):** Collects student profile (birth date, origin city, education level/school, target university, family relation at campus, economic status, desired major, achievements, and organizational experience). Supports editing with pre-filled values.
3. **Narrative Merging:** Answers are combined into a structured Indonesian profile narrative (`text_profile_combined`).
4. **Candidate Pre-Filtering (`RecommendationService`):** Filters out ineligible scholarships (mismatched Pemda/region, internal scholarships of non-target campuses, conflicting exclusive majors, postgraduate-only programs, and mismatched economic/achievement criteria).
5. **IndoBERT + Cosine Similarity (`recsys/main.py`):** Sends filtered candidate scholarships and user profile text to FastAPI (`indobert_base_48_combination`, 768-dim `[CLS]` L2-normalized embedding + Cosine Similarity).
6. **Scoring & Persistence (`rekomendasi` table):** Combines similarity score with priority boosts (target campus, major interest, local Pemda), filters top matches (`>= 60%`, max 20), **deletes the user's previous session records** in `rekomendasi`, and saves the latest session rows (1 row = 1 recommended scholarship).
7. **Display & Details (`RecommendationController`):** Displays ranked recommendations (`/rekomendasi`) with match badges/reasons, a "Rekomendasi Ulang" trigger, fallback handling when specific matches are empty, and detailed scholarship view (`/beasiswa/{id}`) with official registration link.
8. **Admin Operations:** Manage scholarships (manual & crawling via registered domain CSS selectors + live test) and trigger dataset/model retraining (`recsys/pipeline_manager.py`).

---

## Key files to read first

- `DESIGN.md`
- `web/resources/css/app.css`
- `web/routes/web.php`
- `web/app/Services/RecommendationService.php`
- `web/app/Http/Controllers/QuestionnaireController.php`
- `web/app/Http/Controllers/RecommendationController.php`
- `web/app/Models/User.php`
- `web/app/Models/Beasiswa.php`
- `web/app/Models/Rekomendasi.php`
- `recsys/main.py`
- `recsys/pipeline_manager.py`

---

## Definition of done

A task or audit is done only when:

- [ ] Code uses plain, readable, standard Laravel/PHP/JS syntax with no over-engineered patterns or dead code
- [ ] Blade templates contain no heavy `@php` logic and use reusable CSS classes from `web/resources/css/app.css` and `<x-...>` components
- [ ] All user-facing labels, validation messages, and notifications are in clear Indonesian
- [ ] Frontend assets (`npm run build`) and Blade cache (`php artisan view:clear`) are updated when CSS/views change
- [ ] PHP/Python syntax checks pass without errors