# AGENT.md

## Project overview

This repository is a scholarship recommendation system with two parts:

- `web/` — Laravel app: authentication, student questionnaire, scholarship management, recommendation display, admin features
- `recsys/` — Python recommendation engine: scores and ranks scholarships by profile-to-scholarship similarity using the active fine-tuned IndoBERT model (`indobert_base_48_combination`)

Laravel handles user interaction, rule-based candidate filtering, and persistence. Python handles IndoBERT vector embedding, similarity scoring, crawling, and retraining. Keep these responsibilities separate.

## Connected documentation

Read these guides before making any changes:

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
5. **Verify** — Run syntax checks, build assets if CSS changed, and clear Blade view cache (`php artisan view:clear`).
6. **Report** — Summarize in a few lines: what changed, which files, what was verified.

### Rules against "vibe coding" & overly advanced syntax

- **No weird or overly advanced syntax.** Do not write convoluted PHP, deeply nested ternaries, complex inline regex in Blade, or hacky inline `style="... !important"` manipulations when simple classes (`hidden`) or helper methods work.
- **Do not invent files, functions, routes, columns, env vars, or library APIs.** If you are not sure it exists, search the repo or ask.
- **Do not add features, options, or abstractions that were not requested** ("just in case" code).
- **Single Active Model (`indobert_base_48_combination`).** The system uses only one active model (`recsys/models/indobert_base_48_combination`). Do not add multi-model switching UI, model metadata tables, or model-switching endpoints.
- **Delete dead code immediately.** Do not leave commented-out blocks, unused imports, unused controller methods, or unused `data-*` attributes.

---

## Code style: simple, readable, and reusable CSS

The goal is code that is clean, lightweight, and easy to read at a glance. Prefer straightforward and standard syntax over clever tricks.

### 1. Mandatory CSS Reusability (`web/resources/css/app.css`)
- **Keep `.blade.php` files focused only on essential HTML structure and data binding.**
- **Never repeat long strings of Tailwind utility classes across multiple Blade templates.**
- Whenever a UI pattern (containers, cards, section headers, form inputs, option cards, filter pills, badges, table cells, action buttons) is used more than once, use the reusable CSS classes defined in `web/resources/css/app.css` (such as `.page-container`, `.surface-card`, `.banner-card`, `.section-tag`, `.section-title`, `.form-label`, `.form-input-lg`, `.option-card`, `.option-card-active`, `.nav-link`, `.filter-pill`, `.reason-badge`, `.table-head`, `.btn-edit-sm`, etc.) or reusable Blade components (`<x-card>`, `<x-button>`, `<x-input>`, `<x-select>`, `<x-textarea>`, `<x-page-header>`).
- In JavaScript inside Blade views, toggle semantic state classes (e.g., `classList.toggle('hidden')` or switching `.option-card` / `.option-card-active`) instead of assigning 20+ raw utility classes in JS strings.
- See `DESIGN.md` for the complete catalog of reusable CSS classes and component standards.

### 2. General coding principles
- **Clarity over cleverness.** No one-liners that need a minute to decode.
- **One function, one job.** Keep functions short and focused.
- **Use early returns** to avoid deep nesting (max ~2–3 levels).
- **Descriptive names.** `calculateSimilarityScore()` not `calc()`; `scholarships` not `data2`.
- **No magic numbers or strings.** Put thresholds (e.g., `MIN_SCORE_THRESHOLD`, `MAX_RECOMMENDATIONS`) in named constants.
- **Reuse before writing.** Check `web/resources/css/app.css`, `web/resources/views/components/`, and existing service methods first.

### 3. Laravel specifics (`web/`)
- Keep controllers thin: validate, call service/model logic, return a view or redirect.
- Never put complex business logic, raw SQL, or multi-line data transformations inside `.blade.php` files.
- Always clear compiled Blade views (`php artisan view:clear` or removing `web/storage/framework/views/*.php`) when updating shared Blade components.
- After modifying `web/resources/css/app.css`, rebuild frontend assets (`npm run build`) so the reusable classes are compiled.

### 4. Python specifics (`recsys/`)
- Keep `recsys/main.py` and `recsys/pipeline_manager.py` pointed to `indobert_base_48_combination`.
- Add type hints to function signatures and keep endpoints minimal (`/`, `/recommend`, `/domains`, `/crawl`, `/retrain`).

---

## Conventions

### Language
- English for code, function/variable names, and CSS class names.
- Indonesian for all user-facing text: labels, notifications, validation messages, dashboard text, and comments explaining domain rules.

### Naming
- PHP/Laravel: `camelCase` for methods and variables, `PascalCase` for classes
- Python: `snake_case` for functions, variables, and modules
- CSS reusable classes (`app.css`): `kebab-case` (e.g., `.page-container`, `.surface-card`, `.option-card-active`)
- Database tables and columns: `snake_case`

---

## Core business flow (must stay intact)

1. User (SMA/SMK student aiming for S1) registers or logs in
2. User completes the 6-step questionnaire (`QuestionnaireController`)
3. Profile text is combined into a structured Indonesian narrative
4. `RecommendationService` performs candidate pre-filtering (eliminating foreign Pemda, foreign internal campus, conflicting exclusive majors, postgraduate-only, and mismatched economic/achievement criteria)
5. Laravel sends filtered candidate scholarships and user profile text to the Python FastAPI service (`recsys/main.py` using `indobert_base_48_combination`)
6. `RecommendationService` combines IndoBERT similarity with multi-factor priority boosts (prioritizing target campus, major interest, and local Pemda), filters top matches (`>= 60%`, max 25), and stores them in `rekomendasi`
7. The user views ranked recommendations (`/rekomendasi`) and detailed match reasons on the scholarship detail page (`/beasiswa/{id}`)
8. Admin manages scholarships, users, crawling, and dataset retraining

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

A task is done only when:

- [ ] Code uses simple, standard syntax with no unused/dead code
- [ ] Blade templates use reusable CSS classes from `web/resources/css/app.css` and `<x-...>` components instead of bloated inline utilities
- [ ] Frontend assets (`npm run build`) and Blade cache (`view:clear`) are updated when CSS/views change
- [ ] PHP/Python syntax checks pass without errors
