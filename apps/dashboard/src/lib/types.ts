export type AppointmentStatus =
  | 'pending' | 'confirmed' | 'arrived' | 'in_consultation' | 'done' | 'no_show' | 'cancelled'

export interface PatientSummary {
  ulid: string
  file_number: string
  first_name: string
  last_name: string
  full_name: string
  sex: 'male' | 'female' | null
  birth_date: string | null
  age: number | null
  phone: string | null
}

export interface Appointment {
  ulid: string
  starts_at: string
  ends_at: string
  status: AppointmentStatus
  source: 'desk' | 'online' | 'phone' | 'whatsapp' | string
  is_urgent: boolean
  type: { id: number; name: string; color: string } | null
  practitioner: { ulid: string; name: string; color: string } | null
  patient: PatientSummary | null
  checked_in_at: string | null
  patient_message: string | null
  internal_note?: string | null
  /** false : réservation en ligne sans code de vérification ; null : sans objet. */
  phone_verified?: boolean | null
  allergies?: string[]
  insurer?: string | null
}

export interface Me {
  user: { ulid: string; first_name: string; last_name: string; email: string; locale: string; two_factor_enabled: boolean; two_factor_required: boolean; is_platform_admin: boolean }
  cabinets: { ulid: string; name: string; is_owner: number | boolean }[]
  cabinet: { ulid: string; name: string; timezone: string; message_credit_balance: number }
  /** manual : mode gratuit, rien ne part tout seul. */
  messaging: 'manual' | 'auto'
  roles: string[]
  permissions: string[]
}

export interface Today {
  date: string
  kpis: { appointments: number; online: number; waiting: number; average_wait_minutes: number | null; confirmed: number; collected: number; paid_count: number }
  appointments: Appointment[]
  waiting_room: Appointment[]
  next: Appointment | null
  site_week: { visitors: number; bookings: number; whatsapp: number; phone: number } | null
  credits: number
}

export interface Paginated<T> { data: T[]; meta: { total: number; page: number; last_page: number } }

export interface PatientRow extends PatientSummary { insurer: string | null; appointments_count: number; last_visit: string | null }

export interface PatientFile { ulid: string; title: string; type: 'lab_result' | 'imaging' | 'letter' | 'report' | 'other'; document_date: string | null; mime_type: string; size_bytes: number; created_at: string }

export interface PatientDetail extends PatientSummary {
  email: string | null
  address: string | null
  city: string | null
  city_id: number | null
  first_name_ar: string | null
  last_name_ar: string | null
  cin: string | null
  phone_secondary: string | null
  profession: string | null
  referring_doctor: string | null
  emergency_contact_name: string | null
  emergency_contact_phone: string | null
  notes: string | null
  whatsapp_opt_in: boolean
  archived_at: string | null
  preferred_locale: string | null
  blood_group: string | null
  insurances: { insurer_id: number; insurer: string; code: string; membership_number: string | null; relation: string | null; insured_name: string | null; valid_until: string | null }[]
  appointments: Appointment[]
  invoices?: { ulid: string; number: string; issued_on: string; total: number; amount_paid: number; status: string }[]
  medical?: {
    histories: { type: string; label: string; note?: string | null }[]
    treatments: { label: string; dosage?: string | null }[]
    allergies?: { label: string; severity?: string | null }[]
    vitals: { measured_at: string; weight_kg: number | null; height_cm: number | null; systolic: number | null; diastolic: number | null; heart_rate: number | null; temperature_c: number | null }[]
    consultations: { ulid: string; started_at: string; reason: string | null; diagnosis: string | null; examination: string | null; plan: string | null; status: string; practitioner: string }[]
    files: PatientFile[]
    prescriptions: { ulid: string; issued_on: string; status: string; items: { label: string; dosage: string | null; duration_days: number | null }[] }[]
  }
}

export interface Consultation { ulid: string; started_at: string; reason: string | null; diagnosis: string | null; status: string; practitioner: string; patient: PatientSummary }
export interface Prescription { ulid: string; issued_on: string; status: string; verification_code: string; sent_via: string | null; practitioner: string; patient: PatientSummary; items: { label: string; dosage: string | null; duration_days: number | null }[] }
export interface Invoice { ulid: string; number: string; issued_on: string; total: number; amount_paid: number; balance: number; status: string; patient: PatientSummary }
