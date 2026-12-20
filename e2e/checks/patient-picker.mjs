// Le choix d'un patient doit tenir dans les trois fenêtres qui le proposent (rendez-vous, ordonnance, facture).
import { chromium } from 'playwright'
const APP = 'http://app.tabibpro.localhost'
const b = await chromium.launch()
const page = await (await b.newContext({ viewport: { width: 1440, height: 900 }, locale: 'fr-FR' })).newPage()
await page.goto(APP + '/login')
await page.locator('input[type=email]').fill('dr.bennani@demo.tabibpro.ma')
await page.locator('input[type=password]').fill('password')
await page.getByRole('button', { name: 'Se connecter' }).click()
await page.getByText('À valider').first().waitFor()
let ko = 0
async function check(label, path, open) {
  try {
    if (path) await page.goto(APP + path)
    await page.getByRole('button', { name: open }).first().click()
    const d = page.getByRole('dialog')
    for (let i = 0; i < 5; i++) {
      await d.getByPlaceholder('Tapez un nom ou un téléphone').fill('Kettani')
      await d.getByRole('button', { name: /Laila Kettani/ }).click()
      await page.waitForTimeout(400)
      const kept = !(await d.getByPlaceholder('Tapez un nom ou un téléphone').count())
      console.log(label, i + 1, kept ? 'OK' : 'PERDU')
      if (!kept) { ko++; continue }
      await d.getByRole('button', { name: /^(Annuler|Modifier|Changer)$/ }).first().click()
    }
  } catch (e) { ko++; console.log(label, 'ERREUR', e.message.split('\n')[0]) }
}
await check('rendez-vous', null, /Nouveau rendez-vous/)
await check('ordonnance', '/', /Nouvelle ordonnance/)
await check('facture', '/facturation', /facture/i)
await b.close()
process.exit(ko ? 1 : 0)
