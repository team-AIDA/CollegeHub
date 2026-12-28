# CollegeHub · ER-схема хакатона

Схема для [сокращённого ТЗ](HACKATHON_MVP.md). Раздел 1 реализован в [миграции C02](../../backend/database/migrations/2026_12_27_000001_create_college_access_tables.php). Остальные предметные таблицы пока запланированы. [Предыдущая схема](../archive/2.1/architecture/ER_SCHEMA.md) сохранена для сравнения.

## 1. Доступ и аудит · общая основа

PostgreSQL. Везде PK id bigint, ссылки того же типа, даты событий timestamptz, уровни smallint, статусы text с CHECK. Поля обязательны, кроме помеченных знаком ?. U означает UNIQUE. Для изменяемых строк нужны created_at и updated_at.

**Изоляция.** Глобальные таблицы перечислены явно. У каждой локальной таблицы есть college_id → colleges.id и U(college_id,id). Во всех локальных U и ссылках между локальными таблицами ниже подразумевается первый столбец college_id с обеих сторон. Например, (college_id,profile_id) → student_profiles(college_id,id). Для составных FK добавить соответствующий U родителю. Удаление связанных исторических записей запрещено. На дочерних FK нужны индексы без повторения существующих ключей.

| Таблица | Поля и связи |
|---|---|
| users · глобальная | Существующая Laravel users с name, email U, password и status active/blocked |
| colleges · глобальная | code U, name, status active/blocked |
| college_memberships | user_id → users, status active/blocked, U(user_id) внутри колледжа |
| college_membership_roles | membership_id → college_memberships, role student/teacher, U(membership_id,role) |
| domain_audit_logs | actor_membership_id, action, entity_type, entity_id, occurred_at, safe_summary jsonb. Только добавление, объект события указан типом и ID |

В C02 статус по умолчанию — active, в том числе у существующих пользователей. Триггер PostgreSQL запрещает UPDATE, DELETE и TRUNCATE журнала. FK проверяет колледж автора события. Связь с объектом по entity_type и entity_id проверяет код, который пишет событие.

Все окончания _membership_id ведут к college_memberships, profile_id к student_profiles, skill_id к skills. Роли проверяются по членству. Целостность FK дополняет серверные Policies. Сеанс определяет пользователя, маршрут задаёт проверяемый колледж.

## 2. SkillMap · A

```mermaid
erDiagram
    users ||--o{ college_memberships : user_id
    colleges ||--o{ college_memberships : college_id
    college_memberships ||--o{ college_membership_roles : membership_id
    college_memberships ||--o| student_profiles : membership_id
    career_paths |o--o{ student_profiles : career_path_id
    career_paths ||--o{ career_path_skills : career_path_id
    skills ||--o{ career_path_skills : skill_id
    skills ||--o{ skill_level_criteria : skill_id
    student_profiles ||--o{ student_skills : profile_id
    skills ||--o{ student_skills : skill_id
```

| Таблица | Поля и ограничения |
|---|---|
| skills · глобальная | code U, name, description, category, type skill/competency |
| skill_level_criteria · глобальная | skill_id, level 1–4, version ≥ 1, text, active. U(skill_id,level,version), U(skill_id,level) WHERE active. Зафиксированный текст не переписываем |
| skill_relations · глобальная | from_skill_id и to_skill_id → skills, type prerequisite/related, U(from_skill_id,to_skill_id,type). Концы разные, для related меньший ID первый. В начальных данных проверить отсутствие циклов prerequisite |
| career_paths · глобальная | code U, title, description |
| career_path_skills · глобальная | career_path_id → career_paths, skill_id, target_level 1–4, U(career_path_id,skill_id) |
| student_profiles | membership_id U с ролью student, career_path_id? → career_paths, bio?, available_hours_per_week ≥ 0 |
| student_skills | profile_id, skill_id, self_level 0–4, U(profile_id,skill_id). Нет строки — самооценка не задана |

Смена цели меняет один FK профиля. T читается из career_path_skills. Подтверждённый V приходит из D. Ни одно из этих значений не записывается в student_skills.

## 3. ProjectHub · B

