// Parcours des nouveautés V1 dans un vrai navigateur. À lancer sur des données propres (make demo-reset).
import { chromium } from 'playwright'
import { mkdirSync, writeFileSync } from 'node:fs'
const APP = 'http://app.tabibpro.localhost'
const SHOTS = new URL('./out/', import.meta.url).pathname
mkdirSync(SHOTS, { recursive: true })
const only = process.argv[2]
const b = await chromium.launch()
let ko = 0
async function as(email, lang = 'fr') {
  const ctx = await b.newContext({ viewport: { width: 1440, height: 950 }, locale: 'fr-FR', acceptDownloads: true })
  const page = await ctx.newPage()
  page.on('pageerror', (e) => { ko++; console.log('  ERREUR JS', e.message) })
  page.on('dialog', (d) => d.accept())
  if (email) {
    await page.goto(APP + '/login')
    await page.evaluate((l) => localStorage.setItem('tabibpro.lang', l), 'fr')
    await page.locator('input[type=email]').fill(email)
    await page.locator('input[type=password]').fill('password')
    await page.getByRole('button', { name: 'Se connecter' }).click()
    await page.waitForURL((u) => !u.pathname.includes('login'))
    if (lang !== 'fr') { await page.evaluate((l) => localStorage.setItem('tabibpro.lang', l), lang); await page.reload() }
    await page.waitForTimeout(800)
  }
  page.shot = (n) => page.screenshot({ path: `${SHOTS}${n}.png`, fullPage: true })
  return page
}
async function step(name, fn) {
  if (only && !name.startsWith(only)) return
  try { await fn(); console.log('OK   ', name) } catch (e) { ko++; console.log('ECHEC', name, '\n      ', e.message.split('\n').slice(0, 4).join('\n       ')) }
}
const num = () => '06' + String(Math.random()).slice(2, 10)
/** Télécharge un PDF avec la session de la page et vérifie que c'en est un. */
const pdf = async (p, url) => {
  const b = Buffer.from(await p.evaluate(async (u) => Array.from(new Uint8Array(await (await fetch(u)).arrayBuffer())), url))
  if (b.subarray(0, 4).toString() !== '%PDF') throw new Error(url + ' : ' + b.subarray(0, 120))
  return b
}
const expect = async (loc) => loc.first().waitFor({ timeout: 8000 })
const doc = 'dr.bennani@demo.tabibpro.ma'

