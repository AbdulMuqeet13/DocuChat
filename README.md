# DocuChat

An AI assistant that answers questions from a company's own documents, with citations, and can be embedded on any website with a single script tag. Built as a white-label demo: the same app can be re-skinned and run for many client businesses.

- **Multi-workspace:** one workspace per business (e.g. a law firm, a clinic). One account can run many clients.
- **Document ingestion:** PDF, DOCX, TXT, MD and web pages, processed in the background into overlapping passages with embeddings.
- **Grounded chat:** answers only from the workspace's documents, cites document and page, says when it doesn't know, and streams the answer live.
- **Embeddable widget:** a branded chat bubble for any website, locked to allowed domains.
- **Insights:** conversation log, unanswered questions (content gaps), most-asked topics, feedback, and an AI cost dashboard.
- **Demo-safe:** rate limits, upload caps, a daily AI spend cap, one-click sandboxes and a nightly reset.

**Stack:** Laravel 13, Inertia.js v3 + React 19 + TypeScript, Tailwind CSS v4, MySQL 8, Laravel queues (database driver), Fortify auth, Pest.

---

## Contents

1. [Quick start (local)](#quick-start-local)
2. [Environment variables](#environment-variables)
3. [Switching AI providers](#switching-ai-providers)
4. [Cost notes](#cost-notes)
5. [Demo mode](#demo-mode)
6. [White-labeling](#white-labeling)
7. [Embedding the widget](#embedding-the-widget)
8. [How it works](#how-it-works)
9. [Testing](#testing)
10. [Deploying to a small VPS](#deploying-to-a-small-vps)
11. [Troubleshooting](#troubleshooting)

---

## Quick start (local)

Requirements: PHP 8.4 (with `pdo_mysql`, `mbstring`, `xml`, `zip`, `curl`, `gd` or `imagick`), Composer, Node 22+, MySQL 8 (SQLite also works for local development).

```bash
git clone <your-repo> docuchat && cd docuchat
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database and user:

```sql
CREATE DATABASE docuchat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'docuchat'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL ON docuchat.* TO 'docuchat'@'localhost';
```

Set `DB_*`, `ANTHROPIC_API_KEY` and `OPENAI_API_KEY` in `.env`, then:

```bash
php artisan ai:check            # verifies both AI providers with one tiny request each
php artisan migrate --seed      # admin account + two fictional sample workspaces
php artisan storage:link
composer run dev                # web server, queue worker, scheduler, logs and Vite
```

Open the `APP_URL` (default `http://localhost:8000`) and log in as `admin@example.com` / `password` (change these via `ADMIN_*` before seeding anywhere public).

> `composer run dev` starts the server with `--no-reload` so `PHP_CLI_SERVER_WORKERS=4` takes effect. Each streaming answer holds one PHP worker while it runs, so a single-worker server would freeze the app during answers.

---

## Environment variables

Everything below is in `.env.example`. Defaults are shown.

### Application

| Variable                 | Default                 | Purpose                                                                                                  |
| ------------------------ | ----------------------- | -------------------------------------------------------------------------------------------------------- |
| `APP_URL`                | `http://localhost:8000` | Public URL. Also used for the widget script URL and as the always-allowed widget host (for the preview). |
| `DB_CONNECTION`, `DB_*`  | `mysql`                 | Database connection.                                                                                     |
| `QUEUE_CONNECTION`       | `database`              | All AI calls and file processing run on the queue.                                                       |
| `PHP_CLI_SERVER_WORKERS` | `4`                     | Local dev server workers (streaming needs more than one).                                                |

### AI

| Variable                                      | Default                     | Purpose                                                                                                                |
| --------------------------------------------- | --------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| `AI_PROVIDER`                                 | `anthropic`                 | Chat and structured output provider: `anthropic` or `openai`.                                                          |
| `AI_MODEL`                                    | `claude-opus-5-5`           | Chat model. Never hardcoded; always read from here.                                                                    |
| `AI_EMBEDDING_PROVIDER`                       | `openai`                    | Embeddings provider (Anthropic has no embeddings API).                                                                 |
| `AI_EMBEDDING_MODEL`                          | `text-embedding-3-small`    | Embedding model.                                                                                                       |
| `AI_MAX_OUTPUT_TOKENS`                        | `16000`                     | Default output cap per call.                                                                                           |
| `AI_TIMEOUT`                                  | `60`                        | Seconds per request (streams get double).                                                                              |
| `AI_RETRIES`                                  | `3`                         | Retries for rate limits, overloads, timeouts and 5xx, with exponential backoff and `retry-after` support.              |
| `AI_RETRY_BASE_DELAY_MS`                      | `1000`                      | Backoff base delay.                                                                                                    |
| `ANTHROPIC_API_KEY`                           | —                           | Anthropic key.                                                                                                         |
| `ANTHROPIC_EFFORT`                            | `low`                       | `low`, `medium`, `high`, `xhigh`, `max`, or empty for the model default. Lower is cheaper and faster.                  |
| `ANTHROPIC_REFUSAL_FALLBACK`                  | `true`                      | Server-side retry on a fallback model when a request is declined. Supported on Opus/Sonnet; **set `false` for Haiku**. |
| `ANTHROPIC_BASE_URL`, `ANTHROPIC_API_VERSION` | API defaults                | Override only if you proxy the API.                                                                                    |
| `OPENAI_API_KEY`                              | —                           | OpenAI key.                                                                                                            |
| `OPENAI_BASE_URL`                             | `https://api.openai.com/v1` | Any OpenAI-compatible endpoint.                                                                                        |

Model prices for cost estimates live in `config/ai.php` under `pricing` (USD per million tokens). **Add any model you configure**; unknown models are logged at $0 with a warning.

### Documents and chat

| Variable                                                       | Default        | Purpose                                                                                                                                                 |
| -------------------------------------------------------------- | -------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `DOCUMENT_CHUNK_SIZE_TOKENS`                                   | `800`          | Passage size (approximate tokens).                                                                                                                      |
| `DOCUMENT_CHUNK_OVERLAP_TOKENS`                                | `100`          | Overlap carried into the next passage.                                                                                                                  |
| `DOCUMENT_EMBEDDING_BATCH_SIZE`                                | `64`           | Passages per embeddings request.                                                                                                                        |
| `DOCUMENT_MAX_FILE_SIZE_KB`                                    | `20480`        | Upload limit outside demo mode. PHP and Nginx limits must allow it too.                                                                                 |
| `DOCUMENT_WEB_IMPORT_MAX_BYTES`, `DOCUMENT_WEB_IMPORT_TIMEOUT` | 5 MB, 15 s     | Web page import limits.                                                                                                                                 |
| `CHAT_TOP_K`                                                   | `5`            | Passages given to the model per question.                                                                                                               |
| `CHAT_MIN_SIMILARITY`                                          | `0.30`         | Minimum cosine similarity for a passage to count. Below it, the question is marked unanswered without calling the chat model. Tune per embedding model. |
| `CHAT_HISTORY_MESSAGES`                                        | `6`            | Earlier messages sent for follow-up questions.                                                                                                          |
| `CHAT_MAX_QUESTION_LENGTH`, `CHAT_MAX_ANSWER_TOKENS`           | `1000`, `4000` | Input and output caps.                                                                                                                                  |
| `CHAT_STREAM_TIMEOUT`                                          | `120`          | Seconds a browser waits for a queued answer.                                                                                                            |

### Widget

| Variable                                 | Default | Purpose                                       |
| ---------------------------------------- | ------- | --------------------------------------------- |
| `WIDGET_MESSAGES_PER_IP_PER_MINUTE`      | `10`    | Public widget rate limit (outside demo mode). |
| `WIDGET_MESSAGES_PER_WORKSPACE_PER_HOUR` | `500`   | Cap per client website.                       |

### Branding and admin

| Variable                                                   | Default                          | Purpose                                       |
| ---------------------------------------------------------- | -------------------------------- | --------------------------------------------- |
| `BRAND_NAME`, `BRAND_PRIMARY_COLOR`, `BRAND_SUPPORT_EMAIL` | `DocuChat`, `#4f46e5`            | Used until an admin saves branding in the UI. |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`              | `admin@example.com` / `password` | Account created by the seeder.                |

### Demo mode

| Variable                               | Default | Purpose                                                                                              |
| -------------------------------------- | ------- | ---------------------------------------------------------------------------------------------------- |
| `DEMO_MODE`                            | `false` | Turns on every protection below.                                                                     |
| `DEMO_DAILY_SPEND_CAP_USD`             | `3.00`  | Global daily AI budget, from the usage log. When reached, AI features pause with a friendly message. |
| `DEMO_CHAT_MESSAGES_PER_HOUR`          | `30`    | Per user.                                                                                            |
| `DEMO_REQUESTS_PER_IP_PER_HOUR`        | `60`    | Chat questions per IP.                                                                               |
| `DEMO_WIDGET_MESSAGES_PER_IP_PER_HOUR` | `20`    | Widget questions per IP.                                                                             |
| `DEMO_MAX_WORKSPACES_PER_USER`         | `3`     |                                                                                                      |
| `DEMO_MAX_DOCUMENTS_PER_WORKSPACE`     | `10`    |                                                                                                      |
| `DEMO_MAX_FILE_SIZE_KB`                | `10240` |                                                                                                      |
| `DEMO_DOCUMENT_UPLOADS_PER_HOUR`       | `20`    | Each upload costs embedding tokens.                                                                  |
| `DEMO_SESSIONS_PER_IP_PER_HOUR`        | `5`     | "Try the live demo" sandboxes.                                                                       |
| `DEMO_RESET_TIME`                      | `03:00` | Nightly `demo:reset` time (server timezone).                                                         |

---

## Switching AI providers

The app talks to AI only through `App\Services\AI\AiClient`, resolved by `AiManager`. Drivers exist for Anthropic (Messages API) and OpenAI (Chat Completions and Embeddings), both using Laravel's HTTP client.

**Claude for chat, OpenAI for embeddings (default):**

```dotenv
AI_PROVIDER=anthropic
AI_MODEL=claude-opus-5-5
AI_EMBEDDING_PROVIDER=openai
AI_EMBEDDING_MODEL=text-embedding-3-small
```

**Everything on OpenAI:**

```dotenv
AI_PROVIDER=openai
AI_MODEL=<your OpenAI chat model>
ANTHROPIC_REFUSAL_FALLBACK=false
```

Then:

1. Add the chat model's price to `config/ai.php` → `pricing`.
2. `php artisan config:clear && php artisan ai:check`.

**Changing the embedding model** makes existing vectors incompatible (retrieval only searches passages embedded with the current model). Re-process documents with the **Retry** action, or run `php artisan demo:reset --force` for the sample data.

**Adding another provider:** implement `AiClient` in `app/Services/AI/Drivers`, add a `match` arm in `AiManager::driver()` and a config block under `providers`. Logging, cost estimates, the spend cap and retries come for free through `MeteredAiClient` and `ProviderHttp`.

**Swapping the vector store:** passages are stored and searched through `App\Services\VectorStore\VectorStore`. The default `MysqlJsonVectorStore` keeps normalized vectors as JSON and ranks them with a dot product in PHP, which is fine for thousands of passages per workspace. For more, bind the interface to a pgvector/Qdrant/Pinecone implementation in `AppServiceProvider`.

---

## Cost notes

Every AI call is logged in `ai_usage_logs` with tokens, estimated cost, duration and status. Admins see totals, cost per day, cost per feature and per model under **AI usage**.

Rough per-unit costs with the defaults (estimates; check current provider pricing):

| Action                                                               | Typical tokens    | Claude Opus 5.5 ($4 / $20 per M) | Claude Haiku 5.5 ($0.10 / $0.50 per M) |
| -------------------------------------------------------------------- | ----------------- | -------------------------------- | -------------------------------------- |
| One chat answer (5 passages + history)                               | ~5k in, ~0.5k out | ~$0.03                           | ~$0.001                                |
| Topic labeling (40 questions in one call)                            | ~2k in, ~1k out   | ~$0.03                           | ~$0.001                                |
| Embedding a 50-page document (`text-embedding-3-small`, $0.02 per M) | ~35k              | ~$0.0007                         | —                                      |

What this means in practice:

- **Questions dominate the bill.** Embeddings are close to free.
- A **$3/day cap** buys roughly 100 Opus answers or 2,500+ Haiku answers per day.
- **Unanswerable questions are cheap:** if no passage clears `CHAT_MIN_SIMILARITY`, no chat call is made.
- `ANTHROPIC_EFFORT=low` keeps answers short and fast, which suits a support assistant. Raise it if answers feel shallow.
- For a public demo, `AI_MODEL=claude-haiku-5-5` (with `ANTHROPIC_REFUSAL_FALLBACK=false`) is the cheapest good option. Opus 5.5 gives the best answers.
- **Sample data costs $0 after the first run:** embeddings for the sample documents are cached in `database/seeders/data/embeddings.json`. Commit that file after the first `demo:reset` with real keys.
- **Hosting:** a 2 vCPU / 2–4 GB VPS ($6–20/month) is plenty for a demo.

---

## Demo mode

Set `DEMO_MODE=true` for a public demo.

- **"Try the live demo"** (landing and login pages) creates a throwaway sandbox account with a private copy of both sample workspaces, documents and conversation history included. No AI calls are needed to create it.
- **Anyone who registers** in demo mode also gets private copies, and is marked as a sandbox.
- **Branding edits by non-admins** are a per-session preview. A prospect can re-skin the app with their own name, logo and color without affecting other visitors.
- **Limits and the daily spend cap** apply (see the table above). A banner explains the rules and announces when AI is paused for the day.
- **`php artisan demo:reset`** deletes every non-admin account with its workspaces and files, clears branding previews, prunes usage logs older than 90 days, and rebuilds the sample workspaces from `database/seeders/data/`. It is scheduled daily at `DEMO_RESET_TIME` and keeps admin accounts and their own workspaces.

The sample businesses (**Northwind Legal** and **Bluepeak Clinic**) are entirely fictional. Their documents, conversations, names, addresses and phone numbers were written for this demo. Edit them in `database/seeders/data/<sample>/`, then run `php artisan demo:reset --force`.

---

## White-labeling

There are two levels of branding:

- **App brand** (**Branding**, admin only): name, logo, primary color and support email. Used everywhere: titles, sidebar, buttons, login, landing, error pages and the widget's "Powered by". Text on brand-colored surfaces automatically switches between black and white for contrast.
- **Workspace brand** (**Workspace → Settings**): business name, logo, color, assistant name and welcome message. Used by the chat console and that workspace's website widget.

To re-skin for a new client deployment, set the `BRAND_*` defaults in `.env` or save them in the UI. No code changes are needed.

---

## Embedding the widget

1. Open **Workspace → Widget** and copy the snippet:

    ```html
    <script
        src="https://your-app.example/widget.js"
        data-key="ws_..."
        async
    ></script>
    ```

2. Add the website under **Allowed websites**, one per line. `example.com` also covers `www.example.com`, and `*.example.com` covers all subdomains. The app's own domain is always allowed, so **Preview on a sample website** works out of the box.

How the widget is built:

- It is a self-contained script of about 6 KB gzipped, rendering inside a Shadow DOM, so host-page CSS can't break it and it adds no global variables.
- It talks to a cookie-less public API under `/widget/v1/{key}`.
- Each visitor gets a random id in `localStorage`, so their conversation is restored on their next visit.
- Streaming and feedback require a signed per-visitor token.
- The domain check stops other websites from embedding your key. Non-browser scripts can fake an origin, so the rate limits and spend cap are what protect your budget.
- `/widget.js` is served from the production build. Run `npm run build` after changing `resources/js/widget/`.

---

## How it works

```
Upload / URL ─▶ ProcessDocument job ─▶ extract (smalot/pdfparser, phpoffice/phpword, HTML→text)
                (queue: documents)       ─▶ clean ─▶ chunk (800/100 tokens, page numbers kept)
                                         ─▶ embed in batches ─▶ VectorStore

Question ─▶ SendChatMessage ─▶ GenerateAnswer job (queue: default)
                                 ├─ embed question (+ previous question for follow-ups)
                                 ├─ VectorStore search, top-k above CHAT_MIN_SIMILARITY
                                 │    └─ nothing relevant → "I don't know" reply, no chat call
                                 ├─ grounded prompt (answer only from passages, cite [n])
                                 ├─ stream tokens ─▶ cache buffer ─▶ SSE endpoint ─▶ browser / widget
                                 └─ save answer + citations; [[NO_ANSWER]] marker → unanswered

Scheduler ─▶ insights:label-topics (every 10 min, queue: low) ─▶ structured-output topic labels
          └─ demo:reset (nightly, demo mode only)
```

- **Unanswered detection has two layers:** no passage above the similarity threshold (no AI cost), or the model's hidden `[[NO_ANSWER]]` marker, which is stripped while streaming.
- **Every AI call** goes through `MeteredAiClient`: spend-cap check, timing, token and cost logging, and error mapping to friendly `AiException` messages.
- **Code layout:** business logic lives in `app/Actions/*` and `app/Services/*`. Controllers only handle HTTP; Form Requests validate and Policies authorize. Other users' workspaces return 404, so their existence is never revealed.

---

## Testing

```bash
php artisan test --compact      # 200+ Pest tests, AI fully faked, no network
vendor/bin/phpstan analyse      # static analysis (Larastan)
vendor/bin/pint                 # PHP formatting
npm run check                   # TS lint + format
npm run types:check             # TypeScript
```

In tests, `app(AiManager::class)->fake()` swaps both providers for `FakeAiClient` (queued answers, deterministic bag-of-words embeddings). Usage logging and the spend cap still run, so they are tested too. Driver tests use `Http::fake()` with real Anthropic and OpenAI payload shapes, including SSE streams.

---

## Deploying to a small VPS

These steps target Ubuntu 24.04 on a 2 vCPU / 2–4 GB VPS, with Nginx, PHP-FPM, MySQL, Supervisor and cron. Replace `docuchat.example.com` and paths as needed.

### 1. Server packages

```bash
sudo apt update && sudo apt install -y nginx mysql-server supervisor unzip git \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-zip \
  php8.4-curl php8.4-gd php8.4-intl php8.4-bcmath
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs
```

(On Ubuntu 24.04, PHP 8.4 comes from the `ppa:ondrej/php` repository.)

Create the database as in [Quick start](#quick-start-local).

### 2. App

```bash
sudo mkdir -p /var/www/docuchat && sudo chown $USER:www-data /var/www/docuchat
git clone <your-repo> /var/www/docuchat && cd /var/www/docuchat
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env && php artisan key:generate
# edit .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://docuchat.example.com,
#            DB_*, AI keys, ADMIN_* (strong password!), DEMO_MODE as needed
php artisan migrate --force --seed
php artisan storage:link
php artisan optimize
sudo chown -R $USER:www-data storage bootstrap/cache database/seeders/data
sudo chmod -R ug+rwX storage bootstrap/cache database/seeders/data
php artisan ai:check
```

### 3. PHP-FPM

Streaming answers keep one FPM worker busy for up to ~2 minutes, so allow enough workers. At about 50 MB each, 20 workers fit comfortably in 2 GB.

`/etc/php/8.4/fpm/pool.d/www.conf`:

```ini
pm = dynamic
pm.max_children = 20
pm.start_servers = 4
pm.min_spare_servers = 2
pm.max_spare_servers = 8
pm.max_requests = 500
request_terminate_timeout = 180
```

`/etc/php/8.4/fpm/conf.d/99-docuchat.ini` (match your upload limit):

```ini
upload_max_filesize = 20M
post_max_size = 25M
memory_limit = 256M
max_execution_time = 180
```

`sudo systemctl restart php8.4-fpm`

### 4. Nginx

`/etc/nginx/sites-available/docuchat`:

```nginx
server {
    listen 80;
    server_name docuchat.example.com;
    root /var/www/docuchat/public;
    index index.php;

    client_max_body_size 25M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Answer streams (app and widget): no buffering, long reads.
    location ~ ^/(workspaces/\d+/messages/\d+/stream|widget/v1/[^/]+/messages/\d+/stream)$ {
        try_files $uri /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_read_timeout 180s;
        # SSE responses send "X-Accel-Buffering: no"; this keeps everything else buffered.
        fastcgi_buffering on;
    }

    location ~* \.(js|css|png|jpg|jpeg|webp|svg|woff2)$ {
        expires 30d;
        access_log off;
        try_files $uri /index.php?$query_string;
    }

    location ~ /\.(?!well-known) { deny all; }
}
```

The app's preview page embeds itself in an iframe, so keep `X-Frame-Options` at `SAMEORIGIN` (not `DENY`).

```bash
sudo ln -s /etc/nginx/sites-available/docuchat /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo apt install -y certbot python3-certbot-nginx && sudo certbot --nginx -d docuchat.example.com
```

### 5. Queue workers (Supervisor)

Chat answers (`default`) are processed before documents (`documents`) and background labeling (`low`). Two workers mean a long document never blocks an answer.

`/etc/supervisor/conf.d/docuchat-worker.conf`:

```ini
[program:docuchat-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/docuchat/artisan queue:work --queue=default,documents,low --sleep=1 --timeout=300 --max-time=3600
directory=/var/www/docuchat
user=www-data
numprocs=2
autostart=true
autorestart=true
stopwaitsecs=320
redirect_stderr=true
stdout_logfile=/var/www/docuchat/storage/logs/worker.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl status
```

### 6. Scheduler (cron)

Topic labeling every 10 minutes and the nightly demo reset:

```bash
echo "* * * * * www-data cd /var/www/docuchat && php artisan schedule:run >> /dev/null 2>&1" | sudo tee /etc/cron.d/docuchat
```

### 7. Updating

```bash
cd /var/www/docuchat
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

### Production checklist

- **Settings:** `APP_ENV=production`, `APP_DEBUG=false`, HTTPS working, a strong `ADMIN_PASSWORD`.
- **AI:** `php artisan ai:check` passes, and `config/ai.php` has prices for your models.
- **Demo data:** `database/seeders/data/embeddings.json` is committed, so resets cost nothing.
- **Workers and scheduler:** `supervisorctl status` shows both workers RUNNING, and `php artisan schedule:list` shows the scheduled jobs.
- **Backups:** of the database and `storage/app` (uploaded documents and logos).

---

## Troubleshooting

| Symptom                                                       | Fix                                                                                                                                                        |
| ------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Documents stay **Queued**                                     | No queue worker is running. Locally use `composer run dev`; on a server check Supervisor.                                                                  |
| Documents **Failed**: "The assistant is not set up correctly" | API key or model missing or rejected. Run `php artisan ai:check`.                                                                                          |
| Answers appear all at once instead of streaming               | Nginx or a proxy is buffering. Check the Nginx config above; behind Cloudflare, streaming works on the free plan, but disable "Rocket Loader" for the app. |
| The whole app freezes while an answer streams (local)         | The dev server is single-threaded. Start it with `composer run dev` or `php artisan serve --no-reload` and `PHP_CLI_SERVER_WORKERS=4`.                     |
| Widget shows nothing                                          | Open the browser console. "not enabled for <host>" means the host must be added under **Allowed websites**. "not built" means run `npm run build`.         |
| Too many "couldn't find that" answers                         | Lower `CHAT_MIN_SIMILARITY` (e.g. `0.25`) and check that documents are **Ready**.                                                                          |
| Off-topic questions get answers                               | Raise `CHAT_MIN_SIMILARITY`.                                                                                                                               |
| Uploads over a few MB fail                                    | Raise `upload_max_filesize`, `post_max_size` and Nginx `client_max_body_size`.                                                                             |
| "Unable to locate file in Vite manifest"                      | Run `npm run build` (or keep `npm run dev` running).                                                                                                       |
