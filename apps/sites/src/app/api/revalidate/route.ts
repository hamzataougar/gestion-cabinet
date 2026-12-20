import { revalidateTag } from 'next/cache'
import { timingSafeEqual } from 'node:crypto'

/** Appelé par l'API Laravel après une modification du site : purge immédiate du cache de ce domaine. */
export async function POST(req: Request) {
  const secret = process.env.REVALIDATE_SECRET ?? ''
  const given = req.headers.get('x-revalidate-secret') ?? ''
  if (!secret || given.length !== secret.length || !timingSafeEqual(Buffer.from(given), Buffer.from(secret))) {
    return Response.json({ ok: false }, { status: 401 })
  }
  const { hosts } = (await req.json().catch(() => ({}))) as { hosts?: string[] }
  for (const h of (hosts ?? []).slice(0, 20)) revalidateTag(`site:${h}`, { expire: 0 })
  return Response.json({ ok: true })
}
