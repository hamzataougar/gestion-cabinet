// Outils pour des vidéos de démonstration lisibles : curseur visible, sous-titres, carton de titre, frappe ralentie.
import { chromium } from 'playwright'
import { mkdirSync, rmSync } from 'node:fs'

export const APP = 'http://app.tabibpro.localhost'
export const MAIL = 'http://mail.tabibpro.localhost'
export const site = (slug) => `http://${slug}.tabibpro.localhost`
export const OUT = new URL('./out/', import.meta.url).pathname

const OVERLAY = `(() => {
  const css = \`#__cur{position:fixed;z-index:2147483647;width:26px;height:26px;pointer-events:none;transform:translate(-3px,-2px);transition:transform .08s}
  #__cur.down{transform:translate(-3px,-2px) scale(.85)}
  .__rip{position:fixed;z-index:2147483646;width:44px;height:44px;margin:-22px 0 0 -22px;border-radius:50%;background:rgba(233,146,94,.45);pointer-events:none;animation:__r .5s ease-out forwards}
  @keyframes __r{from{transform:scale(.3);opacity:1}to{transform:scale(1.4);opacity:0}}
  #__cap{position:fixed;z-index:2147483645;left:50%;bottom:26px;transform:translateX(-50%);max-width:1100px;padding:14px 22px;border-radius:14px;
    background:rgba(18,48,44,.94);color:#fff;font:600 21px/1.4 Inter,system-ui,sans-serif;text-align:center;box-shadow:0 10px 30px rgba(0,0,0,.25);pointer-events:none}
  #__cap:empty{display:none}
  #__card{position:fixed;inset:0;z-index:2147483647;background:#12302C;color:#fff;display:flex;flex-direction:column;justify-content:center;padding:0 140px;font-family:Inter,system-ui,sans-serif}
  #__card h1{font-size:54px;margin:0 0 10px;font-weight:700} #__card p{font-size:22px;color:#BFD6CF;margin:0 0 34px}
  #__card ol{font-size:25px;line-height:1.75;margin:0;padding-left:30px} #__card .brand{position:absolute;top:50px;left:140px;font-size:22px;font-weight:700;color:#E9925E}\`;
  try { sessionStorage.length } catch { return }
  const boot = () => {
    if (document.getElementById('__cur')) return;
    const st = document.createElement('style'); st.textContent = css; document.documentElement.appendChild(st);
    const c = document.createElement('div'); c.id = '__cur';
    c.innerHTML = '<svg viewBox="0 0 24 24" width="26" height="26"><path d="M3 2l7.5 19 2.6-7.9L21 10.6z" fill="#fff" stroke="#12302C" stroke-width="1.6" stroke-linejoin="round"/></svg>';
    const p = JSON.parse(sessionStorage.getItem('__pos') || '[720,450]'); c.style.left = p[0] + 'px'; c.style.top = p[1] + 'px';
    document.documentElement.appendChild(c);
    const cap = document.createElement('div'); cap.id = '__cap'; cap.textContent = sessionStorage.getItem('__cap') || ''; document.documentElement.appendChild(cap);
    addEventListener('mousemove', (e) => { c.style.left = e.clientX + 'px'; c.style.top = e.clientY + 'px'; sessionStorage.setItem('__pos', JSON.stringify([e.clientX, e.clientY])) }, true);
    addEventListener('mousedown', (e) => { c.classList.add('down'); const r = document.createElement('div'); r.className = '__rip'; r.style.left = e.clientX + 'px'; r.style.top = e.clientY + 'px'; document.documentElement.appendChild(r); setTimeout(() => r.remove(), 600) }, true);
    addEventListener('mouseup', () => c.classList.remove('down'), true);
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})()`

