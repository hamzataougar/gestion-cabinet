import { APP, record } from './lib.mjs'

/** Image PNG d'un cachet, dessinée dans la page : évite de versionner un fichier. */
const stampPng = async (page) => Buffer.from((await page.evaluate(() => {
  const c = Object.assign(document.createElement('canvas'), { width: 700, height: 280 }); const g = c.getContext('2d')
  g.strokeStyle = g.fillStyle = '#24509A'; g.lineWidth = 8; g.strokeRect(8, 8, 684, 264); g.textAlign = 'center'
  g.font = 'bold 54px sans-serif'; g.fillText('Dr Youssef TAHIRI', 350, 95)
  g.font = '34px sans-serif'; g.fillText('Pédiatre', 350, 155); g.fillText('24 avenue de France, Agdal — Rabat', 350, 220)
  return c.toDataURL('image/png')
})).split(',')[1], 'base64')

export default () => record('08-agenda-dossiers-et-donnees', async (d, page) => {
  page.on('dialog', (x) => x.accept())
  await d.goto(APP + '/login')
  await d.card('8. Agenda partagé, dossiers et données', 'Un cabinet de deux pédiatres à Rabat', [
    'Un agenda par praticien, rendez-vous déplacés à la souris',
    'Corriger un dossier et y joindre une analyse',
    'Cachet et tarifs du cabinet',
    'Exporter toutes ses données',
    'Un comptable pour plusieurs cabinets',
  ])
  await d.login('dr-tahiri@demo.tabibpro.ma')
  const day = new Date(Date.now() + 864e5)
  while ([0, 6].includes(day.getDay())) day.setDate(day.getDate() + 1)
  await d.goto(APP + `/agenda?view=day&date=${day.toISOString().slice(0, 10)}`)
  const cols = page.locator('[data-col]')
  await cols.nth(1).locator('button').first().waitFor()
  await d.caption('La vue « Jour » montre une colonne par praticien : Dr Tahiri et Dr Alami côte à côte.')
  await d.caption('Pour déplacer un rendez-vous, on le fait glisser vers un autre horaire ou un autre praticien.')
  const ev = cols.nth(0).locator('button').first()
  await d.point(ev)
  const box = await cols.nth(1).boundingBox()
  const a = await ev.boundingBox()
  await page.mouse.move(a.x + 40, a.y + 5)
  await page.mouse.down()
  await page.mouse.move(box.x + box.width / 2, box.y + 5 + 4 * 60 * 1.1, { steps: 30 }) // midi : libre chez les deux
  await d.wait(500)
  await page.mouse.up()
  const dlg = page.getByRole('dialog')
  await dlg.getByRole('button', { name: 'Confirmer le nouvel horaire' }).waitFor()
  await d.caption('Le logiciel demande confirmation et rappelle d’avertir le patient. Les horaires déjà pris sont refusés.')
  await d.click(dlg.getByRole('button', { name: 'Confirmer le nouvel horaire' }))
  await dlg.waitFor({ state: 'detached' })
  await d.wait(1000)

  await d.caption('Dans un dossier patient, « Modifier » corrige l’identité, la couverture et les coordonnées.')
  await d.click(page.getByRole('link', { name: 'Patients', exact: true }))
  await d.click(page.locator('a[href^="/patients/"]').first())
  await d.click(page.locator('section', { hasText: 'Identité' }).getByRole('button', { name: 'Modifier' }))
  await d.select(dlg.getByLabel('Couverture'), 'CNSS')
  await d.type(dlg.getByLabel('N° d’immatriculation'), '104778215')
  await d.click(dlg.getByRole('button', { name: 'Enregistrer' }))
  await dlg.waitFor({ state: 'detached' })
  await d.caption('Analyses, radios, courriers : chaque fichier est chiffré et réservé aux soignants.')
  await d.click(page.getByRole('button', { name: 'Ajouter un fichier' }))
  await dlg.getByLabel('Fichier').setInputFiles({ name: 'Bilan sanguin.png', mimeType: 'image/png', buffer: await stampPng(page) })
  await d.wait(1200)
  await d.click(dlg.getByRole('button', { name: 'Envoyer' }))
  await dlg.waitFor({ state: 'detached' })
  await d.point(page.getByText('Bilan sanguin').first())
  await d.wait(1200)

  await d.caption('Dans les paramètres, le médecin ajoute sa signature et son cachet : ils s’impriment sur ses ordonnances.')
  await d.click(page.getByRole('link', { name: 'Paramètres' }))
  const mine = page.locator('section', { hasText: 'Dr Youssef Tahiri' }).filter({ hasText: 'Cachet' }).first()
  await d.point(mine.getByText('Cachet', { exact: true }))
  await mine.locator('input[type=file]').nth(1).setInputFiles({ name: 'cachet.png', mimeType: 'image/png', buffer: await stampPng(page) })
  await d.wait(2200)
  await d.caption('Les actes et tarifs saisis ici sont proposés à la facturation.')
  await d.click(page.locator('section', { hasText: 'Actes et tarifs' }).getByRole('button', { name: 'Ajouter' }))
  await d.type(dlg.getByLabel('Nom', { exact: true }), 'Test allergologique')
  await d.type(dlg.getByLabel('Tarif (MAD)'), '300')
  await d.click(dlg.getByRole('button', { name: 'Enregistrer' }))
  await dlg.waitFor({ state: 'detached' })
  await d.point(page.getByText('Test allergologique'))
  await d.wait(1000)

  await d.caption('Les données appartiennent au cabinet : une archive ZIP avec des fichiers Excel et les pièces jointes, quand il veut.')
  await d.click(page.getByRole('button', { name: 'Exporter mes données' }))
  await d.type(dlg.getByLabel('Mot de passe actuel'), 'password')
  const [dl] = await Promise.all([page.waitForEvent('download'), d.click(dlg.getByRole('button', { name: 'Créer et télécharger' }))])
  await dl.path()
  await d.caption('L’export est protégé par le mot de passe et inscrit au journal des accès.')
  if (await dlg.count()) { await page.keyboard.press('Escape'); await d.wait(500) }

  await d.caption('Dernier cas : un comptable qui travaille pour deux cabinets, avec un seul compte.')
  await d.logout()
  await d.login('comptable@demo.tabibpro.ma')
  await d.caption('Il ne voit que la facturation et les statistiques, et change de cabinet en haut à gauche.')
  await d.select(page.getByLabel('Changer de cabinet'), 'Cabinet Dr Nawal Chraibi — Gynécologie')
  await d.wait(2500)
  await d.caption('Fin de la démonstration. Pour tout rejouer : make demo-reset, puis suivez les vidéos dans l’ordre.', 4500)
})
