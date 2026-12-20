import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate, useParams } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { AuthAside } from '../components/AuthAside'
import { Button, Field, inputCls, Spinner } from '../components/ui'
import { api } from '../lib/api'
import { fieldError, formError } from '../lib/settings'

interface Invite { email: string; role: string; cabinet: string; existing_account: boolean }

export function InvitationPage() {
  const { t } = useTranslation()
  const { token } = useParams({ from: '/invitation/$token' })
  const navigate = useNavigate()
  const qc = useQueryClient()
  const q = useQuery({ queryKey: ['invitation', token], queryFn: () => api<Invite>(`/invitations/${token}`), retry: false })
  const [f, setF] = useState({ first_name: '', last_name: '', password: '', password_confirmation: '' })
  const m = useMutation({
    mutationFn: () => api<{ login_required?: boolean } | undefined>(`/invitations/${token}/accept`, { method: 'POST', json: f }),
    onSuccess: async (r) => { if (r?.login_required) return navigate({ to: '/login' }); await qc.invalidateQueries({ queryKey: ['me'] }); navigate({ to: '/' }) },
  })
  const err = (k: string) => fieldError(m.error, k)
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value })

  return (
    <div className="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">
      <div className="flex flex-col justify-center px-6 py-12 sm:px-16">
        <div className="mx-auto w-full max-w-sm">
          <div className="mb-10 flex items-center gap-2.5">
            <div className="flex size-10 items-center justify-center rounded-xl bg-accent font-display text-lg font-bold text-paper">T</div>
            <p className="font-display text-xl font-bold text-ink">Tabib Pro</p>
          </div>
          {q.isPending ? <Spinner /> : q.isError ? (
            <>
              <h1 className="font-display text-3xl font-bold text-ink">{t('invite.invalidTitle')}</h1>
              <p className="mt-2 text-muted">{t('invite.invalid')}</p>
            </>
          ) : (
            <>
              <h1 className="font-display text-3xl font-bold text-ink">{t('invite.title', { cabinet: q.data.cabinet })}</h1>
              <p className="mt-2 mb-8 text-muted">{t('invite.subtitle', { email: q.data.email, role: t(`roles.${q.data.role}`) })}</p>
              <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); m.mutate() }}>
                {!q.data.existing_account && (
                  <div className="grid grid-cols-2 gap-3">
                    <Field label={t('settings.f.firstName')} error={err('first_name')}><input required autoComplete="given-name" className={inputCls} value={f.first_name} onChange={set('first_name')} /></Field>
                    <Field label={t('settings.f.lastName')} error={err('last_name')}><input required autoComplete="family-name" className={inputCls} value={f.last_name} onChange={set('last_name')} /></Field>
                  </div>
                )}
                <Field label={q.data.existing_account ? t('invite.currentPassword') : t('invite.newPassword')} error={err('password')}>
                  <input type="password" required autoComplete={q.data.existing_account ? 'current-password' : 'new-password'} className={inputCls} value={f.password} onChange={set('password')} />
                </Field>
                {!q.data.existing_account && (
                  <Field label={t('invite.confirm')}><input type="password" required autoComplete="new-password" className={inputCls} value={f.password_confirmation} onChange={set('password_confirmation')} /></Field>
                )}
                {!q.data.existing_account && <p className="-mt-2 text-[13px] text-muted">{t('invite.rules')}</p>}
                {formError(m.error) && <p role="alert" className="rounded-xl bg-danger-soft px-3 py-2 text-sm text-danger">{formError(m.error)}</p>}
                <Button type="submit" variant="dark" className="h-12" disabled={m.isPending}>{t('invite.join')}</Button>
              </form>
            </>
          )}
        </div>
      </div>
      <AuthAside />
    </div>
  )
}
