import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api, qs } from '../lib/api'
import { phone } from '../lib/format'
import type { Paginated, PatientRow } from '../lib/types'
import { inputCls } from './ui'

export type PickedPatient = { ulid: string; full_name: string }

/** Recherche de patient par nom, téléphone ou n° de dossier. */
export function PatientPicker({ value, onChange, autoFocus }: { value: PickedPatient | null; onChange: (p: PickedPatient | null) => void; autoFocus?: boolean }) {
  const { t } = useTranslation()
  const [search, setSearch] = useState('')
  const q = useQuery({
    queryKey: ['patients', 'pick', search],
    queryFn: () => api<Paginated<PatientRow>>(`/patients${qs({ search })}`),
    enabled: search.length >= 2 && !value,
  })
  if (value) {
    return (
      <div className="flex items-center justify-between rounded-xl bg-accent-soft px-3 py-2.5 font-semibold text-ink">
        {value.full_name}
        <button type="button" className="text-sm text-accent" onClick={() => onChange(null)}>{t('common.change')}</button>
      </div>
    )
  }
  return (
    <div className="relative">
      <input autoFocus={autoFocus} aria-label={t('agenda.patient')} className={`${inputCls} w-full`} value={search} onChange={(e) => setSearch(e.target.value)} placeholder={t('agenda.searchPatient')} />
      {q.data && q.data.data.length > 0 && (
        <ul className="absolute inset-x-0 top-12 z-20 max-h-60 overflow-y-auto rounded-xl border border-line bg-card shadow-lg">
          {q.data.data.slice(0, 8).map((p) => (
            <li key={p.ulid}>
              <button type="button" className="flex w-full justify-between gap-3 px-3 py-2 text-start hover:bg-paper" onClick={() => onChange(p)}>
                <span className="font-medium">{p.full_name}</span>
                <span className="text-sm text-muted">{p.file_number} · <span dir="ltr">{phone(p.phone)}</span></span>
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
