import { createHmac } from 'node:crypto'
import { APP, record } from './lib.mjs'

// Code TOTP (RFC 6238), comme Google Authenticator : uniquement pour la démonstration.
function totp(secret, offset = 0) {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'
  let bits = ''
  for (const c of secret.replace(/\s+/g, '').toUpperCase()) bits += alphabet.indexOf(c).toString(2).padStart(5, '0')
  const key = Buffer.from(bits.match(/.{8}/g).map((b) => parseInt(b, 2)))
  const counter = Math.floor(Date.now() / 30000) + offset
  const msg = Buffer.alloc(8)
  msg.writeBigUInt64BE(BigInt(counter))
  const h = createHmac('sha1', key).update(msg).digest()
  const o = h[h.length - 1] & 15
  return { code: String(((h.readUInt32BE(o) & 0x7fffffff) % 1e6)).padStart(6, '0'), counter }
}

export default () => record('07-equipe-securite-et-arabe', async (d, page) => {
  await d.goto(APP + '/login')
  await d.card('7. Équipe, sécurité et arabe', 'Les réglages que le médecin titulaire fait une seule fois', [
    'Inviter une collègue ou une secrétaire',
    'Activer la double authentification',
    'L’exiger de toute l’équipe',
    'Voir qui a ouvert un dossier',
    'Utiliser le logiciel en arabe',
  ])
  await d.login('dr.bennani@demo.tabibpro.ma')
  await d.click(page.getByRole('link', { name: 'Paramètres' }))
  await d.caption('Dans les paramètres : l’équipe du cabinet, avec un rôle par personne.')
  await d.point(page.getByRole('button', { name: 'Inviter' }))
  await d.click(page.getByRole('button', { name: 'Inviter' }))
  const inv = page.getByRole('dialog')
  await d.type(inv.getByLabel('E-mail'), 'k.ouazzani@exemple.ma')
  await d.caption('Chaque rôle a ses droits : la secrétaire n’ouvre pas le dossier médical, le comptable ne voit que la facturation.')
  await d.click(inv.getByRole('button', { name: 'Envoyer l’invitation' }))
  await inv.waitFor({ state: 'detached' })
  await d.wait(800)

  await d.caption('La double authentification protège l’accès aux dossiers médicaux : un code du téléphone en plus du mot de passe.')
  await d.click(page.getByRole('button', { name: /Salma Bennani/ }))
  const sec = page.getByRole('dialog')
  await d.type(sec.getByLabel('Mot de passe actuel').first(), 'password')
  await d.click(sec.getByRole('button', { name: 'Activer' }))
  await sec.locator('code').first().waitFor()
  await d.caption('Le médecin scanne ce QR code avec Google Authenticator, puis tape le code affiché.')
  const secret = (await sec.locator('code').first().textContent()).trim()
  const first = totp(secret)
  await d.type(sec.getByLabel('Code'), first.code, 110)
  await d.click(sec.getByRole('button', { name: 'Confirmer et activer' }))
  await d.wait(1200)
  await d.caption('Des codes de secours sont donnés une seule fois, en cas de perte du téléphone.')
  await d.click(sec.getByRole('button', { name: 'Fermer' }))
  await d.wait(600)

  await d.caption('À la prochaine connexion, le code est demandé après le mot de passe.')
  await d.click(page.getByRole('button', { name: 'Se déconnecter' }))
  await page.waitForURL(/\/login/)
  await d.type(page.locator('input[type=email]'), 'dr.bennani@demo.tabibpro.ma', 25)
  await d.type(page.locator('input[type=password]'), 'password', 25)
  await d.click(page.getByRole('button', { name: 'Se connecter' }))
  await page.getByText('Vérification en deux étapes').waitFor()
  while (totp(secret).counter === first.counter) await d.wait(1000) // un code ne sert qu'une fois
  await d.type(page.getByLabel('Code'), totp(secret).code, 110)
  await d.click(page.getByRole('button', { name: 'Vérifier' }))
  await page.waitForURL(APP + '/')
  await d.wait(1200)

  await d.caption('Le titulaire peut maintenant l’exiger de toute l’équipe.')
  await d.click(page.getByRole('link', { name: 'Paramètres' }))
  await d.click(page.getByRole('checkbox', { name: /Exiger la double/ }))
  await d.wait(1200)
  await d.caption('Le journal des accès : qui a ouvert, modifié ou imprimé un dossier, et quand. Personne ne peut l’effacer.')
  await d.click(page.getByRole('link', { name: 'Ouvrir le journal' }))
  await d.wait(1500)
  await d.scroll(400, 5)
  await d.scroll(-400, 5)

  await d.caption('Côté secrétariat : à la connexion, l’application reste fermée tant que la protection n’est pas activée.')
  await d.click(page.getByRole('button', { name: 'Se déconnecter' }))
  await page.waitForURL(/\/login/)
  await d.login('secretariat@demo.tabibpro.ma')
  await page.getByRole('heading', { level: 1 }).waitFor()
  await d.type(page.getByLabel('Mot de passe actuel'), 'password')
  await d.click(page.getByRole('button', { name: 'Activer' }))
  await page.locator('code').first().waitFor()
  await d.wait(1200)
  await d.type(page.getByLabel('Code'), totp((await page.locator('code').first().textContent()).trim()).code, 110)
  await d.click(page.getByRole('button', { name: 'Confirmer et activer' }))
  await page.locator('ul.font-mono li').first().waitFor()
  await d.caption('La secrétaire note ses codes de secours, puis l’application s’ouvre.')
  await d.click(page.getByRole('main').getByRole('button').last())
  await page.getByText('Agenda du jour').waitFor()
  await d.wait(1500)

  await d.caption('Enfin, tout le logiciel existe en arabe, de droite à gauche. Un clic suffit.')
  await d.click(page.getByRole('button', { name: 'العربية' }))
  await d.wait(1500)
  await d.scroll(500, 5)
  await d.scroll(-500, 5)
  await d.click(page.getByRole('link', { name: 'المواعيد' }))
  await d.wait(2000)
  await d.click(page.getByRole('link', { name: 'المرضى' }))
  await d.wait(2000)
  await d.click(page.getByRole('button', { name: /Français|الفرنسية/ }))
  await d.wait(1200)
  await d.caption('Suite : déplacer un rendez-vous, joindre un fichier, régler ses tarifs et exporter ses données (vidéo 8).', 4000)
})
