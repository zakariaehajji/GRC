import { useLocation } from 'react-router-dom'
import { Card } from '@/components/ui/Card'

const titles: Record<string, { title: string; phase: string; description: string }> = {
  '/modules/enterprise-discovery': {
    title: 'Enterprise Discovery',
    phase: 'Phase 2',
    description: 'Structured collection of organization, operations, IT and security context.',
  },
  '/modules/assessments': {
    title: 'Assessments',
    phase: 'Phase 2+',
    description: 'Structured evaluation activities within an engagement.',
  },
  '/modules/questionnaires': {
    title: 'Questionnaires',
    phase: 'Phase 2',
    description: 'Dynamic questionnaire engine with evidence-linked responses.',
  },
  '/modules/assets': {
    title: 'Asset Inventory',
    phase: 'Phase 3',
    description: 'Hardware, software, network, cloud and information asset register.',
  },
  '/modules/evidence': {
    title: 'Evidence Repository',
    phase: 'Phase 3',
    description: 'Private object storage for consulting evidence with signed downloads.',
  },
  '/modules/risks': {
    title: 'Risk Management',
    phase: 'Phase 5',
    description: 'Configurable 5×5 risk scoring, treatment and acceptance.',
  },
  '/modules/frameworks': {
    title: 'Frameworks & Compliance',
    phase: 'Phase 4',
    description: 'Versioned framework controls, applicability and gap analysis.',
  },
  '/modules/governance': {
    title: 'Governance & Policies',
    phase: 'Phase 6',
    description: 'Policy lifecycle, templates and approval workflows.',
  },
  '/modules/audits': {
    title: 'Audit Management',
    phase: 'Phase 6',
    description: 'Internal audits, checklists, findings and closure.',
  },
  '/modules/findings': {
    title: 'Findings',
    phase: 'Phase 6',
    description: 'Non-conformities, observations and improvement opportunities.',
  },
  '/modules/actions': {
    title: 'Corrective Actions',
    phase: 'Phase 6',
    description: 'Action plans with validation before finding closure.',
  },
  '/modules/maturity': {
    title: 'Maturity Assessment',
    phase: 'Phase 7',
    description: 'Domain maturity scoring and radar analytics.',
  },
  '/modules/ai': {
    title: 'AI Assistant',
    phase: 'Phase 8',
    description: 'Human-reviewed AI suggestions via FastAPI microservice.',
  },
  '/modules/reports': {
    title: 'Reports',
    phase: 'Phase 9',
    description: 'PDF, DOCX and XLSX professional consulting deliverables.',
  },
  '/modules/analytics': {
    title: 'Analytics',
    phase: 'Phase 7',
    description: 'Executive dashboards and historical comparisons.',
  },
}

export function ModulePlaceholderPage() {
  const location = useLocation()
  const meta = titles[location.pathname] ?? {
    title: 'Upcoming module',
    phase: 'Later phase',
    description: 'This module is intentionally not implemented yet.',
  }

  return (
    <div className="mx-auto max-w-3xl">
      <Card className="space-y-3">
        <div className="text-xs font-semibold tracking-wide text-accent uppercase">{meta.phase}</div>
        <h1 className="text-2xl font-semibold text-primary dark:text-white">{meta.title}</h1>
        <p className="text-sm text-neutral">{meta.description}</p>
        <p className="text-sm text-slate-600 dark:text-slate-300">
          This navigation entry is reserved so the consulting IA is complete. No fake workflows are exposed.
          Continue with Phase 1 clients and engagements until the next development instruction.
        </p>
      </Card>
    </div>
  )
}
