import clsx, { type ClassValue } from 'clsx'
import { twMerge } from 'tailwind-merge'
import type { ButtonHTMLAttributes, ReactNode } from 'react'
import { X } from 'lucide-react'
import { useEffect, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { initials } from '../lib/format'

export const cn = (...c: ClassValue[]) => twMerge(clsx(c))

export function Card({ className, children }: { className?: string; children: ReactNode }) {
  return <section className={cn('rounded-[18px] border-[1.5px] border-line bg-card p-5 sm:p-6', className)}>{children}</section>
}

export function CardTitle({ children, action }: { children: ReactNode; action?: ReactNode }) {
  return (
    <div className="mb-3 flex items-center justify-between gap-3">
      <h2 className="font-display text-xl font-bold text-ink">{children}</h2>
      {action}
    </div>
  )
}

export function PageHeader({ eyebrow, title, actions }: { eyebrow?: ReactNode; title: ReactNode; actions?: ReactNode }) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-4">
      <div>
        {eyebrow && <p className="mb-1.5 text-sm font-semibold tracking-[.06em] text-accent uppercase">{eyebrow}</p>}
        <h1 className="font-display text-3xl font-bold text-ink sm:text-[34px]">{title}</h1>
      </div>
      {actions && <div className="flex flex-wrap gap-3">{actions}</div>}
    </div>
  )
}

export function Kpi({ label, value, hint, tone = 'muted' }: { label: string; value: ReactNode; hint?: ReactNode; tone?: 'muted' | 'accent' | 'danger' }) {
  return (
    <div className="min-w-0 rounded-2xl border-[1.5px] border-line bg-card p-4 sm:p-5">
      <p className="text-sm text-muted">{label}</p>
      <p className="tabular mt-1.5 font-display text-2xl sm:text-[32px] leading-tight font-bold text-ink">{value}</p>
      {hint && <p className={cn('mt-1 text-[13px]', tone === 'accent' ? 'text-accent' : tone === 'danger' ? 'text-danger' : 'text-muted')}>{hint}</p>}
    </div>
  )
}

type BtnVariant = 'primary' | 'secondary' | 'ghost' | 'dark'
export function Button({ variant = 'secondary', className, ...p }: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: BtnVariant }) {
  return (
    <button
      {...p}
      className={cn(
        'inline-flex h-11 items-center justify-center gap-2 rounded-xl px-5 font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50',
        variant === 'primary' && 'bg-cta text-[#1B1208] hover:bg-[#E2834A]',
        variant === 'secondary' && 'border-[1.5px] border-[#D6D1C4] bg-card text-ink hover:border-accent',
        variant === 'ghost' && 'px-3 text-accent hover:bg-accent-soft',
        variant === 'dark' && 'bg-ink text-paper hover:bg-ink-3',
        className,
      )}
    />
  )
}

const STATUS_STYLE: Record<string, string> = {
  done: 'bg-line-soft text-[#3F4B4B]',
  in_consultation: 'bg-accent text-paper',
  arrived: 'bg-accent-soft text-[#145746]',
  confirmed: 'bg-cta-soft text-[#8A3D12]',
  pending: 'bg-[#F3F1EA] text-[#4A5656]',
  no_show: 'bg-danger-soft text-danger',
  cancelled: 'bg-danger-soft text-danger line-through',
  paid: 'bg-accent-soft text-[#145746]',
  partially_paid: 'bg-cta-soft text-[#8A3D12]',
  issued: 'bg-[#F3F1EA] text-[#4A5656]',
  signed: 'bg-accent-soft text-[#145746]',
  draft: 'bg-[#F3F1EA] text-[#4A5656]',
  read: 'bg-accent-soft text-[#145746]',
  delivered: 'bg-[#F3F1EA] text-[#4A5656]',
  failed: 'bg-danger-soft text-danger',
  published: 'bg-accent-soft text-[#145746]',
  active: 'bg-accent-soft text-[#145746]',
  new: 'bg-cta-soft text-[#8A3D12]',
}
export const STATUS_BAR: Record<string, string> = {
  done: '#C9C4B6', in_consultation: '#176B57', arrived: '#3E9B82', confirmed: '#E9925E', pending: '#D6D1C4', no_show: '#B4442A', cancelled: '#B4442A',
}

export function StatusBadge({ status }: { status: string }) {
  const { t } = useTranslation()
  return (
    <span className={cn('inline-flex shrink-0 items-center rounded-full px-3 py-1 text-[13px] font-semibold whitespace-nowrap', STATUS_STYLE[status] ?? 'bg-line-soft text-muted')}>
      {t(`status.${status}`, { defaultValue: status })}
    </span>
  )
}

export function Avatar({ name, color = '#176B57', size = 36 }: { name: string; color?: string; size?: number }) {
  return (
    <span
      aria-hidden
      className="inline-flex shrink-0 items-center justify-center rounded-full font-display font-bold text-paper"
      style={{ width: size, height: size, background: color, fontSize: size * 0.38 }}
    >
      {initials(name)}
    </span>
  )
}

export function Spinner({ label }: { label?: string }) {
  const { t } = useTranslation()
  return (
    <div role="status" className="flex items-center gap-3 p-6 text-muted">
      <span className="size-5 animate-spin rounded-full border-2 border-line border-t-accent" />
      {label ?? t('common.loading')}
    </div>
  )
}

