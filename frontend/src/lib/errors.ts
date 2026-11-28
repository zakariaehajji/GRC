import axios from 'axios'

export function apiErrorMessage(error: unknown, fallback = 'Request failed'): string {
  if (axios.isAxiosError(error)) {
    const data = error.response?.data as
      | { message?: string; error?: string; errors?: Record<string, string[]> }
      | undefined

    if (data?.errors) {
      const first = Object.values(data.errors).flat()[0]
      if (first) return first
    }

    if (typeof data?.message === 'string' && data.message.trim()) {
      return data.message
    }

    if (typeof data?.error === 'string' && data.error.trim()) {
      return data.error
    }

    if (error.response?.status) {
      return `${fallback} (HTTP ${error.response.status})`
    }
  }

  if (error instanceof Error && error.message) {
    return error.message
  }

  return fallback
}
