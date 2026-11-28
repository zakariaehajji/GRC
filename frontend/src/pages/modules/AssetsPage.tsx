import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { useState } from 'react'
import { EngagementGate } from '@/components/engagement/EngagementGate'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { modulesApi } from '@/lib/api'
import { Badge } from '@/components/ui/Badge'

export function AssetsPage() {
  return (
    <EngagementGate title="Asset Inventory" description="Register hardware, software, network, cloud and information assets.">
      {(engagementId) => <Body engagementId={engagementId} />}
    </EngagementGate>
  )
}

function Body({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const [form, setForm] = useState({ name: '', category: 'hardware', criticality: 'medium', owner_name: '' })
  const { data, isLoading } = useQuery({
    queryKey: ['assets', engagementId],
    queryFn: () => modulesApi.assets(engagementId),
  })

  const create = useMutation({
    mutationFn: () => modulesApi.createAsset(engagementId, form),
    onSuccess: () => {
      setForm({ name: '', category: 'hardware', criticality: 'medium', owner_name: '' })
      void qc.invalidateQueries({ queryKey: ['assets', engagementId] })
      toast.success('Asset created')
    },
  })

  if (isLoading) return <Spinner />
  const rows = data?.data ?? data ?? []

  return (
    <div className="space-y-4">
      <Card className="grid gap-2 md:grid-cols-5">
        <Input placeholder="Asset name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
        <Select value={form.category} onChange={(e) => setForm({ ...form, category: e.target.value })}>
          {['hardware', 'software', 'network', 'cloud', 'information', 'services', 'people', 'external_providers'].map((c) => (
            <option key={c} value={c}>{c}</option>
          ))}
        </Select>
        <Select value={form.criticality} onChange={(e) => setForm({ ...form, criticality: e.target.value })}>
          {['low', 'medium', 'high', 'critical'].map((c) => <option key={c} value={c}>{c}</option>)}
        </Select>
        <Input placeholder="Owner" value={form.owner_name} onChange={(e) => setForm({ ...form, owner_name: e.target.value })} />
        <Button disabled={!form.name} onClick={() => create.mutate()}>Add asset</Button>
      </Card>
      <Card className="overflow-x-auto p-0">
        <table className="min-w-full text-sm">
          <thead className="bg-slate-50 text-xs uppercase text-neutral dark:bg-slate-900">
            <tr>
              <th className="px-3 py-2 text-left">Reference</th>
              <th className="px-3 py-2 text-left">Name</th>
              <th className="px-3 py-2 text-left">Category</th>
              <th className="px-3 py-2 text-left">Criticality</th>
              <th className="px-3 py-2 text-left">Owner</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((asset: any) => (
              <tr key={asset.id} className="border-t border-slate-100 dark:border-slate-800">
                <td className="px-3 py-2 font-mono text-xs">{asset.reference}</td>
                <td className="px-3 py-2">{asset.name}</td>
                <td className="px-3 py-2">{asset.category}</td>
                <td className="px-3 py-2"><Badge status={asset.criticality} /></td>
                <td className="px-3 py-2">{asset.owner_name || '—'}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </Card>
    </div>
  )
}