class Director {
  constructor(page) { this.page = page }
  wait(ms) { return this.page.waitForTimeout(ms) }
  async caption(text, hold) {
    await this.page.evaluate((t) => { sessionStorage.setItem('__cap', t); const c = document.getElementById('__cap'); if (c) c.textContent = t }, text)
    await this.wait(hold ?? Math.min(5200, Math.max(2200, text.length * 48)))
  }
  async clear() { await this.page.evaluate(() => { sessionStorage.removeItem('__cap'); const c = document.getElementById('__cap'); if (c) c.textContent = '' }) }
  async card(title, subtitle, steps, hold = 6500) {
    await this.page.evaluate(([t, s, l]) => {
      const d = document.createElement('div'); d.id = '__card'
      d.innerHTML = '<div class="brand">Tabib Pro · démonstration</div><h1></h1><p></p><ol></ol>'
      d.querySelector('h1').textContent = t; d.querySelector('p').textContent = s
      for (const x of l) { const li = document.createElement('li'); li.textContent = x; d.querySelector('ol').appendChild(li) }
      document.documentElement.appendChild(d)
    }, [title, subtitle, steps])
    await this.wait(hold)
    await this.page.evaluate(() => document.getElementById('__card')?.remove())
  }
  async goto(url) { await this.page.goto(url); await this.page.waitForLoadState('networkidle', { timeout: 4000 }).catch(() => {}) }
  /** Montre le message WhatsApp préparé derrière un lien, puis revient à la page. */
  async whatsapp(loc, text) {
    const href = await loc.first().getAttribute('href')
    await this.point(loc.first())
    await this.page.goto(href)
    await this.caption(text, 5200)
    await this.page.goBack()
    await this.page.waitForLoadState('networkidle', { timeout: 4000 }).catch(() => {})
    await this.wait(800)
  }
  async point(loc) {
    await loc.scrollIntoViewIfNeeded()
    const b = await loc.boundingBox()
    if (b) await this.page.mouse.move(b.x + b.width / 2, b.y + Math.min(b.height / 2, 20), { steps: 22 })
    await this.wait(250)
  }
  async click(loc) { loc = loc.first(); await loc.waitFor(); await this.point(loc); await loc.click(); await this.wait(700) }
  async type(loc, text, delay = 45) { loc = loc.first(); await this.click(loc); await loc.pressSequentially(text, { delay }); await this.wait(350) }
  async select(loc, label) { loc = loc.first(); await this.point(loc); await loc.selectOption({ label }); await this.wait(500) }
  async scroll(dy, steps = 6) { for (let i = 0; i < steps; i++) { await this.page.mouse.wheel(0, dy / steps); await this.wait(110) } await this.wait(400) }
  async login(email, password = 'password') {
    await this.goto(APP + '/login')
    await this.type(this.page.locator('input[type=email]'), email, 30)
    await this.type(this.page.locator('input[type=password]'), password, 30)
    await this.click(this.page.getByRole('button', { name: 'Se connecter' }))
    await this.page.waitForLoadState('networkidle', { timeout: 4000 }).catch(() => {})
    await this.wait(1200)
  }
  async logout() { await this.page.context().clearCookies(); await this.wait(200) }
}

/** Dernier lien reçu par e-mail (Mailpit) pour une adresse. */
export async function mailLink(to, re) {
  for (let i = 0; i < 20; i++) {
    const list = await (await fetch(MAIL + '/api/v1/messages')).json()
    const msg = list.messages.find((m) => m.To[0].Address === to)
    if (msg) {
      const full = await (await fetch(MAIL + '/api/v1/message/' + msg.ID)).json()
      const m = full.Text.match(re)
      if (m) return { link: m[0].replace(/[)\].,]+$/, ''), id: msg.ID }
    }
    await new Promise((r) => setTimeout(r, 500))
  }
  throw new Error('Aucun e-mail pour ' + to)
}

export async function record(name, fn) {
  mkdirSync(OUT, { recursive: true })
  const tmp = OUT + '.tmp-' + name
  const browser = await chromium.launch({ args: ['--lang=fr-FR'] })
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, recordVideo: { dir: tmp, size: { width: 1440, height: 900 } },
    locale: 'fr-FR', timezoneId: 'Africa/Casablanca', deviceScaleFactor: 1 })
  await ctx.addInitScript(OVERLAY)
  // Aucun accès à WhatsApp pendant l'enregistrement : une page de simulation montre le message préparé.
  await ctx.route('https://wa.me/**', (r) => r.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><meta charset=utf-8><title>Simulation</title>
    <body style="margin:0;background:#ECE5DD;font:20px/1.5 Inter,system-ui,sans-serif;color:#12302C"><p style="margin:0;padding:18px 40px;background:#12302C;color:#fff">Simulation — dans la réalité, WhatsApp s’ouvre ici avec ce message prêt à envoyer</p>
    <p id=m style="margin:70px 60px 0 auto;max-width:620px;padding:18px 22px;border-radius:14px;background:#DCF8C6;white-space:pre-wrap;overflow-wrap:anywhere"></p>
    <script>const t=new URL(location.href);m.textContent=t.searchParams.get('text');m.dir='auto'</script>` }))
  const page = await ctx.newPage()
  ctx.on('page', (p) => { if (p !== page) setTimeout(() => p.close().catch(() => {}), 2500) }) // PDF ouverts dans un nouvel onglet
  const errors = []
  page.on('pageerror', (e) => errors.push(e.message))
  let ok = true
  const t0 = Date.now()
  try {
    await page.goto('about:blank')
    await fn(new Director(page), page)
    await page.waitForTimeout(1200)
  } catch (e) {
    ok = false
    console.log('ÉCHEC', name, '—', e.message.split('\n')[0])
    await page.screenshot({ path: OUT + name + '-echec.png' }).catch(() => {})
  }
  const v = page.video()
  await ctx.close()
  await v.saveAs(OUT + name + '.webm')
  await browser.close()
  rmSync(tmp, { recursive: true, force: true })
  console.log(ok ? 'OK   ' : 'KO   ', name, `${Math.round((Date.now() - t0) / 1000)} s`, errors.length ? 'erreurs JS: ' + errors.join(' | ') : '')
  return ok
}
