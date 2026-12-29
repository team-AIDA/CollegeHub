# CollegeHub 2.1 — ER-схема MVP

Проект от 22.12.2026 для обсуждения в дни 1–2. Основа — [ТЗ §3–10, 12, 16](CollegeHub_TZ_v2.md), [компетенции](competency_model.md), [подбор](matching_algorithm.md) и [план §2–4](../planning/TEAM_PLAN_4_WEEKS.md). Миграций пока нет. Диаграммы показывают основные связи, таблицы под ними уточняют поля и ограничения.

## Как читать

- Слева родитель, справа дочерние записи. `||` — ровно одна, `o|` или `|o` — до одной, `o{` — от нуля до многих.
- Предложение для PostgreSQL. У всех таблиц PK `id bigint identity`. Все ссылки на id имеют тип bigint. `?` означает NULL, U — UNIQUE. Даты событий — timestamptz, календарные даты — date, уровни — smallint, часы и квоты — целые, флаги — boolean, статусы — text с CHECK. У изменяемых строк есть created_at и updated_at.
- Каждая локальная таблица включает обязательный college_id → colleges.id и U(college_id,id). Во всех локальных FK и U ниже префикс college_id подразумевается. Например, (college_id,profile_id) → student_profiles(college_id,id). Для расширенных FK добавляем соответствующий UNIQUE на стороне родителя. Глобальные справочники доступны по id. Исторические ссылки ON DELETE RESTRICT.
- Все поля *_membership_id ссылаются на college_memberships, profile_id на student_profiles, skill_id на skills, career_path_id на career_paths. Колледж берём из проверенного маршрута. Policy проверяет активность колледжа, членства, роль и область действия при каждом запросе, включая экспорт и файлы.

## 1. Доступ и аудит · ответственного за основу выбрать, интеграция у Антона

```mermaid
erDiagram
    users ||--o{ college_memberships : user_id
    colleges ||--o{ college_memberships : college_id
    college_memberships ||--o{ college_membership_roles : membership_id
    college_memberships ||--o| student_profiles : membership_id
    users ||--o{ admin_changes : actor_user_id
    college_memberships ||--o{ domain_audit_logs : actor_membership_id
```

| Таблица | Поля и правила |
|---|---|
| users | Глобальная. name, email U с нормализацией, password_hash, status, is_platform_admin. Платформенное полномочие отдельно от ролей колледжа |
| colleges | Глобальная. name, code U, status |
| college_memberships | user_id → users, status, U(user_id, college_id). Для всех трёх сущностей active/blocked, регистрацию отделить от выдачи членства |
| college_membership_roles | membership_id, role (college_admin/teacher/curator/student), U(membership_id,role) |
| admin_changes | Глобальный журнал. actor_user_id → users, college_id? → colleges, действие и объект. Для платформенных действий без местного членства |
| domain_audit_logs | actor_membership_id, action, entity_type, entity_id, occurred_at, safe_summary jsonb, correlation_id uuid. Тот же набор событийных полей у admin_changes |

Журналы только дополняются. Пара типа и ID — адрес события, без универсального FK. Сохраняем изменения прав, целей, согласий, статусов, оценок, подбор при принятии и экспорт. Исключаем содержимое документов, секреты и приватные комментарии.

## 2. SkillMap · Ильгиз (A)

```mermaid
erDiagram
    skill_categories ||--o{ skills : category_id
    skills ||--o{ skill_level_criteria : skill_id
    skills ||--o{ skill_relations : from_skill_id
    skills ||--o{ skill_relations : to_skill_id
    skills ||--o{ career_path_skills : skill_id
    career_paths ||--o{ career_path_skills : career_path_id
    career_paths ||--o{ student_career_paths : career_path_id
    student_profiles ||--o{ student_career_paths : profile_id
    specialties |o--o{ student_profiles : specialty_id
    student_profiles ||--o{ student_skills : profile_id
    skills ||--o{ student_skills : skill_id
```

