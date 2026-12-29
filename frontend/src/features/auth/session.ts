import { isAxiosError } from 'axios'
import { http } from '@/services/http'

export type Membership = {
  college_id: number
  college_name: string
  membership_id: number
  roles: ('student' | 'teacher')[]
  profile_id: number | null
}

export type Account = { user_id: number; memberships: Membership[] }

export function statusOf(error: unknown) {
  return isAxiosError(error) ? error.response?.status : undefined
}

export async function getAccount({ signal }: { signal: AbortSignal }): Promise<Account | null> {
  const { data, status } = await http.get<Account>('/me', {
    signal,
    validateStatus: code => [200, 401, 403].includes(code),
  })
  return status === 200 ? data : null
}

// Cookie CSRF выдаётся вне /api. После входа Axios читает обновлённый токен сам.
async function csrf() {
  await http.get('/sanctum/csrf-cookie', { baseURL: '/' })
}

export async function login(email: string, password: string) {
  await csrf()
  await http.post('/login', { email: email.trim(), password })
}

export async function logout() {
  try {
    await csrf()
    await http.post('/logout')
  } catch (error) {
    if (statusOf(error) !== 401) throw error
  }
}

export function roleLabel(membership: Membership) {
  return membership.roles.map(role => role === 'student' ? 'Студент' : 'Преподаватель').join(' · ')
}