export function Empty({ children }: { children?: ReactNode }) {
  const { t } = useTranslation()
  return <p className="rounded-xl bg-paper p-6 text-center text-muted">{children ?? t('common.empty')}</p>
}

export function ErrorBox({ error, onRetry }: { error: unknown; onRetry?: () => void }) {
  const { t } = useTranslation()
  const status = (error as { status?: number })?.status
  return (
    <div role="alert" className="rounded-2xl border-[1.5px] border-danger/30 bg-danger-soft p-6 text-danger">
      <p className="font-semibold">{status === 403 ? t('common.forbidden') : t('common.error')}</p>
      {status !== 403 && onRetry && (
        <button className="mt-2 font-semibold underline" onClick={onRetry}>
          {t('common.retry')}
        </button>
      )}
    </div>
  )
}

export function Table({ head, children }: { head: ReactNode[]; children: ReactNode }) {
  return (
    <div className="-mx-5 overflow-x-auto sm:-mx-6">
      <table className="w-full min-w-[640px] border-collapse text-[15px]">
        <thead>
          <tr className="text-start text-[13px] text-muted">
            {head.map((h, i) => (
              <th key={i} className="px-3 py-2 text-start font-medium first:ps-5 last:pe-5 sm:first:ps-6 sm:last:pe-6">{h}</th>
            ))}
          </tr>
        </thead>
        <tbody>{children}</tbody>
      </table>
    </div>
  )
}

export function Td({ children, className }: { children?: ReactNode; className?: string }) {
  return <td className={cn('border-t border-line-soft px-3 py-3 first:ps-5 last:pe-5 sm:first:ps-6 sm:last:pe-6', className)}>{children}</td>
}

export function Pager({ page, last, onChange }: { page: number; last: number; onChange: (p: number) => void }) {
  const { t } = useTranslation()
  if (last <= 1) return null
  return (
    <div className="mt-4 flex items-center justify-between text-sm text-muted">
      <span>{t('common.page', { page, last })}</span>
      <div className="flex gap-2">
        <Button className="h-9 px-3" disabled={page <= 1} onClick={() => onChange(page - 1)}>{t('common.previous')}</Button>
        <Button className="h-9 px-3" disabled={page >= last} onClick={() => onChange(page + 1)}>{t('common.next')}</Button>
      </div>
    </div>
  )
}

export function Field({ label, children, error }: { label: string; children: ReactNode; error?: string }) {
  return (
    <label className="flex flex-col gap-1.5 text-sm font-medium text-ink">
      {label}
      {children}
      {error && <span className="text-[13px] font-normal text-danger">{error}</span>}
    </label>
  )
}

/** Comme Field, sans <label> : pour un champ qui contient des boutons (un <label> renverrait le clic vers le premier d'entre eux). */
export function FieldGroup({ label, children, error }: { label: string; children: ReactNode; error?: string }) {
  return (
    <div role="group" aria-label={label} className="flex flex-col gap-1.5 text-sm font-medium text-ink">
      <span>{label}</span>
      {children}
      {error && <span className="text-[13px] font-normal text-danger">{error}</span>}
    </div>
  )
}

export const inputCls = 'h-11 min-w-0 rounded-xl border-[1.5px] border-line bg-card px-3 text-[15px] font-normal text-text outline-none focus:border-accent disabled:border-transparent disabled:bg-paper disabled:text-text disabled:resize-none'

/** Histogramme simple en SVG (pas de dépendance graphique). */
export function Bars({ data, color = '#176B57', format = (n: number) => String(n), height = 180 }: { data: { label: string; value: number }[]; color?: string; format?: (n: number) => string; height?: number }) {
  const max = Math.max(1, ...data.map((d) => d.value))
  return (
    <div className="flex items-end gap-2" style={{ height }}>
      {data.map((d, i) => (
        <div key={i} className="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5">
          <span className="tabular text-[11px] text-muted opacity-0 transition-opacity group-hover:opacity-100">{format(d.value)}</span>
          <div className="w-full rounded-t-md" style={{ height: `${(d.value / max) * 100}%`, background: color, minHeight: 2 }} title={`${d.label} · ${format(d.value)}`} />
          <span className="truncate text-[11px] text-muted">{d.label}</span>
        </div>
      ))}
    </div>
  )
}

export function Modal({ open, onClose, title, children, wide }: { open: boolean; onClose: () => void; title: string; children: ReactNode; wide?: boolean }) {
  const { t } = useTranslation()
  const box = useRef<HTMLDivElement>(null)
  const close = useRef(onClose)
  close.current = onClose
  useEffect(() => {
    if (!open) return
    // Sur la fenêtre du navigateur : Échap doit répondre même si le champ actif vient de disparaître.
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape' && [...document.querySelectorAll('[role=dialog]')].at(-1) === box.current) close.current()
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [open])
  if (!open) return null
  return (
    <div className="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-ink/40 p-4 pt-[6vh]" onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
      <div ref={box} role="dialog" aria-modal="true" aria-label={title} className={cn('w-full rounded-[18px] bg-card p-6 shadow-2xl', wide ? 'max-w-3xl' : 'max-w-lg')}>
        <div className="mb-4 flex items-start justify-between gap-4">
          <h2 className="font-display text-2xl font-bold text-ink">{title}</h2>
          <button type="button" aria-label={t('common.close')} className="-me-2 -mt-1 rounded-lg p-2 text-muted hover:bg-paper hover:text-ink" onClick={onClose}><X size={20} /></button>
        </div>
        {children}
      </div>
    </div>
  )
}
