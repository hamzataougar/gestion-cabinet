import { BellRing, CalendarCheck, FileSignature, Globe } from 'lucide-react'
import { useTranslation } from 'react-i18next'

/** Panneau décoratif des écrans de connexion : ce que fait le produit, sans chiffres non prouvés. */
export function AuthAside() {
  const { t } = useTranslation()
  const items = [[Globe, 'aside.site'], [CalendarCheck, 'aside.agenda'], [BellRing, 'aside.reminders'], [FileSignature, 'aside.records']] as const
  return (
    <div className="relative hidden overflow-hidden bg-ink p-14 text-[#F2F1EA] lg:flex lg:flex-col lg:justify-end">
      <div className="absolute -end-24 -top-24 size-96 rounded-full bg-accent/40 blur-3xl" />
      <div className="absolute start-10 top-1/3 size-72 rounded-full bg-cta/20 blur-3xl" />
      <div className="relative max-w-lg">
        <p className="mb-4 text-sm font-semibold tracking-[.08em] text-cta uppercase">{t('aside.eyebrow')}</p>
        <p className="font-display text-4xl leading-tight font-bold">{t('aside.title')}</p>
        <ul className="mt-10 grid gap-5">
          {items.map(([Icon, k]) => (
            <li key={k} className="flex items-start gap-3.5">
              <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-ink-2 text-cta"><Icon size={19} /></span>
              <span className="pt-2 text-[15px] text-[#D5E2DE]">{t(k)}</span>
            </li>
          ))}
        </ul>
      </div>
    </div>
  )
}
