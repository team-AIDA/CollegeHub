# C03 · Как Laravel узнаёт пользователя и его колледж

Иван может быть студентом в одном колледже и преподавателем в другом. Сессия сообщает Laravel, кто вошёл. Колледж выбирается в URL каждого запроса. Решение о доступе принимает сервер по текущим данным БД.

## Как проверить за минуту

В каталоге `backend` с [настроенной PostgreSQL для тестов](C02_MEMBERSHIPS.md) выполните

```powershell
php artisan route:list --path=api -v
php artisan test --filter=SessionTest
```

Должны пройти 8 тестов без пропусков. Если тесты пропущены, проверьте наличие `.env.testing`. Фабрики создают данные на время теста. Менять пароли Ивана и Марии не требуется. Для запуска всех проверок выполните `php artisan test`.

В [SessionTest](../../backend/tests/Feature/SessionTest.php) найдите метод `test_csrf_login_and_logout_with_real_session_cookies`. Он включает проверку CSRF, которую Laravel обычно пропускает в PHPUnit. Тест сохраняет cookie со входа и повторно предъявляет её после выхода. Сервер должен вернуть 401 даже при попытке воспользоваться старой сессией.

## Как проходит вход

1. Браузер запрашивает `GET /sanctum/csrf-cookie` с того же адреса фронтенда. В разработке [Vite](../../frontend/vite.config.ts) перенаправляет пути `/sanctum` и `/api` в Laravel. Адрес фронтенда с портом должен быть в `SANCTUM_STATEFUL_DOMAINS`. Используйте один хост, например 127.0.0.1, во всём сценарии.
2. Браузер отправляет `POST /api/login` с email, паролем, cookie и заголовком `X-XSRF-TOKEN`. Для заголовка берётся URL-декодированное значение cookie `XSRF-TOKEN`. Laravel 13 также учитывает признак запроса с того же источника `Sec-Fetch-Site: same-origin`. В тесте без этого признака отсутствие токена даёт 419.
3. [LoginRequest](../../backend/app/Http/Requests/LoginRequest.php) проверяет поля. [SessionController](../../backend/app/Http/Controllers/SessionController.php) проверяет пароль и статус аккаунта через Laravel. После входа идентификатор сессии обновляется. Для следующих POST нужен свежий CSRF-токен из cookie.
4. `GET /api/me` возвращает доступные членства с ролями. [User::availableMemberships()](../../backend/app/Models/User.php) отбирает активные членства с хотя бы одной ролью в активных колледжах. Список может быть пустым. Профиль A пока отсутствует.
5. Для выбранного колледжа вызывается `GET /api/colleges/{college}/membership`. Повторный запрос после блокировки членства должен вернуть 403. В другие доступные колледжи пользователь по-прежнему может войти.
6. `POST /api/logout` завершает сессию и обновляет CSRF-токен. Новый запрос к `/api/me` без входа вернёт 401.

[Контракт маршрутов и коды ошибок](../api/README.md) · [Laravel Sanctum](https://laravel.com/docs/13.x/sanctum#spa-authentication) · [Завершение сессии Laravel](https://laravel.com/docs/13.x/authentication#logging-out)

## Где модулю взять college_id

[Маршруты A–D](../../backend/routes/api.php) уже входят в одну группу. Sanctum получает пользователя из сессии. [EnsureActiveUser](../../backend/app/Http/Middleware/EnsureActiveUser.php) проверяет статус аккаунта. [EnsureCollegeAccess](../../backend/app/Http/Middleware/EnsureCollegeAccess.php) ищет членство пользователя по ID колледжа из URL. При отказе контроллер не запускается.

В контроллере этой группы используйте серверные атрибуты запроса, как в [MembershipController](../../backend/app/Http/Controllers/MembershipController.php).

```php
$membership = $request->attributes->get('membership');
$collegeId = $membership->college_id;
$membershipId = $membership->id;
$roles = $membership->roles->pluck('role');
```

Поля тела запроса и параметры после `?` не меняют этот объект. Используйте `$collegeId` в запросах к данным колледжа. Например, D сначала ищет вклад в этом колледже, затем проверяет роль преподавателя, назначение на проект и запрет проверки своей работы. Одного членства для такой операции недостаточно.

## Что пока не входит в C03

В C02 для демонстрационных аккаунтов сгенерированы случайные пароли. C03 не меняет их и не добавляет общий пароль. Форма входа, выбор колледжа на экране и очистка персонального кэша React описаны в [C04](C04_DASHBOARD.md). До подключения профилей A в ответах будет `profile_id: null`.
