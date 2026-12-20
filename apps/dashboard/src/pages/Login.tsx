import { useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button, Field, inputCls } from '../components/ui'
import { ApiError } from '../lib/api'
import { login, twoFactorChallenge } from '../lib/auth'
import { AuthAside } from '../components/AuthAside'

const DEMO = [
  ['Dr Salma Bennani', 'dr.bennani@demo.tabibpro.ma'],
  ['Secrétariat', 'secretariat@demo.tabibpro.ma'],
] as const

export function LoginPage() {
  const { t, i18n } = useTranslation()
  const qc = useQueryClient()
  const navigate = useNavigate()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [step2, setStep2] = useState(false)
  const [recovery, setRecovery] = useState(false)
  const [code, setCode] = useState('')

  const verify = async (e: React.FormEvent) => {
    e.preventDefault()
    setBusy(true)
    setError(null)
    try {
      await twoFactorChallenge(code, recovery)
      await qc.invalidateQueries({ queryKey: ['me'] })
      navigate({ to: '/' })
    } catch (err) {
      setError(err instanceof ApiError ? (Object.values(err.errors ?? {})[0]?.[0] ?? err.message) : t('common.error'))
      setCode('')
    } finally {
      setBusy(false)
    }
  }

  const submit = async (e?: React.FormEvent, creds?: [string, string]) => {
    e?.preventDefault()
    setBusy(true)
    setError(null)
    try {
      if (await login(creds?.[0] ?? email, creds?.[1] ?? password)) {
        setStep2(true)
        return
      }
      await qc.invalidateQueries({ queryKey: ['me'] })
      navigate({ to: '/' })
    } catch (err) {
      setError(err instanceof ApiError && err.status === 429 ? err.message : t('login.invalid'))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">
      <div className="flex flex-col justify-center px-6 py-12 sm:px-16">
        <div className="mx-auto w-full max-w-sm">
          <div className="mb-10 flex items-center gap-2.5">
            <div className="flex size-10 items-center justify-center rounded-xl bg-accent font-display text-lg font-bold text-paper">T</div>
            <p className="font-display text-xl font-bold text-ink">Tabib Pro</p>
            <button className="ms-auto text-sm font-semibold text-accent" onClick={() => i18n.changeLanguage(i18n.language === 'ar' ? 'fr' : 'ar')}>{t('common.language')}</button>
          </div>
          {step2 ? (
            <>
              <h1 className="font-display text-3xl font-bold text-ink">{t('login.twoFactorTitle')}</h1>
              <p className="mt-2 mb-8 text-muted">{recovery ? t('login.recoveryHint') : t('login.twoFactorHint')}</p>
              <form className="flex flex-col gap-4" onSubmit={verify}>
                <Field label={recovery ? t('login.recoveryCode') : t('login.code')}>
                  <input autoFocus required dir="ltr" autoComplete="one-time-code" inputMode={recovery ? 'text' : 'numeric'} maxLength={recovery ? 11 : 6}
                    className={`${inputCls} tabular text-center text-xl tracking-[.3em]`} value={code} onChange={(e) => setCode(e.target.value)} />
                </Field>
                {error && <p role="alert" className="rounded-xl bg-danger-soft px-3 py-2 text-sm text-danger">{error}</p>}
                <Button type="submit" variant="dark" className="h-12" disabled={busy}>{t('login.verify')}</Button>
                <button type="button" className="text-sm font-semibold text-accent" onClick={() => { setRecovery(!recovery); setCode(''); setError(null) }}>
                  {recovery ? t('login.useApp') : t('login.useRecovery')}
                </button>
              </form>
            </>
          ) : (
            <>
              <h1 className="font-display text-3xl font-bold text-ink">{t('login.title')}</h1>
              <p className="mt-2 mb-8 text-muted">{t('login.subtitle')}</p>
            <form className="flex flex-col gap-4" onSubmit={submit}>
              <Field label={t('login.email')}><input type="email" autoComplete="username" required className={inputCls} value={email} onChange={(e) => setEmail(e.target.value)} /></Field>
              <Field label={t('login.password')}><input type="password" autoComplete="current-password" required className={inputCls} value={password} onChange={(e) => setPassword(e.target.value)} /></Field>
              <Link to="/mot-de-passe" className="-mt-2 self-end text-sm font-medium text-accent hover:underline">{t('reset.forgot')}</Link>
              {error && <p role="alert" className="rounded-xl bg-danger-soft px-3 py-2 text-sm text-danger">{error}</p>}
              <Button type="submit" variant="dark" className="h-12" disabled={busy}>{t('login.submit')}</Button>
            </form>
            </>
          )}
          {import.meta.env.DEV && !step2 && (
            <div className="mt-8 rounded-xl border border-dashed border-line p-4">
              <p className="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">{t('login.demo')}</p>
              {DEMO.map(([label, mail]) => (
                <button key={mail} className="flex w-full justify-between py-1 text-sm hover:text-accent" onClick={() => submit(undefined, [mail, 'password'])}>
                  <span className="font-semibold">{label}</span><span className="text-muted">{mail}</span>
                </button>
              ))}
            </div>
          )}
        </div>
      </div>
      <AuthAside />
    </div>
  )
}
