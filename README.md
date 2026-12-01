# Cold-Chain Alert Engine

**GitHub Repository:** `https://github.com/jugol-kumar/Cold-Chain-Alert-Engine.git` <br/>
**API Documentation:** `https://documenter.getpostman.com/view/14698548/2sBYPwYCgS`
<br/>
**Webhook Texting Tool:** `https://webhook.site/73928bb8-276d-4515-be52-cc89a72897f4`


এটা একটা **API-first backend**। বিভিন্ন কোম্পানি (Tenant) তাদের ফ্রিজ বা cold-storage-এর sensor বসায়। Sensor তাপমাত্রার reading পাঠায়। সিস্টেম reading যাচাই করে কোম্পানির বানানো rule মেলায়, আর rule ভাঙলে কোম্পানির নিজের URL-এ **HMAC-signed webhook** পাঠায়। এক কোম্পানির data অন্য কোম্পানি কোনোভাবেই দেখতে পায় না।

**ব্যবহৃত প্রযুক্তি:** Laravel (PHP 8.4), PostgreSQL 17, Redis (queue), Laravel Sanctum, Docker Compose।

---

## ১. Setup Instructions

### পূর্বশর্ত
- Docker আর Docker Compose
- Git

### ধাপসমূহ

১. Repository clone করে `.env` বানান আর container চালু করুন:
```bash
git clone https://github.com/jugol-kumar/Cold-Chain-Alert-Engine.git
cd cold-chain-alert-engine
composer install
cp .env.example .env
docker compose up -d --build
```

২. `.env`-এর জরুরি মান (Docker-এর ভেতরে database-এর host নাম `database`):
```dotenv
DB_CONNECTION=pgsql
DB_HOST=database
DB_PORT=5432
DB_DATABASE=cold-chain-alert-engine-db
DB_USERNAME=postgres
DB_PASSWORD=your_password

QUEUE_CONNECTION=redis
REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PORT=6379

# Webhook retry-র আগে অপেক্ষার সেকেন্ড (যতগুলো সংখ্যা, ততবার retry)
WEBHOOK_RETRY_DELAYS=30,60,120,240,480
```

৩. Package install, key তৈরি, migration ও seed:
```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```
*(Seeder interactive: tenant-এর নাম, Owner ও Staff-এর তথ্য জিজ্ঞেস করে। শেষে প্রতিটা tenant-এর sensor API key **একবারই** দেখায়। Database-এ থাকে শুধু SHA-256 hash, তাই ওখান থেকেই key কপি করে রাখুন। দুটো tenant বানাতে seeder দুবার চালান।)*

### Project চালানো
API পাওয়া যায় `http://localhost:8080/api` ঠিকানায়। তিনটা আলাদা terminal-এ নিচের process চালু রাখুন:
```bash
docker compose exec app php artisan queue:work redis --queue=readings   # Reading processing ও alert যাচাই
docker compose exec app php artisan queue:work redis --queue=webhooks   # Webhook পাঠানো (আলাদা worker)
docker compose exec app php artisan schedule:work                       # Offline sensor ধরা (প্রতি মিনিটে)
```
*(Artisan সবসময় container-এর ভেতরে চালান। কোড বদলালে worker আবার চালু করুন।)*

---

## ২. Architecture Overview

সিস্টেম দুটো প্রধান পথে চলে: **Sensor পথ** (API key দিয়ে) আর **Dashboard পথ** (Sanctum token দিয়ে)।

```mermaid
flowchart LR
    S[Sensor] -->|POST /api/readings<br/>X-Sensor-Key| API[Ingestion API]
    API -->|Validate + 202 Accepted| Q1[(Queue: readings)]
    Q1 --> W1[ProcessSensorReading]
    W1 -->|insertOrIgnore + lockForUpdate| DB[(PostgreSQL)]
    W1 -->|Alert-এর অবস্থা বদলালে| Q2[(Queue: webhooks)]
    Q2 --> W2[DeliverWebhook]
    W2 -->|HMAC Signed POST| T[Tenant-এর Webhook URL]
    W2 -->|প্রতি attempt-এর log| DB

    U[Owner / Staff] -->|Bearer Token + X-Tenant-ID| D[Dashboard API]
    D -->|Policy via can: middleware| DB

    CRON[Scheduler: প্রতি মিনিটে] -->|চুপ থাকা sensor খোঁজে| DB
    CRON -->|sensor.offline| Q2
```

