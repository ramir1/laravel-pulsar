# laravel-pulsar

[![tests](https://github.com/ramir1/laravel-pulsar/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/ramir1/laravel-pulsar/actions/workflows/tests.yml)

Эндпоинт статуса для мониторинга **Пульсар** (контракт JSON v0.1).
Приложение само проводит проверки и записывает результаты в хранилище Пульсара (кеш Laravel),
пакет отдаёт их Пульсару по запросу `GET /pulsar/v0.1/status`.

[English](README.md)

## Установка

```bash
composer require ramir1/laravel-pulsar
php artisan vendor:publish --tag=pulsar-config   # необязательно
```

`.env`:

```dotenv
PULSAR_TOKEN=long-random-token
```

Тот же токен укажите в профиле сервиса в админке Пульсара. **Если `PULSAR_TOKEN` пуст, эндпоинт всегда отвечает 401.**

Безопасность:

- Открывайте эндпоинт только по **HTTPS**: токен передаётся в заголовке `Authorization` и по HTTP виден в открытом виде.
- Используйте длинный случайный токен, например `php -r "echo bin2hex(random_bytes(32));"`.
- Запросы ограничены 60 в минуту с одного IP (`throttle:60,1`), чтобы затруднить подбор токена.
  Лимит меняется в `route.middleware`; если заменяете массив, оставьте в нём throttle.

## Конфиг (`config/pulsar.php`)

| Ключ | По умолчанию | Описание |
|---|---|---|
| `enabled` | `env('PULSAR_ENABLED', true)` | общий выключатель, см. ниже |
| `token` | `env('PULSAR_TOKEN')` | Bearer-токен, который присылает Пульсар |
| `route.enabled` | `true` | регистрировать эндпоинт |
| `route.path` | `env('PULSAR_PATH', 'pulsar/v0.1/status')` | путь эндпоинта |
| `route.middleware` | `['throttle:60,1']` | дополнительные middleware, выполняются до проверки токена (она добавляется всегда) |
| `cache.store` | `env('PULSAR_CACHE_STORE')` | cache store (null — store по умолчанию) |
| `cache.key` | `pulsar:payload` | ключ кеша |
| `cache.ttl` | `null` | время жизни в секундах, null — бессрочно |
| `title` | `env('PULSAR_TITLE', env('APP_NAME'))` | `meta.title` по умолчанию |

При `PULSAR_ENABLED=false` эндпоинт не регистрируется (404), записи через фасад игнорируются,
а `payload()` отдаёт заглушку «No data collected yet». Валидация блоков при этом работает,
так что неверный ввод бросает исключение в любом окружении.

Для нескольких серверов используйте общий store (redis, database) — иначе каждый сервер видит только свои данные.

## Запись данных

```php
use Ramir1\LaravelPulsar\Facades\Pulsar;
use Ramir1\LaravelPulsar\Enums\State;

// meta
Pulsar::state(State::Warning)            // ok | warning | critical, по умолчанию ok
    ->summary('Очередь растёт')
    ->title('Магазин')                    // иначе config('pulsar.title')
    ->preview(['orders', 'disk', 'services']);  // до 3 id блоков на карточке

// блоки (upsert по id)
Pulsar::stat('orders', 128, 'Заказы сегодня', delta: '+14.2%', state: 'ok');
Pulsar::progress('disk', 92, max: 100, label: 'Диск', unit: '%', state: State::Critical);
Pulsar::status('services', [
    ['name' => 'База данных', 'state' => 'ok'],
    ['name' => 'Очередь', 'state' => 'warning', 'text' => '1 240 задач'],
], 'Сервисы');
Pulsar::kv('env', ['PHP' => PHP_VERSION, 'Laravel' => app()->version()], 'Окружение');
Pulsar::sparkline('rps', [12, 15, 11, 18], current: '18 rps', label: 'Запросы');

// дописать точку в sparkline (хранятся последние 200)
Pulsar::push('rps', 21, current: '21 rps');

// произвольный блок (например, неизвестный пакету view)
Pulsar::put(['id' => 'map', 'view' => 'map', 'label' => 'Карта']);

Pulsar::forget('rps');   // удалить блок
Pulsar::flush();         // очистить всё
Pulsar::payload();       // JSON, который отдаёт эндпоинт
```

Классы блоков (`Ramir1\LaravelPulsar\Blocks\{Stat,Progress,Status,Kv,Sparkline}`) можно создавать
напрямую и передавать в `Pulsar::put()`. Они проверяют данные при записи и бросают
`InvalidArgumentException` там, где Пульсар превратил бы блок в fallback (нечисловое `value`, `max <= 0`,
элемент `status` без `name`, неизвестный `state` и т.п.). Лимиты контракта: до 100 блоков
(`OverflowException`), 50 элементов `status`, 100 строк `kv`, последние 200 значений `sparkline`;
`label` обрезается до 200 символов, остальные строки — до 500.

Когда и как проводить проверки — решает приложение, например в планировщике:

```php
// routes/console.php
Schedule::call(function () {
    $free = disk_free_space('/') / disk_total_space('/') * 100;
    Pulsar::progress('disk', round(100 - $free, 1), label: 'Диск', unit: '%',
        state: $free < 10 ? 'critical' : ($free < 20 ? 'warning' : 'ok'));
})->everyFiveMinutes();
```

## Ответ

```json
{
  "pulsar": "0.1",
  "meta": {
    "state": "ok",
    "title": "Магазин",
    "summary": "Очередь растёт",
    "generated_at": "2026-12-01T10:15:00Z",
    "preview": ["orders", "disk"]
  },
  "blocks": [
    {"id": "orders", "view": "stat", "label": "Заказы сегодня", "value": 128, "delta": "+14.2%", "state": "ok"}
  ]
}
```

- `generated_at` — время последней записи в хранилище (UTC).
- `preview` содержит только существующие id, не более 3.
- Пока ничего не записано, отдаётся `state: "warning"` и `summary: "No data collected yet"`.
- Без токена или с неверным токеном — `401`.

## Проверка

```bash
curl -i -H "Authorization: Bearer $PULSAR_TOKEN" https://shop.example.com/pulsar/v0.1/status
```

## Разработка

```bash
docker compose run --rm php composer install
docker compose run --rm php composer test
docker compose run --rm php composer pint
docker compose run --rm php composer phpstan
```
