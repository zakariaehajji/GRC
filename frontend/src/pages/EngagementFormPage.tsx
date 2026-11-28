import { useEffect } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { zodResolver } from '@hookform/resolvers/zod'
import { toast } from 'sonner'
import { clientsApi, engagementsApi } from '@/lib/api'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'

const schema = z.object({
  client_id: z.string().min(1),
  title: z.string().min(3),
  engagement_type: z.string().min(2),
  description: z.string().optional(),
  objectives: z.string().optional(),
  scope: z.string().optional(),
  exclusions: z.string().optional(),
  start_date: z.string().optional(),
  expected_end_date: z.string().optional(),
  methodology: z.string().optional(),
  selected_frameworks: z.string().optional(),
  status: z.enum([
    'draft',
    'planning',
    'in_progress',
    'under_review',
    'awaiting_client_validation',
    'completed',
    'archived',
  ]),
})

type FormValues = z.infer<typeof schema>

export function EngagementFormPage() {
  const [params] = useSearchParams()
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  const { data: clients, isLoading } = useQuery({
    queryKey: ['clients', 'options'],
    queryFn: () => clientsApi.list({ per_page: 100, status: 'active' }),
  })

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      client_id: params.get('client_id') ?? '',
      status: 'draft',
      engagement_type: 'Complete GRC assessment',
    },
  })

  useEffect(() => {
    const clientId = params.get('client_id')
    if (clientId) reset((values) => ({ ...values, client_id: clientId }))
  }, [params, reset])

  const mutation = useMutation({
    mutationFn: async (values: FormValues) => {
      const frameworks = values.selected_frameworks
        ? values.selected_frameworks
            .split(',')
            .map((item) => item.trim())
            .filter(Boolean)
        : []

      return engagementsApi.create({
        ...values,
        selected_frameworks: frameworks,
      })
    },
    onSuccess: (engagement) => {
      void queryClient.invalidateQueries({ queryKey: ['engagements'] })
      toast.success('Engagement created')
      navigate(`/engagements/${engagement.id}`)
    },
    onError: () => toast.error('Unable to create engagement'),
  })

  if (isLoading) return <Spinner />

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div>
        <h1 className="text-2xl font-semibold text-primary dark:text-white">New engagement</h1>
        <p className="mt-1 text-sm text-neutral">Define scope, objectives and status for a consulting mission.</p>
      </div>

      <Card>
        <form className="grid gap-4 md:grid-cols-2" onSubmit={handleSubmit((v) => mutation.mutate(v))}>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Client *</label>
            <Select {...register('client_id')}>
              <option value="">Select client</option>
              {clients?.data.map((client) => (
                <option key={client.id} value={client.id}>
                  {client.company_name}
                </option>
              ))}
            </Select>
            {errors.client_id && <p className="mt-1 text-xs text-critical">{errors.client_id.message}</p>}
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Title *</label>
            <Input {...register('title')} />
            {errors.title && <p className="mt-1 text-xs text-critical">{errors.title.message}</p>}
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Engagement type *</label>
            <Input {...register('engagement_type')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Status</label>
            <Select {...register('status')}>
              <option value="draft">Draft</option>
              <option value="planning">Planning</option>
              <option value="in_progress">In progress</option>
              <option value="under_review">Under review</option>
              <option value="awaiting_client_validation">Awaiting client validation</option>
              <option value="completed">Completed</option>
              <option value="archived">Archived</option>
            </Select>
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Start date</label>
            <Input type="date" {...register('start_date')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Expected end date</label>
            <Input type="date" {...register('expected_end_date')} />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Selected frameworks (comma-separated)</label>
            <Input placeholder="ISO/IEC 27001:2022, NIST CSF 2.0" {...register('selected_frameworks')} />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Description</label>
            <Textarea rows={3} {...register('description')} />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Objectives</label>
            <Textarea rows={3} {...register('objectives')} />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Scope</label>
            <Textarea rows={3} {...register('scope')} />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Exclusions</label>
            <Textarea rows={2} {...register('exclusions')} />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Methodology</label>
            <Textarea rows={2} {...register('methodology')} />
          </div>
          <div className="md:col-span-2 flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => navigate(-1)}>
              Cancel
            </Button>
            <Button disabled={mutation.isPending}>
              {mutation.isPending ? 'Creating…' : 'Create engagement'}
            </Button>
          </div>
        </form>
      </Card>
    </div>
  )
}
