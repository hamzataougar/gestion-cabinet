import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Check, Copy, ShieldCheck } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api } from '../lib/api'
import { useLogout, useMe } from '../lib/auth'
import { fieldError, formError } from '../lib/settings'
import { Button, Field, inputCls, Modal } from './ui'

function RecoveryCodes({ codes }: { codes: string[] }) {
  const { t } = useTranslation()
  const [copied, setCopied] = useState(false)
  return (
    <div className="rounded-xl border-[1.5px] border-cta bg-cta-soft p-4">
      <p className="mb-3 text-sm font-semibold text-[#8A3D12]">{t('account.codesWarning')}</p>
      <ul className="tabular grid grid-cols-2 gap-x-6 gap-y-1 font-mono text-[15px]" dir="ltr">{codes.map((c) => <li key={c}>{c}</li>)}</ul>
      <button className="mt-3 flex items-center gap-1.5 text-sm font-semibold text-accent" onClick={() => navigator.clipboard.writeText(codes.join('\n')).then(() => setCopied(true))}>
        {copied ? <Check size={15} /> : <Copy size={15} />}{copied ? t('account.copied') : t('account.copy')}
      </button>
    </div>
  )
}

/** Plein écran, sans échappatoire autre que la déconnexion : le cabinet (ou la plateforme) exige la double authentification. */
export function TwoFactorGate({ onDone }: { onDone: () => void }) {
  const { t } = useTranslation()
  const logout = useLogout()
  return (
    <main className="flex min-h-screen items-start justify-center bg-paper p-4 pt-[8vh]">
      <div className="w-full max-w-2xl rounded-[18px] border-[1.5px] border-line bg-card p-6 sm:p-8">
        <div className="mb-2 flex items-start justify-between gap-4">
          <h1 className="font-display text-2xl font-bold text-ink">{t('account.forcedTitle')}</h1>
          <button className="shrink-0 text-sm font-semibold text-muted hover:text-ink" onClick={logout}>{t('common.logout')}</button>
        </div>
        <p className="mb-6 text-muted">{t('account.forcedWhy')}</p>
        <TwoFactorSection forced onDone={onDone} />
      </div>
    </main>
  )
}

export function AccountSecurity({ onClose }: { onClose: () => void }) {
  const { t } = useTranslation()
  const [pw, setPw] = useState({ password: '', new_password: '', new_password_confirmation: '' })
  const [pwDone, setPwDone] = useState(false)
  const change = useMutation({ mutationFn: () => api('/account/password', { method: 'PUT', json: pw }), onSuccess: () => { setPw({ password: '', new_password: '', new_password_confirmation: '' }); setPwDone(true) } })
  return (
    <Modal open onClose={onClose} title={t('account.title')} wide>
      <TwoFactorSection />
      <section className="border-t border-line-soft pt-5">
        <h3 className="mb-3 font-display text-lg font-bold text-ink">{t('account.password')}</h3>
        <form onSubmit={(e) => { e.preventDefault(); setPwDone(false); change.mutate() }} className="grid gap-3 sm:grid-cols-3">
          <Field label={t('account.currentPassword')} error={fieldError(change.error, 'password')}><input type="password" required autoComplete="current-password" className={inputCls} value={pw.password} onChange={(e) => setPw({ ...pw, password: e.target.value })} /></Field>
          <Field label={t('invite.newPassword')} error={fieldError(change.error, 'new_password')}><input type="password" required autoComplete="new-password" className={inputCls} value={pw.new_password} onChange={(e) => setPw({ ...pw, new_password: e.target.value })} /></Field>
          <Field label={t('invite.confirm')}><input type="password" required autoComplete="new-password" className={inputCls} value={pw.new_password_confirmation} onChange={(e) => setPw({ ...pw, new_password_confirmation: e.target.value })} /></Field>
          <div className="flex items-center gap-3 sm:col-span-3">
            <Button type="submit" variant="dark" disabled={change.isPending}>{t('account.changePassword')}</Button>
            {pwDone && <span role="status" className="text-sm font-semibold text-accent">{t('account.passwordChanged')}</span>}
            <span className="text-[13px] text-muted">{t('invite.rules')}</span>
          </div>
        </form>
      </section>
    </Modal>
  )
}

