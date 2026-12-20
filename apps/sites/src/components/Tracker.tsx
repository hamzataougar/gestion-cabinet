'use client'
import { usePathname } from 'next/navigation'
import { useEffect } from 'react'

export function track(type: 'page_view' | 'booking_started' | 'whatsapp_click' | 'phone_click') {
  const body = JSON.stringify({ type })
  if (navigator.sendBeacon) navigator.sendBeacon('/api/public/events', new Blob([body], { type: 'application/json' }))
  else fetch('/api/public/events', { method: 'POST', body, headers: { 'Content-Type': 'application/json' }, keepalive: true }).catch(() => {})
}

/** Mesure d'audience sans cookie ni outil tiers : une vue par page affichée. */
export function Tracker() {
  const path = usePathname()
  useEffect(() => { track('page_view') }, [path])
  return null
}

export function TrackedLink({ event, className, href, children, ...rest }: { event: 'whatsapp_click' | 'phone_click'; className?: string; href: string; children: React.ReactNode; target?: string; rel?: string; 'aria-label'?: string }) {
  return <a href={href} className={className} onClick={() => track(event)} {...rest}>{children}</a>
}
