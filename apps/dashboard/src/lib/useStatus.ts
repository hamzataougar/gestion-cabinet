import { useMutation, useQueryClient } from '@tanstack/react-query'
import { api } from './api'
import type { AppointmentStatus } from './types'

export const NEXT_STATUS: Partial<Record<AppointmentStatus, { to: AppointmentStatus; label: string }>> = {
  pending: { to: 'confirmed', label: 'status.confirmed' },
  confirmed: { to: 'arrived', label: 'today.checkIn' },
  arrived: { to: 'in_consultation', label: 'today.start' },
  in_consultation: { to: 'done', label: 'today.finish' },
}

export function useUpdateStatus() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: ({ ulid, status }: { ulid: string; status: AppointmentStatus }) =>
      api(`/appointments/${ulid}/status`, { method: 'PATCH', json: { status } }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['today'] })
      qc.invalidateQueries({ queryKey: ['appointments'] })
      qc.invalidateQueries({ queryKey: ['notifications'] })
    },
  })
}