| Таблица | Поля и правила |
|---|---|
| skill_categories | code U, name, description, archived_at? |
| skills | category_id → skill_categories, code U, name, type, description, archived_at? |
| skill_level_criteria | skill_id, level 1–4, version, text, active. U(skill_id,level,version), частичный U(skill_id,level) WHERE active |
| skill_relations | from_skill_id, to_skill_id, type, U(from_skill_id,to_skill_id,type). Разные концы. Для related первый ID меньше второго. Для prerequisite проверка циклов с сериализацией изменений графа |
| career_paths | code U, title, description, archived_at? |
| career_path_skills | career_path_id, skill_id, target_level 1–4, U(career_path_id,skill_id) |
| specialties | С этой строки таблицы локальные. code, name, archived_at?, U(code) |
| student_profiles | membership_id U с ролью student, specialty_id? → specialties, course?, bio?, available_hours_per_week? ≥ 0, opt_in по умолчанию false |
| student_career_paths | profile_id, career_path_id, started_at, changed_at, status active/paused/archived, is_primary. U(profile_id,career_path_id), U(profile_id) WHERE is_primary, основная только active |
| student_skills | profile_id, skill_id, self_level? 0–4, U(profile_id,skill_id) |

S берём из self_level, пропуск отличается от 0. T — максимум target_level по активным целям для каждого навыка. При отсутствии цели T не задан. V поставляет D. Смена основной цели не меняет V и вес подбора.

## 3. ProjectHub · Алина (B)

```mermaid
erDiagram
    college_memberships ||--o{ projects : author_membership_id
    projects ||--o{ project_versions : project_id
    project_versions ||--o{ project_positions : project_version_id
    project_positions ||--o{ project_position_skills : position_id
    project_versions ||--o{ project_desired_skills : project_version_id
    projects ||--o{ project_preferences : project_id
    student_profiles ||--o{ project_preferences : profile_id
    student_profiles ||--o{ project_applications : profile_id
    project_positions ||--o{ project_applications : position_id
    project_applications ||--o{ project_members : application_id
    project_members |o--o{ project_members : mentor_member_id
```

| Таблица | Поля и правила |
|---|---|
| projects | author_membership_id, organizer_membership_id?, mentor_membership_id?, status, moderated_by_membership_id?, moderated_at?, reason?, result_url?, result_approved_at?, result_reviewer_membership_id?, completed_at? |
| project_versions | project_id → projects, version, title, problem, goal, description, expected_result, start_date ≤ end_date, weekly_hours ≥ 0, published_at?, is_current. U(project_id,version), U(project_id) WHERE is_current |
| project_positions | project_id, project_version_id → project_versions того же проекта, title, capacity > 0, duties, result_criteria, learning, self_assessment_allowed, mentor_skill_id?, mentor_min_level? 1–4. Последние два поля заполняются вместе |
| project_position_skills | position_id → project_positions, skill_id, minimum_level?, ideal_level?, outcome_level?, U(position_id,skill_id). При известных значениях ideal ≥ minimum |
| project_desired_skills | project_version_id → project_versions, skill_id, target_level 1–4, U(project_version_id,skill_id) |
| project_preferences | project_id → projects, profile_id, organizer_membership_id, recommendation_consent, changed_at, preference? (0/0.5/1), mentor_consent, mentor_capacity 0–2 по умолчанию 1. U(project_id,profile_id,organizer_membership_id) |
| project_applications | project_id, position_id → project_positions того же проекта, profile_id, status, invited_at?, invitation_expiry?, responded_at?, reason?, U(profile_id,position_id). Предпочтение читаем из project_preferences |
| project_members | application_id, project_id, position_id, profile_id, status active/left, accepted_at, left_at?, reason?, mentor_member_id?, mentor_consent, mentor_capacity. Частичный U(project_id,profile_id) WHERE status='active' |