await step('1 patient : modifier, couverture, pièces jointes, archiver', async () => {
  const p = await as(doc)
  await p.goto(APP + '/patients?search=El+Amrani')
  await p.getByRole('link', { name: /Youssef El Amrani/ }).click()
  await expect(p.getByText('Bilan sanguin — HbA1c'))
  await p.shot('1-patient')
  await p.locator('section', { hasText: 'Identité' }).getByRole('button', { name: 'Modifier' }).click()
  const d = p.getByRole('dialog')
  await d.getByLabel('Couverture').selectOption({ label: 'CNOPS' }).catch(async () => d.getByLabel('Couverture').selectOption({ index: 2 }))
  await d.getByLabel('N° d’immatriculation').fill('778899001')
  await p.shot('1-patient-form')
  await d.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(p.getByText('778899001'))
  await p.getByRole('button', { name: 'Ajouter un fichier' }).click()
  await d.getByLabel('Fichier').setInputFiles({ name: 'radio-thorax.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF') })
  await p.shot('1-fichier')
  await d.getByRole('button', { name: 'Envoyer' }).click()
  await expect(p.getByText('radio-thorax'))
  const [tab] = await Promise.all([p.context().waitForEvent('page'), p.getByRole('button', { name: /^Compte rendu du fond/ }).click()])
  await tab.close()
  const f = await p.evaluate(async () => { const u = location.pathname.split('/').pop(); return (await (await fetch(`/api/patients/${u}`, { headers: { Accept: 'application/json' } })).json()).medical.files.find((x) => x.type === 'letter').ulid })
  await pdf(p, `/api/files/${f}`)
  await p.goto(APP + '/patients?search=Sefrioui'); await p.waitForTimeout(800)
  await p.getByRole('link', { name: /Zineb Sefrioui/ }).click()
  await p.getByRole('button', { name: 'Archiver le dossier' }).click()
  await p.waitForTimeout(800); await p.shot('1-archive')
})
await step('2 agenda : déplacer par formulaire et par glisser-déposer, annuler', async () => {
  const p = await as('dr-tahiri@demo.tabibpro.ma')
  await p.goto(APP + '/agenda?view=week'); await p.waitForTimeout(1200)
  await p.shot('2-semaine')
  for (let i = 0; i < 4; i++) { // un jour ouvré avec des rendez-vous à venir
    await p.goto(APP + `/agenda?view=day&date=${new Date(Date.now() + (i + 1) * 864e5).toISOString().slice(0, 10)}`); await p.waitForTimeout(900)
    if (await p.locator('[data-col] button').count()) break
  }
  await expect(p.locator('[data-col]').nth(1))
  await p.shot('2-jour-praticiens')
  const cols = p.locator('[data-col]')
  const ev = cols.nth(0).locator('button').first()
  const name = (await ev.innerText()).replace(/^\d+:\d+\s*/, '').split('\n')[0]
  const src = await ev.boundingBox(); const dst = await cols.nth(1).boundingBox()
  await ev.dragTo(cols.nth(1), { sourcePosition: { x: 30, y: 4 }, targetPosition: { x: dst.width / 2, y: 4 + 10 * 60 * 1.1 } })
  const d = p.getByRole('dialog')
  await expect(d.getByText(name))
  if ((await d.getByLabel('Heure').inputValue()) !== '18:00') throw new Error('heure déposée : ' + await d.getByLabel('Heure').inputValue())
  await p.shot('2-deplacer')
  await d.getByRole('button', { name: 'Confirmer le nouvel horaire' }).click()
  await expect(cols.nth(1).getByText(name.trim()))
  await cols.nth(1).locator('button', { hasText: name.trim() }).last().click()
  await p.shot('2-fiche-rdv')
  await d.getByRole('button', { name: 'Annuler le rendez-vous' }).click()
  await p.waitForTimeout(800)
})
await step('3 ordonnance : modèles', async () => {
  const p = await as(doc)
  await p.goto(APP + '/ordonnances')
  await p.locator('section', { hasText: 'Modèles' }).getByRole('button', { name: 'Ajouter' }).click()
  const d = p.getByRole('dialog')
  await d.getByLabel('Nom du modèle').fill('Rhume simple')
  await d.getByPlaceholder('Médicament (nom ou DCI)').fill('Doliprane 1 g')
  await d.getByPlaceholder('Posologie').fill('1 comprimé 3 fois par jour')
  await p.shot('3-modele')
  await d.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(p.getByText('Rhume simple')); await p.shot('3-ordonnances')
  await p.getByRole('button', { name: 'Nouvelle ordonnance' }).last().click()
  await p.getByRole('dialog').getByRole('button', { name: 'Rhume simple' }).click()
  await p.getByRole('button', { name: 'Enregistrer comme modèle' }).click()
  await expect(p.getByRole('dialog', { name: 'Nouveau modèle' }))
  await p.keyboard.press('Escape'); await p.waitForTimeout(300)
  if (await p.getByRole('dialog').count() !== 1) throw new Error('Échap a fermé les deux fenêtres')
})
await step('4 paramètres : actes, images, export, journal', async () => {
  const p = await as(doc)
  await p.goto(APP + '/parametres'); await expect(p.getByText('Actes et tarifs'))
  await p.locator('section', { hasText: 'Actes et tarifs' }).getByRole('button', { name: 'Ajouter' }).click()
  const d = p.getByRole('dialog')
  await d.getByLabel('Nom', { exact: true }).fill('Glycémie capillaire'); await d.getByLabel('Tarif (MAD)').fill('30')
  await d.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(p.getByText('Glycémie capillaire'))
  await p.shot('4-parametres')
  await p.getByRole('button', { name: 'Exporter mes données' }).click()
  await d.getByLabel('Mot de passe actuel').fill('password')
  const [dl] = await Promise.all([p.waitForEvent('download'), d.getByRole('button', { name: 'Créer et télécharger' }).click()])
  await dl.saveAs(`${SHOTS}export.zip`); console.log('      export :', dl.suggestedFilename())
  await p.getByRole('checkbox', { name: /Exiger la double/ }).click()
  await expect(p.getByText('Activez d’abord la double authentification'))
  await p.getByRole('link', { name: 'Ouvrir le journal' }).click()
  await expect(p.locator('td', { hasText: 'Export' })); await p.shot('4-journal')
  const rx = await p.evaluate(async () => (await (await fetch('/api/prescriptions')).json()).data[0].ulid)
  writeFileSync(`${SHOTS}ordonnance.pdf`, await pdf(p, `/api/prescriptions/${rx}/pdf`))
})
await step('5 comptable : changement de cabinet', async () => {
  const p = await as('comptable@demo.tabibpro.ma')
  await expect(p.getByRole('heading', { name: 'Facturation' }))
  await p.shot('5-comptable')
  await p.getByLabel('Changer de cabinet').selectOption({ label: 'Cabinet Dr Nawal Chraibi — Gynécologie' })
  await p.waitForTimeout(1500)
  await expect(p.getByRole('heading', { name: 'Facturation' }))
  if (!(await p.getByLabel('Changer de cabinet').inputValue())) throw new Error('cabinet perdu')
  await p.shot('5-facturation')
})
await step('6 secrétariat : dépôt sans lecture, demande en ligne', async () => {
  const p = await as('secretariat@demo.tabibpro.ma')
  await expect(p.getByText('Je n’ai pas WhatsApp')); await p.shot('6-demandes')
  await p.goto(APP + '/patients?search=El+Amrani'); await p.getByRole('link', { name: /Youssef El Amrani/ }).click()
  await expect(p.getByText('Seuls les soignants peuvent les ouvrir')); await p.shot('6-secretaire-patient')
})
await step('7 site : réservation, pages légales', async () => {
  const p = await as(null)
  for (const [lang, phone] of [['', num()], ['/ar', num()]]) {
    await p.goto(`http://dr-bennani.tabibpro.localhost${lang}#rdv`); await p.waitForTimeout(1500)
    await p.getByRole('radiogroup').nth(0).getByRole('radio').nth(1).click()
    await p.getByRole('radiogroup').nth(1).getByRole('radio').nth(lang ? 2 : 1).click()
    const inputs = p.locator('#rdv form, form').filter({ has: p.locator('input[type=tel]') }).first()
    await inputs.locator('input[autocomplete=given-name]').fill('Rania'); await inputs.locator('input[autocomplete=family-name]').fill('Bouzid')
    await inputs.locator('input[type=tel]').fill(phone); await inputs.locator('input[type=checkbox]').check()
    await inputs.locator('button[type=submit]').click()
    // Mode gratuit : pas de code, la demande part directement et le cabinet rappelle.
    await p.getByRole('status').first().waitFor(); await p.waitForTimeout(1500)
    const box = await p.getByRole('status').first().boundingBox()
    if (box.y < 0 || box.y + box.height > 950) throw new Error('confirmation hors écran : ' + JSON.stringify(box))
    await p.screenshot({ path: `${SHOTS}7-confirme${lang ? '-ar' : ''}.png` })
  }
  for (const u of ['mentions-legales', 'confidentialite', 'ar/mentions-legales', 'ar/confidentialite']) { await p.goto(`http://dr-bennani.tabibpro.localhost/${u}`); await expect(p.locator('article h1')); await p.shot('7-' + u.replace('/', '-')) }
})
await step('9 appels : liste du lendemain, WhatsApp, résultats, annonce, message modifiable', async () => {
  const p = await as('secretariat@demo.tabibpro.ma')
  await p.context().route('https://wa.me/**', (r) => r.fulfill({ body: 'WhatsApp' })) // aucun accès extérieur pendant le test
  await p.getByRole('link', { name: /^Appels/ }).click()
  await expect(p.getByRole('heading', { name: 'Patients à contacter' }))
  const section = (t) => p.locator('section').filter({ has: p.getByRole('heading', { name: t }) })
  const todo = section('À rappeler')
  await expect(todo.locator('li')); await p.shot('9-appels')
  const total = await todo.locator('li').count()
  const who = (i) => todo.locator('li').nth(i).getAttribute('data-call')
  const rowOf = async (i) => { const n = await who(i); return [n, p.locator(`li[data-call="${n}"]`).first()] }
  const [, first] = await rowOf(0)
  const wa = first.getByRole('link', { name: 'WhatsApp' })
  const text = decodeURIComponent((await wa.getAttribute('href')).split('text=')[1])
  if (!/(Bonjour|مرحبا)/.test(text) || /Consultation|Vaccination/.test(text)) throw new Error('message : ' + text)
  console.log('      message :', text)
  const [tab] = await Promise.all([p.context().waitForEvent('page'), wa.click()]); await tab.close()
  await expect(section('Message ouvert').locator('li'))
  await todo.locator('li').nth(0).getByRole('button', { name: 'Confirmé' }).click()
  await expect(section('Terminé').locator('li'))
  await todo.locator('li').nth(0).getByRole('button', { name: 'Pas de réponse' }).click()
  await expect(p.getByText('1 essai sans réponse'))
  await todo.locator('li').nth(1).getByRole('button', { name: 'Annule' }).click()
  await expect(section('Terminé').locator('div').getByText('Annulé', { exact: true }))
  if (await todo.locator('li').count() !== total - 3) throw new Error('reste ' + await todo.locator('li').count() + ' sur ' + total)
  await p.goto(APP + '/'); await p.getByRole('button', { name: 'Refuser' }).first().click(); await p.waitForTimeout(900)
  await p.goto(APP + '/appels'); await expect(section('À prévenir').locator('li')); await p.shot('9-appels-suite')
  await section('À prévenir').getByRole('button', { name: 'Patient prévenu' }).first().click()
  await section('À prévenir').waitFor({ state: 'detached', timeout: 8000 })
  await p.emulateMedia({ media: 'print' }); await p.shot('9-impression'); await p.emulateMedia({ media: 'screen' })
  await p.setViewportSize({ width: 390, height: 844 }); await p.shot('9-mobile')
  const d = await as(doc)
  await d.goto(APP + '/parametres'); const card = d.locator('section', { hasText: 'Message de rappel' })
  await card.getByLabel('En français').fill('Bonjour {prenom}, à demain {date}. Apportez vos analyses.'); await card.getByRole('button', { name: 'Enregistrer' }).click(); await d.waitForTimeout(900)
  await d.shot('9-parametres')
  await d.goto(APP + '/messages'); await d.waitForTimeout(700); await d.shot('9-messages')
  const a = await as(doc, 'ar'); await a.goto(APP + '/appels'); await a.waitForTimeout(1200); await a.shot('9-appels-ar')
  const hrefs = await a.locator('a[href^="https://wa.me"]').evaluateAll((l) => l.map((x) => decodeURIComponent(x.href)))
  if (!hrefs.some((h) => h.includes('Apportez vos analyses'))) throw new Error('texte du cabinet non repris')
})
await step('10 certificats, radios et analyses imprimables', async () => {
  const p = await as(doc)
  const u = await p.evaluate(async () => {
    const h = { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(/XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1] ?? '') }
    const post = async (url, body, method = 'POST') => { const r = await fetch('/api' + url, { method, headers: h, body: JSON.stringify(body) }); if (!r.ok) throw new Error(url + ' ' + r.status); return r.json() }
    const pat = (await (await fetch('/api/patients?search=El+Amrani', { headers: h })).json()).data[0].ulid
    const c = await post('/consultations', { patient: pat, reason: 'Toux' })
    await post('/consultations/' + c.ulid, { diagnosis: 'Bronchite aiguë' }, 'PATCH')
    await post('/prescriptions', { patient: pat, consultation: c.ulid, items: [{ label: 'Doliprane 1 g', dosage: '1 comprimé 3 fois par jour', duration_days: 5 }] })
    return c.ulid
  })
  await p.goto(APP + '/consultations/' + u)
  const d = p.getByRole('dialog'); const text = d.getByLabel('Texte du document')
  const open = async (name) => { await p.getByRole('button', { name: 'Certificats et examens' }).click(); await d.getByRole('button', { name, exact: true }).click() }
  const issue = async () => { const [tab] = await Promise.all([p.context().waitForEvent('page'), d.getByRole('button', { name: 'Émettre et imprimer' }).click()]); await d.waitFor({ state: 'detached' }); await tab.close() }
  await open('Radio, écho, scanner')
  await d.getByRole('button', { name: 'Radiographie du thorax (face)' }).click(); await d.getByRole('button', { name: 'Échographie abdominale' }).click()
  await d.getByRole('button', { name: 'Échographie abdominale' }).click()
  const v = await text.inputValue()
  if (!v.includes('- Radiographie du thorax (face)') || v.includes('abdominale') || !v.includes('Bronchite aiguë')) throw new Error(v)
  await p.shot('10-radio'); await issue(); await expect(p.getByText('Demande d’imagerie ·'))
  await open('Analyses'); await d.getByRole('button', { name: 'NFS' }).click(); await d.getByRole('button', { name: 'CRP' }).click(); await issue(); await expect(p.getByText('Demande d’analyses ·'))
  await open('Certificat médical'); await text.fill((await text.inputValue()).replace('{{texte}}', 'nécessite un repos de trois jours'))
  await d.getByRole('button', { name: 'Ajouter le diagnostic' }).click(); await d.getByRole('button', { name: 'Ajouter les médicaments prescrits' }).click()
  await p.shot('10-certificat'); await issue(); await expect(p.getByText('Certificat médical ·')); await p.shot('10-consultation')
  const docs = await p.evaluate(async (u) => (await (await fetch('/api/consultations/' + u, { headers: { Accept: 'application/json' } })).json()).documents, u)
  for (const x of docs) { await pdf(p, `/api/documents/${x.ulid}/pdf`); console.log('      pdf', x.type, x.ulid) }
})
await step('8 arabe : patient, agenda, paramètres', async () => {
  const p = await as(doc, 'ar')
  for (const [u, n] of [['/agenda', 'agenda'], ['/parametres', 'parametres'], ['/journal', 'journal']]) { await p.goto(APP + u); await p.waitForTimeout(1200); await p.shot('8-' + n) }
  await p.goto(APP + '/patients?search=El+Amrani'); await p.getByRole('link', { name: /Youssef El Amrani/ }).click(); await p.waitForTimeout(1000); await p.shot('8-patient')
})
await b.close()
console.log(ko ? `${ko} problème(s)` : 'Tout est bon')
process.exit(ko ? 1 : 0)
