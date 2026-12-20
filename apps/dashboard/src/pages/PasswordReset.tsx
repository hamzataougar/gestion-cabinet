import { useMutation } from '@tanstack/react-query'
import { Link, useNavigate, useParams, useSearch } from '@tanstack/react-router'
import { useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { AuthAside } from '../components/AuthAside'
import { Button, Field, inputCls } from '../components/ui'
import { api } from '../lib/api'
import { fieldError, formError } from '../lib/settings'

function Shell({ children }: { children: ReactNode }) {
  return (
    <div className="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">
      <div className="flex flex-col justify-center px-6 py-12 sm:px-16">
        <div className="mx-auto w-full max-w-sm">
          <div className="mb-10 flex items-center gap-2.5">
            <div className="flex size-10 items-center justify-center rounded-xl bg-accent font-display text-lg font-bold text-paper">T</div>
            <p className="font-display text-xl font-bold text-ink">Tabib Pro</p>
          </div>
          {children}
        </div>
      </div>
      <AuthAside />
    </div>
  )
}

const back = 'mt-6 inline-block text-sm font-medium text-accent hover:underline'

export function ForgotPasswordPage() {
  const { t } = useTranslation()
  const [email, setEmail] = useState('')
  const m = useMutation({ mutationFn: () => api('/auth/forgot-password', { method: 'POST', json: { email } }) })

  return (
    <Shell>
      <h1 className="font-display text-3xl font-bold text-ink">{t('reset.forgotTitle')}</h1>
      {m.isSuccess ? (
        <p role="status" className="mt-4 rounded-xl bg-accent-soft px-4 py-3 text-ink">{t('reset.sent', { email })}</p>
      ) : (
        <>
          <p className="mt-2 mb-8 text-muted">{t('reset.forgotHint')}</p>
          <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); m.mutate() }}>
            <Field label={t('login.email')} error={fieldError(m.error, 'email')}>
              <input type="email" required autoComplete="email" autoFocus className={inputCls} value={email} onChange={(e) => setEmail(e.target.value)} />
            </Field>
            {formError(m.error) && <p role="alert" className="rounded-xl bg-danger-soft px-3 py-2 text-sm text-danger">{formError(m.error)}</p>}
            <Button type="submit" variant="dark" className="h-12" disabled={m.isPending}>{t('reset.send')}</Button>
          </form>
        </>
      )}
      <Link to="/login" className={back}>{t('reset.back')}</Link>
    </Shell>
  )
}

export function ResetPasswordPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const { token } = useParams({ from: '/mot-de-passe/$token' })
  const { email = '' } = useSearch({ from: '/mot-de-passe/$token' })
  const [f, setF] = useState({ password: '', password_confirmation: '' })
  const m = useMutation({
    mutationFn: () => api('/auth/reset-password', { method: 'POST', json: { token, email, ...f } }),
    onSuccess: () => setTimeout(() => navigate({ to: '/login' }), 2500),
  })
  const linkError = fieldError(m.error, 'email')

  return (
    <Shell>
      <h1 className="font-display text-3xl font-bold text-ink">{t('reset.title')}</h1>
      {m.isSuccess ? (
        <p role="status" className="mt-4 rounded-xl bg-accent-soft px-4 py-3 text-ink">{t('reset.done')}</p>
      ) : (
        <>
          <p className="mt-2 mb-8 text-muted"><bdi>{email}</bdi></p>
          <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); m.mutate() }}>
            <Field label={t('invite.newPassword')} error={fieldError(m.error, 'password')}>
              <input type="password" required autoFocus autoComplete="new-password" className={inputCls} value={f.password} onChange={(e) => setF({ ...f, password: e.target.value })} />
            </Field>
            <Field label={t('invite.confirm')}>
              <input type="password" required autoComplete="new-password" className={inputCls} value={f.password_confirmation} onChange={(e) => setF({ ...f, password_confirmation: e.target.value })} />
            </Field>
            <p className="-mt-2 text-[13px] text-muted">{t('invite.rules')}</p>
            {(linkError || formError(m.error)) && (
              <p role="alert" className="rounded-xl bg-danger-soft px-3 py-2 text-sm text-danger">
                {linkError ? <>{t('reset.expired')} <Link to="/mot-de-passe" className="font-semibold underline">{t('reset.again')}</Link></> : formError(m.error)}
              </p>
            )}
            <Button type="submit" variant="dark" className="h-12" disabled={m.isPending}>{t('reset.submit')}</Button>
          </form>
        </>
      )}
      <Link to="/login" className={back}>{t('reset.back')}</Link>
    </Shell>
  )
}
