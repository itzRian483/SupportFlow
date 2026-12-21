# SupportFlow

**A focused customer support workspace built with Laravel and Vue.**

SupportFlow is a portfolio project for managing customer support tickets in one place. It combines a Laravel JSON API and SQLite persistence with a Vue 3 and TypeScript single-page interface, plus optional AI-generated ticket summaries through Groq.

The project explores full-stack CRUD, typed frontend state, API validation, search and filtering, and the practical integration of a third-party AI service without exposing credentials to the browser.

## The Problem

Support requests often end up spread across inboxes, chat threads, notes, and spreadsheets. That makes it difficult to see what is open, what is being worked on, and what has already been resolved.

SupportFlow provides a small, focused workspace for:

- Recording and organizing customer requests
- Tracking ticket status and priority
- Finding tickets quickly with search and filters
- Getting a quick overview of a ticket with an optional AI-generated summary

It is a local development project, not a production deployment.

## Key Features

- **Dashboard statistics** — live counts for open, in-progress, resolved, and total tickets
- **Ticket management** — create, view, edit, and delete tickets
- **Ticket details** — customer information, category, description, status, priority, and timestamps
- **Search** — find tickets by subject, customer name, or customer email
- **Filters** — filter by status, priority, and category, with active-filter chips and a clear-all action
- **Ticket editing** — update ticket details, including status and priority
- **Validation and feedback** — field-level validation errors, loading states, empty states, and friendly error messages
- **Safe deletion** — confirmation dialog before permanently removing a ticket
- **AI ticket summaries** — generate or regenerate a concise summary on demand, with loading and error states and an “AI-generated — review for accuracy” notice
- **Graceful AI failure handling** — missing configuration, provider errors, rate limits, timeouts, and malformed responses return safe user-facing messages
- **Responsive workspace UI** — dashboard, ticket list, ticket detail, and settings navigation

## Screenshots

> Screenshot placeholders — add final captures before publishing the repository.

| Dashboard | Tickets |
| --- | --- |
| **Placeholder:** add a dashboard screenshot here. | **Placeholder:** add a ticket-list screenshot here. |

| Ticket detail | AI summary |
| --- | --- |
| **Placeholder:** add a ticket-detail screenshot here. | **Placeholder:** add an AI-summary screenshot here. |

## Technology Stack

| Layer | Technology |
| --- | --- |
| Backend | Laravel 13 |
| Language | PHP 8.3+ (developed and tested with PHP 8.4) |
| Frontend | Vue 3 |
| Frontend language | TypeScript |
| Build tool | Vite 7 |
| HTTP client | Axios |
| Styling | Custom CSS with design tokens |
| Database | SQLite via Laravel’s Eloquent ORM |
| AI provider | Groq Chat Completions API |
| Default AI model | `openai/gpt-oss-20b` |
| Backend testing | PHPUnit 12 |
| Code style | Laravel Pint |

## Architecture Overview

SupportFlow is a single Laravel application with a Vue single-page frontend.

```text
Browser
  └── Vue 3 SPA
        ├── Hash-based navigation
        ├── Views and reusable components
        ├── Composables for shared state
        └── Axios API client
              └── Laravel JSON API
                    ├── Request validation
                    ├── Eloquent models
                    ├── SQLite database
                    └── TicketSummaryService
                          └── Groq API
```

### Backend

- Laravel serves the application shell and exposes JSON endpoints under `/api`.
- API controllers validate requests and return consistent JSON responses.
- Eloquent models and migrations define the ticket data model.
- `TicketSummaryService` handles AI prompt construction, provider requests, response validation, and safe error mapping.

### Frontend

- Vue mounts into the Blade shell at `resources/views/welcome.blade.php`.
- Navigation is hash-based (`#/`, `#/tickets`, `#/tickets/{id}`, `#/settings`).
- Views use typed API helpers and shared composables for ticket and dashboard state.
- The UI includes loading, empty, validation, success, and error states.

### API Endpoints

| Method | Endpoint | Purpose |
| --- | --- | --- |
| `GET` | `/api/dashboard/stats` | Ticket counts by status |
| `GET` | `/api/tickets` | List tickets with optional search and filters |
| `POST` | `/api/tickets` | Create a ticket |
| `GET` | `/api/tickets/{ticket}` | View one ticket |
| `PATCH` | `/api/tickets/{ticket}` | Update ticket fields |
| `DELETE` | `/api/tickets/{ticket}` | Delete a ticket |
| `POST` | `/api/tickets/{ticket}/summary` | Generate an AI summary |

The summary endpoint is throttled to five requests per minute per client.

## Prerequisites

- **PHP 8.3 or newer** with the standard Laravel extensions and `pdo_sqlite`
- **Composer 2**
- **Node.js `^20.19.0` or `>=22.12.0`** and npm
- **SQLite** support through PHP; no separate database server is required
- A **Groq API key** only if you want to use AI summaries

For AI summaries, PHP must be able to make outbound HTTPS requests and verify TLS certificates. If HTTPS requests fail locally, configure a valid CA certificate bundle for PHP’s cURL and OpenSSL extensions.

## Local Installation

Clone the repository and move into the project directory:

```bash
git clone https://github.com/itzRian483/SupportFlow.git
cd SupportFlow
```

Install the PHP dependencies:

```bash
composer install
```

Create the local environment file from the example:

```powershell
# Windows PowerShell
Copy-Item .env.example .env
```

