# email-routing-service

Inteligentny router wiadomości (PoC): API przyjmuje zgłoszenie użytkownika, lokalny LLM (Ollama) klasyfikuje treść, a **AI Agent** wysyła e-mail przez **tool/function calling** (`send_email`). Whitelistę i SMTP realizuje PHP (`DepartmentMailer`). Maile są przechwytywane przez **Mailpit**.

## Stack

| Komponent | Technologia |
|---|---|
| API | PHP 8.5 / Laravel 12 |
| AI Agent | `laravel/ai` + tool `send_email` → `DepartmentMailer` |
| LLM | Ollama (CPU), model `llama3.1:8b` (domyślny) |
| Poczta testowa | Mailpit (`axllent/mailpit:v1.34.1`) |
| Dokumentacja API | OpenAPI / Swagger (`dedoc/scramble`) |

## Wymagania

- Docker + Docker Compose
- **min. ~8 GB RAM** (Ollama + model na CPU)
- ~5–10 GB wolnego miejsca (pierwszy pull modelu)
- GPU **nie jest wymagane**

## Uruchomienie

Wszystkie komendy (`docker compose`, `scripts/…`) uruchamiaj z **katalogu głównego repozytorium** (gdzie jest `docker-compose.yml`).

```bash
git clone <URL-REPO>.git
cd email-routing-service
cp .env.example .env   # opcjonalne
docker compose up -d --build
```

`APP_KEY` możesz zostawić puste — kontener wygeneruje klucz (wolumen `api_keys`).  
`ROUTING_API_TOKEN` — opcjonalny w `APP_ENV=local`; **poza local pusty token = 503**.  
**Pierwszy `up -d --build` bywa długi:** `ollama-init` synchronicznie robi `ollama pull` (retry co 5 s) i rozgrzewkę, potem startuje `api`.

### Środowisko a Swagger / token

| `APP_ENV` | Swagger `/api/v1/docs` | `ROUTING_API_TOKEN` |
|---|---|---|
| `local` (domyślnie) | dostępny | opcjonalny |
| `production` | wyłączony | wymagany |

### Adresy po starcie

| Usługa | Adres |
|---|---|
| API | `POST` http://localhost:8080/api/v1/messages |
| Swagger | http://localhost:8080/api/v1/docs (`APP_ENV=local`) |
| Mailpit | http://127.0.0.1:8025 |
| Health | http://localhost:8080/up |

**Porty** zbindowane na `127.0.0.1`. Na VM: `"8080:80"` / `"8025:8025"` albo tunel SSH.

### Czas odpowiedzi

Na CPU: **kilkanaście–kilkadziesiąt sekund** (synchroniczny LLM w HTTP). Limit **10 req/min** oraz **max 2** równoległe LLM (`ROUTING_MAX_CONCURRENT`). Timeout: `ROUTING_TIMEOUT` (90 s).

---

## API

### `POST /api/v1/messages` → `200 OK`

Agent wywołuje `send_email` → whitelist + SMTP → Mailpit. `Reply-To` = `email` z body.

```json
{
  "status": "ok",
  "routed_to": "it@example.com",
  "subject": "Komputer nie działa",
  "reply_to": "jan.nowak@example.com",
  "tags": ["IT"],
  "tool_called": "send_email",
  "agent_text": "Email successfully sent to it@example.com.",
  "routing": "agent"
}
```

`routing`: `agent` albo `fallback` (po braku toola; wtedy `tool_called: null`).

| Kod | Kiedy |
|---|---|
| `422` | Walidacja / zły `Idempotency-Key` |
| `401` | Zły token |
| `409` | `Idempotency-Key` + inne body |
| `429` | Rate limit |
| `502` | Awaria AI |
| `503` | Busy slot / SMTP / pusty token poza `local` |

### cURL

```bash
curl -X POST http://localhost:8080/api/v1/messages \
  -H 'Content-Type: application/json' \
  -d '{"email":"jan.nowak@example.com","message":"Nie działa mi komputer"}'
```

---

## Adresy działów

| Priorytet | Adres | Tag | Kiedy |
|---|---|---|---|
| 1 | `it@example.com` | `IT` | Sprzęt / VPN / login / Outlook |
| 2 | `help-desk@example.com` | `Help-Desk` | Ogólna pomoc / ticket |
| 3 | `kadry@example.com` | `Kadry` | Urlop / wypłata (PL) |
| 4 | `human-resources@example.com` | `Human-Resources` | Benefits / HR (EN) |
| 5 | `other@example.com` | `Other` | Fallback |

**Założenie PoC:** PL kadry → `kadry@`; EN HR → `human-resources@`.

### Testy ręczne (10 case'ów)

```bash
./scripts/test-routing.sh
```
```powershell
.\scripts\test-routing.ps1
```

### Porównanie modeli (wcześniejszy przebieg na 21 case'ach)

| Model | PASS/total | Uwagi |
|---|---|---|
| **`llama3.1:8b` (domyślny)** | **20/21** | Najlepszy balance |
| `llama3.2` (3B) | 18/21 | Szybszy, więcej pomyłek |
| `qwen2.5:7b` | 18/21 | Słabszy na krótki PL IT |

### Zachowanie przy błędach

- Brak toola: retry → fallback `other@` (`routing=fallback`)
- Halucynowany adres → `other@` + warning
- Idempotencja: tylko jawny `Idempotency-Key`; bez niego każdy POST = nowy mail
- AI → 502; SMTP → 503

---

## Testy PHPUnit

```bash
docker compose exec -u root api composer install --prefer-dist --no-interaction
docker compose exec -u root api chown -R www-data:www-data storage bootstrap/cache
docker compose exec api php artisan test
```

## Architektura

1. `POST /api/v1/messages` → walidacja + slot LLM  
2. `MessageRouterAgent` → Ollama + tool `send_email`  
3. Brak toola → retry → fallback `other@`  
4. Mailpit + JSON `status: ok`

Szczegóły: [`docs/SPECYFIKACJA.md`](docs/SPECYFIKACJA.md)

## Troubleshooting

| Objaw | Co sprawdzić |
|---|---|
| Długie czekanie | Normalne na CPU (~60–90 s) |
| `502` | `docker compose logs api ollama` |
| Brak maili | http://127.0.0.1:8025 |