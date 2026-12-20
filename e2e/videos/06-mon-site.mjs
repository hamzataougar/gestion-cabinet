import { APP, record, site } from './lib.mjs'

export default () => record('06-modifier-son-site', async (d, page) => {
  await d.goto(APP + '/login')
  await d.card('6. Le médecin modifie son site', 'Sans prestataire ni connaissances techniques', [
    'Changer les textes de la page d’accueil',
    'Ajouter un soin proposé',
    'Changer la couleur du site',
    'Publier et voir le résultat en ligne',
  ])
  await d.login('dr.bennani@demo.tabibpro.ma')
  await d.click(page.getByRole('link', { name: 'Mon site' }))
  await d.caption('« Mon site » : les visites, les rendez-vous pris en ligne et les clics WhatsApp des 30 derniers jours.')
  await d.scroll(400, 5)
  await d.scroll(-400, 5)
  await d.click(page.getByRole('tab', { name: 'Page d’accueil' }))
  await d.caption('Chaque bloc de la page d’accueil se modifie ici, en français et en arabe. Un bloc peut aussi être masqué.')
  const title = page.getByLabel('Titre', { exact: true }).first()
  await title.fill('')
  await d.type(title, 'Votre santé, suivie avec attention', 40)
  await d.click(page.getByRole('button', { name: 'Enregistrer' }).first())
  await d.wait(1000)

  await d.click(page.getByRole('tab', { name: 'Soins et questions' }))
  await d.caption('Les soins proposés, affichés sur le site avec leur description.')
  await d.click(page.getByRole('button', { name: 'Ajouter' }))
  const dlg = page.getByRole('dialog')
  await d.type(dlg.getByLabel('Nom du soin'), 'Électrocardiogramme (ECG)')
  await d.type(dlg.getByLabel('Description', { exact: true }), 'Enregistrement du cœur au cabinet, résultat immédiat et interprété pendant la consultation.', 18)
  await d.click(dlg.getByRole('button', { name: 'Enregistrer' }))
  await dlg.waitFor({ state: 'detached' })

  await d.click(page.getByRole('tab', { name: 'Apparence et Google' }))
  await d.caption('La couleur principale du site, et le lien vers la fiche Google du cabinet pour afficher ses avis.')
  await d.click(page.getByRole('radiogroup', { name: 'Couleur principale' }).getByRole('radio').nth(2))
  await d.click(page.getByRole('button', { name: 'Enregistrer' }).first())
  await d.wait(1000)
  await d.click(page.getByRole('tab', { name: 'Vue d’ensemble' }))
  await d.caption('« Publier à nouveau » enregistre une version : on peut revenir en arrière à tout moment.')
  await d.click(page.getByRole('button', { name: 'Publier à nouveau' }))
  await d.wait(1500)
  await d.caption('Les changements sont en ligne immédiatement.')
  await d.goto(site('dr-bennani'))
  await d.wait(1500)
  await d.scroll(1300, 10)
  await d.wait(2000)
  await d.caption('Les statistiques du cabinet complètent le tableau : rendez-vous, absences, part prise en ligne, chiffre encaissé.')
  await d.goto(APP + '/statistiques')
  await d.wait(1500)
  await d.scroll(600, 6)
  await d.wait(2000)
})
