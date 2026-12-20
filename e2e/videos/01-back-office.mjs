import { APP, record } from './lib.mjs'

export default () => record('01-back-office-ouvrir-un-cabinet', async (d, page) => {
  await d.goto(APP + '/login')
  await d.card('1. Ouvrir un cabinet client', 'Back-office Tabib Pro — après la signature avec un médecin', [
    'Se connecter avec le compte de l’équipe Tabib Pro',
    'Lire le tableau des cabinets et les alertes',
    'Créer le cabinet : licence et forfait annuel',
    'L’invitation part automatiquement au médecin',
  ])
  await d.caption('Connexion avec le compte de l’équipe : admin@tabibpro.ma')
  await d.login('admin@tabibpro.ma')
  await page.getByRole('heading', { name: 'Cabinets' }).waitFor()
  await d.caption('Le back-office liste tous les cabinets clients, avec leur licence et leur forfait.')
  await d.point(page.getByText('Forfaits à renouveler'))
  await d.caption('Les alertes : forfaits à renouveler sous 30 jours, invitations pas encore acceptées.')
  await d.point(page.locator('tr', { hasText: 'Nawal Chraibi' }))
  await d.caption('Ici, le forfait du cabinet de Marrakech arrive bientôt à échéance.')
  await d.point(page.locator('tr', { hasText: 'Mehdi Benali' }))
  await d.caption('Le cabinet de Tanger est vendu, mais le médecin n’a pas encore activé son compte.')

  await d.caption('Nouveau client : on ouvre son cabinet en une seule étape.')
  await d.click(page.getByRole('button', { name: 'Nouveau cabinet' }))
  const dlg = page.getByRole('dialog')
  await d.type(dlg.getByLabel('Nom du cabinet'), 'Cabinet Dr Amine Lazrak')
  await d.caption('L’adresse du site est proposée à partir du nom : dr-amine-lazrak.tabibpro.ma')
  await d.select(dlg.getByLabel('Ville'), 'Fès')
  await d.type(dlg.getByLabel('Téléphone du cabinet'), '0535621478')
  await d.type(dlg.getByLabel('E-mail du médecin titulaire'), 'dr.lazrak@demo.tabibpro.ma')
  await d.select(dlg.getByLabel('Licence'), 'Licence Solo')
  await d.type(dlg.getByLabel('Prix payé (MAD)'), '14900')
  await d.caption('Licence achetée une fois, forfait annuel de 12 mois inclus. Aucun abonnement de messagerie à payer.')
  await d.type(dlg.getByLabel('Notes internes'), 'Rencontré au congrès de Fès')
  await d.click(dlg.getByRole('button', { name: /Créer le cabinet/ }))
  await dlg.waitFor({ state: 'detached' })
  await page.getByText('Invitation envoyée à dr.lazrak@demo.tabibpro.ma').waitFor()
  await d.point(page.locator('tr', { hasText: 'Amine Lazrak' }))
  await d.caption('Le cabinet est créé avec son site en brouillon, son agenda et sa liste d’appels. Le médecin a reçu son invitation par e-mail.')

  await d.caption('Le forfait annuel se renouvelle d’un clic, à partir de sa date de fin.')
  await d.click(page.locator('tr', { hasText: 'Nawal Chraibi' }).getByRole('button', { name: 'Renouveler' }))
  await d.click(page.getByRole('dialog').getByRole('button', { name: 'Renouveler' }))
  await d.caption('Suite : le médecin active son compte depuis l’e-mail (vidéo 2).', 3500)
})
