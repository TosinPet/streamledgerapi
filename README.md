# Stream Ledger API

A Laravel 12-based API for managing user wallets and transactions. The API supports user registration, login, transaction creation (credit/debit), transaction export, and wallet balance management.  

---

## Table of Contents

1. [Setup & Installation](#setup--installation)  
2. [Environment Configuration](#environment-configuration)  
3. [Database & Migrations](#database--migrations)  
4. [Design Choices & Trade-offs](#design-choices--trade-offs)  
5. [API Endpoints](#api-endpoints)  
6. [Kafka Event Streaming](#kafka-event-streaming)  
7. [Transaction Export Job](#transaction-export-job)  
8. [Testing](#testing)  
9. [Postman Collection](#postman-collection)  

---

## Setup & Installation

1. Clone the repository:

```bash
git clone <repo_url>
cd streamledger_api
````

2. Install dependencies:

```bash
composer install
npm install
```

3. Copy the environment file and set your configuration:

```bash
cp .env.example .env
php artisan key:generate
```

4. Configure `.env` with your database credentials:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=streamledgerapi
DB_USERNAME=postgres
DB_PASSWORD=123456
```

5. Run migrations and seeders:

```bash
php artisan migrate --seed
```

6. Serve the application:

```bash
php artisan serve
```

Your API should now be accessible at `http://127.0.0.1:8000`.

---

## Environment Configuration

Make sure your `.env` includes:

```dotenv
APP_NAME="Stream Ledger API"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
```

---

## Database & Migrations

The application uses PostgreSQL. Ensure your database exists before running:

```bash
php artisan migrate:fresh
```

This will reset all tables. The key models are:

* **User**: stores user information and reference ID (`ref`).
* **Wallet**: linked to a user, tracks balance.
* **Transaction**: logs credit/debit entries with balance snapshots.

---

## Design Choices & Trade-offs

* **Sanctum Authentication**: Token-based authentication for API requests.
* **Action Classes**: `CreateTransaction` encapsulates business logic for transactions.
* **Factories & Testing**: User, Wallet, and Transaction factories enable fast PEST testing.

**Trade-offs**:

* Kafka integration was considered for real-time event streaming but required `ext-rdkafka` which caused version and dependency issues.
* Transactions export is queued to avoid blocking API requests.

---

## API Endpoints

| Endpoint               | Method | Description                             |
| ---------------------- | ------ | --------------------------------------- |
| `/register`            | POST   | Register a new user                     |
| `/login`               | POST   | Login and get access token              |


All authenticated API routes are versioned under `/api/v1` and require a valid Sanctum token:

| Endpoint               | Method | Description                             |
| ---------------------- | ------ | --------------------------------------- |
| `/wallet`              | GET    | Retrieve wallet balance                  |
| `/transactions`        | GET    | List user transactions                   |
| `/transactions`        | POST   | Create a transaction (credit/debit)     |
| `/transactions/export` | POST   | Export transactions to Excel (queued)   |

**Notes**:  
- All routes above require `Authorization: Bearer {token}` in the request header.  
- Missing or expired tokens will return:

```json
{
  "message": "Unauthenticated: Missing or invalid token."
}

**Response Example – Wallet**:

```json
{
  "user": {
    "id": 1,
    "first_name": "Jane",
    "last_name": "Doe",
    "email": "jane@example.com"
  },
  "balance": 150.0
}
```

---

## Kafka Event Streaming

* **Purpose**: On every transaction, the service should produce a Kafka message containing transaction data (`user_id`, `entry`, `amount`, `balance`, `timestamp`) to a `transactions` topic.

### Kafka Integration Challenges

The project uses the `mateusjunges/laravel-kafka` package to produce transaction messages to a Kafka topic (`transactions`). However, there are several challenges with local setup:

- **Dependency Requirement:** The package requires the PHP extension `ext-rdkafka ^6.0`, which wraps the native `librdkafka` library.
- **Setup Complexity:** Installing `librdkafka` and `ext-rdkafka` can be difficult on Windows, XAMPP, or Docker due to OS-level dependencies and version compatibility issues.
- **PHP Version Conflicts:** Some binaries may not be compatible with PHP 8.2, causing Composer installation errors.
- **Current Implementation:** Kafka is not fully integrated in this environment. Instead, transaction events are logged locally to Laravel’s log files. Once the extension is installed, jobs would asynchronously push messages to the Kafka topic.

**Note:** Logging serves as a practical fallback while full Kafka integration is limited by the above constraints.


---

## Transaction Export Job

* Exports user transactions to Excel using `Maatwebsite\Excel`.
* Runs as a queued job: `ExportTransactionsJob`.
* Workflow:

  1. Job receives `User` instance.
  2. Generates Excel file: `exports/transactions_user_{id}.xlsx`.
  3. Stores file locally (disk: `public`).
  4. Sends notification email with download URL.
* Log file (`storage/logs/laravel.log`) will contain debug info for the export URL.

---

## Testing

* **PEST** is used for feature tests.
* Use `RefreshDatabase` trait to reset DB between tests.
* Example command to run tests:

```bash
php artisan test
# or
vendor/bin/pest
```

* Tests include:

  * `Auth`: register & login
  * `Wallet`: show balance
  * `Transaction`: create credit/debit, pagination, insufficient funds
  * `TransactionExport`: ensures job dispatch

---

## Postman Collection

You can explore the API using the Postman collection:

* **Collection URL**: [Open in Postman](https://documenter.getpostman.com/view/19396003/2sB3QDwDR3)

### Import Instructions

1. Open Postman.
2. Click `Import` → `Link`.
3. Paste the collection URL above.
4. Click `Continue` → `Import`.

---

## Notes & Tips

* **Sanctum Authentication**: Missing or expired token will return:

```json
{
  "message": "Unauthenticated: Missing or invalid token."
}
```

---

## License

MIT License © Peter Adeniyi
```
