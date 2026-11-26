# Мастерская

Демонстрационный сервис заявок на обслуживание. Заявитель создаёт обращения и видит свои заявки. Диспетчер просматривает очередь, берёт заявку в работу и закрывает её. Каждая смена статуса сохраняется в истории.

[Открыть демо](https://optegra.ru/laravel-demos/service-desk/) · Laravel 13, Vue 3, Inertia, SQLite

![Закрытая заявка и история её статусов](docs/preview.png)

## Сценарий

1. Выберите «Заявитель» и создайте заявку.
2. Переключитесь на «Диспетчер», откройте свою заявку и нажмите «Взять в работу».
3. Закройте заявку и проверьте историю действий.

Серверная Policy учитывает роль и принадлежность записи. Смена статуса и запись в журнале выполняются в транзакции. SQL проверяет предыдущий статус, поэтому повторная операция не добавляет второе событие. Для каждой браузерной сессии приложение создаёт отдельную рабочую область с вымышленными данными.

## Запуск

Требуются PHP 8.3+ с PDO SQLite, Composer и Node.js 22.12+.

```powershell
composer install --no-plugins --no-scripts
npm.cmd ci --ignore-scripts
npm.cmd run build
New-Item -ItemType Directory -Force bootstrap/cache,storage/framework/cache,storage/framework/sessions,storage/framework/views,storage/logs | Out-Null
if (!(Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env; php artisan key:generate }
if (!(Test-Path -LiteralPath database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8181
```

На VPS назначьте `public/` корнем сайта, `APP_URL` публичным HTTPS-адресом и установите `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`. Храните базу и сессии в постоянных доступных на запись каталогах. Для удаления просроченных демоданных вызывайте `php artisan schedule:run` каждую минуту. Маршрут проверки — `/up`.