Составной FK участника (application_id,project_id,position_id,profile_id) → project_applications(id,project_id,position_id,profile_id). Для наставника (project_id,mentor_member_id) → project_members(project_id,id), исключить ссылку на себя. Заявка может иметь несколько исторических периодов участия при повторном наборе. Переходы сохраняются в аудите.

- Проект проходит draft → pending_review → recruiting → in_progress → submitted → completed. Возврат на доработку в draft или in_progress, отмена до завершения с причиной. Перед публикацией нужны модерация студенческого предложения, организатор, наставник и проверенная версия требований. Завершение требует одобрения итога и рассмотрения обязательных вкладов через D.
- Заявка из applied переходит в invited/rejected/withdrawn. Из invited возможны accepted/declined/withdrawn/expired/rejected. При прямом приглашении нужна явная авторизация организатора и согласие на подбор. Повторная попытка использует прежнюю строку с записью события.
- При приглашении и принятии B блокирует проект, позиции, профили и участников-наставников в стабильном порядке. Проверяет актуальную версию, права, срок, резервы, вместимость и условия C. Блокировка профиля защищает от одновременного превышения часов в разных проектах. Принятие студентом, вставка участника и аудит атомарны. Конфликт устаревших данных даёт 409. Отказ или истечение освобождает резерв. Старт требует полного состава без открытых приглашений.

## 4. TeamMatch и сопровождение · Антон (C)

```mermaid
erDiagram
    student_profiles ||--o{ student_staff_assignments : profile_id
    college_memberships ||--o{ student_staff_assignments : staff_membership_id
    student_staff_assignments ||--o{ mentoring_recommendations : assignment_id
    skills |o--o{ mentoring_recommendations : skill_id
    career_paths |o--o{ mentoring_recommendations : career_path_id
```

| Таблица | Поля и правила |
|---|---|
| student_staff_assignments | profile_id, staff_membership_id, assigned_by_membership_id, type mentor/curator, status invited/active/declined/ended, student_consent_at?, staff_consent_at?, started_at?, ended_at?. U(profile_id,staff_membership_id,type) для invited/active |
| mentoring_recommendations | assignment_id, profile_id, author_membership_id вместе → student_staff_assignments(id,profile_id,staff_membership_id), skill_id?, career_path_id?, text, status open/done/declined, responded_at? |

Куратора закрепляет администратор. Персональному наставнику нужны оба согласия. Завершение связи закрывает доступ. Назначение проверяющего оформляется отдельно у D.

**Вход подбора.** C рассчитывает Fit-only и Growth по запросу. До 15 кандидатов и 4 свободных мест. Вход — активные членства, S/T от A, V от D, версия позиции, требования, заявки, согласия и занятые места от B. Нужна заявка либо явное согласие для текущего организатора. Общего opt_in недостаточно. Учитывать отзыв и отказ. Неизвестные часы требуют уточнения до принятия. Из недельного бюджета вычитаем нагрузку активных участий в незавершённых и неотменённых проектах по их версиям.

Наставник учебного места — согласный участник неучебной позиции того же проекта с нужным V и свободной квотой. До принятия читаем согласие и квоту кандидата из project_preferences, после — действующие условия из project_members. Принимать ученика после наставника. Проверять все назначения вместе, включая выход наставника. C возвращает варианты и причины отказа. Только B записывает состав, версию алгоритма и существенные параметры решения в аудит.

## 5. Доказательства и паспорт · Даша (D)

```mermaid
erDiagram
    project_members ||--o{ project_contributions : project_member_id
    student_profiles ||--o{ achievements : profile_id
    achievements ||--o{ achievement_skills : achievement_id
    project_contributions ||--o{ contribution_skills : contribution_id
    skills ||--o{ contribution_skills : skill_id
    skills ||--o{ achievement_skills : skill_id
    project_contributions |o--o{ evidence_links : contribution_id
    achievements |o--o{ evidence_links : achievement_id
    project_contributions |o--o{ evidence_files : contribution_id
    achievements |o--o{ evidence_files : achievement_id
    project_contributions |o--o{ skill_assessments : contribution_id
    achievements |o--o{ skill_assessments : achievement_id
    skill_level_criteria ||--o{ skill_assessments : criterion_id
    college_memberships ||--o{ review_assignments : reviewer_membership_id
    review_assignments ||--o{ skill_assessments : review_assignment_id
```

