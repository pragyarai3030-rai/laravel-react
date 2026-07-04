# RealWorld Backend (Laravel + PostgreSQL)

This is the API backend (Conduit / RealWorld spec) built with Laravel 11 and Sanctum,
using PostgreSQL as the database.

## ⚠️ IMPORTANT — first-time setup

This zip contains all the **application source code** (models, controllers, migrations,
routes, config) but NOT the `vendor/` folder, because that must be generated on your
machine via Composer (it can't be shipped in a zip reliably / has OS-specific binaries).

## Setup steps

1. Install dependencies:
   ```bash
   composer install
   ```

2. Copy env file and generate app key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Edit `.env` and set your PostgreSQL credentials:
   ```
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=realworld
   DB_USERNAME=postgres
   DB_PASSWORD=your_password_here
   ```

4. Create the database in Postgres:
   ```sql
   CREATE DATABASE realworld;
   ```

5. Run migrations:
   ```bash
   php artisan migrate
   ```

6. Start the server:
   ```bash
   php artisan serve
   ```
   API will run at `http://localhost:8000/api`

## Notes
- Auth uses Sanctum personal access tokens with header format `Authorization: Token <token>`
  (matches RealWorld/Conduit frontend spec — NOT the default `Bearer` format).
- CORS is configured for `http://localhost:5173` (Vite dev server) in `config/cors.php` / `.env` (`FRONTEND_URL`).
- Full API spec: https://realworld-docs.netlify.app/specifications/backend/endpoints/
