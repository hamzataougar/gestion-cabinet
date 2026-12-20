import Link from 'next/link'

export default function NotFound() {
  return (
    <section className="mx-auto max-w-xl px-5 py-24 text-center">
      <h1 className="mb-4 font-serif text-4xl">Page introuvable</h1>
      <Link href="/" className="text-primary font-semibold">Retour à l’accueil</Link>
    </section>
  )
}
