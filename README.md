# Crypto Balance MVP (Laravel)

Минимальный модуль учета крипто-баланса пользователя:
- `credit` (зачисление)
- `debit` (списание)
- статусы операции: `pending`, `confirmed`, `failed`
- идемпотентность по `user_id + external_id`

## Endpoint

`POST /api/balance/operations`

Требуется авторизация: `auth:sanctum`.

## Как получить SANCTUM_TOKEN

Пример через `php artisan tinker` для существующего пользователя:

```bash
php8 artisan tinker
```

```php
$user = App\Models\User::findOrFail(1);
$token = $user->createToken('api')->plainTextToken;
$token;
```

Используйте полученную строку в заголовке:

`Authorization: Bearer <SANCTUM_TOKEN>`

## JSON-запрос

```json
{
  "type": "credit",
  "amount": "10.500000000000000000",
  "external_id": "tx-credit-1001",
  "status": "confirmed",
  "reason": "deposit"
}
```

Поля:
- `user_id` — берется из авторизованного пользователя
- `type` — `credit` или `debit`
- `amount` — сумма > 0
- `external_id` — уникальный внешний ID (для идемпотентности)
- `status` — опционально: `pending|confirmed|failed` (по умолчанию `confirmed`)
- `reason` — опционально

## Пример: зачисление (confirmed)

```bash
curl -X POST http://localhost/api/balance/operations \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <SANCTUM_TOKEN>" \
  -d '{
    "type": "credit",
    "amount": "10.5",
    "external_id": "tx-credit-1",
    "status": "confirmed",
    "reason": "deposit"
  }'
```

Ответ `201`:

```json
{
  "data": {
    "id": 1,
    "user_id": 1,
    "type": "credit",
    "status": "confirmed",
    "amount": "10.500000000000000000",
    "external_id": "tx-credit-1",
    "reason": "deposit",
    "balance": "10.500000000000000000"
  }
}
```

## Пример: списание (confirmed)

```bash
curl -X POST http://localhost/api/balance/operations \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <SANCTUM_TOKEN>" \
  -d '{
    "type": "debit",
    "amount": "3.0",
    "external_id": "tx-debit-1",
    "status": "confirmed",
    "reason": "withdraw"
  }'
```

Ответ `201`:

```json
{
  "data": {
    "id": 2,
    "user_id": 1,
    "type": "debit",
    "status": "confirmed",
    "amount": "3.000000000000000000",
    "external_id": "tx-debit-1",
    "reason": "withdraw",
    "balance": "7.500000000000000000"
  }
}
```

## Пример: недостаточно средств

```bash
curl -X POST http://localhost/api/balance/operations \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <SANCTUM_TOKEN>" \
  -d '{
    "type": "debit",
    "amount": "1000",
    "external_id": "tx-debit-2",
    "status": "confirmed"
  }'
```

Ответ `422`:

```json
{
  "message": "Insufficient funds."
}
```

## Пример: pending-операция (баланс не меняется)

```bash
curl -X POST http://localhost/api/balance/operations \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <SANCTUM_TOKEN>" \
  -d '{
    "type": "credit",
    "amount": "2",
    "external_id": "tx-pending-1",
    "status": "pending"
  }'
```

Ответ `201` (операция записана, `balance` остается прежним):

```json
{
  "data": {
    "id": 3,
    "user_id": 1,
    "type": "credit",
    "status": "pending",
    "amount": "2.000000000000000000",
    "external_id": "tx-pending-1",
    "reason": null,
    "balance": "7.500000000000000000"
  }
}
```

## Пример: повторный `external_id` (идемпотентность)

Если отправить тот же `external_id` повторно для того же пользователя, вернется существующая операция, а баланс второй раз не изменится.

## Быстрый запуск

```bash
php8 artisan migrate
php8 artisan test --filter=BalanceServiceTest
php8 artisan test --filter=BalanceOperationApiSecurityTest
```
