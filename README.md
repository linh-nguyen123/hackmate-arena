# HackMate Arena

![React 19](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![MySQL 8.4](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)

**HackMate Arena** is a two-player cooperative hackathon web game (**Frontend** & **Backend**) blending Escape Room mechanics with a Boss Raid finale. Under a shared **10-minute** server-authoritative countdown, both players exchange asymmetric intelligence across screens to breach **4 sequential security layers** and defeat the **Gatekeeper Phantom (`100 HP`)**.

---

## Key Features

- **Asymmetric Information Architecture:** Challenges assigned to one branch can only be solved using diagnostic tools and clues (`held_intel`) surfaced exclusively on the partner's terminal (`Log Inspector`, `Cipher Workbench`, `Matrix Table`). Sensitive fields (`correct_answer` and `intel_map`) are strictly excluded from JSON responses via Laravel's `#[Hidden]` attribute on the `Challenge` model.
- **4-Stage Sequential Progression & Dual-Key Boss Raid:** Teams advance sequentially through **Stage 1 (FE) → Stage 2 (BE) → Stage 3 (FE) → Stage 4 (Dual-Key Boss)**, where both roles must independently decrypt and lock their respective key shards. Each session randomly loads 1 of **6 operational scenarios** (`OP-FIREWALL`, `OP-TOKENSTORM`, `OP-DEADLOCK`, `OP-CACHEPOISON`, `OP-GATEWAY`, `OP-SHADOWDNS`), totaling 24 seeded challenges.
- **Server-Authoritative Timer & Penalty System:** Synchronized against the server's `ends_at` timestamp every `1.5s`. Incorrect submissions deduct `-30s` from the shared clock, while unlocking a tactical hint deducts `-15s`.
- **In-Game Coordination & Leaderboard:** Integrated room chat, Quick Ping alerts, and a live system event log keep teams aligned during matches. Victorious teams are recorded on the persistent **Top 20 Leaderboard**.

---

## Tech Stack

| Layer | Technologies |
| --- | --- |
| **Frontend** | React 19, Vite 8, React Router 7, Tailwind CSS 4, Axios, Lucide React |
| **Backend** | Laravel 13 (PHP 8.3+), Laravel Sanctum 4 (Bearer Token auth), 3 Controllers / 12 REST API endpoints |
| **Database** | MySQL 8.4 for local dev (PostgreSQL supported in production); 6 core domain tables (`users`, `challenges`, `rooms`, `room_members`, `room_challenge_states`, `room_messages`) |
| **Tooling & QA** | Docker Compose / Laragon (Windows), PHPUnit 12, Laravel Pint, Oxlint |

---

## Project Structure

```text
hackathon-platform/
├─ client/               # React 19 + Vite SPA (dev port 5173, Vercel config)
├─ server/               # Laravel 13 REST API (dev port 5000, Dockerfile)
├─ scripts/              # Cross-platform startup scripts (Windows/Linux/macOS) & init-db.sql
├─ docs/                 # Architecture, ERD, flow map, and tech stack documentation
├─ docker-compose.yml    # MySQL 8.4 container configuration
└─ package.json          # Root workspace scripts: dev, db:start, db:stop, db:status
```

### Additional Documentation

- [Entity-Relationship Diagram (ERD)](./docs/ERD.md)
- [Gameplay & System Flow Map](./docs/FLOW_MAP.md)
- [Implementation Guide](./docs/IMPLEMENTATION.md)
- [Tech Stack Reference](./docs/tech-stack.md)

---

## API Overview

All protected routes require a Laravel Sanctum Bearer token (`Authorization: Bearer <token>`).

| Access | Method | Endpoint | Description |
| --- | --- | --- | --- |
| Public | `POST` | `/api/register` | Register a new player account |
| Public | `POST` | `/api/login` | Authenticate and issue a Sanctum token |
| Public | `GET` | `/api/leaderboard` | Fetch the Top 20 winning teams |
| Auth | `POST` | `/api/logout` | Revoke the current access token |
| Auth | `GET` | `/api/me` | Retrieve the authenticated user profile |
| Auth | `POST` | `/api/rooms` | Create a new co-op room as host |
| Auth | `POST` | `/api/rooms/join` | Join an existing room by code |
| Auth | `POST` | `/api/rooms/{code}/start` | Start the match and initialize the 10-minute timer |
| Auth | `GET` | `/api/rooms/{code}/state` | Poll room state, timer, boss HP, intel, and messages |
| Auth | `POST` | `/api/rooms/{code}/messages` | Send a room chat message or Quick Ping |
| Auth | `POST` | `/api/rooms/{code}/challenges/{challenge}/submit` | Submit an answer for a stage or boss shard |
| Auth | `POST` | `/api/rooms/{code}/challenges/{challenge}/hint` | Unlock a tactical hint (`-15s` penalty) |

---

## Getting Started

### Prerequisites

- **PHP 8.3+** (with `pdo_mysql` extension) and **Composer 2.10+**
- **Node.js 20+** and **npm**
- **MySQL 8.4** (via Docker Compose on Linux/macOS, or Laragon on Windows)

### 1. Clone the Repository & Configure the Backend

```bash
git clone https://github.com/linh-nguyen123/hackmate-arena.git
cd hackmate-arena/server

composer install
cp .env.example .env
php artisan key:generate
```

Update the MySQL connection settings in `server/.env`. If you use the default `scripts/init-db.sql` bootstrap script for local development, configure:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hackmate
DB_USERNAME=hackmate
DB_PASSWORD=hackmate123
```

### 2. Install & Configure the Frontend

```bash
cd ../client
npm install
cp .env.example .env
```

> `client/.env.example` is preconfigured with `VITE_API_URL=/api` and `VITE_API_PROXY_TARGET=http://127.0.0.1:5000` for the Vite development proxy.

### 3. Start the Database, Seed Data & Launch Services

#### Option A — Quick Start from the Repository Root

```bash
cd ..
npm run db:start

# Run migrations and seed demo data (4 users, 6 scenarios / 24 challenges, 2 sample leaderboard rooms)
cd server
php artisan migrate:fresh --seed

# Return to the root directory and start both API (:5000) and SPA (:5173)
cd ..
npm run dev
```

#### Option B — Manual Startup (Separate Terminals)

```bash
# Terminal 1: Laravel API (http://127.0.0.1:5000)
cd server
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=5000

# Terminal 2: React SPA (http://localhost:5173)
cd client
npm run dev
```

### Local Service Endpoints

| Service | Address |
| --- | --- |
| **Frontend (SPA)** | `http://localhost:5173` |
| **Backend API** | `http://127.0.0.1:5000/api` |
| **Health Check** | `http://127.0.0.1:5000/up` |
| **MySQL** | `127.0.0.1:3306` (`hackmate` / `hackmate_testing`) |

---

## Demo Accounts & Co-op Testing

Authentication tokens are stored per browser tab via `sessionStorage`, allowing you to test the full two-player cooperative workflow using **two standard browser tabs** at `http://localhost:5173`:

| Email | Password | Suggested Role |
| --- | --- | --- |
| `fe@hackmate.vn` | `password` | Player 1 — Room Host (**Frontend**) |
| `be@hackmate.vn` | `password` | Player 2 — Teammate (**Backend**) |

---

## Build, Lint & Test

```bash
# Frontend: Static analysis & production bundle
cd client
npm run lint
npm run build

# Backend: Feature/unit test suite & code style check
cd ../server
php artisan test --compact
vendor/bin/pint --test
```

---

## Deployment Notes

- **Frontend (Vercel):** Configured via `client/vercel.json`. Set `VITE_API_URL` to your deployed backend API URL (e.g., `https://your-backend.onrender.com/api`).
- **Backend (Render / Docker):** Containerized via `server/Dockerfile`. For production PostgreSQL and cross-domain HTTPS deployments, set `DB_CONNECTION=pgsql`, `DB_URL`, `FRONTEND_URL`, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_SECURE_COOKIE=true`, and `SESSION_SAME_SITE=none` (see `server/.env.example` for details).
