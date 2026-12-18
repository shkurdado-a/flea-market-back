# Барахолка — бэкенд

API доски объявлений на Laravel. Фронтенд — отдельное SPA на Vue, которое ходит в этот API и авторизуется через cookie-сессию.

## Стек

- PHP 8.5, Laravel 13, FrankenPHP
- PostgreSQL 19, Redis 8 (сессии, кэш, очереди)
- Laravel Fortify (вход и выход) и Sanctum в режиме SPA
- Scramble — спецификация OpenAPI генерируется из кода
- Pest — тесты, Pint — стиль кода

## Запуск

Нужны только Docker и Docker Compose: PHP и Composer работают внутри контейнера.

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

В `.env` стоит заменить `DB_PASSWORD`. Если ваш пользователь в системе не `1000:1000`, поправьте там же `UID` и `GID` до сборки — от них зависит, кому принадлежат файлы проекта.

После запуска:

| Что | Адрес |
|---|---|
| API | http://localhost:8000/api/v1 |
| Документация API | http://localhost:8000/docs/api |
| Спецификация OpenAPI (JSON) | http://localhost:8000/docs/api.json |
| PostgreSQL для IDE | `localhost:5433` |

## Авторизация

Sanctum работает в режиме SPA: токенов нет, пользователь опознаётся по cookie-сессии.

1. Фронт запрашивает `GET /sanctum/csrf-cookie` и получает cookie `XSRF-TOKEN`.
2. Каждый изменяющий запрос несёт заголовок `X-XSRF-TOKEN` со значением этой cookie и отправляется с `credentials: include`.
3. После входа или регистрации сессия живёт в cookie, отдельный токен хранить не нужно.

Адрес фронта задаётся в `.env`: `FRONTEND_URL` (CORS) и `SANCTUM_STATEFUL_DOMAINS` (кому разрешена сессия).

| Метод | Путь | Что делает | Ответ |
|---|---|---|---|
| POST | `/api/v1/register` | Регистрация, сразу вход | 201, пользователь |
| POST | `/api/v1/login` | Вход | 200, пользователь |
| POST | `/api/v1/logout` | Выход | 204 |
| GET | `/api/v1/me` | Текущий пользователь | 200, пользователь |
| PUT | `/api/v1/profile` | Имя и почта для входа | 200, пользователь |
| PUT | `/api/v1/profile/password` | Смена пароля | 204 |

Вход и выход обслуживает Fortify, остальное — контроллеры приложения. Точные схемы запросов и ответов — в документации API.

## Разработка

```bash
# тесты
docker compose exec app php artisan test --compact

# один файл
docker compose exec app php artisan test --compact --filter=RegisterTest

# стиль кода в изменённых файлах
docker compose exec app vendor/bin/pint --dirty

# проверка спецификации OpenAPI
docker compose exec app php artisan scramble:analyze --fail-on-unknown
```

Тесты идут на SQLite в памяти и рабочую базу не трогают.

## Структура

```
app/
  Actions/       одна операция — один класс: создание пользователя, смена пароля
  Http/
    Controllers/ тонкие контроллеры: FormRequest → Action → Resource
    Requests/    правила валидации
    Resources/   форма ответов API
    Responses/   ответы для маршрутов Fortify
  OpenApi/       то, что Scramble не может вывести из кода Fortify
routes/
  api.php        маршруты под /api/v1, требуют авторизации
  auth.php       регистрация: работает с сессией, как вход и выход
tests/Feature/   по тесту на каждый сценарий каждого маршрута
```

## Roadmap

Готово: регистрация, вход, выход, профиль, смена пароля.

Дальше в MVP:

- контакты пользователя и их видимость;
- категории из сидера;
- объявления: создание, изменение, архив, «продано»;
- фото: от 1 до 5, проверка типа по содержимому, очистка EXIF;
- лента с пагинацией, фильтром по категории и поиском;
- права доступа через Policies.

После MVP: модерация и роли, подтверждение почты и сброс пароля, passkeys, уведомления, избранное, S3 и CDN, поиск через поисковый движок, CI/CD.
