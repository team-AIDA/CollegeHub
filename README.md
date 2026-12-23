# CollegeHub 2.1

Студент выбирает профессию, видит недостающие навыки, находит проект и подтверждает личный вклад в цифровом паспорте.

**Сейчас проектируем базу данных и согласуем API.** Папки backend и frontend зарезервированы под Laravel 13 и React с TypeScript. Запускать приложение пока рано.

## С чего начать

1. Откройте [памятку команды](docs/learning/CollegeHub_Team_Guide.md). На примере одного студента она объясняет, как связаны четыре модуля.
2. Найдите свою задачу в [кратком плане по неделям](docs/planning/Более%20понятный%20план%20для%20вас.md). Владельцы данных и зависимости описаны в [плане команды](docs/planning/TEAM_PLAN_4_WEEKS.md).
3. Проверьте [текущий статус](PROJECT_CONTEXT.md) и открытые вопросы в §7 [ER-схемы](docs/architecture/ER_SCHEMA.md). Перед миграциями нужно согласовать эти решения.

## Кто за что отвечает

| Участник | Зона работы | Где смотреть |
|---|---|---|
| Ильгиз · A | SkillMap, профиль, цели и самооценка | [Модель компетенций](docs/architecture/competency_model.md) |
| Алина · B | ProjectHub, позиции, заявки, согласие и состав | [ТЗ §6](docs/architecture/CollegeHub_TZ_v2.md) и [ER §3](docs/architecture/ER_SCHEMA.md) |
| Антон · C | TeamMatch, сопровождение, отчётность и интеграция | [Алгоритм подбора](docs/architecture/matching_algorithm.md) |
| Даша · D | Личные вклады, доказательства, уровни и паспорт | [ТЗ §8–9](docs/architecture/CollegeHub_TZ_v2.md) и [ER §5](docs/architecture/ER_SCHEMA.md) |

## Общие материалы

- [Концепция продукта](docs/architecture/product_vision.md) объясняет проблему и сценарий демонстрации.
- [ТЗ 2.1](docs/architecture/CollegeHub_TZ_v2.md) содержит требования и критерии приёмки в §16.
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
