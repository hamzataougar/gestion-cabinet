import { APP, record } from './lib.mjs'

export default () => record('04-la-journee-du-secretariat', async (d, page) => {
  await d.goto(APP + '/login')
  await d.card('4. La journée du secrétariat', 'Accueil, agenda, demandes en ligne, dossiers patients', [
    'Valider les demandes de rendez-vous prises sur le site',
    'Accueillir les patients : salle d’attente',
    'Planifier un rendez-vous par téléphone',
    'Prévenir et rappeler les patients avec la liste « Appels »',
    'Agenda de la semaine, patients et messages',
  ])
  await d.caption('La secrétaire se connecte avec son propre compte : secretariat@demo.tabibpro.ma')
  await d.login('secretariat@demo.tabibpro.ma')
  await page.getByText('À valider').first().waitFor()
  await d.caption('L’écran « Aujourd’hui » : les rendez-vous du jour, la salle d’attente et le patient suivant.')
  await d.caption('À droite, les demandes prises sur le site attendent l’accord du cabinet.')
  const more = page.getByRole('button', { name: /Voir les \d+ autres demandes/ })
  if (await more.count()) await d.click(more)
  await d.point(page.getByText('Rania Bouzid').first())
  await d.caption('La demande de Rania Bouzid, prise sur le site il y a quelques instants, attend une validation.')
  const request = page.locator('li').filter({ hasText: 'Rania Bouzid' }).filter({ has: page.getByRole('button', { name: 'Accepter' }) })
  if (await request.count() !== 1) throw new Error('Demande de Rania introuvable ou ambiguë')
  await d.click(request.getByRole('button', { name: 'Accepter' }))
  await request.waitFor({ state: 'detached' })
  await d.caption('Acceptée. Rania s’ajoute aussitôt à la liste « Appels » : il reste à la prévenir.')

  await d.caption('Un patient se présente à l’accueil : un clic sur « Arrivé » et il passe en salle d’attente.')
  await page.evaluate(() => scrollTo({ top: 0, behavior: 'smooth' }))
  await d.wait(700)
  const row = page.locator('li').filter({ hasText: 'Omar Benjelloun' }).first()
  await d.click(row.getByRole('button', { name: 'Arrivé' }))
  await d.point(page.getByText('Salle d’attente').first())
  await d.caption('Le médecin voit la salle d’attente se mettre à jour sur son propre écran.')

  await d.caption('Un patient appelle pour un rendez-vous : « Nouveau rendez-vous ».')
  await d.click(page.getByRole('button', { name: /Nouveau rendez-vous/ }))
  const dlg = page.getByRole('dialog')
  await d.type(dlg.getByPlaceholder('Tapez un nom ou un téléphone'), 'Kettani')
  await d.wait(1500)
  await d.click(dlg.getByRole('button', { name: /Laila Kettani/ }))
  await dlg.getByText('Laila Kettani').first().waitFor()
  await d.select(dlg.getByLabel('Motif'), 'Vaccination · 15 min')
  const tomorrow = new Date(Date.now() + 864e5)
  if (tomorrow.getDay() === 0) tomorrow.setDate(tomorrow.getDate() + 1)
  await dlg.getByLabel('Date').fill(tomorrow.toISOString().slice(0, 10))
  await dlg.getByLabel('Heure').fill('')
  await d.type(dlg.getByLabel('Heure'), '10h05', 120)
  await d.wait(600)
  await d.caption('Le logiciel refuse tout chevauchement avec un autre rendez-vous.')
  await d.click(dlg.getByRole('button', { name: 'Enregistrer' }))
  await d.wait(1200)
  if (await dlg.isVisible()) { // créneau pris : on en essaie d'autres
    for (const h of ['12:45', '17:45', '18:15', '09:45', '11:15', '16:15']) {
      await dlg.getByLabel('Heure').fill(h); await d.click(dlg.getByRole('button', { name: 'Enregistrer' })); await d.wait(900)
      if (!await dlg.isVisible()) break
    }
  }
  await dlg.waitFor({ state: 'detached', timeout: 3000 })

  await d.caption('« Appels » : la liste des patients à contacter se prépare toute seule, chaque jour.')
  await d.click(page.getByRole('link', { name: 'Appels' }))
  await page.getByRole('heading', { name: 'Patients à contacter' }).waitFor()
  const rania = page.locator('li[data-call="Rania Bouzid"]').first()
  await d.point(rania)
  await d.caption('En haut, les patients à prévenir d’un changement : la demande de Rania vient d’être acceptée.')
  await d.whatsapp(rania.getByRole('link', { name: 'WhatsApp' }), 'Un clic sur « WhatsApp » : le message est déjà écrit. La secrétaire l’envoie depuis le WhatsApp du cabinet, sans frais.')
  await d.click(rania.getByRole('button', { name: 'Patient prévenu' }))
  await d.caption('« Patient prévenu » : Rania sort de la liste.')
  const todo = page.locator('section', { hasText: 'À rappeler' }).last().locator('li[data-call]')
  await d.point(todo.first())
  await d.caption('Ensuite, les rendez-vous du lendemain. La secrétaire appelle, puis note la réponse : « Confirmé »…')
  await d.click(todo.first().getByRole('button', { name: 'Confirmé' }))
  await d.wait(900)
  await d.caption('… ou « Pas de réponse » : le patient reste dans la liste, avec le nombre d’essais.')
  await d.click(todo.first().getByRole('button', { name: 'Pas de réponse' }))
  await d.wait(900)
  await d.caption('« Déplacer » et « Annule » mettent l’agenda à jour. La liste s’imprime aussi, avec des cases à cocher.')
  await d.point(page.getByRole('button', { name: 'Imprimer la liste' }))
  await d.wait(900)

  await d.caption('L’agenda de la semaine, une couleur par motif.')
  await d.click(page.getByRole('link', { name: 'Agenda' }))
  await d.wait(1500)
  await d.scroll(400, 5)
  await d.scroll(-400, 5)

  await d.caption('Les dossiers patients : recherche par nom, téléphone ou numéro de dossier.')
  await d.click(page.getByRole('link', { name: 'Patients', exact: true }))
  await d.type(page.getByRole('textbox').nth(1), 'Chraibi')
  await d.wait(1200)
  await d.click(page.getByRole('link', { name: 'Nadia Chraibi' }).first())
  await d.wait(1200)
  await d.caption('La secrétaire voit l’identité, la couverture, les rendez-vous et les factures… mais pas le dossier médical, réservé aux soignants.')
  await d.scroll(500, 6)

  await d.caption('Les messages laissés sur le site arrivent dans « Messages ».')
  await d.click(page.getByRole('link', { name: 'Messages' }))
  await d.wait(1200)
  await d.caption('Elle répond au patient, puis marque le message comme lu ou l’archive.')
  await d.scroll(600, 6)
  await d.wait(1500)
})