| Таблица | Поля и правила |
|---|---|
| project_contributions | (project_member_id,profile_id) → project_members(id,profile_id), version, revision, title, description, U(project_member_id,version) |
| achievements | profile_id, logical_id uuid, version, revision, type по §9 ТЗ, title, organizer, event_date, end_date?, result, description, U(profile_id,logical_id,version) |
| evidence_links | contribution_id? → project_contributions или achievement_id? → achievements, url, created_at. CHECK ровно один источник |
| contribution_skills | contribution_id → project_contributions, skill_id → skills, proposed_level? 1–4, U(contribution_id,skill_id) |
| achievement_skills | achievement_id → achievements, skill_id → skills, proposed_level? 1–4, U(achievement_id,skill_id) |
| review_assignments | reviewer_membership_id, scope, project_id? → projects, achievement_id? → achievements, profile_id? → student_profiles, active, assigned_at, ended_at?. CHECK ровно одна ссылка согласно scope, частичный U по проверяющему и каждому заданному объекту при active |
| evidence_files | profile_id владельца, contribution_id? или achievement_id?, original_name, private_path U, mime, size_bytes > 0, hash, created_at |
| skill_assessments | profile_id, revision, submitted_at, reviewed_at?, skill_id, level 1–4, criterion_id, contribution_id? или achievement_id?, review_assignment_id, reviewer_membership_id, justification, status pending/approved/rejected/revoked, даты и данные отзыва |

- На одно участие приходится один логический вклад. Каждая версия получает собственный id и номер version от 1. В API logical_id вклада равен project_member_id, для достижения хранится общий logical_id. Ссылки и предложения навыков относятся к конкретной версии.
- У вкладов, достижений и оценок revision — целое от 1, по умолчанию 1. При изменении сверяем ожидаемое значение и атомарно увеличиваем счётчик. Изменение ссылок, файлов или предложений меняет revision источника. Новая попытка после решения создаёт новую версию.
- При отправке для каждого указанного proposed_level создаётся pending-оценка с критерием. При NULL сохраняется только предложение навыка до выбора уровня и критерия.
- Оба источника имеют status draft/submitted/approved/rejected/revoked, submitted_at?, review_assignment_id?, reviewer_membership_id?, reviewed_at?, comment?, revoked_at?, revoked_by_membership_id?, revoke_reason?. После отправки материалы неизменяемы. Версия — отдельная строка. Разрешено менять состояние проверки. При замене одобренной версии отзываем старую и зависимые подтверждения в одной транзакции.
- Для файла и оценки CHECK ровно одной ссылки на источник. FK (contribution_id,profile_id) → project_contributions(id,profile_id) или (achievement_id,profile_id) → achievements(id,profile_id). ID однозначно задаёт версию. Файлы приватны, доступ по Policy.
- Для решения FK (review_assignment_id,reviewer_membership_id) → review_assignments(id,reviewer_membership_id). В момент проверки обязательны активная роль, подходящая область и другой пользователь. Для вклада требуется назначение на его проект. Само закрепление у C прав проверки не даёт.
- FK (criterion_id,skill_id,level) → skill_level_criteria(id,skill_id,level) сохраняет точную версию критерия. Два частичных U(profile_id,skill_id,ссылка на источник) для соответствующей непустой ссылки и статусов pending/approved. При исправлении отозвать старую оценку и создать новую атомарно.
- **V** — максимум действующих approved оценок по профилю и навыку с одобренным источником. Пустое множество даёт расчётный 0 с подписью «нет подтверждения». Одобрение факта само по себе V не меняет. Паспорт и отчёт читают эти же записи. Для отчёта C доступны только текущие закрепления куратора. Участие фильтруем по пересечению дат, завершение по completed_at, достижение по event_date, оценку по reviewed_at. Считаем логическое достижение один раз.

