import { useQuery } from '@tanstack/react-query'
import { ArrowDown, ArrowUp, Camera, Eye, EyeOff, Pencil, Plus, Trash2 } from 'lucide-react'
import { useEffect, useRef, useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { api } from '../lib/api'
import { date } from '../lib/format'
import { fieldError, formError } from '../lib/settings'
import { BLOCK_FIELDS, useSiteWrite, type Block, type SiteData } from '../lib/site'
import { Button, Card, CardTitle, Field, inputCls, Modal, Spinner, StatusBadge } from './ui'

const area = `${inputCls} h-auto py-2.5 leading-relaxed`

function Saved({ show }: { show: boolean }) {
  const { t } = useTranslation()
  return show ? <span role="status" className="text-sm font-semibold text-accent">{t('se.saved')}</span> : null
}

function FormActions({ pending, onClose, error, extra }: { pending: boolean; onClose: () => void; error?: string | null; extra?: ReactNode }) {
  const { t } = useTranslation()
  return (
    <>
      {error && <p role="alert" className="mt-4 rounded-lg bg-danger-soft px-3 py-2 text-sm text-danger">{error}</p>}
      <div className="mt-6 flex items-center gap-2.5">
        {extra}
        <Button type="button" className="ms-auto" onClick={onClose}>{t('common.cancel')}</Button>
        <Button type="submit" variant="dark" disabled={pending}>{t('common.save')}</Button>
      </div>
    </>
  )
}

// ---------------------------------------------------------------- Accueil : textes et sections

function BlockEditor({ b, locales }: { b: Block; locales: string[] }) {
  const { t } = useTranslation()
  const fields = BLOCK_FIELDS[b.type] ?? ['title']
  const init = () => Object.fromEntries(['fr', 'ar'].map((l) => [l, Object.fromEntries(fields.map((f) => [f, b.content?.[l as 'fr']?.[f] ?? '']))])) as Record<'fr' | 'ar', Record<string, string>>
  const [c, setC] = useState(init)
  const serverContent = JSON.stringify(b.content)
  // eslint-disable-next-line react-hooks/exhaustive-deps -- resynchronise après un enregistrement ou une restauration
  useEffect(() => setC(init()), [serverContent])
  const [saved, setSaved] = useState(false)
  const m = useSiteWrite<object>('PATCH', () => `/site/blocks/${b.id}`, (v) => v, () => { setSaved(true); setTimeout(() => setSaved(false), 2500) })
  const dirty = JSON.stringify(c) !== JSON.stringify(init())

  return (
    <section className={`rounded-xl border border-line-soft p-4 ${b.is_visible ? '' : 'bg-paper'}`}>
      <div className="mb-3 flex items-center gap-3">
        <p className="font-display text-lg font-bold text-ink">{t(`se.block.${b.type}`, { defaultValue: b.type })}</p>
        {!b.is_visible && <span className="rounded-full bg-line-soft px-2 py-0.5 text-xs font-semibold text-muted">{t('se.hidden')}</span>}
        {!['hero', 'booking'].includes(b.type) && <button className="ms-auto flex items-center gap-1.5 text-sm font-semibold text-accent" disabled={m.isPending} onClick={() => m.mutate({ is_visible: !b.is_visible })}>
          {b.is_visible ? <><EyeOff size={15} />{t('se.hide')}</> : <><Eye size={15} />{t('se.show')}</>}
        </button>}
      </div>
      {b.is_visible && (
        <form onSubmit={(e) => { e.preventDefault(); m.mutate({ content: c }) }} className="grid gap-3 md:grid-cols-2">
          {(['fr', 'ar'] as const).filter((l) => locales.includes(l)).map((l) => (
            <div key={l} className="grid content-start gap-3" dir={l === 'ar' ? 'rtl' : 'ltr'}>
              <p className="text-xs font-semibold tracking-wide text-muted uppercase">{l === 'fr' ? 'Français' : 'العربية'}</p>
              {fields.map((f) => (
                <Field key={f} label={t(`se.field.${f}`)} error={fieldError(m.error, `content.${l}.${f}`)}>
                  {f === 'text'
                    ? <textarea rows={3} className={area} value={c[l][f]} onChange={(e) => setC({ ...c, [l]: { ...c[l], [f]: e.target.value } })} placeholder={l === 'ar' ? t('se.arFallback') : undefined} />
                    : <input className={inputCls} value={c[l][f]} onChange={(e) => setC({ ...c, [l]: { ...c[l], [f]: e.target.value } })} placeholder={l === 'ar' ? t('se.arFallback') : f === 'eyebrow' ? t('se.eyebrowHint') : undefined} />}
                </Field>
              ))}
            </div>
          ))}
          <div className="flex items-center justify-end gap-3 md:col-span-2">
            <Saved show={saved} />
            <Button type="submit" variant="dark" className="h-10" disabled={!dirty || m.isPending}>{t('common.save')}</Button>
          </div>
        </form>
      )}
    </section>
  )
}

export function ContentTab({ s }: { s: SiteData }) {
  const { t } = useTranslation()
  const home = s.pages.find((p) => p.type === 'home')
  return (
    <Card>
      <CardTitle>{t('se.homeTitle')}</CardTitle>
      <p className="-mt-2 mb-4 text-[15px] text-muted">{t('se.homeHint')}</p>
      <div className="flex flex-col gap-3">
        {home?.blocks.filter((b) => b.type !== 'infos').map((b) => <BlockEditor key={b.id} b={b} locales={s.locales} />)}
      </div>
    </Card>
  )
}

// ---------------------------------------------------------------- Médecin

function ListInput({ label, values, onChange, placeholder }: { label: string; values: string[]; onChange: (v: string[]) => void; placeholder: string }) {
  const { t } = useTranslation()
  return (
    <fieldset>
      <legend className="mb-1.5 text-sm font-medium text-ink">{label}</legend>
      <div className="flex flex-col gap-2">
        {values.map((v, i) => (
          <div key={i} className="flex gap-2">
            <input className={`${inputCls} flex-1`} value={v} placeholder={placeholder} onChange={(e) => onChange(values.map((x, j) => (j === i ? e.target.value : x)))} />
            <button type="button" aria-label={t('common.delete')} className="px-2 text-muted hover:text-danger" onClick={() => onChange(values.filter((_, j) => j !== i))}><Trash2 size={16} /></button>
          </div>
        ))}
        <button type="button" className="flex items-center gap-1.5 self-start text-sm font-semibold text-accent" onClick={() => onChange([...values, ''])}><Plus size={15} />{t('common.add')}</button>
      </div>
    </fieldset>
  )
}

export function DoctorTab({ s }: { s: SiteData }) {
  return <div className="flex flex-col gap-5">{s.practitioners.map((p) => <DoctorCard key={p.ulid} p={p} />)}</div>
}

function DoctorCard({ p }: { p: SiteData['practitioners'][number] }) {
  const { t } = useTranslation()
  const [f, setF] = useState({ bio_fr: p.bio_fr ?? '', bio_ar: p.bio_ar ?? '', languages: p.languages, education: p.education })
  const [saved, setSaved] = useState(false)
  const file = useRef<HTMLInputElement>(null)
  const m = useSiteWrite<typeof f>('PUT', () => `/site/profiles/${p.ulid}`, (v) => v, () => { setSaved(true); setTimeout(() => setSaved(false), 2500) })
  const photo = useSiteWrite<File>('POST', () => `/site/profiles/${p.ulid}/photo`, (v) => { const fd = new FormData(); fd.append('photo', v); return fd })

  return (
    <Card>
      <CardTitle>{p.name}</CardTitle>
      <div className="grid gap-6 lg:grid-cols-[200px_1fr]">
        <div className="flex flex-col items-center gap-3">
          <div className="flex size-40 items-center justify-center overflow-hidden rounded-2xl bg-accent-soft">
            {p.photo ? <img src={p.photo} alt="" className="size-full object-cover" /> : <Camera size={32} className="text-accent" />}
          </div>
          <input ref={file} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={(e) => e.target.files?.[0] && photo.mutate(e.target.files[0])} />
          <Button className="h-10" disabled={photo.isPending} onClick={() => file.current?.click()}><Camera size={16} />{p.photo ? t('se.changePhoto') : t('se.addPhoto')}</Button>
          <p className="text-center text-[13px] text-muted">{photo.isPending ? t('common.loading') : fieldError(photo.error, 'photo') ?? formError(photo.error) ?? t('se.photoHint')}</p>
        </div>
        <form onSubmit={(e) => { e.preventDefault(); m.mutate(f) }} className="grid gap-4 md:grid-cols-2">
          <Field label={t('se.bioFr')}><textarea rows={6} className={area} value={f.bio_fr} onChange={(e) => setF({ ...f, bio_fr: e.target.value })} placeholder={t('se.bioHint')} /></Field>
          <Field label={t('se.bioAr')}><textarea rows={6} dir="rtl" className={area} value={f.bio_ar} onChange={(e) => setF({ ...f, bio_ar: e.target.value })} /></Field>
          <ListInput label={t('se.education')} values={f.education} onChange={(v) => setF({ ...f, education: v })} placeholder={t('se.educationHint')} />
          <ListInput label={t('se.languages')} values={f.languages} onChange={(v) => setF({ ...f, languages: v })} placeholder="Darija" />
          <div className="flex items-center justify-end gap-3 md:col-span-2">
            <Saved show={saved} />
            {formError(m.error) && <span className="text-sm text-danger">{formError(m.error)}</span>}
            <Button type="submit" variant="dark" className="h-10" disabled={m.isPending}>{t('common.save')}</Button>
          </div>
        </form>
      </div>
    </Card>
  )
}

// ---------------------------------------------------------------- Soins et FAQ

type Service = SiteData['services'][number]
type Faq = SiteData['faqs'][number]

function ServiceForm({ item, onClose }: { item: Service | null; onClose: () => void }) {
  const { t } = useTranslation()
  const [f, setF] = useState({ name_fr: item?.name_fr ?? '', name_ar: item?.name_ar ?? '', description_fr: item?.description_fr ?? '', description_ar: item?.description_ar ?? '', is_public: item?.is_public ?? true })
  const m = useSiteWrite<typeof f>(item ? 'PATCH' : 'POST', () => (item ? `/site/services/${item.id}` : '/site/services'), (v) => v, onClose)
  const del = useSiteWrite<number>('DELETE', (id) => `/site/services/${id}`, undefined, onClose)
  return (
    <Modal open onClose={onClose} title={item?.name_fr ?? t('se.newService')} wide>
      <form onSubmit={(e) => { e.preventDefault(); m.mutate(f) }} className="grid gap-4 md:grid-cols-2">
        <Field label={t('se.serviceName')} error={fieldError(m.error, 'name_fr')}><input required className={inputCls} value={f.name_fr} onChange={(e) => setF({ ...f, name_fr: e.target.value })} /></Field>
        <Field label={t('se.serviceNameAr')}><input dir="rtl" className={inputCls} value={f.name_ar} onChange={(e) => setF({ ...f, name_ar: e.target.value })} /></Field>
        <Field label={t('se.description')}><textarea rows={3} className={area} value={f.description_fr} onChange={(e) => setF({ ...f, description_fr: e.target.value })} /></Field>
        <Field label={t('se.descriptionAr')}><textarea rows={3} dir="rtl" className={area} value={f.description_ar} onChange={(e) => setF({ ...f, description_ar: e.target.value })} /></Field>
        <label className="flex items-center gap-2.5 md:col-span-2"><input type="checkbox" className="size-4 accent-[#176B57]" checked={f.is_public} onChange={(e) => setF({ ...f, is_public: e.target.checked })} />{t('se.showOnSite')}</label>
        <div className="md:col-span-2">
          <FormActions pending={m.isPending} onClose={onClose} error={formError(m.error)}
            extra={item && <Button type="button" variant="ghost" className="text-danger" onClick={() => confirm(t('se.confirmDelete')) && del.mutate(item.id)}><Trash2 size={15} />{t('common.delete')}</Button>} />
        </div>
      </form>
    </Modal>
  )
}

function FaqForm({ item, onClose }: { item: Faq | null; onClose: () => void }) {
  const { t } = useTranslation()
  const [f, setF] = useState({ question_fr: item?.question_fr ?? '', answer_fr: item?.answer_fr ?? '', question_ar: item?.question_ar ?? '', answer_ar: item?.answer_ar ?? '', is_published: item?.is_published ?? true })
  const m = useSiteWrite<typeof f>(item ? 'PATCH' : 'POST', () => (item ? `/site/faqs/${item.id}` : '/site/faqs'), (v) => v, onClose)
  const del = useSiteWrite<number>('DELETE', (id) => `/site/faqs/${id}`, undefined, onClose)
  return (
    <Modal open onClose={onClose} title={item ? t('se.editFaq') : t('se.newFaq')} wide>
      <form onSubmit={(e) => { e.preventDefault(); m.mutate(f) }} className="grid gap-4 md:grid-cols-2">
        <Field label={t('se.question')} error={fieldError(m.error, 'question_fr')}><input required className={inputCls} value={f.question_fr} onChange={(e) => setF({ ...f, question_fr: e.target.value })} /></Field>
        <Field label={t('se.questionAr')}><input dir="rtl" className={inputCls} value={f.question_ar} onChange={(e) => setF({ ...f, question_ar: e.target.value })} /></Field>
        <Field label={t('se.answer')} error={fieldError(m.error, 'answer_fr')}><textarea required rows={4} className={area} value={f.answer_fr} onChange={(e) => setF({ ...f, answer_fr: e.target.value })} /></Field>
        <Field label={t('se.answerAr')}><textarea rows={4} dir="rtl" className={area} value={f.answer_ar} onChange={(e) => setF({ ...f, answer_ar: e.target.value })} /></Field>
        <label className="flex items-center gap-2.5 md:col-span-2"><input type="checkbox" className="size-4 accent-[#176B57]" checked={f.is_published} onChange={(e) => setF({ ...f, is_published: e.target.checked })} />{t('se.showOnSite')}</label>
        <div className="md:col-span-2">
          <FormActions pending={m.isPending} onClose={onClose} error={formError(m.error)}
            extra={item && <Button type="button" variant="ghost" className="text-danger" onClick={() => confirm(t('se.confirmDelete')) && del.mutate(item.id)}><Trash2 size={15} />{t('common.delete')}</Button>} />
        </div>
      </form>
    </Modal>
  )
}

function SortableList<T extends { id: number }>({ kind, items, render, onEdit }: { kind: 'services' | 'faqs'; items: T[]; render: (x: T) => ReactNode; onEdit: (x: T) => void }) {
  const { t } = useTranslation()
  const order = useSiteWrite<number[]>('PUT', () => `/site/order/${kind}`, (ids) => ({ ids }))
  const move = (i: number, d: -1 | 1) => {
    const ids = items.map((x) => x.id)
    ;[ids[i], ids[i + d]] = [ids[i + d], ids[i]]
    order.mutate(ids)
  }
  return (
    <ul>
      {items.map((x, i) => (
        <li key={x.id} className="flex items-center gap-2 border-t border-line-soft py-2.5 first:border-0">
          <div className="flex flex-col">
            <button aria-label={t('se.up')} disabled={i === 0 || order.isPending} className="text-muted hover:text-accent disabled:opacity-25" onClick={() => move(i, -1)}><ArrowUp size={15} /></button>
            <button aria-label={t('se.down')} disabled={i === items.length - 1 || order.isPending} className="text-muted hover:text-accent disabled:opacity-25" onClick={() => move(i, 1)}><ArrowDown size={15} /></button>
          </div>
          <div className="min-w-0 flex-1">{render(x)}</div>
          <button aria-label={t('common.change')} className="p-2 text-muted hover:text-accent" onClick={() => onEdit(x)}><Pencil size={16} /></button>
        </li>
      ))}
    </ul>
  )
}

export function ServicesTab({ s }: { s: SiteData }) {
  const { t } = useTranslation()
  const [svc, setSvc] = useState<Service | null | undefined>()
  const [faq, setFaq] = useState<Faq | null | undefined>()
  return (
    <div className="grid gap-5 xl:grid-cols-2">
      <Card>
        <CardTitle action={<Button variant="ghost" className="h-9" onClick={() => setSvc(null)}><Plus size={16} />{t('common.add')}</Button>}>{t('se.services')}</CardTitle>
        <SortableList kind="services" items={s.services} onEdit={setSvc} render={(x) => (
          <div className={x.is_public ? '' : 'opacity-50'}>
            <p className="truncate font-semibold">{x.name_fr}{x.name_ar && <span className="font-normal text-muted"> · {x.name_ar}</span>}</p>
            <p className="truncate text-[13px] text-muted">{x.description_fr ?? '—'}</p>
          </div>
        )} />
      </Card>
      <Card>
        <CardTitle action={<Button variant="ghost" className="h-9" onClick={() => setFaq(null)}><Plus size={16} />{t('common.add')}</Button>}>{t('site.faqs')}</CardTitle>
        <SortableList kind="faqs" items={s.faqs} onEdit={setFaq} render={(x) => (
          <div className={x.is_published ? '' : 'opacity-50'}>
            <p className="truncate font-semibold">{x.question_fr}</p>
            <p className="truncate text-[13px] text-muted">{x.answer_fr}</p>
          </div>
        )} />
      </Card>
      {svc !== undefined && <ServiceForm item={svc} onClose={() => setSvc(undefined)} />}
      {faq !== undefined && <FaqForm item={faq} onClose={() => setFaq(undefined)} />}
    </div>
  )
}

// ---------------------------------------------------------------- Articles

interface FullPost { ulid: string; title: string; excerpt: string | null; body: string; locale: 'fr' | 'ar'; post_category_id: number | null; seo_title: string | null; seo_description: string | null; status: 'draft' | 'published' }

function PostForm({ ulid, categories, onClose }: { ulid: string | null; categories: SiteData['categories']; onClose: () => void }) {
  const q = useQuery({ queryKey: ['site-post', ulid], queryFn: () => api<FullPost>(`/site/posts/${ulid}`), enabled: !!ulid, gcTime: 0 })
  if (ulid && q.isPending) return <Modal open onClose={onClose} title="…"><Spinner /></Modal>
  return <PostFormInner post={q.data ?? null} categories={categories} onClose={onClose} />
}

function PostFormInner({ post, categories, onClose }: { post: FullPost | null; categories: { id: number; name_fr: string }[]; onClose: () => void }) {
  const { t } = useTranslation()
  const [f, setF] = useState({
    title: post?.title ?? '', excerpt: post?.excerpt ?? '', body: post?.body ?? '', locale: post?.locale ?? 'fr', post_category_id: post?.post_category_id ?? '',
    status: post?.status ?? 'draft', seo_title: post?.seo_title ?? '', seo_description: post?.seo_description ?? '',
  })
  const m = useSiteWrite<typeof f>(post ? 'PATCH' : 'POST', () => (post ? `/site/posts/${post.ulid}` : '/site/posts'), (v) => ({ ...v, post_category_id: v.post_category_id || null }), onClose)
  const del = useSiteWrite<string>('DELETE', (u) => `/site/posts/${u}`, undefined, onClose)
  const err = (k: string) => fieldError(m.error, k)
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value })
  const rtl = f.locale === 'ar' ? 'rtl' : 'ltr'

  return (
    <Modal open onClose={onClose} title={post ? t('se.editPost') : t('se.newPost')} wide>
      <form onSubmit={(e) => { e.preventDefault(); m.mutate(f) }} className="grid gap-4">
        <div className="grid gap-3 sm:grid-cols-[1fr_140px_180px]">
          <Field label={t('se.postTitle')} error={err('title')}><input required dir={rtl} className={inputCls} value={f.title} onChange={set('title')} /></Field>
          <Field label={t('se.language')}><select className={inputCls} value={f.locale} onChange={set('locale')}><option value="fr">Français</option><option value="ar">العربية</option></select></Field>
          <Field label={t('se.category')}>
            <select className={inputCls} value={f.post_category_id} onChange={set('post_category_id')}>
              <option value="">—</option>
              {categories.map((c) => <option key={c.id} value={c.id}>{c.name_fr}</option>)}
            </select>
          </Field>
        </div>
        <Field label={t('se.excerpt')} error={err('excerpt')}><textarea rows={2} dir={rtl} maxLength={300} className={area} value={f.excerpt} onChange={set('excerpt')} /></Field>
        <Field label={t('se.body')} error={err('body')}><textarea required rows={12} dir={rtl} className={area} value={f.body} onChange={set('body')} placeholder={t('se.bodyHint')} /></Field>
        <details className="rounded-xl border border-line-soft p-3">
          <summary className="cursor-pointer text-sm font-semibold text-ink">{t('site.seo')}</summary>
          <div className="mt-3 grid gap-3">
            <Field label={t('se.seoTitle', { n: f.seo_title.length })} error={err('seo_title')}><input maxLength={70} className={inputCls} value={f.seo_title} onChange={set('seo_title')} placeholder={f.title} /></Field>
            <Field label={t('se.seoDescription', { n: f.seo_description.length })} error={err('seo_description')}><textarea rows={2} maxLength={170} className={area} value={f.seo_description} onChange={set('seo_description')} placeholder={f.excerpt} /></Field>
          </div>
        </details>
        <p className="rounded-lg bg-cta-soft px-3 py-2 text-[13px] text-[#8A3D12]">{t('se.postEthics')}</p>
        <label className="flex items-center gap-2.5"><input type="checkbox" className="size-4 accent-[#176B57]" checked={f.status === 'published'} onChange={(e) => setF({ ...f, status: e.target.checked ? 'published' : 'draft' })} />{t('se.publishPost')}</label>
        <FormActions pending={m.isPending} onClose={onClose} error={formError(m.error)}
          extra={post && <Button type="button" variant="ghost" className="text-danger" onClick={() => confirm(t('se.confirmDelete')) && del.mutate(post.ulid)}><Trash2 size={15} />{t('common.delete')}</Button>} />
      </form>
    </Modal>
  )
}

