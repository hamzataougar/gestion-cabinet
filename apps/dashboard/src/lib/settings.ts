import { useMutation, useQueryClient } from '@tanstack/react-query'
import { api, ApiError } from './api'

export interface Practitioner {
  ulid: string; name: string; title: string; first_name: string; last_name: string; specialty: string | null; specialty_id: number | null
  inpe: string | null; order_number: string | null; default_fee: string | null; color: string; is_active: boolean; signature: string | null; stamp: string | null
  schedules: { weekday: number; start: string; end: string }[]
  absences: { id: number; type: string; reason: string | null; starts_at: string; ends_at: string }[]
  online_booking: { is_enabled: boolean; requires_confirmation: boolean; min_notice_hours: number; max_days_ahead: number; allow_new_patients: boolean; message_fr: string | null; message_ar: string | null } | null
}
export interface ApptType { id: number; name_fr: string; name_ar: string | null; duration_minutes: number; color: string; default_price: string | null; is_bookable_online: boolean; new_patients_only: boolean; is_active: boolean }

export interface Act { id: number; code: string | null; nomenclature_code: string | null; name: string; price: string; is_active: boolean }

export interface SettingsData {
  cabinet: { ulid: string; name: string; legal_name: string | null; ice: string | null; address: string | null; postal_code: string | null; city_id: number | null; city: string | null; phone: string | null; whatsapp_phone: string | null; email: string | null; latitude: string | null; longitude: string | null; timezone: string; default_locale: 'fr' | 'ar'; status: string; logo: string | null }
  settings: { slot_minutes: number; invoice_prefix: string; invoice_next_number: number; payment_methods: string[]; prescription_layout: { header?: string; footer?: string } | null; cndp_number: string | null; reminder_message: { fr: string | null; ar: string | null }; reminder_default: { fr: string; ar: string }; require_two_factor: boolean; two_factor_imposed: boolean } | null
  acts: Act[]
  cities: { id: number; name_fr: string }[]
  specialties: { id: number; name_fr: string }[]
  reminders: { id: number; channel: string; minutes_before: number; template_key: string; is_active: boolean }[]
  invitations: { id: number; email: string; role: string; expires_at: string }[]
  team: { ulid: string; name: string; email: string; job_title: string | null; is_owner: boolean; status: string; two_factor: boolean; roles: string[]; last_login_at: string | null }[]
  practitioners: Practitioner[]
  appointment_types: ApptType[]
  services: { id: number; name_fr: string; description_fr: string | null; is_public: boolean }[]
  license: { name: string; purchased_on: string; max_practitioners: number } | null
  service_contract: { name: string; starts_on: string; ends_on: string; status: string } | null
  conflicts?: number
}

/** Toute écriture renvoie la page de paramètres à jour : on remplace le cache directement. */
export function useSettingsWrite<V>(method: string, path: (v: V) => string, body: (v: V) => unknown = (v) => v, onDone?: (d: SettingsData) => void) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (v: V) => api<SettingsData>(path(v), { method, json: method === 'DELETE' ? undefined : body(v) }),
    onSuccess: (d) => {
      qc.setQueryData(['settings'], d)
      qc.invalidateQueries({ queryKey: ['me'] })
      qc.invalidateQueries({ queryKey: ['booking-options'] })
      onDone?.(d)
    },
  })
}

export const fieldError = (err: unknown, key: string) => (err instanceof ApiError ? err.errors?.[key]?.[0] : undefined)
export const formError = (err: unknown) => (err instanceof ApiError && !err.errors ? err.message : err instanceof ApiError ? null : err ? String(err) : null)