```mermaid
erDiagram
    college_memberships ||--o{ projects : organizer_membership_id
    projects ||--o{ project_positions : project_id
    project_positions ||--o{ project_position_skills : position_id
    projects ||--o{ project_desired_skills : project_id
    project_positions ||--o{ project_applications : position_id
    student_profiles ||--o{ project_applications : profile_id
    project_applications ||--o| project_members : application_id
    project_members |o--o| project_members : mentor_member_id
```

| Таблица | Поля и ограничения |
|---|---|
| projects | organizer_membership_id, title, description, expected_result, weekly_hours > 0, status, published_at?, started_at?, result_url?, result_approved_at?, result_reviewer_membership_id?, completed_at? |
| project_positions | project_id → projects, title, duties, learning, self_assessment_allowed, mentor_skill_id? → skills, mentor_min_level? 1–4. Одно место на строку. U(project_id) WHERE learning |
| project_position_skills | position_id → project_positions, skill_id, minimum_level 0–4, ideal_level? 1–4, outcome_level? 1–4. U(position_id,skill_id). Явный ideal ≥ minimum |
| project_desired_skills | project_id → projects, skill_id, target_level 1–4, U(project_id,skill_id). Это Q |
| project_applications | project_id, position_id, profile_id, status, applied_at, invited_at?, responded_at?, preference? ∈ {0, 0.5, 1}, mentor_consent, mentor_capacity 0/1. U(profile_id,position_id) |
| project_members | application_id U, project_id, position_id U, profile_id, accepted_at, mentor_member_id? U, U(project_id,profile_id) |

- FK заявки (project_id,position_id) → project_positions(project_id,id). FK участника (application_id,project_id,position_id,profile_id) → project_applications(id,project_id,position_id,profile_id). Наставник (project_id,mentor_member_id) → project_members(project_id,id), исключить ссылку на себя. Наставник занимает обычное место, согласие и квота берутся из принятой заявки.
- draft → recruiting → in_progress → completed. Публикация атомарно проверяет 1–4 места, заполненные требования и назначенного проверяющего. У учебной позиции обязательны оба поля наставничества. У остальных оба NULL и запрещён допуск по S. После публикации описание условий, позиции, Q и часы фиксированы.
- applied → invited/rejected/withdrawn. Из invited разрешены accepted/declined/withdrawn/rejected. Несколько откликов одного студента на разные места допустимы. В подбор идут только applied/invited. При принятии остальные активные отклики студента на этот проект и других на занятое место закрываются в той же транзакции.
- Для принятия блокируем проект, затронутые профили в порядке ID, позицию и заявки. Повторно проверяем членство, статус набора, приглашённого, V, место, согласие, часы и наставника. Создаём участника и меняем статус атомарно. Общий замок профиля обязателен и при изменении бюджета. При конфликте вернуть 409. Перед стартом повторно проверить полный состав. При изменении допуска до старта организатор может снять ставшее недопустимым назначение с записью в аудит, освободив зависимое учебное место в той же операции. После старта состав фиксирован.

## 4. TeamMatch · C

Отдельных таблиц нет. A отдаёт профиль, S, T и часы, D — VerifiedLevels. B отдаёт условия, Q, заявки, согласие наставника и принятых участников. Нагрузка — сумма weekly_hours по принятым местам в recruiting и in_progress. При проверке уже принятого участника учитывать текущий проект один раз. Подбор фиксирует занятые места, меняет только выдачу. Запись приглашений и состава остаётся у B. [Формулы](matching_algorithm.md).

<a id="evidence"></a>

## 5. Вклад и паспорт · D

```mermaid
erDiagram
    projects ||--o{ review_assignments : project_id
    college_memberships ||--o{ review_assignments : reviewer_membership_id
    project_members ||--o{ project_contributions : project_member_id
    project_contributions ||--o{ evidence_links : contribution_id
    project_contributions ||--o{ contribution_skills : contribution_id
    project_contributions ||--o{ skill_assessments : contribution_id
    review_assignments ||--o{ skill_assessments : review_assignment_id
    skill_level_criteria ||--o{ skill_assessments : criterion_id
```