### Согласованные правила D, B и C

- D вычисляет ProjectReadiness по актуальной версии каждого обязательного вклада. В blockers попадают missing (нет записи), draft и submitted. Статусы approved, rejected и revoked означают, что проверка состоялась. При отсутствии блокировок ready = true независимо от числа оценок. Отклонённый или отозванный вклад не подтверждает навыки.
- B проверяет непустой обязательный состав и принадлежность участников проекту, одобрение итога и повторно запрашивает готовность в транзакции завершения. Изменения вкладов и завершение синхронизируются по проекту. Последующий отзыв не отменяет completed.
- Для C сервис VerifiedLevels возвращает текущий V. PortfolioFacts отдаёт актуальные достижения по event_date (в API occurred_on) и вклады по submitted_at. AssessmentFacts возвращает отдельные действующие одобрения с одобренным источником по reviewed_at. Выбранные даты включительны, в запросе [from, toExclusive) верхняя граница — начало следующего дня. Отдельных таблиц для результатов сервисов нет.

## 6. Порядок миграций и проверки

1. Основа — users, colleges, членства, роли и оба журнала.
2. A — глобальные справочники, затем связи, специальности, профили, самооценки и цели.
3. B — проекты → версии → позиции и требования → предпочтения и заявки → участники с самоссылкой. C после профилей может параллельно создать закрепления и рекомендации.
4. D — достижения и вклады сначала без FK на назначение проверки, затем achievement_skills, contribution_skills, evidence_links, review_assignments, отдельным шагом обратные FK источников на назначение, затем файлы и оценки.
5. Вместе с таблицами создать индексы на дочерние FK и выборки по колледжу. Важны (college_id,profile_id,skill_id,status), (college_id,project_id,status), (college_id,position_id,status), (college_id,reviewer_membership_id,scope,active) и (college_id,staff_membership_id,type,status). Не дублировать существующие уникальные индексы.

После реализации проверить на PostgreSQL по §16 ТЗ. Чужой колледж отклоняется даже при прямой вставке связи. Два одновременных принятия последнего места дают одного участника. Две параллельные заявки в разные проекты не превышают бюджет часов. Отзыв React2 при сохранении React1 возвращает V=1. Смена цели сохраняет V. Завершение закрепления закрывает отчёт и CSV. Это сценарии будущих тестов.

## 7. Что согласовать до миграций

| Вопрос | Предложение и последствие |
|---|---|
| Версии требований | Добавить project_versions к §12. При публикации замораживать версию со всеми позициями. При перенаборе закрыть старые приглашения, уведомить участников и получить новые согласия. Старые участия сохраняют ссылку через позицию |
| Согласие до заявки | Добавить project_preferences к §12. Заявка может ещё отсутствовать. При смене организатора старое согласие ему не передаётся |
| Кто задаёт требования | Автор предлагает, преподаватель проверяет до публикации. Предлагаемые границы minimum 0–4, ideal и outcome 1–4. NULL означает «не задано». Неизвестный обязательный порог блокирует публикацию до уточнения, явный 0 разрешает вход без порога |
| Внеплановые навыки | Разрешать отдельную оценку по критерию с обоснованием и доказательством, сохраняя исходный outcome |
| Специальности | Для MVP локальные specialties по §12. Глобальный справочник кодов отложить до согласования источника |
| Объём MVP | Один версионируемый отчёт на участие согласован. Публичный паспорт опционален. При включении добавить passport_shares с profile_id, token_hash U, разрешённой выборкой, expires_at и revoked_at. Блокировка отзывает ссылку |
| Общая основа | Назначить владельцев авторизации, членств, UI и тестов. Согласовать API, ошибки, подключение маршрутов A/C и порядок PR |
