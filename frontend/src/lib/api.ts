import axios from 'axios'
import type {
  Client,
  ClientContact,
  DashboardOverview,
  Engagement,
  EngagementMilestone,
  EngagementStakeholder,
  Paginated,
  User,
} from '@/types'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v1',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('grc_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('grc_token')
      const path = window.location.pathname
      if (path.startsWith('/field')) {
        if (!path.startsWith('/field/login')) window.location.href = '/field/login'
      } else if (!path.startsWith('/login')) {
        window.location.href = '/login'
      }
    }
    return Promise.reject(error)
  },
)

export const authApi = {
  login: async (email: string, password: string) => {
    const { data } = await api.post<{ token: string; user: User }>('/auth/login', {
      email,
      password,
      device_name: 'grc-web',
    })
    return data
  },
  me: async () => {
    const { data } = await api.get<{ data: User }>('/auth/me')
    return data.data
  },
  logout: async () => {
    await api.post('/auth/logout')
  },
}

export const dashboardApi = {
  overview: async () => {
    const { data } = await api.get<{ data: DashboardOverview }>('/dashboard/overview')
    return data.data
  },
}

const fieldLangParams = (lang?: string) => ({ params: { lang: lang || localStorage.getItem('grc_field_locale') || 'fr' } })

export const fieldApi = {
  me: async (lang?: string) => (await api.get('/field/me', fieldLangParams(lang))).data.data,
  today: async (lang?: string) => (await api.get('/field/today', fieldLangParams(lang))).data.data,
  task: async (id: string, lang?: string) =>
    (await api.get(`/field/tasks/${id}`, fieldLangParams(lang))).data.data,
  start: async (id: string) => (await api.post(`/field/tasks/${id}/start`)).data.data,
  updateChecklist: async (id: string, checklist_progress: Record<string, boolean>) =>
    (await api.put(`/field/tasks/${id}/checklist`, { checklist_progress })).data.data,
  complete: async (id: string, payload: { completion_notes?: string; checklist_progress?: Record<string, boolean> }) =>
    (await api.post(`/field/tasks/${id}/complete`, payload)).data.data,
  uploadProof: async (id: string, form: FormData) =>
    (
      await api.post(`/field/tasks/${id}/proofs`, form, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    ).data.data,
  progress: async (lang?: string) => (await api.get('/field/progress', fieldLangParams(lang))).data.data,
  remaining: async (lang?: string) => (await api.get('/field/remaining', fieldLangParams(lang))).data.data,
  advanceDay: async (lang?: string) =>
    (await api.post('/field/advance-day', null, fieldLangParams(lang))).data,
  stageReport: async (day?: number, lang?: string) =>
    (
      await api.get('/field/stage-report', {
        params: { ...(fieldLangParams(lang).params || {}), day },
      })
    ).data.data,
  generateStageReport: async (day?: number, lang?: string) =>
    (
      await api.post(
        '/field/stage-report/generate',
        { day },
        fieldLangParams(lang),
      )
    ).data,
  stageReportHtmlUrl: (day?: number, lang?: string) => {
    const locale = lang || localStorage.getItem('grc_field_locale') || 'fr'
    const token = localStorage.getItem('grc_token')
    const base = import.meta.env.VITE_API_BASE_URL || '/api/v1'
    return `${base}/field/stage-report/html?lang=${locale}&day=${day || ''}&token=${encodeURIComponent(token || '')}`
  },
}

export const searchApi = {
  query: async (q: string) => {
    const { data } = await api.get<{
      data: {
        clients: Array<{
          id: string
          company_name: string
          industry?: string | null
          city?: string | null
          country?: string | null
          status: string
        }>
        engagements: Array<{
          id: string
          reference: string
          title: string
          status: string
          engagement_type: string
          client?: { id: string; company_name: string } | null
        }>
      }
    }>('/search', { params: { q } })
    return data.data
  },
}

export const clientsApi = {
  list: async (params?: Record<string, string | number | undefined>) => {
    const { data } = await api.get<Paginated<Client>>('/clients', { params })
    return data
  },
  get: async (id: string) => {
    const { data } = await api.get<{ data: Client }>(`/clients/${id}`)
    return data.data
  },
  create: async (payload: Partial<Client>) => {
    const { data } = await api.post<{ data: Client }>('/clients', payload)
    return data.data
  },
  update: async (id: string, payload: Partial<Client>) => {
    const { data } = await api.put<{ data: Client }>(`/clients/${id}`, payload)
    return data.data
  },
  archive: async (id: string) => {
    const { data } = await api.post<{ data: Client }>(`/clients/${id}/archive`)
    return data.data
  },
  restore: async (id: string) => {
    const { data } = await api.post<{ data: Client }>(`/clients/${id}/restore`)
    return data.data
  },
  remove: async (id: string) => {
    await api.delete(`/clients/${id}`)
  },
  contacts: async (clientId: string) => {
    const { data } = await api.get<{ data: ClientContact[] }>(`/clients/${clientId}/contacts`)
    return data.data
  },
  addContact: async (clientId: string, payload: Partial<ClientContact>) => {
    const { data } = await api.post<{ data: ClientContact }>(`/clients/${clientId}/contacts`, payload)
    return data.data
  },
}

export const engagementsApi = {
  list: async (params?: Record<string, string | number | undefined>) => {
    const { data } = await api.get<Paginated<Engagement>>('/engagements', { params })
    return data
  },
  get: async (id: string) => {
    const { data } = await api.get<{ data: Engagement }>(`/engagements/${id}`)
    return data.data
  },
  create: async (payload: Partial<Engagement> & { client_id: string }) => {
    const { data } = await api.post<{ data: Engagement }>('/engagements', payload)
    return data.data
  },
  update: async (id: string, payload: Partial<Engagement>) => {
    const { data } = await api.put<{ data: Engagement }>(`/engagements/${id}`, payload)
    return data.data
  },
  remove: async (id: string) => {
    await api.delete(`/engagements/${id}`)
  },
  dashboard: async (id: string) => {
    const { data } = await api.get(`/engagements/${id}/dashboard`)
    return data.data
  },
  addMilestone: async (engagementId: string, payload: Partial<EngagementMilestone>) => {
    const { data } = await api.post<{ data: EngagementMilestone }>(
      `/engagements/${engagementId}/milestones`,
      payload,
    )
    return data.data
  },
  addStakeholder: async (engagementId: string, payload: Partial<EngagementStakeholder>) => {
    const { data } = await api.post<{ data: EngagementStakeholder }>(
      `/engagements/${engagementId}/stakeholders`,
      payload,
    )
    return data.data
  },
}

export const modulesApi = {
  discovery: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/discovery`)).data.data,
  updateDiscovery: async (engagementId: string, recordId: string, payload: Record<string, unknown>) =>
    (await api.put(`/engagements/${engagementId}/discovery/${recordId}`, payload)).data.data,
  addProcess: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/discovery/processes`, payload)).data.data,
  addDepartment: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/discovery/departments`, payload)).data.data,
  questionnaires: async () => (await api.get('/questionnaires')).data.data,
  assessments: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/assessments`)).data.data,
  startAssessment: async (engagementId: string, questionnaire_id: string) =>
    (await api.post(`/engagements/${engagementId}/assessments`, { questionnaire_id })).data.data,
  showAssessment: async (engagementId: string, assessmentId: string) =>
    (await api.get(`/engagements/${engagementId}/assessments/${assessmentId}`)).data.data,
  saveResponse: async (engagementId: string, assessmentId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/assessments/${assessmentId}/responses`, payload)).data.data,
  interviews: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/interviews`)).data.data,
  addInterview: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/interviews`, payload)).data.data,
  addInterviewNote: async (engagementId: string, interviewId: string, content: string) =>
    (await api.post(`/engagements/${engagementId}/interviews/${interviewId}/notes`, { content })).data.data,
  assets: async (engagementId: string, params?: Record<string, string>) =>
    (await api.get(`/engagements/${engagementId}/assets`, { params })).data.data,
  createAsset: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/assets`, payload)).data.data,
  evidence: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/evidence`)).data.data,
  uploadEvidence: async (engagementId: string, form: FormData) =>
    (await api.post(`/engagements/${engagementId}/evidence`, form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })).data.data,
  downloadEvidence: async (engagementId: string, evidenceId: string) =>
    (
      await api.get<{
        data: { url: string; expires_in_seconds: number; filename: string; file_hash?: string; disk?: string }
      }>(`/engagements/${engagementId}/evidence/${evidenceId}/download`)
    ).data.data,
  frameworks: async () => (await api.get('/frameworks')).data.data,
  compliance: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/compliance`)).data.data,
  initCompliance: async (engagementId: string, framework_version_id: string) =>
    (await api.post(`/engagements/${engagementId}/compliance/initialize`, { framework_version_id })).data,
  updateCompliance: async (engagementId: string, assessmentId: string, payload: Record<string, unknown>) =>
    (await api.put(`/engagements/${engagementId}/compliance/${assessmentId}`, payload)).data.data,
  risks: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/risks`)).data.data,
  createRisk: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/risks`, payload)).data.data,
  policies: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/policies`)).data.data,
  createPolicy: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/policies`, payload)).data.data,
  audits: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/audits`)).data.data,
  createAudit: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/audits`, payload)).data.data,
  findings: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/findings`)).data.data,
  createFinding: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/findings`, payload)).data.data,
  actions: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/actions`)).data.data,
  createAction: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/actions`, payload)).data.data,
  updateAction: async (engagementId: string, actionId: string, payload: Record<string, unknown>) =>
    (await api.put(`/engagements/${engagementId}/actions/${actionId}`, payload)).data.data,
  maturity: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/maturity`)).data.data,
  upsertMaturity: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/maturity`, payload)).data.data,
  reportTemplates: async () => (await api.get('/report-templates')).data.data,
  reports: async (engagementId: string) =>
    (await api.get(`/engagements/${engagementId}/reports`)).data.data,
  generateReport: async (engagementId: string, payload: Record<string, unknown>) =>
    (await api.post(`/engagements/${engagementId}/reports`, payload)).data,
  approveReport: async (engagementId: string, reportId: string) =>
    (await api.post(`/engagements/${engagementId}/reports/${reportId}/approve`)).data.data,
  aiSuggestions: async (engagementId?: string) =>
    (await api.get('/ai/suggestions', { params: { engagement_id: engagementId } })).data.data,
  requestAi: async (payload: Record<string, unknown>) =>
    (await api.post('/ai/suggestions', payload)).data,
  reviewAi: async (suggestionId: string, decision: string, notes?: string) =>
    (await api.post(`/ai/suggestions/${suggestionId}/review`, { decision, notes })).data.data,
}

export default api