- **দ্রুত ingestion:** `POST /api/readings` শুধু key আর input যাচাই করে job `readings` queue-তে দেয় এবং সাথে সাথে `202 Accepted` ফেরত দেয়। Alert যাচাই বা webhook request-এর ভেতরে হয় না।
- **আলাদা queue:** Reading processing (`readings`) আর webhook পাঠানো (`webhooks`) আলাদা queue ও worker-এ চলে। কোনো কোম্পানির webhook server ধীর বা বন্ধ থাকলে reading processing আটকায় না। প্রতি endpoint-এ একসাথে request-এর সীমা (`Redis::funnel`, ডিফল্ট ২) থাকায় একটা ধীর endpoint সব worker দখল করতে পারে না।
- **Offline ধরা:** প্রতি মিনিটে `sensors:check-offline` চলে। যে sensor `offline_after_minutes`-এর বেশি চুপ, সেটাকে offline দাগ দিয়ে **প্রতি outage-এ একবারই** `sensor.offline` event পাঠায়। আরেকটা scheduled command `webhooks:redispatch` আটকে থাকা delivery আবার queue-তে দেয়।

---

## ৩. Multi-tenancy Strategy

**একটাই database, একই table, প্রতিটা tenant-এর table-এ `tenant_id` column।**

- **দুই ধরনের authentication:**
  - **Dashboard user (Owner/Staff):** Sanctum token আর header-এ `X-Tenant-ID`। `ResolveTenant` middleware দেখে user ওই tenant-এর সদস্য কি না। Header না থাকলে 400, সদস্য না হলে 404।
  - **Sensor:** header-এ `X-Sensor-Key`। এটা SHA-256 hash করে `tenants.sensor_api_key_hash`-এর সাথে মিলিয়ে tenant বের করা হয়। Tenant আসে শুধু key থেকে, body থেকে কখনো নয়।
- **Global scope:** `BelongsToTenant` trait আর `TenantScope` থাকায় প্রতিটা query-তে নিজে থেকে `WHERE tenant_id = ?` যোগ হয়। Tenant জানা না থাকলে scope data না দিয়ে error দেয়। Create-এর সময় `tenant_id` context থেকে বসে, আর `tenant_id` mass-assignable নয়।
- **Route model binding:** `ResolveTenant` চলে `SubstituteBindings`-এর আগে, তাই `/sensors/{sensor}`-এর খোঁজও scope-এর ভেতর দিয়ে যায়।
- **404, 403 নয়:** অন্য tenant-এর resource চাইলে `404` আসে (`Response::denyAsNotFound()`), যাতে resource-এর অস্তিত্বও বোঝা না যায়।
- **Validation:** সরাসরি database-এ যাওয়া `exists`/`unique` rule scope ধরে না, তাই সেখানে নিজে `where tenant_id = ...` দেওয়া। অন্য tenant-এর sensor-এ rule বানানো যায় না।
- **Queue ও Scheduler:** Job-এ শুধু id আর `tenantId` যায়। `SetTenantContext` job middleware job চলার আগে tenant বসায়, শেষে আগের অবস্থা ফিরিয়ে দেয়। Scheduled command প্রতি tenant-এর কাজ তার নিজের context-এর ভেতরে করে।
- **RBAC (Policy):** Controller-এ কোনো অনুমতির যুক্তি নেই, সব `Policy`-তে আর route-এ `->can(...)` দিয়ে বসানো। **Owner** sensor, alert rule, webhook endpoint আর user manage করতে পারে এবং webhook delivery আবার পাঠাতে পারে। **Staff** শুধু sensor, reading, alert আর delivery log দেখতে পারে। Staff Owner-এর কাজ করতে গেলে `403`।

