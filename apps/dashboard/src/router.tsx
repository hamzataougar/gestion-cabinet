import { QueryClient } from '@tanstack/react-query'
import { createRootRouteWithContext, createRoute, createRouter, Navigate, Outlet, redirect } from '@tanstack/react-router'
import { Layout, NAV } from './components/Layout'
import { ApiError, currentCabinet, setCabinet } from './lib/api'
import { meQuery, useCan } from './lib/auth'
import { AgendaPage } from './pages/Agenda'
import { AuditPage, type AuditSearch } from './pages/Audit'
import { BillingPage } from './pages/Billing'
import { CallsPage } from './pages/Calls'
import { ConsultationsPage, PrescriptionsPage } from './pages/Clinical'
import { ConsultationPage } from './pages/Consultation'
import { ForgotPasswordPage, ResetPasswordPage } from './pages/PasswordReset'
import { AdminPage, adminQuery } from './pages/Admin'
import { InvitationPage } from './pages/Invitation'
import { LoginPage } from './pages/Login'
import { MessagesPage } from './pages/Messages'
import { PatientDetailPage } from './pages/PatientDetail'
import { PatientsPage } from './pages/Patients'
import { SettingsPage } from './pages/Settings'
import { SitePage } from './pages/Site'
import { StatsPage } from './pages/Stats'
import { TodayPage } from './pages/Today'

export const queryClient = new QueryClient({
  defaultOptions: { queries: { staleTime: 20_000, refetchOnWindowFocus: true, retry: 1 } },
})

const rootRoute = createRootRouteWithContext<{ queryClient: QueryClient }>()({ component: Outlet })

const loginRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/login',
  component: LoginPage,
})

const invitationRoute = createRoute({ getParentRoute: () => rootRoute, path: '/invitation/$token', component: InvitationPage })

const forgotRoute = createRoute({ getParentRoute: () => rootRoute, path: '/mot-de-passe', component: ForgotPasswordPage })
const resetRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/mot-de-passe/$token',
  validateSearch: (s: Record<string, unknown>): { email?: string } => ({ email: typeof s.email === 'string' ? s.email : undefined }),
  component: ResetPasswordPage,
})

const adminRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/admin',
  component: AdminPage,
  beforeLoad: async ({ context }) => {
    try {
      await context.queryClient.ensureQueryData(adminQuery)
    } catch (e) {
      if (e instanceof ApiError && e.code === 'two_factor_required') return // la page affiche l'activation
      if (e instanceof ApiError && e.status === 403) {
        // Membre d'un cabinet mais pas de l'équipe Tabib Pro : retour à son tableau de bord.
        const member = await context.queryClient.ensureQueryData(meQuery).then(() => true, () => false)
        throw redirect({ to: member ? '/' : '/login' })
      }
      if (e instanceof ApiError && [401, 419].includes(e.status)) throw redirect({ to: '/login' })
      throw e
    }
  },
})

const appRoute = createRoute({
  getParentRoute: () => rootRoute,
  id: 'app',
  component: Layout,
  beforeLoad: async ({ context }) => {
    try {
      await context.queryClient.ensureQueryData(meQuery).catch((e) => {
        // Cabinet mémorisé devenu inaccessible (accès retiré, autre compte) : on repart du premier cabinet.
        if (!(e instanceof ApiError && e.status === 403 && currentCabinet())) throw e
        setCabinet(null)
        return context.queryClient.fetchQuery(meQuery)
      })
    } catch (e) {
      if (e instanceof ApiError && (e.status === 401 || e.status === 419)) throw redirect({ to: '/login' })
      // Connecté mais sans cabinet : compte de l'équipe Tabib Pro → back-office (sinon /admin renvoie vers la connexion).
      if (e instanceof ApiError && e.status === 403) throw redirect({ to: '/admin' })
      throw e
    }
  },
})

const str = (v: unknown) => (typeof v === 'string' && v !== '' ? v : undefined)

/** Un rôle sans agenda (comptable) arrive sur sa première page autorisée, pas sur un refus d'accès. */
function Home() {
  const can = useCan()
  const first = NAV.find((n) => can(n.perm))
  return first && first.to !== '/' ? <Navigate to={first.to} replace /> : <TodayPage />
}
const todayRoute = createRoute({ getParentRoute: () => appRoute, path: '/', component: Home })
const agendaRoute = createRoute({
  getParentRoute: () => appRoute,
  path: 'agenda',
  component: AgendaPage,
  validateSearch: (s: Record<string, unknown>): { view?: 'day' | 'week'; date?: string; practitioner?: string } => ({
    practitioner: str(s.practitioner),
    view: s.view === 'day' || s.view === 'week' ? s.view : undefined,
    date: str(s.date) && /^\d{4}-\d{2}-\d{2}$/.test(String(s.date)) ? String(s.date) : undefined,
  }),
})
const callsRoute = createRoute({ getParentRoute: () => appRoute, path: 'appels', component: CallsPage })
const patientsRoute = createRoute({
  getParentRoute: () => appRoute,
  path: 'patients',
  component: PatientsPage,
  validateSearch: (s: Record<string, unknown>): { search?: string; page?: number; archived?: boolean } => ({
    archived: s.archived === true || s.archived === 'true' ? true : undefined,
    search: str(s.search),
    page: Number(s.page) > 0 ? Number(s.page) : undefined,
  }),
})
const patientRoute = createRoute({ getParentRoute: () => appRoute, path: 'patients/$ulid', component: PatientDetailPage })
const consultationsRoute = createRoute({ getParentRoute: () => appRoute, path: 'consultations', component: ConsultationsPage })
const consultationRoute = createRoute({ getParentRoute: () => appRoute, path: 'consultations/$ulid', component: ConsultationPage })
const prescriptionsRoute = createRoute({ getParentRoute: () => appRoute, path: 'ordonnances', component: PrescriptionsPage })
const billingRoute = createRoute({ getParentRoute: () => appRoute, path: 'facturation', component: BillingPage })
const messagesRoute = createRoute({ getParentRoute: () => appRoute, path: 'messages', component: MessagesPage })
const siteRoute = createRoute({ getParentRoute: () => appRoute, path: 'site', component: SitePage })
const statsRoute = createRoute({ getParentRoute: () => appRoute, path: 'statistiques', component: StatsPage })
const settingsRoute = createRoute({ getParentRoute: () => appRoute, path: 'parametres', component: SettingsPage })

const auditRoute = createRoute({
  getParentRoute: () => appRoute,
  path: 'journal',
  component: AuditPage,
  validateSearch: (s: Record<string, unknown>): AuditSearch => ({ patient: str(s.patient), user: str(s.user), action: str(s.action), from: str(s.from), to: str(s.to), page: Number(s.page) > 0 ? Number(s.page) : undefined }),
})

const routeTree = rootRoute.addChildren([
  loginRoute,
  invitationRoute,
  forgotRoute,
  resetRoute,
  adminRoute,
  appRoute.addChildren([todayRoute, agendaRoute, callsRoute, patientsRoute, patientRoute, consultationsRoute, consultationRoute, prescriptionsRoute, billingRoute, messagesRoute, siteRoute, statsRoute, settingsRoute, auditRoute]),
])

export const router = createRouter({ routeTree, context: { queryClient }, defaultPreload: 'intent', scrollRestoration: true })

declare module '@tanstack/react-router' {
  interface Register {
    router: typeof router
  }
}
