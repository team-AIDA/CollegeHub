import type { Membership } from '@/features/auth/session'
import { http } from '@/services/http'

export async function getMembership(collegeId: number, signal: AbortSignal) {
  const { data } = await http.get<Membership>('/colleges/' + collegeId + '/membership', { signal })
  return data
}
