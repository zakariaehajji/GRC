import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { Toaster } from 'sonner'
import { AuthProvider } from '@/context/AuthContext'
import { EngagementProvider } from '@/context/EngagementContext'
import { ThemeProvider } from '@/context/ThemeContext'
import { ProtectedRoute } from '@/components/auth/ProtectedRoute'
import { AppShell } from '@/components/layout/AppShell'
import { LoginPage } from '@/pages/LoginPage'
import { OverviewPage } from '@/pages/OverviewPage'
import { ClientsPage } from '@/pages/ClientsPage'
import { ClientFormPage } from '@/pages/ClientFormPage'
import { ClientDetailPage } from '@/pages/ClientDetailPage'
import { EngagementsPage } from '@/pages/EngagementsPage'
import { EngagementFormPage } from '@/pages/EngagementFormPage'
import { EngagementDetailPage } from '@/pages/EngagementDetailPage'
import { SettingsPage } from '@/pages/SettingsPage'
import { DiscoveryPage } from '@/pages/modules/DiscoveryPage'
import { QuestionnairesPage } from '@/pages/modules/QuestionnairesPage'
import { InterviewsPage } from '@/pages/modules/InterviewsPage'
import { AssetsPage } from '@/pages/modules/AssetsPage'
import { EvidencePage } from '@/pages/modules/EvidencePage'
import { RisksPage } from '@/pages/modules/RisksPage'
import { CompliancePage } from '@/pages/modules/CompliancePage'
import {
  ActionsPage,
  AuditsPage,
  FindingsPage,
  GovernancePage,
} from '@/pages/modules/GovernanceModulesPage'
import { MaturityPage } from '@/pages/modules/MaturityPage'
import { AiPage } from '@/pages/modules/AiPage'
import { ReportsPage } from '@/pages/modules/ReportsPage'
import { AnalyticsPage } from '@/pages/modules/AnalyticsPage'
import { FieldShell } from '@/pages/field/FieldShell'
import { FieldLoginPage } from '@/pages/field/FieldLoginPage'
import { FieldTodayPage } from '@/pages/field/FieldTodayPage'
import { FieldTaskPage } from '@/pages/field/FieldTaskPage'
import { FieldRemainingPage } from '@/pages/field/FieldRemainingPage'
import { FieldProgressPage } from '@/pages/field/FieldProgressPage'
import { FieldStageReportPage } from '@/pages/field/FieldStageReportPage'

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      refetchOnWindowFocus: false,
    },
  },
})

function AuthenticatedTree() {
  return (
    <EngagementProvider>
      <Routes>
        <Route element={<AppShell />}>
          <Route index element={<OverviewPage />} />
          <Route path="clients" element={<ClientsPage />} />
          <Route path="clients/new" element={<ClientFormPage />} />
          <Route path="clients/:clientId" element={<ClientDetailPage />} />
          <Route path="clients/:clientId/edit" element={<ClientFormPage />} />
          <Route path="engagements" element={<EngagementsPage />} />
          <Route path="engagements/new" element={<EngagementFormPage />} />
          <Route path="engagements/:engagementId" element={<EngagementDetailPage />} />
          <Route path="modules/enterprise-discovery" element={<DiscoveryPage />} />
          <Route path="modules/assessments" element={<InterviewsPage />} />
          <Route path="modules/questionnaires" element={<QuestionnairesPage />} />
          <Route path="modules/assets" element={<AssetsPage />} />
          <Route path="modules/evidence" element={<EvidencePage />} />
          <Route path="modules/risks" element={<RisksPage />} />
          <Route path="modules/frameworks" element={<CompliancePage />} />
          <Route path="modules/governance" element={<GovernancePage />} />
          <Route path="modules/audits" element={<AuditsPage />} />
          <Route path="modules/findings" element={<FindingsPage />} />
          <Route path="modules/actions" element={<ActionsPage />} />
          <Route path="modules/maturity" element={<MaturityPage />} />
          <Route path="modules/ai" element={<AiPage />} />
          <Route path="modules/reports" element={<ReportsPage />} />
          <Route path="modules/analytics" element={<AnalyticsPage />} />
          <Route path="settings" element={<SettingsPage />} />
          <Route path="*" element={<Navigate to="/" replace />} />
        </Route>
      </Routes>
    </EngagementProvider>
  )
}

export default function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <ThemeProvider>
        <AuthProvider>
          <BrowserRouter>
            <Routes>
              <Route path="/login" element={<LoginPage />} />
              <Route element={<FieldShell />}>
                <Route path="/field/login" element={<FieldLoginPage />} />
              </Route>
              <Route element={<ProtectedRoute />}>
                <Route element={<FieldShell />}>
                  <Route path="/field" element={<FieldTodayPage />} />
                  <Route path="/field/tasks/:taskId" element={<FieldTaskPage />} />
                  <Route path="/field/remaining" element={<FieldRemainingPage />} />
                  <Route path="/field/progress" element={<FieldProgressPage />} />
                  <Route path="/field/report" element={<FieldStageReportPage />} />
                </Route>
                <Route path="/*" element={<AuthenticatedTree />} />
              </Route>
            </Routes>
          </BrowserRouter>
          <Toaster richColors position="top-right" />
        </AuthProvider>
      </ThemeProvider>
    </QueryClientProvider>
  )
}
