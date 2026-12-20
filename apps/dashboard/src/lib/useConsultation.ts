import { useMutation } from '@tanstack/react-query'
import { useNavigate } from '@tanstack/react-router'
import { api } from './api'

/** Démarre (ou rouvre) la consultation d'un rendez-vous, puis ouvre l'écran de consultation. */
export function useStartConsultation() {
  const navigate = useNavigate()
  return useMutation({
    mutationFn: (appointment: string) => api<{ ulid: string }>(`/appointments/${appointment}/consultation`, { method: 'POST' }),
    onSuccess: (c) => navigate({ to: '/consultations/$ulid', params: { ulid: c.ulid } }),
  })
}

export function useNewConsultation() {
  const navigate = useNavigate()
  return useMutation({
    mutationFn: (patient: string) => api<{ ulid: string }>('/consultations', { method: 'POST', json: { patient } }),
    onSuccess: (c) => navigate({ to: '/consultations/$ulid', params: { ulid: c.ulid } }),
  })
}
