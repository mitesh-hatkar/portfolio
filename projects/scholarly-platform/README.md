# Scholarly Services Platform

> A clean-room demonstration of a multi-tenant academic services SaaS platform with order management, add-on pricing, partner management, and KYC workflows.

## Architecture

```
src/
  api/
    app/
      Http/Controllers/     — REST API controllers
      Models/                — Eloquent models
      Services/              — Business logic services
      Events/                — Domain events
      Jobs/                  — Async queue jobs
    config/                  — Application configuration
    routes/                  — API route definitions
  web/
    src/
      components/            — Vue.js UI components
      pages/                 — Page-level views
      services/              — API client layer
```

## Key Features

1. **Order Lifecycle** — Create, price, pay, deliver, archive
2. **Add-on Pricing Engine** — Partner-configurable add-on rules
3. **Sub-Partner Management** — Multi-level partner hierarchy with prospect pipeline
4. **KYC Workflow** — Document-based verification state machine
5. **File Lifecycle** — Automated archival and deletion policies

## Running

```bash
# API (Laravel)
cd src/api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve

# Web (Vue.js)
cd src/web
npm install
npm run dev
```

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/orders` | Create a new order |
| GET | `/api/v1/orders/{id}` | Get order details |
| POST | `/api/v1/orders/{id}/addons` | Add add-ons to order |
| POST | `/api/v1/orders/{id}/submit` | Submit order for processing |
| GET | `/api/v1/partners/{id}/subpartners` | List sub-partners |
| POST | `/api/v1/partners/{id}/subpartners` | Register sub-partner |
| POST | `/api/v1/kyc/submit` | Submit KYC documents |
| GET | `/api/v1/kyc/{userId}/status` | Check KYC status |