export function PostsTab({ s }: { s: SiteData }) {
  const { t } = useTranslation()
  const [open, setOpen] = useState<string | null | undefined>()
  return (
    <Card>
      <CardTitle action={<Button variant="ghost" className="h-9" onClick={() => setOpen(null)}><Plus size={16} />{t('se.newPost')}</Button>}>{t('site.posts')}</CardTitle>
      {s.posts.length === 0 && <p className="text-muted">{t('se.noPost')}</p>}
      {s.posts.map((p) => (
        <button key={p.ulid} onClick={() => setOpen(p.ulid)} className="flex w-full items-center justify-between gap-3 border-t border-line-soft py-2.5 text-start first:border-0 hover:bg-paper">
          <div className="min-w-0"><p className="truncate font-semibold">{p.title}</p><p className="text-[13px] text-muted">{[p.category, p.reading_minutes && `${p.reading_minutes} min`, p.published_at && date(p.published_at)].filter(Boolean).join(' · ')}</p></div>
          <StatusBadge status={p.status} />
        </button>
      ))}
      {open !== undefined && <PostForm ulid={open} categories={s.categories} onClose={() => setOpen(undefined)} />}
    </Card>
  )
}

// ---------------------------------------------------------------- Apparence et Google

export function LookTab({ s }: { s: SiteData }) {
  const { t } = useTranslation()
  const [f, setF] = useState({ theme_primary: s.theme.primary ?? s.themes[0], seo_title: s.seo_title ?? '', seo_description: s.seo_description ?? '', google_business_url: s.google_business_url ?? '', locales: s.locales })
  const [saved, setSaved] = useState(false)
  const m = useSiteWrite<typeof f>('PATCH', () => '/site/settings', (v) => ({ ...v, google_business_url: v.google_business_url || null }), () => { setSaved(true); setTimeout(() => setSaved(false), 2500) })
  const host = s.url.replace(/^https?:\/\//, '')

  return (
    <form onSubmit={(e) => { e.preventDefault(); m.mutate(f) }} className="grid gap-5 xl:grid-cols-2">
      <Card>
        <CardTitle>{t('se.look')}</CardTitle>
        <p className="mb-2 text-sm font-medium text-ink">{t('se.color')}</p>
        <div role="radiogroup" aria-label={t('se.color')} className="mb-5 flex flex-wrap gap-3">
          {s.themes.map((c) => (
            <button key={c} type="button" role="radio" aria-checked={f.theme_primary === c} aria-label={c} onClick={() => setF({ ...f, theme_primary: c })}
              className={`size-11 rounded-full ring-offset-2 transition-shadow ${f.theme_primary === c ? 'ring-[3px] ring-ink' : 'hover:ring-2 hover:ring-line'}`} style={{ background: c }} />
          ))}
        </div>
        <p className="mb-2 text-sm font-medium text-ink">{t('se.siteLanguages')}</p>
        <label className="flex items-center gap-2.5 py-1 text-muted"><input type="checkbox" checked disabled className="size-4" />Français</label>
        <label className="flex items-center gap-2.5 py-1"><input type="checkbox" className="size-4 accent-[#176B57]" checked={f.locales.includes('ar')} onChange={(e) => setF({ ...f, locales: e.target.checked ? ['fr', 'ar'] : ['fr'] })} />العربية</label>
        <div className="mt-4">
          <Field label={t('se.google')} error={fieldError(m.error, 'google_business_url')}><input dir="ltr" className={inputCls} value={f.google_business_url} onChange={(e) => setF({ ...f, google_business_url: e.target.value })} placeholder="https://maps.app.goo.gl/…" /></Field>
          <p className="mt-1 text-[13px] text-muted">{t('se.googleHint')}</p>
        </div>
      </Card>
      <Card>
        <CardTitle>{t('site.seo')}</CardTitle>
        <div className="grid gap-3">
          <Field label={t('se.seoTitle', { n: f.seo_title.length })} error={fieldError(m.error, 'seo_title')}><input maxLength={70} className={inputCls} value={f.seo_title} onChange={(e) => setF({ ...f, seo_title: e.target.value })} /></Field>
          <Field label={t('se.seoDescription', { n: f.seo_description.length })} error={fieldError(m.error, 'seo_description')}><textarea rows={3} maxLength={170} className={area} value={f.seo_description} onChange={(e) => setF({ ...f, seo_description: e.target.value })} /></Field>
        </div>
        <p className="mt-4 mb-1.5 text-sm font-medium text-muted">{t('se.googlePreview')}</p>
        <div className="rounded-xl bg-paper p-4">
          <p className="text-[13px] text-[#3F5050]" dir="ltr">{host}</p>
          <p className="truncate text-lg text-[#1a0dab]">{f.seo_title || '—'}</p>
          <p className="line-clamp-2 text-sm text-[#4d5156]">{f.seo_description || '—'}</p>
        </div>
      </Card>
      <div className="flex items-center justify-end gap-3 xl:col-span-2">
        <Saved show={saved} />
        {formError(m.error) && <span className="text-sm text-danger">{formError(m.error)}</span>}
        <Button type="submit" variant="dark" disabled={m.isPending}>{t('common.save')}</Button>
      </div>
    </form>
  )
}
