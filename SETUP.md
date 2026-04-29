# ПЗМШ — Система учёта инструмента

Yii 2 basic + MySQL. Реализованы: дашборд, CRUD (Tool, Category, Workshop, User),
выдача/возврат, обслуживание, авто-рекомендации, Excel/PDF-экспорт, REST API с Bearer-token.

## 1. База данных

```bash
# создание + импорт
mysql -uroot < db/schema.sql
mysql -uroot < db/seed.sql
```

После импорта в `zavod_mashin` будут: 4 цеха, 6 категорий, 10 пользователей,
30 инструментов, 25 выдач (5 открытых), 12 записей ТО, 8 рекомендаций.

Все пароли: **`password123`**.

## 2. Запуск

### Вариант A — OpenServer (рекомендуется)
1. Скопировать папку `zavod-mashin` в `C:\OSPanel\domains\`.
2. Открыть `http://zavod-mashin/` или назначить домен через OSPanel.
3. Убедиться, что выбран PHP 8.1 и MySQL запущен.
4. `web/` — корневая папка для веб-сервера.

### Вариант B — встроенный сервер PHP
```bash
cd zavod-mashin
php yii serve --port=8899
# http://localhost:8899/
```

## 3. Учётные записи (seed)

| Роль          | Email              | Пароль       |
|---------------|--------------------|--------------|
| admin         | admin@pzmsh.ru     | password123  |
| мастер (цех 1)| master1@pzmsh.ru   | password123  |
| рабочий (цех 1)| worker1@pzmsh.ru  | password123  |

Всего 10 пользователей. См. `db/seed.sql`.

## 4. Роли

- **admin** — всё: CRUD всех сущностей, управление пользователями и цехами.
- **master** — не worker: CRUD инструмента/категорий, обслуживание, рекомендации.
- **worker** — только выдача себе / возврат своих инструментов, просмотр своих выдач.

## 5. Консольные команды

```bash
# Пересчитать рекомендации (cron/планировщик):
php yii recommend
```

Логика: просрочка возврата > 24 ч → high, частое использование > 5 за 7 дней → medium,
после обслуживания → low. Параметры в `config/params.php`.

## 6. REST API

```bash
# Логин
POST /api/login
{"email":"admin@pzmsh.ru","password":"password123"}
→ {"access_token":"...","user":{...}}

# Запрос с токеном
GET /api/tools
Authorization: Bearer <access_token>
```

Токен также доступен в UI на странице `/user/profile` и перегенерируется кнопкой.

## 7. Экспорт

- `/export/tools-xlsx`, `/export/tools-pdf`
- `/export/usages-xlsx`, `/export/usages-pdf`
- `/export/recs-xlsx`

Excel — PhpSpreadsheet, PDF — mPDF (шрифт DejaVu для кириллицы).

## 8. Gii

Доступен в dev-режиме на `/gii` (только 127.0.0.1).

## 9. Структура

```
db/                       schema.sql + seed.sql
models/                   ActiveRecord + SearchModels + LoginForm
controllers/              SiteController, ToolController (+ issue/return/maintain),
                          ToolCategoryController, WorkshopController, UserController,
                          ToolUsageController, ToolMaintenanceController,
                          RecommendationController, ApiController, ExportController
services/RecommendationService.php   Логика авто-рекомендаций
commands/RecommendController.php     Консольная команда ./yii recommend
views/
  layouts/main.php        Боковое меню + топбар
  layouts/blank.php       Для страницы входа
  site/index.php          Dashboard (Chart.js)
  tool/view.php           Карточка инструмента + операции
  ...
web/css/app.css           Светлая корпоративная тема (ui-ux-pro-max style)
```

## 10. Быстрая проверка

1. `mysql -uroot < db/schema.sql && mysql -uroot < db/seed.sql`
2. `php yii serve --port=8899`
3. Открыть `http://localhost:8899/login`
4. Войти `admin@pzmsh.ru / password123`
5. Открыть инструмент → нажать «Выдать» / «Вернуть» / «Обслуживание»
6. Перейти в «Рекомендации» → «🔄 Пересчитать»
7. В меню: «Инструмент (XLSX/PDF)» — проверить экспорт