```bash
# macOS/Linux
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Install the frontend dependencies:

```bash
npm install
```

## Environment Configuration

SupportFlow uses Laravel’s standard `.env` file. Keep `.env` local and never commit it.

| Variable | Required | Purpose |
| --- | --- | --- |
| `APP_NAME` | Recommended | Application name; use `SupportFlow` |
| `APP_ENV` | Yes | Local environment; `local` |
| `APP_KEY` | Yes | Laravel encryption key, generated with `php artisan key:generate` |
| `APP_DEBUG` | Recommended | `true` for local development |
| `APP_URL` | Recommended | Local URL, for example `http://localhost` |
| `DB_CONNECTION` | Yes | Use `sqlite` |
| `GROQ_API_KEY` | Only for AI summaries | Server-side Groq API key; leave empty if not using AI |
| `GROQ_MODEL` | Optional | Defaults to `openai/gpt-oss-20b` |
| `GROQ_TIMEOUT` | Optional | Request timeout in seconds; defaults to `25` |
| `GROQ_CONNECT_TIMEOUT` | Optional | Connection timeout in seconds; defaults to `5` |
| `GROQ_MAX_DESCRIPTION_CHARACTERS` | Optional | Maximum ticket description length sent to the provider; defaults to `6000` |

The remaining entries in `.env.example` are standard Laravel settings for sessions, caching, queues, mail, Redis, and AWS. They can remain at their defaults for local use. The current application does not require a queue worker or external mail service.

Example AI configuration using placeholders only:

```dotenv
GROQ_API_KEY=your_groq_api_key_here
GROQ_MODEL=openai/gpt-oss-20b
```

If configuration is cached after changing environment values, clear it:

```bash
php artisan config:clear
```

## Database Setup

SupportFlow uses SQLite. The default database path is `database/database.sqlite`.

Create the SQLite file before running migrations:

```powershell
# Windows PowerShell
New-Item database/database.sqlite -ItemType File -Force
```

```bash
# macOS/Linux
touch database/database.sqlite
```

Run the migrations:

```bash
php artisan migrate
```

The migrations create the ticket table and Laravel’s supporting tables. The application starts without demo tickets, so create tickets through the interface after launching it.

## Running the Application

For local development, run the Laravel server and Vite development server in separate terminals from the project root.

Terminal 1:

```bash
php artisan serve
```

Terminal 2:

```bash
npm run dev
```

Open `http://127.0.0.1:8000` in your browser.

To run against built frontend assets instead:

```bash
npm run build
php artisan serve
```

No queue worker is required for the current ticket and AI-summary features.

## Running Tests

Run the Laravel test suite:

```bash
php artisan test
```

Or use the Composer script, which clears Laravel configuration before running the tests:

```bash
composer test
```

Run the frontend type check and production build:

```bash
npm run type-check
npm run build
```

Optional PHP formatting check:

```bash
vendor/bin/pint --test
```

The backend tests use an in-memory SQLite database and fake all Groq HTTP requests. They do not require a real API key or consume provider quota. There is currently no dedicated frontend unit-test suite; TypeScript checking and the production build are used as frontend verification.

## AI Summary Configuration

AI summaries are optional. The rest of the ticket workspace works without a Groq key.

To enable summaries:

1. Create an API key in the Groq console.
2. Add it to your local `.env` file using the placeholder below.
3. Keep the key server-side. Do not expose it through a `VITE_` variable or frontend code.
4. Restart the Laravel server if necessary.

```dotenv
GROQ_API_KEY=your_groq_api_key_here
GROQ_MODEL=openai/gpt-oss-20b
```

### How the Summary Request Works

- Laravel sends the request to Groq from the server, so the API key is never exposed to the browser.
- Only the ticket subject, description, category, priority, and status are sent.
- Customer name and customer email are not included.
- Ticket text is treated as untrusted data. Embedded instructions are not treated as model instructions.
- Descriptions are truncated to the configured character limit before sending.
- The provider must return strict JSON with a single `summary` string.
- Returned summaries are validated before being shown.
- Summaries are not saved to the SQLite database; they are generated on demand.
- The summary endpoint is rate-limited to five requests per minute per client.
- Missing configuration, provider errors, rate limits, timeouts, and malformed responses produce friendly error messages rather than exposing provider details.

AI-generated content can be inaccurate or incomplete. The interface displays an “AI-generated — review for accuracy” notice with every summary.

## Current Limitations

- **No authentication or authorization** — there are no user accounts, roles, or access controls. The application is intended for local use.
- **No deployment configuration** — production hosting, HTTPS termination, monitoring, and hardening are not configured.
- **No pagination** — the ticket list returns all matching tickets.
- **Summaries are not persisted** — each summary is generated on demand and is lost when the ticket view changes or the ticket is updated.
- **Settings are a placeholder** — workspace profile, team members, and notifications are not implemented.
- **No comments, attachments, or activity history** — tickets contain the core fields only.
- **No email ingestion or notifications** — tickets are created manually through the interface.
- **No AI categorization or chatbot** — AI is limited to optional ticket summaries.
- **No real-time updates** — views refresh through user actions and normal API requests.
- **No frontend unit tests** — the current verification is TypeScript checking plus the production build.
- **SQLite is the configured database** — it is suitable for this local project but is not presented as a production-scale database setup.
- **AI summaries require an external service** — network access, a valid Groq key, and working TLS certificate verification are required.

## Future Improvements

- Add authentication, roles, and team assignment
- Add ticket comments, activity history, and attachments
- Add pagination, sorting, and saved filter presets
- Persist AI summaries and provide summary history
- Add email ingestion and notification workflows
- Add automated CI for backend tests, type checking, and builds
- Add browser-level tests for the main ticket workflows
- Add Docker or dev-container setup for repeatable local environments
- Improve accessibility and add final UI screenshots
- Add deployment documentation and production hardening when appropriate

## Notes

- This README intentionally does not include real credentials, private paths, or personal information.
- The repository does not currently contain a confirmed project license file, so no license section is included.
