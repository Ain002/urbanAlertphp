# AGENTS — Models (`App\Model`)

Read root [AGENTS.md](../../AGENTS.md) first. Security rules live in [SECURITY.md](../../SECURITY.md).

## Purpose

Models own database queries for one table or one clear data operation.

## Rules

1. Inject `flight\database\SimplePdo` in the constructor and keep it in a private `$db` property.
2. Give models small methods with clear names, such as `getCommunes()`, `existsById()`, or `create()`.
3. Use `fetchAll()`, `fetchRow()`, `fetchField()`, and `runQuery()` with bound parameters.
4. Keep request validation and multi-model transaction flow in the controller; keep table SQL in models.
5. Pass explicit fields to write methods. Do not mass-assign untrusted request data.
6. Keep schema changes in `migrations/`, not model constructors.

`Post` remains the starter's ActiveRecord example. New UrbanAlert models use the SimplePdo pattern above.

## Do not

- Interpolate user input into SQL.
- Hide a global database connection in a model.
- Add a second ORM or model directory.