---

## ৪. How Alert States and Webhook Retries Work

### ক) Alert State (`OK → ALERTING → RESOLVED`)
Alert rule-এর শর্ত: operator (`>` বা `<`), threshold আর `duration_minutes` (0 মানে সাথে সাথে)। সব হিসাব হয় **reading-এর নিজের `timestamp`** ধরে, পৌঁছানোর সময় ধরে নয়।

1. **শুরু:** reading rule ভাঙলে ওই সময় থেকে "খারাপ ধারা" শুরু ধরা হয়, কিন্তু alert হয় না।
2. **ALERTING:** মাঝে কোনো ভালো reading ছাড়া খারাপ ধারা পুরো `duration_minutes` টিকলে alert তৈরি হয় আর **একবারই** `alert.triggered` যায়। এরপর আরও খারাপ reading এলে নতুন alert বা webhook হয় না।
3. **RESOLVED:** rule আর ভাঙে না এমন reading এলে alert বন্ধ হয় (`ended_at` বসে) আর `alert.resolved` যায়।
4. **ইতিহাস:** `alerts` table-এ থাকে শুরুর সময় (`started_at`), শেষের সময় (`ended_at`) আর যে মানে trigger হয়েছে (`trigger_value`)।

**Edge case:**
- **Duplicate:** `UNIQUE(sensor_id, recorded_at)` আর `insertOrIgnore`-এর কারণে একই reading বারবার এলে বাদ যায়।
- **Race condition:** Reading processing একটা transaction-এ, sensor row-তে `lockForUpdate()` দিয়ে চলে। একই sensor-এর job একটার পর একটা চলে। একটা partial unique index (`WHERE ended_at IS NULL`) নিশ্চিত করে এক rule-এর একসাথে একটাই খোলা alert থাকবে।
- **Out-of-order:** দেরিতে আসা reading `recorded_at` অনুযায়ী ঠিক জায়গায় বসে। নতুন reading-এর মান `last_value` বদলায় শুধু তার সময় সবচেয়ে নতুন হলে।
- **Memory:** Rule যাচাইয়ে সব reading memory-তে আনা হয় না। প্রতি ধাপে index-যুক্ত `first()` query।

### খ) Webhook Delivery ও Retry
- **Event আর delivery আগে লেখা (outbox):** Alert-এর অবস্থা বদলালে একই database transaction-এ event আর প্রতিটা উপযুক্ত endpoint-এর delivery row লেখা হয়। Commit হওয়ার পর (`afterCommit`) job queue-তে যায়।
- **HMAC-SHA256 signing:** পাঠানো raw body endpoint-এর secret দিয়ে sign হয়ে `X-Signature` header-এ যায়। সাথে `X-Event-Id` আর `X-Timestamp`।
- **৫ সেকেন্ড timeout ও exponential backoff:** `2xx` না এলে বা ৫ সেকেন্ডে সাড়া না পেলে ৩০, ৬০, ১২০, ২৪০, ৪৮০ সেকেন্ড পরপর আরও **৫ বার retry** হয় (মোট ৬ attempt)। এরপর delivery `failed`।
- **Idempotency:** প্রতিটা retry-তে একই `X-Event-Id` (`evt_...`) যায়, তাই receiver duplicate বাদ দিতে পারে।
- **Delivery log ও resend:** প্রতিটা attempt-এর event id, endpoint, status, response code, attempt নম্বর আর পরের retry-র সময় `webhook_delivery_attempts` table-এ থাকে। Owner `POST /api/webhook-deliveries/{id}/resend` দিয়ে আবার পাঠাতে পারে।
- **Secret সুরক্ষা:** Webhook secret encrypted অবস্থায় রাখা হয়, কোনো API response বা log-এ ফেরত যায় না।
