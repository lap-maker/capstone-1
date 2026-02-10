# Fish Storage Automation

A simple CRUD system for managing batches in an automated fish drying facility. The stack includes:

- **Laravel 12** (PHP 8.2) for the RESTful API
- **MySQL 8** for persistence
- **Angular 17 + Bootstrap 5** for the web UI
- **Docker Compose** for local development orchestration

## Prerequisites

- Docker Desktop (or a compatible Docker + Compose installation)
- Node.js 18+ and npm (only required for running the Angular app outside Docker)

## Quick Start

```bash
# from the project root
docker compose up --build
```

Services:

- API: http://localhost:8000
- Frontend: http://localhost:4200
- MySQL: exposed on port `3307` (credentials in `.env.example`)

The backend container automatically generates an `.env`, runs migrations, seeds starter data, and keeps the schema up to date at boot.

## Useful Commands

```bash
# Run Laravel feature tests
docker compose run --rm backend php artisan test

# Run Angular unit tests
docker compose run --rm frontend npm test

# Tear everything down
docker compose down --volumes
```

## Directory Layout

- `backend/` – Laravel application and API source
- `frontend/` – Angular single page application
- `docker-compose.yml` – Service definitions wired for local use

## Environment Notes

- `backend/.env.example` contains sane defaults. When the container boots it copies this to `.env` and sets the `APP_KEY`.
- The Angular app swaps its API base URL via build configurations:
  - Local dev (`npm start`): `http://localhost:8000/api`
  - Docker build: `http://backend/api`

## Next Steps

- Add device telemetry ingestion endpoints as needed.
- Extend the Angular UI with charts or alerting.
- Wire the API into your authentication/authorization strategy if you deploy beyond local usage.
