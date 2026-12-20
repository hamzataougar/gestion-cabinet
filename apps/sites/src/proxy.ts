import { NextResponse, type NextRequest } from 'next/server'

const LOCALES = ['fr', 'ar']

/** Langue dans l'URL (/ar/...) ; sans préfixe, le français est servi (réécriture interne, l'URL reste propre). */
export function proxy(req: NextRequest) {
  const { pathname } = req.nextUrl
  const first = pathname.split('/')[1]
  if (LOCALES.includes(first)) {
    if (first === 'fr') {
      const url = req.nextUrl.clone()
      url.pathname = pathname.replace(/^\/fr/, '') || '/'
      return NextResponse.redirect(url, 308)
    }
    return NextResponse.next()
  }
  const url = req.nextUrl.clone()
  url.pathname = `/fr${pathname === '/' ? '' : pathname}`
  return NextResponse.rewrite(url)
}

export const config = {
  matcher: ['/((?!_next|api|storage|favicon.ico|robots.txt|sitemap.xml|.*\\.[a-z0-9]+$).*)'],
}
