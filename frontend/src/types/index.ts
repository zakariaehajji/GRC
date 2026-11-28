export type User = {
  id: string
  name: string
  email: string
  status: string
  mfa_enabled: boolean
  roles?: string[]
  permissions?: string[]
  last_login_at?: string | null
}

export type Department = {
  id: string
  client_id?: string
  name: string
  code?: string | null
  description?: string | null
  manager_name?: string | null
}

export type Location = {
  id: string
  client_id?: string
  name: string
  type?: string | null
  country?: string | null
  city?: string | null
  address?: string | null
  is_primary?: boolean
}

export type Client = {
  id: string
  company_name: string
  legal_name?: string | null
  industry?: string | null
  country?: string | null
  city?: string | null
  address?: string | null
  website?: string | null
  company_size?: string | null
  employee_count?: number | null
  main_contact_name?: string | null
  email?: string | null
  telephone?: string | null
  description?: string | null
  business_activities?: string | null
  status: 'active' | 'archived' | string
  engagements_count?: number
  contacts?: ClientContact[]
  departments?: Department[]
  locations?: Location[]
  engagements?: Engagement[]
  created_at?: string
  updated_at?: string
}

export type ClientContact = {
  id: string
  client_id: string
  name: string
  title?: string | null
  email?: string | null
  telephone?: string | null
  department?: string | null
  is_primary: boolean
  notes?: string | null
}

export type Engagement = {
  id: string
  client_id: string
  reference: string
  title: string
  engagement_type: string
  description?: string | null
  objectives?: string | null
  scope?: string | null
  exclusions?: string | null
  start_date?: string | null
  expected_end_date?: string | null
  actual_end_date?: string | null
  consultant_id?: string | null
  methodology?: string | null
  selected_frameworks?: string[]
  status: string
  client?: Client
  consultant?: User
  stakeholders?: EngagementStakeholder[]
  milestones?: EngagementMilestone[]
  milestones_count?: number
  created_at?: string
  updated_at?: string
}

export type EngagementStakeholder = {
  id: string
  engagement_id: string
  client_id: string
  name: string
  role?: string | null
  email?: string | null
  telephone?: string | null
  organization?: string | null
  notes?: string | null
}

export type EngagementMilestone = {
  id: string
  engagement_id: string
  client_id: string
  title: string
  description?: string | null
  due_date?: string | null
  completed_at?: string | null
  status: string
  sort_order: number
}

export type Paginated<T> = {
  data: T[]
  meta?: {
    current_page: number
    per_page: number
    total: number
    last_page: number
  }
}

export type DashboardOverview = {
  kpis: {
    total_clients: number
    active_clients: number
    active_engagements: number
    completed_engagements: number
    draft_engagements: number
    assessments_completed: number
    total_assets: number
    identified_risks: number
    critical_risks: number
    open_findings: number
    overdue_actions: number
    maturity_score?: number
  }
  recent_engagements: Engagement[]
  recent_clients: Client[]
  findings_by_severity?: Record<string, number>
  actions_by_status?: Record<string, number>
  risk_distribution?: Record<string, number>
}

