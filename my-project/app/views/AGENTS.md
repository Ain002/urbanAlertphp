# AGENTS — PHP views

Read root [AGENTS.md](../../AGENTS.md) first. Security rules live in [SECURITY.md](../../SECURITY.md).

## Purpose

HTML pages and fragments use PHP templates under `app/views/`.

## Rules

1. Controllers call `$this->app->render('name', $data)`. The render map appends `.php` and loads views through `flight\template\View`.
2. Escape every dynamic value with `htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')` before output.
3. Use the supplied `csp_nonce` on inline `<script>` and `<style>` elements. Prefer external assets where possible.
4. Keep SQL and business logic in controllers or models; views only format supplied data.
5. Use `$base_url` for links and form actions so subpath deployments work.
6. Reuse `layout.php` for pages that share the main site layout.
7. Keep templates inside `app/views/`; `flight.views.restrict_to_path` prevents path traversal.

## Do not

- Add Twig templates or a second template engine.
- Output dynamic values without escaping them.
- Put database access, secrets, or authentication decisions in views.
- Disable output escaping by emitting untrusted HTML.
