# Kulinarijas Grāmata (Recipe Book)

Monorepo:
- `backend/` Laravel 10 REST API (`/api/...`) + Sanctum token auth
- `frontend/` Vue 3 (Vite) + Vue Router + Vuetify

## Backend setup (Laravel)

Requirements: PHP 8.2+, Composer, SQLite (or MySQL).

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate

# SQLite (recommended)
# Ensure the DB file exists
mkdir -p database
touch database/database.sqlite

# IMPORTANT: set absolute path to DB file in .env
# Example:
# DB_CONNECTION=sqlite
# DB_DATABASE=/absolute/path/to/.../backend/database/database.sqlite

php artisan migrate --seed
php artisan serve
```

Seeded admin account:
- email: `admin@admin.lv`
- password: `password`
- role: `admin`

## Frontend setup (Vue)

```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

Open: `http://localhost:5173`

## API endpoints implemented

Auth:
- `POST /api/register`
- `POST /api/login`
- `POST /api/logout` (auth)

Home:
- `GET /api/home`

Recipes:
- `POST /api/recipes` (auth)
- `GET /api/recipes/{id}`
- `POST /api/recipes/{id}/rate` (auth)
- `POST /api/recipes/{id}/comment` (auth)

Categories:
- `GET /api/categories`

Profile:
- `GET /api/profile` (auth)

Collections:
- `GET /api/collections` (auth)
- `POST /api/collections` (auth)
- `POST /api/collections/{id}/recipes` (auth, owner/admin only)
- `DELETE /api/collections/{id}/recipes/{recipeId}` (auth, owner/admin only)
