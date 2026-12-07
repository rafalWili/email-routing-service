# Specyfikacja PoC — Email Routing Service

## Cel

Agent AI (Ollama) klasyfikuje zgłoszenie i **wywołuje tool `send_email`**. PHP (`DepartmentMailer`) waliduje whitelistę i wysyła SMTP do Mailpit.

## Sync API

- `POST /api/v1/messages` → **200** z wynikiem routingu (synchronicznie)
- Bez `Idempotency-Key`: każdy request = nowy mail
- Z `Idempotency-Key`: cache 24h; konflikt body → 409

## Agent

- Tool: `send_email(to, subject)` — bez `confidence`
- Subject z LLM (krótki PL); PHP odrzuca cyrylicę/nielacińskie → fallback: 1. linia body, potem `Zgłoszenie`
- `MaxSteps(2)`; przykłady w prompcie **inne** niż w `scripts/test-routing.*`
- Brak tool calla: retry, potem fallback `other@` (`routing=fallback`, `tool_called=null`)
- Adres spoza whitelisty → `other@` + `Log::warning`

## Response 200

`status`, `routed_to`, `subject`, `reply_to`, `tags`, `tool_called`, `agent_text`, `routing`.