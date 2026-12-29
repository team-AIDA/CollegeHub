# CollegeHub · хакатон

[Актуальное ТЗ](docs/architecture/HACKATHON_MVP.md) · [ER-схема](docs/architecture/ER_SCHEMA.md) · [План до 18 января](docs/planning/HACKATHON_PLAN.md)

Студент выбирает профессию, видит недостающие навыки, находит проект и подтверждает личный вклад в цифровом паспорте.

**Готов общий кабинет.** Реализованы [членства и роли C02](docs/learning/C02_MEMBERSHIPS.md), [проверка доступа C03](docs/learning/C03_AUTH.md) и [интерфейс входа, выбора колледжа и навигации C04](docs/learning/C04_DASHBOARD.md). Страницы четырёх модулей пока показывают их назначение.

## Первый запуск после клонирования

Откройте корень репозитория в VS Code. Ниже команды для PowerShell. Проверено с PHP 8.5.13 (расширение pdo_pgsql), Composer 2.11.3, Node 26.15, npm 11 и PostgreSQL 19. Некоторые пакеты в composer.lock требуют PHP 8.4.1 или новее. Используйте версии из lock-файлов.

### 1. Своя база PostgreSQL

Запустите локальный PostgreSQL. В pgAdmin создайте локальную роль с правом входа и паролем, затем базу с этой ролью в качестве владельца. Пример имён в .env.example — collegehub для обоих. Если уже есть своя база для разработки, достаточно указать её параметры. Не используйте общую рабочую базу.

### 2. Сервер в первом терминале

```powershell
Set-Location backend
composer install
if (!(Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
```

В backend/.env укажите DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME и DB_PASSWORD. Пароль с пробелами или # заключите в двойные кавычки. Локальный .env не коммитим. Если файл уже существовал, сохраните его ключ. Для диагностики достаточно SELECT 1. Для входа подготовьте [локальную БД и аккаунт](docs/learning/C04_DASHBOARD.md).

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

### 3. Клиент во втором терминале из корня

```powershell
Set-Location frontend
npm ci
npm run dev
```

Откройте [кабинет](http://127.0.0.1:5173/) или [страницу проверки](http://127.0.0.1:5173/health). В диагностике ожидаются три положительных статуса. Нажмите «Проверить ещё раз» после исправления ошибки. В следующий раз достаточно запустить PostgreSQL и обе команды запуска серверов. Остановка каждого сервера — Ctrl+C в его терминале.

- **Laravel не отвечает.** Проверьте [API напрямую](http://127.0.0.1:8000/api/health) и порт 8000. Vite пересылает /api и /sanctum на этот адрес.
- **Нет подключения к PostgreSQL.** Проверьте запущенный сервер, порт и роль. В backend выполните php -m и найдите pdo_pgsql. После правок .env выполните php artisan config:clear и перезапустите Laravel.
- **Порт 5173 занят.** Остановите прежний экземпляр Vite. Клиент использует фиксированный адрес для Sanctum.

### Проверки перед PR

В frontend выполните npm test, npm run lint и npm run build (включает TypeScript). В backend — composer validate и php artisan test. [Проверка здоровья](docs/learning/STARTUP.md) имитирует ответы драйвера в тестах. Для интеграционных тестов C02 и C03 нужна [отдельная PostgreSQL](docs/learning/C02_MEMBERSHIPS.md). Без backend/.env.testing эти тесты пропускаются.


## С чего начать

**Перед первой задачей** прочитайте [соглашение по фронтенду, бэкенду и Git](docs/planning/TEAM_WORKFLOW.md). В нём есть порядок запуска общей основы и пример одной функции от кнопки до базы данных.

1. Откройте [памятку команды](docs/learning/CollegeHub_Team_Guide.md). На примере одного студента она объясняет, как связаны четыре модуля.
2. Найдите свою задачу в [плане команды](docs/planning/HACKATHON_PLAN.md).
3. Проверьте [текущий статус](PROJECT_CONTEXT.md) и открытые вопросы в §7 [ER-схемы](docs/architecture/ER_SCHEMA.md).

## Кто за что отвечает

Нажмите на имя, чтобы открыть личный план с задачами и проверками.

| Участник | Зона работы | Где смотреть |
|---|---|---|
| [Ильгиз · A](docs/planning/A_SKILLMAP.md) | SkillMap, профиль, цель и самооценка | [Модель компетенций](docs/architecture/competency_model.md) |
| [Алина · B](docs/planning/B_PROJECTHUB.md) | ProjectHub, позиции, заявки, согласие и состав | [ТЗ §4](docs/architecture/HACKATHON_MVP.md) и [ER §3](docs/architecture/ER_SCHEMA.md) |
| [Антон · C](docs/planning/C_TEAMMATCH.md) | TeamMatch, допуск и интеграция | [Алгоритм подбора](docs/architecture/matching_algorithm.md) |
| [Даша · D](docs/planning/D_PASSPORT.md) | Личные вклады, доказательства, уровни и паспорт | [ТЗ §6](docs/architecture/HACKATHON_MVP.md) и [ER §5](docs/architecture/ER_SCHEMA.md) |

## Общие материалы

- [Концепция продукта](docs/architecture/product_vision.md) объясняет проблему и сценарий демонстрации.
- [ТЗ хакатона](docs/architecture/HACKATHON_MVP.md) содержит критерии приёмки в §7.
- [Архив 2.1](docs/archive/2.1/README.md) хранит прежние требования, расчёты и планы.
- [Как читать ER-схему](docs/learning/ER_GUIDE.md) объясняет ключи и связи на примере.
- [API](docs/api/README.md) показывает, где искать текущие договорённости.
- [Журнал разработки](docs/development/DEVELOPMENT_LOG.md) хранит историю решений.

## Работа с Git

Перед задачей обновите локальную main и создайте отдельную ветку. Пример для каталога навыков при чистой рабочей папке.

```powershell
git switch main
git pull --ff-only
git switch -c feature/skill-catalog
```

Одна задача — один Pull Request. Укажите изменения, проверки и ограничения. Второй участник проверяет код, Антон координирует слияние. Общие правила собраны в [AGENTS.md](AGENTS.md).
