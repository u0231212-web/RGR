#CRUD-система Прем'єр-ліги (`premier_league`)

**Автор:** Зуб Олександр Михайлович (список № 8)  
**Група:** КІ-251  
**Заклад:** НУ «Чернігівська політехніка»

## Опис системи та ролі
Вебзастосунок для роботи з даними Прем'єр-ліги на PHP 8 (PDO) та MySQL у Docker Compose (`crud_web`, `crud_db`). Реалізовано базовий CRUD, пошук і пагінацію, валідацію форм, сесійну автентифікацію (`users`: `id`, `username`, `password_hash`, `role`), CSRF-захист і розмежування прав доступу:

- **Гість (`guest`)** — перегляд доступних сторінок, вхід та реєстрація.
- **Спостерігач (`viewer`)** — перегляд таблиць і звітів без прав на створення, редагування чи видалення.
- **Редактор (`editor`)** — повний CRUD для сутностей чемпіонату, доступ до звітів, експорту CSV та друку (наприклад, `ZubKI-251`).
- **Адміністратор (`admin`)** — адміністрування даних і прав доступу.

## Інструкція запуску
```bash
cp .env.example .env
docker compose up -d --build
```

- **Адреса застосунку:** `http://localhost:8080/teams/` (звіти: `http://localhost:8080/reports/`)
- **Повна очистка БД (з повторним виконанням `db/init`):** `docker compose down -v`
- **Тестові облікові записи:** вхід через `/login.php` (наприклад, `ZubKI-251`, роль `editor`) або реєстрація через `/register.php` (за замовчуванням `viewer`).

## ER-діаграма та перелік таблиць

```mermaid
erDiagram
    Season ||--o{ Match : has
    Stadium ||--o{ Team : hosts
    Team ||--o{ Match : home_team
    Team ||--o{ Match : away_team
    Team ||--o{ Player : employs
    Match ||--o{ Match_event : contains
    Player ||--o{ Match_event : involved_in
```

- `Season` — сезони змагань (`season_id`, `year`).
- `Stadium` — стадіони (`stadium_id`, `name`, `city`, `capacity`).
- `Team` — команди (`team_id`, `name`, `stadium_id` -> `Stadium`).
- `Player` — гравці (`player_id`, `team_id` -> `Team`, ПІБ/позиція/номер).
- `Match` — матчі (`match_id`, `season_id` -> `Season`, `home_team_id`, `away_team_id`, рахунок).
- `Match_event` — події матчу (`event_id`, `match_id` -> `Match`, `player_id` -> `Player`, тип, хвилина).
- `users` — користувачі системи та ролі (`id`, `username`, `password_hash`, `role`).

## Реалізоване та покращення
- Базовий CRUD для всіх сутностей (`teams`, `Stadium`, `Season`, `Player`, `Match`, `Match_event`) із перевіркою зовнішніх ключів.
- Сесійна автентифікація і ролі (`password_hash()` / `password_verify()`, серверна перевірка прав доступу).
- Захист форм і змін стану CSRF-токенами; зберігання секретів у `.env` (ігнорується через `.gitignore`).
- **Аналітичний звіт (`/reports/`):** турнірна таблиця на базі `LEFT JOIN` і `GROUP BY` по `Team` та `Match` із фільтром за сезоном.
- **Експорт і друк:** вивантаження CSV з UTF-8 BOM і роздільником `;` (`/reports/export_csv.php`) та друкований стиль `@media print` у `src/header.php`.

## Структура проєкту
- `public/` — DocumentRoot (`teams/`, `Stadium/`, `Season/`, `Player/`, `Match/`, `Match_event/`, `reports/`, `login.php`, `register.php`, `logout.php`)
- `src/` — `db.php`, `auth.php`, `helpers.php`, `header.php`, `footer.php`
- `db/init/` — `01_schema.sql`, `02_data.sql` та міграції (зокрема таблиця `users`)
- `docs/screenshots/` — скріншоти ключових сторінок
- `docker-compose.yml`, `.env.example`, `.gitignore`

## Безпека та доступ
- Секрети та параметри БД зберігаються в `.env` (ігнорується через `.gitignore`).
- Паролі хешуються через `password_hash()` / `password_verify()`.
- Зміни стану (вхід, реєстрація, вихід, CRUD-форми) захищені CSRF-токенами.
- Дії створення, редагування та видалення обмежені ролями `editor` і `admin`.

## Скріншоти ключових сторінок
- Навігація та статус ролі (`ZubKI-251 (editor)`): `docs/screenshots/header-auth.png`
- Турнірна таблиця та фільтр за сезоном: `docs/screenshots/reports-standings.png`
- Експорт у CSV та друкований вигляд: `docs/screenshots/reports-print-csv.png`
