# C02 · Один аккаунт в двух колледжах

Иван учится в колледже А и преподаёт в колледже Б. Если записать роль прямо в `users`, права преподавателя можно случайно применить в обоих местах. Поэтому роль хранится у членства.

| Аккаунт | Колледж | Роль |
|---|---|---|
| ivan@example.test | demo-a | student |
| teacher@example.test | demo-a | teacher |
| ivan@example.test | demo-b | teacher |

[Заполнение базы](../../backend/database/seeders/CollegeAccessSeeder.php) находит колледж по коду, пользователя по email, а членство по их паре. При повторном запуске те же записи сохраняют свои ID и пароли. Новым аккаунтам назначаются случайные пароли. [Тесты входа C03](C03_AUTH.md) создают свои аккаунты. Студенческий профиль создаёт модуль A.

## Запуск тестов на PostgreSQL

1. Создайте в локальной PostgreSQL отдельную роль с правом входа и базу `collegehub_test`, которой владеет эта роль. Роли не нужны права суперпользователя. Оставьте базу разработки в `.env`.
2. В каталоге `backend` выполните команды PowerShell. Если файл уже есть, сохраните его настройки.

```powershell
if (!(Test-Path .env.testing)) {
    Copy-Item .env.testing.example .env.testing -ErrorAction Stop
    php artisan key:generate --env=testing
}
```

3. В `.env.testing` укажите локальные `DB_HOST`, `DB_PORT`, `DB_USERNAME` и `DB_PASSWORD`. Имя базы — `collegehub_test`. Не публикуйте файл. Перед миграцией проверьте вывод следующих команд.

```powershell
php artisan config:clear
php artisan db:show --env=testing --database=pgsql
```

4. Если видите свою тестовую PostgreSQL и имя `collegehub_test`, примените миграции и повторите заполнение.

```powershell
php artisan migrate --env=testing --seed
php artisan db:seed --env=testing
php artisan test
```

На чистой базе после обоих запусков ожидаются два пользователя, два колледжа, три членства и три назначения ролей. [PHPUnit](../../backend/phpunit.xml) задаёт тестовый драйвер и имя БД. [PostgresTestCase](../../backend/tests/PostgresTestCase.php) проверяет фактическое имя базы перед транзакцией и откатывает изменения каждого теста. Без `.env.testing` интеграционные тесты пропускаются. Если файл есть, но база недоступна или миграции не применены, запуск завершится ошибкой.

## Как подготовить данные для A, B и D

В тесте на основе `Tests\PostgresTestCase` создайте студента и преподавателя одного колледжа. Передайте готовые модели в `for()`, иначе фабрика создаст новые.

```php
use App\Models\College;
use App\Models\CollegeMembership;

$college = College::factory()->create();
$student = CollegeMembership::factory()->for($college)->student()->create();
$teacher = CollegeMembership::factory()->for($college)->teacher()->create();
$elsewhere = CollegeMembership::factory()->for($student->user)->teacher()->create();
```

- A привязывает профиль к `$student->id`. Это ID членства. Аккаунт доступен через `$student->user`.
- B и D могут использовать `$teacher->id` для организатора и проверяющего. Проверку назначения на конкретный проект ещё предстоит реализовать.
- У `$elsewhere` тот же пользователь, что у студента, и другой колледж. Доступную роль смотрите через `$elsewhere->roles`. Для проверки блокировки передайте `['status' => 'blocked']` в `create()`.

## Почему база отклоняет неверную связь

[Миграция](../../backend/database/migrations/2026_12_27_000001_create_college_access_tables.php) требует, чтобы пара `(college_id, membership_id)` роли совпадала с парой `(college_id, id)` одного членства. Если подставить ID колледжа Б и членство из А, PostgreSQL вернёт ошибку внешнего ключа `23503`. Такой же принцип действует для автора записи журнала.

Триггер запрещает изменять, удалять и очищать записи журнала. При добавлении события модуль проверяет принадлежность объекта и формирует `safe_summary` из разрешённых полей. Например, можно записать новый статус. Пароли, ссылки, текст вклада и тело запроса в журнал не передаём. В C02 готова таблица. Запись событий подключается в соответствующих операциях.

[Тесты C02](../../backend/tests/Feature/CollegeAccessTest.php) проверяют ограничения БД. [Тесты C03](../../backend/tests/Feature/SessionTest.php) проверяют активность аккаунта, колледжа и членства при HTTP-запросах. Каждый модуль также проверяет права на объект по [правилам C01](../api/C01.md).