function TwoFactorSection({ forced, onDone }: { forced?: boolean; onDone?: () => void }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const { data: me } = useMe()
  const enabled = !forced && !!me?.user.two_factor_enabled
  const [pwd, setPwd] = useState('')
  const [code, setCode] = useState('')
  const [setup, setSetup] = useState<{ qr: string; secret: string } | null>(null)
  const [codes, setCodes] = useState<string[] | null>(null)
  const refresh = () => qc.invalidateQueries({ queryKey: ['me'] })

  const start = useMutation({ mutationFn: () => api<{ qr: string; secret: string }>('/account/two-factor', { method: 'POST', json: { password: pwd } }), onSuccess: (d) => { setSetup(d); setPwd('') } })
  const confirm = useMutation({ mutationFn: () => api<{ recovery_codes: string[] }>('/account/two-factor/confirm', { method: 'POST', json: { code } }), onSuccess: (d) => { setCodes(d.recovery_codes); setSetup(null); setCode(''); if (!forced) refresh() } })
  const disable = useMutation({ mutationFn: () => api('/account/two-factor', { method: 'DELETE', json: { password: pwd } }), onSuccess: () => { setPwd(''); setCodes(null); refresh() } })
  const regen = useMutation({ mutationFn: () => api<{ recovery_codes: string[] }>('/account/two-factor/recovery-codes', { method: 'POST', json: { password: pwd } }), onSuccess: (d) => { setCodes(d.recovery_codes); setPwd('') } })

  return (
      <section className="mb-6">
        <h3 className="mb-1 flex items-center gap-2 font-display text-lg font-bold text-ink">
          <ShieldCheck size={19} className={enabled ? 'text-accent' : 'text-cta'} />{t('account.twoFactor')}
          <span className={`rounded-full px-2 py-0.5 text-xs font-semibold ${enabled ? 'bg-accent-soft text-[#145746]' : 'bg-cta-soft text-[#8A3D12]'}`}>{enabled ? t('account.on') : t('account.off')}</span>
        </h3>
        <p className="mb-4 text-[15px] text-muted">{t('account.twoFactorWhy')}</p>

        {codes && <div className="mb-4"><RecoveryCodes codes={codes} />{forced && <Button variant="primary" className="mt-4" onClick={() => { refresh(); onDone?.() }}>{t('account.codesSaved')}</Button>}</div>}

        {forced && codes ? null : setup ? (
          <form onSubmit={(e) => { e.preventDefault(); confirm.mutate() }} className="grid gap-4 sm:grid-cols-[200px_1fr]">
            <img src={setup.qr} alt={t('account.qrAlt')} className="size-[200px] rounded-xl border border-line-soft bg-white p-2" />
            <div className="grid content-start gap-3">
              <ol className="list-decimal space-y-1 ps-5 text-[15px]"><li>{t('account.step1')}</li><li>{t('account.step2')}</li></ol>
              <p className="text-[13px] text-muted">{t('account.manual')} <code dir="ltr" className="rounded bg-paper px-1.5 py-0.5 text-ink">{setup.secret}</code></p>
              <Field label={t('login.code')} error={fieldError(confirm.error, 'code')}>
                <input autoFocus required dir="ltr" inputMode="numeric" autoComplete="one-time-code" maxLength={6} className={`${inputCls} tabular max-w-[180px] text-center text-lg tracking-[.3em]`} value={code} onChange={(e) => setCode(e.target.value)} />
              </Field>
              <div className="flex gap-2"><Button type="submit" variant="dark" disabled={confirm.isPending}>{t('account.activate')}</Button><Button type="button" onClick={() => setSetup(null)}>{t('common.cancel')}</Button></div>
            </div>
          </form>
        ) : (
          <form onSubmit={(e) => { e.preventDefault(); (enabled ? disable : start).mutate() }} className="flex flex-wrap items-end gap-3">
            <Field label={t('account.currentPassword')} error={fieldError(start.error ?? disable.error ?? regen.error, 'password')}>
              <input type="password" required autoComplete="current-password" className={`${inputCls} w-64`} value={pwd} onChange={(e) => setPwd(e.target.value)} />
            </Field>
            {enabled ? (
              <>
                <Button type="button" disabled={regen.isPending || !pwd} onClick={() => regen.mutate()}>{t('account.newCodes')}</Button>
                {!me?.user.two_factor_required && <Button type="submit" variant="ghost" className="text-danger" disabled={disable.isPending}>{t('account.disable')}</Button>}
              </>
            ) : <Button type="submit" variant="dark" disabled={start.isPending}>{t('account.enable')}</Button>}
          </form>
        )}
        {formError(start.error ?? confirm.error ?? disable.error) && <p className="mt-2 text-sm text-danger">{formError(start.error ?? confirm.error ?? disable.error)}</p>}
      </section>
  )
}
