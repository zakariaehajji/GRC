import { useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { zodResolver } from '@hookform/resolvers/zod'
import { toast } from 'sonner'
import { clientsApi } from '@/lib/api'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'

const schema = z.object({
  company_name: z.string().min(2),
  legal_name: z.string().optional(),
  industry: z.string().optional(),
  country: z.string().optional(),
  city: z.string().optional(),
  address: z.string().optional(),
  website: z.string().optional(),
  company_size: z.string().optional(),
  employee_count: z.string().optional(),
  main_contact_name: z.string().optional(),
  email: z.string().optional(),
  telephone: z.string().optional(),
  description: z.string().optional(),
  business_activities: z.string().optional(),
  status: z.enum(['active', 'archived']),
})

type FormValues = z.infer<typeof schema>

export function ClientFormPage() {
  const { clientId } = useParams()
  const isEdit = Boolean(clientId)
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  const { data, isLoading } = useQuery({
    queryKey: ['clients', clientId],
    queryFn: () => clientsApi.get(clientId!),
    enabled: isEdit,
  })

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      status: 'active',
      company_name: '',
      employee_count: '',
    },
  })

  useEffect(() => {
    if (data) {
      reset({
        company_name: data.company_name,
        legal_name: data.legal_name ?? '',
        industry: data.industry ?? '',
        country: data.country ?? '',
        city: data.city ?? '',
        address: data.address ?? '',
        website: data.website ?? '',
        company_size: data.company_size ?? '',
        employee_count: data.employee_count?.toString() ?? '',
        main_contact_name: data.main_contact_name ?? '',
        email: data.email ?? '',
        telephone: data.telephone ?? '',
        description: data.description ?? '',
        business_activities: data.business_activities ?? '',
        status: data.status === 'archived' ? 'archived' : 'active',
      })
    }
  }, [data, reset])

  const mutation = useMutation({
    mutationFn: async (values: FormValues) => {
      const payload = {
        ...values,
        employee_count: values.employee_count ? Number(values.employee_count) : null,
        website: values.website || null,
      }
      if (isEdit) return clientsApi.update(clientId!, payload)
      return clientsApi.create(payload)
    },
    onSuccess: (client) => {
      void queryClient.invalidateQueries({ queryKey: ['clients'] })
      toast.success(isEdit ? 'Client updated' : 'Client created')
      navigate(`/clients/${client.id}`)
    },
    onError: () => toast.error('Unable to save client'),
  })

  if (isEdit && isLoading) return <Spinner />

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div>
        <h1 className="text-2xl font-semibold text-primary dark:text-white">
          {isEdit ? 'Edit client' : 'New client'}
        </h1>
        <p className="mt-1 text-sm text-neutral">Capture the enterprise profile for consulting engagements.</p>
      </div>

      <Card>
        <form
          className="grid gap-4 md:grid-cols-2"
          onSubmit={handleSubmit((values) => mutation.mutate(values))}
        >
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Company name *</label>
            <Input {...register('company_name')} />
            {errors.company_name && <p className="mt-1 text-xs text-critical">{errors.company_name.message}</p>}
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Legal name</label>
            <Input {...register('legal_name')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Industry</label>
            <Input {...register('industry')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Country</label>
            <Input {...register('country')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">City</label>
            <Input {...register('city')} />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Address</label>
            <Textarea rows={2} {...register('address')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Website</label>
            <Input placeholder="https://" {...register('website')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Company size</label>
            <Input {...register('company_size')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Employee count</label>
            <Input type="number" min={0} {...register('employee_count')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Status</label>
            <Select {...register('status')}>
              <option value="active">Active</option>
              <option value="archived">Archived</option>
            </Select>
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Main contact</label>
            <Input {...register('main_contact_name')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Email</label>
            <Input type="email" {...register('email')} />
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Telephone</label>
            <Input {...register('telephone')} />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Description</label>
            <Textarea rows={3} {...register('description')} />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium">Business activities</label>
            <Textarea rows={3} {...register('business_activities')} />
          </div>
          <div className="md:col-span-2 flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => navigate(-1)}>
              Cancel
            </Button>
            <Button disabled={isSubmitting || mutation.isPending}>
              {mutation.isPending ? 'Saving…' : 'Save client'}
            </Button>
          </div>
        </form>
      </Card>
    </div>
  )
}
