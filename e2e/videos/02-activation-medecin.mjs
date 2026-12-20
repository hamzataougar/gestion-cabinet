import { APP, MAIL, mailLink, record, site } from './lib.mjs'

// Suite de la vidéo 1 : le cabinet du Dr Amine Lazrak vient d'être créé.
export default () => record('02-le-medecin-active-son-compte', async (d, page) => {
  await d.goto(APP + '/login')
  await d.card('2. Le médecin active son compte', 'Première connexion du médecin, le jour de l’installation', [
    'Ouvrir l’invitation reçue par e-mail',
    'Choisir son mot de passe',
    'Compléter les coordonnées du cabinet',
    'Rédiger sa présentation et mettre son site en ligne',
  ])
  await d.caption('Le médecin reçoit cet e-mail juste après la création de son cabinet.')
  const { link, id } = await mailLink('dr.lazrak@demo.tabibpro.ma', /http:\/\/app\.tabibpro\.localhost\/invitation\/\S+/)
  await d.goto(`${MAIL}/view/${id}.html`)
  await d.wait(1500)
  await d.caption('Il clique sur « Accepter l’invitation ».', 2600)

  await d.goto(link)
  await d.caption('Il choisit son mot de passe : 10 caractères minimum, avec des lettres et des chiffres.')
  await d.type(page.getByLabel('Prénom'), 'Amine')
  await d.type(page.getByLabel('Nom', { exact: true }), 'Lazrak')
  await d.type(page.getByLabel('Choisissez un mot de passe'), 'Fes2026cabinet', 60)
  await d.type(page.getByLabel('Confirmez le mot de passe'), 'Fes2026cabinet', 60)
  await d.click(page.getByRole('button', { name: 'Rejoindre le cabinet' }))
  await page.getByText('Bonjour Dr Lazrak').waitFor()
  await d.caption('Le voici dans son tableau de bord. Son agenda, un motif « Consultation » et la liste d’appels du secrétariat sont déjà prêts.')
  await d.point(page.getByRole('link', { name: 'Appels' }))
  await d.caption('« Appels » : chaque jour, les patients du lendemain à rappeler, sans frais. La vidéo 4 montre comment s’en servir.')

  await d.caption('Premier réflexe : compléter les coordonnées du cabinet dans les paramètres.')
  await d.click(page.getByRole('link', { name: 'Paramètres' }))
  await page.getByRole('heading', { name: 'Paramètres' }).waitFor()
  await d.click(page.getByRole('button', { name: 'Modifier' }).first())
  const dlg = page.getByRole('dialog')
  await d.type(dlg.getByLabel('Adresse'), '18 avenue Hassan II, Ville Nouvelle')
  await d.click(dlg.getByRole('button', { name: 'Enregistrer' }))
  await dlg.waitFor({ state: 'detached' })
  await d.scroll(500)
  await d.caption('Les horaires de départ (lundi au vendredi, 9h–13h et 15h–19h) se modifient ici, comme les congés et les types de rendez-vous.')
  await d.scroll(-500)

  await d.caption('Ensuite, son site : il rédige sa présentation.')
  await d.click(page.getByRole('link', { name: 'Mon site' }))
  await d.click(page.getByRole('tab', { name: 'Médecin' }))
  await d.type(page.getByLabel('Présentation (français)'),
    'Médecin généraliste à Fès, je reçois adultes et enfants pour les consultations courantes, le suivi des maladies chroniques et la prévention.', 18)
  await d.click(page.getByRole('button', { name: 'Enregistrer' }).first())
  await d.wait(800)
  await d.click(page.getByRole('tab', { name: 'Vue d’ensemble' }))
  await d.caption('Tant que le site est en brouillon, personne ne le voit. Un clic pour le mettre en ligne.')
  await d.click(page.getByRole('button', { name: 'Mettre en ligne' }))
  await d.wait(2000)
  await d.caption('Le site est en ligne. Ouvrons-le, comme le ferait un patient.')
  await d.goto(site('dr-amine-lazrak'))
  await d.caption('Son site : présentation, horaires, créneaux libres en temps réel et formulaire de contact.')
  await d.scroll(900, 10)
  await d.caption('Les patients réservent directement ici. C’est l’objet de la vidéo 3.')
  await d.scroll(1400, 12)
  await d.wait(1500)
})
