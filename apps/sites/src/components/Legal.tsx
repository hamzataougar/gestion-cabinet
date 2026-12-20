import type { ReactNode } from 'react'

/** Mise en page commune des pages légales. */
export function Legal({ title, sections }: { title: string; sections: { h: string; p: ReactNode[] }[] }) {
  return (
    <article className="mx-auto max-w-[760px] px-5 py-16 sm:px-8">
      <h1 className="mb-10 font-serif text-[40px] font-medium text-ink">{title}</h1>
      {sections.filter((s) => s.p.some(Boolean)).map((s) => (
        <section key={s.h} className="mb-8">
          <h2 className="mb-2 font-serif text-2xl font-medium text-ink">{s.h}</h2>
          {s.p.filter(Boolean).map((p, i) => <p key={i} className="text-body mb-2 leading-relaxed">{p}</p>)}
        </section>
      ))}
    </article>
  )
}
