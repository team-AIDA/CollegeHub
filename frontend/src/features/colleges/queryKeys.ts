import type { Account, Membership } from '@/features/auth/session'

export type CollegeContext = {
  userId: Account['user_id']
  membership: Membership
}

// Общая часть ключа для всех данных A–D. Порядок ролей не меняет права.
export function collegeKey({ userId, membership }: CollegeContext) {
  return ['college', userId, membership.college_id, membership.membership_id, [...membership.roles].sort().join(',')] as const
}
