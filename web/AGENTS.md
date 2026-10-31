# AGENTS.md

## Laravel app guidelines

This folder contains the main web application built with Laravel. It handles:

- authentication
- student questionnaire flow
- recommendation page rendering
- scholarship management
- admin dashboard and AI model controls
- database persistence

## Architecture

- `app/Http/Controllers` — request handling and business logic entry points
- `app/Models` — Eloquent models for users, scholarships, recommendations, and AI models
- `routes/web.php` — route definitions and middleware boundaries
- `database/migrations` — schema changes and table creation
- `resources/views` — Blade templates for UI

## Conventions

- Use English for backend code comments and internal names.
- Use Indonesian for user-facing text in Blade views and flash messages.
- Keep role-based boundaries clear: student vs admin.
- Keep validation logic close to the controller or request flow where it is used.
- When a new database field is introduced, update the migration, model, and controller logic together.

## Route and access rules

- Public routes should be limited to login, registration, home, and password recovery.
- Protected routes should require `auth` middleware.
- Admin-only routes should be under the `admin` middleware group.
- Student-only recommendation pages should be gated by the questionnaire completion flow.

## Business flow to preserve

1. Student logs in.
2. Student completes questionnaire.
3. Profile text is combined and stored.
4. Recommendation generation is triggered.
5. Recommendation list is shown and stored to the database.

Do not break the relationship between the `users`, `beasiswa`, and `rekomendasi` tables.

## Validation checklist

Before finishing work in this app, verify:

```bash
cd web
php artisan test
```

Also confirm that the relevant routes still work:

```bash
cd web
php artisan route:list
```

## Important files

- `routes/web.php`
- `app/Http/Controllers/QuestionnaireController.php`
- `app/Http/Controllers/RecommendationController.php`
- `app/Models/User.php`
- `app/Models/Beasiswa.php`
- `app/Models/Rekomendasi.php`
- `app/Models/AiModel.php`

## Avoid

- bypassing validation for questionnaire data
- introducing hidden business logic outside the controller/service flow
- changing table relationships without updating model associations
- mixing admin logic into the student route flow
