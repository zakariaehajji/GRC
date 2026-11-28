export type DemoAccount = {
  label: string
  role: string
  email: string
  password: string
}

/** CES ESIAI 5-person field team — same password for easy handoff. */
export const FIELD_TEAM_ACCOUNTS: DemoAccount[] = [
  {
    label: 'Member 1',
    role: 'GRC Project Manager',
    email: 'field.pm@grc.local',
    password: 'ChangeMe!Field123',
  },
  {
    label: 'Member 2',
    role: 'IT Asset Manager',
    email: 'field.assets@grc.local',
    password: 'ChangeMe!Field123',
  },
  {
    label: 'Member 3',
    role: 'Security Auditor',
    email: 'field.auditor@grc.local',
    password: 'ChangeMe!Field123',
  },
  {
    label: 'Member 4',
    role: 'Risk Manager',
    email: 'field.risk@grc.local',
    password: 'ChangeMe!Field123',
  },
  {
    label: 'Member 5',
    role: 'Compliance Officer',
    email: 'field.compliance@grc.local',
    password: 'ChangeMe!Field123',
  },
]

export const CONSULTANT_DEMO: DemoAccount = {
  label: 'Consultant',
  role: 'Desktop consultant',
  email: 'consultant@grc.local',
  password: 'ChangeMe!Consult123',
}
