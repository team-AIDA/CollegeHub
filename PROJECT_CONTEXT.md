# CollegeHub · состояние на 28 декабря 2026 года

Рабочий объём — [ТЗ хакатона](docs/architecture/HACKATHON_MVP.md). До сдачи 18 января 2027 года ориентируемся на [календарь](docs/planning/HACKATHON_PLAN.md). [Версия 2.1](docs/archive/2.1/README.md) сохранена для истории.

## Что уже есть

React обращается к Laravel и проверяет PostgreSQL через GET /api/health. Созданы точки подключения модулей и [таблицы доступа и журнала, демоданные и фабрики C02](docs/learning/C02_MEMBERSHIPS.md). В ветке C03 готовы [сессия Sanctum, /api/me и проверка членства](docs/learning/C03_AUTH.md). Модули получают проверенное членство через `$request->attributes->get('membership')`. Интерфейс C04, миграции A/B/D, подбор и паспорт ещё не реализованы. Проверяйте состав своей ветки перед началом задачи. Соседний hakaton_old остаётся за пределами проекта.

## Личные планы

[Ильгиз · A](docs/planning/A_SKILLMAP.md) · [Алина · B](docs/planning/B_PROJECTHUB.md) · [Антон · C](docs/planning/C_TEAMMATCH.md) · [Даша · D](docs/planning/D_PASSPORT.md)

Примеры [C01](docs/api/C01.md) ждут сверки с D01. Даша может проверять D04 без БД.

## Следующие решения

1. Сверить [ER §7](docs/architecture/ER_SCHEMA.md) с Алиной и Дашей. Одна цель, фиксированные условия публикации, заявки по позициям, один проверяющий проекта. Предложения требуют проверки командой перед миграциями.
2. Антону и Даше согласовать [границы API](docs/api/README.md) и примеры ответов для допуска и готовности. После проверки C03 подключить сессию к React в C04. До появления профилей A в API возвращается `profile_id: null`.
3. Подготовить входы [сайта библиотеки](docs/architecture/matching_algorithm.md). Результаты контрольного набора — ожидания для будущих тестов PHP. Исходного teammatch_demo.py в проекте нет.

[Запуск](README.md) · [Правила сотрудничества](docs/planning/TEAM_WORKFLOW.md) · [Журнал](docs/development/DEVELOPMENT_LOG.md)
