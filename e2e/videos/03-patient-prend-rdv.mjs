import { record, site } from './lib.mjs'

export default () => record('03-le-patient-prend-rendez-vous', async (d, page) => {
  await d.goto(site('dr-bennani'))
  await d.card('3. Le patient prend rendez-vous', 'Sur le site du médecin, 24 h/24, sans créer de compte', [
    'Découvrir le site du cabinet',
    'Choisir le motif, le jour et l’heure',
    'Laisser ses coordonnées',
    'Envoyer sa demande au cabinet',
  ])
  await d.caption('Le site du Dr Salma Bennani, généré et hébergé par Tabib Pro. Le patient le trouve sur Google ou via un lien WhatsApp.')
  await d.point(page.getByText('Prochain créneau disponible'))
  await d.caption('Le prochain créneau libre est affiché dès l’arrivée, en temps réel depuis l’agenda du cabinet.')
  await d.scroll(700, 8)
  await d.caption('Informations pratiques, présentation du médecin, soins proposés…')
  await d.scroll(700, 8)
  await d.click(page.getByRole('link', { name: 'Prendre rendez-vous' }).first())
  await d.wait(1200)
  await d.caption('Le patient choisit le motif de sa visite…')
  await d.select(page.getByLabel('Motif de la consultation'), 'Première consultation · 30 min')
  await d.wait(1000)
  await d.caption('… puis le jour et l’heure parmi les créneaux réellement libres.')
  await d.click(page.getByRole('radiogroup', { name: 'Jour' }).getByRole('radio').nth(2))
  await d.click(page.getByRole('radiogroup').nth(1).getByRole('radio').nth(2))
  await d.caption('Il laisse ses coordonnées. Le cabinet s’en sert pour confirmer et pour le rappel la veille.')
  await d.type(page.getByLabel('Prénom'), 'Rania')
  await d.type(page.getByLabel('Nom', { exact: true }), 'Bouzid')
  await d.type(page.getByLabel(/Téléphone/), '0661234578')
  await d.type(page.getByLabel(/Message pour le médecin/), 'Première visite, je viens d’emménager à Maârif.', 25)
  await d.click(page.getByRole('checkbox'))
  await d.click(page.getByRole('button', { name: 'Confirmer le rendez-vous' }))
  await d.wait(1500)
  await d.caption('Demande envoyée. Le cabinet valide les nouvelles demandes : puis prévient le patient par téléphone ou WhatsApp.')
  await d.wait(1500)
  await page.mouse.move(60, 450, { steps: 15 }) // hors de la carte, sinon la molette zoome
  await d.scroll(1500, 10)
  await d.caption('Le site publie aussi les conseils santé du médecin, utiles aux patients et bons pour le référencement Google.')
  await d.click(page.getByRole('link', { name: /Ramadan et diabète/ }))
  await d.wait(1500)
  await d.scroll(500, 6)
  await d.caption('Et tout le site existe en arabe, en un clic.')
  await d.click(page.getByRole('link', { name: 'العربية' }).first())
  await d.wait(1500)
  await d.scroll(-2000, 6)
  await d.wait(2500)
  await d.caption('Suite : la secrétaire voit la demande arriver dans son tableau de bord (vidéo 4).', 3500)
})
