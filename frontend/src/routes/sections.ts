export const sections = {
  skills: { title: 'Карта навыков', description: 'Навыки, подтверждённые уровни и цели обучения' },
  projects: { title: 'Проекты', description: 'Проекты колледжа, открытые места и заявки' },
  matching: { title: 'Подбор команды', description: 'Рекомендации и сравнение составов команд' },
  portfolio: { title: 'Цифровой паспорт', description: 'Личные вклады в проекты и подтверждения' },
}

export type Section = keyof typeof sections