| Таблица | Поля и ограничения |
|---|---|
| review_assignments | project_id → projects, reviewer_membership_id, active, assigned_at, ended_at?. U(project_id) WHERE active |
| project_contributions | project_member_id, project_id, profile_id, version ≥ 1, revision ≥ 1, title, description, status, submitted_at?, review_assignment_id?, reviewer_membership_id?, reviewed_at?, comment?, revoked_at?, revoked_by_membership_id?, revoke_reason?. U(project_member_id,version) |
| evidence_links | contribution_id → project_contributions, url, created_at. Ссылка относится к конкретной версии |
| contribution_skills | contribution_id → project_contributions, skill_id, proposed_level? 1–4, U(contribution_id,skill_id) |
| skill_assessments | contribution_id, project_id, profile_id, skill_id, level 1–4, criterion_id, revision ≥ 1, review_assignment_id, reviewer_membership_id, status, submitted_at, reviewed_at?, justification?, revoked_at?, revoked_by_membership_id?, revoke_reason? |

**Связи.** Вклад (project_member_id,project_id,profile_id) → project_members(id,project_id,profile_id). Оценка (contribution_id,project_id,profile_id) → project_contributions(id,project_id,profile_id) и (criterion_id,skill_id,level) → skill_level_criteria(id,skill_id,level) без college_id у глобального критерия. Для обоих решений (review_assignment_id,project_id,reviewer_membership_id) → review_assignments(id,project_id,reviewer_membership_id). В черновике оба поля назначения пусты, с отправки обязательны. Проверять действующее назначение, роль teacher и различие user_id автора работы и проверяющего.

**Версии.** Один логический вклад на участие, logical_id = project_member_id. Начальные version и revision равны 1. Изменение черновика, ссылок, предложений или решения проверяет ожидаемую revision и увеличивает её атомарно. После отправки материалы неизменяемы. Повторная сдача после отказа до завершения создаёт следующую version. Старые строки сохраняются.

**Решения.** Вклад draft → submitted → approved/rejected, одобренный можно перевести в revoked. При отправке для предложенного уровня создать pending с критерием. Без уровня оставить предложение до выбора проверяющим. Оценки pending → approved/rejected, approved → revoked. U(contribution_id,skill_id) WHERE status IN ('pending','approved'). При отказе закрыть ожидающие оценки. При отзыве вклада отозвать действующие оценки атомарно. Для отказа и отзыва обязательна причина. После завершения доступен отзыв с сохранением истории.

**VerifiedLevels.** V — максимум approved оценок навыка профиля с approved вкладом, иначе 0. Не суммировать повторные решения. Паспорт — выборка исходных данных. При отзыве пересчитать V, статус completed сохраняется.

**ProjectReadiness.** D для каждого обязательного участника берёт максимальную version. В blockers попадают missing, draft, submitted. Статусы approved, rejected, revoked означают, что проверка проведена. ready истинно при пустом blockers. B отдельно проверяет полный непустой состав и одобрение итога. Сдача, проверка и завершение блокируют одну строку проекта в начале транзакции, B заново читает готовность перед записью.

## 6. Порядок миграций и проверки

1. Общая основа → статус users, colleges, членства, роли и аудит. Проверить, что составной FK отклоняет связь двух колледжей даже при прямой вставке.
2. A → каталог, критерии, связи, цели, профили, самооценки. Проверить замену цели без потери V.
3. B → проекты, позиции, требования, Q, заявки, участники. Проверить одновременные принятия одного места и разных проектов при общем лимите часов.
4. D → назначения, версии вкладов, ссылки, предложения и оценки. Проверить чужое назначение, конфликт revision, отказ, отзыв и гонку завершения со сдачей.
5. C → запустить контрольный набор на данных A/B/D. Чистый расчёт можно проверять на синтетических входах до миграций.

## 7. Что подтвердить перед миграциями

Предложения этой версии для команды — одна позиция на место, согласие через заявку, квота наставника внутри проекта, один действующий проверяющий проекта и повторная сдача после отказа. Сверить поля и статусы с Дашей и Алиной до реализации. Отчётные выборки AssessmentFacts и PortfolioFacts остаются в архивном объёме. Правила VerifiedLevels и ProjectReadiness сохранены.
