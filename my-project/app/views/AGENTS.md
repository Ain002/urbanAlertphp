# AGENTS — PHP views

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML (and fragments) only. PHP views live under `app/views/` and use Flight's native view renderer.

## Nuances (easy to get wrong)

1. **Engine:** controllers call `$app->render('name', $data)`; Flight resolves `name.php` under `app/views/`.
2. **Layout:** capture page body with output buffering, then require `layout.php`.

3. **Globals available:** `$csp_nonce`, `$app_env`, `$base_url`, and `$escapeHtml` are set by `services.php`.
4. **Escaping:** escape every dynamic value in HTML with `$escapeHtml($value)`. Do not echo untrusted values directly. The layout emits only the internally captured page body without re-escaping its markup.
5. **No business logic:** no DB calls, no `$_ENV`, no Flight facades in templates. Pass data from the controller.
6. **Links:** use the escaped `$base_url` prefix so links work under subpaths.
7. **CSP:** use `nonce="<?= $escapeHtml($csp_nonce) ?>"` on inline `<script>` / `<style>` and keep `SecurityHeadersMiddleware` in mind.
8. **Partials:** use `require` for local PHP partials under `app/views/`.
9. **JSON APIs** do not use views — controllers return `$app->json(...)`.

## Do not

- Do not add a second template engine.
- Put secrets or env dumps in templates for “debugging” on shared environments.
- Output dynamic HTML without escaping.
