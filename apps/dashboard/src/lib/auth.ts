import { useQuery, useQueryClient } from '@tanstack/react-query'
import { api, ApiError, ensureCsrf, setCabinet } from './api'
import type { Me } from './types'

export const meQuery = {
  queryKey: ['me'],
  queryFn: () => api<Me>('/me'),
  retry: (n: number, e: unknown) => !(e instanceof ApiError && (e.status === 401 || e.status === 403)) && n < 2,
  staleTime: 5 * 60_000,
}

export function useMe() {
  return useQuery(meQuery)
}

export function useCan() {
  const { data } = useMe()
  return (perm: string) => !!data?.permissions.includes(perm)
}

/** Retourne true si un code de double authentification est demandé (étape 2). */
export async function login(email: string, password: string): Promise<boolean> {
  await ensureCsrf(true)
  const r = await api<{ two_factor?: boolean } | undefined>('/auth/login', { method: 'POST', json: { email, password } })
  return !!r?.two_factor
}

export async function twoFactorChallenge(code: string, recovery: boolean) {
  await api('/auth/two-factor-challenge', { method: 'POST', json: recovery ? { recovery_code: code } : { code } })
}

export function useLogout() {
  const qc = useQueryClient()
  return async () => {
    await api('/auth/logout', { method: 'POST' }).catch(() => undefined)
    setCabinet(null)
    qc.clear()
    window.location.href = '/login'
  }
}
