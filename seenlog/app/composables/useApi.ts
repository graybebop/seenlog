export function useApi() {
  const config = useRuntimeConfig()
  const base = config.public.apiBase

  async function get<T>(path: string, params?: Record<string, unknown>): Promise<T> {
    return $fetch<T>(base + path, { params })
  }

  async function post<T>(path: string, body?: Record<string, unknown>): Promise<T> {
    return $fetch<T>(base + path, { method: 'POST', body })
  }

  async function adminGet<T>(path: string, params?: Record<string, unknown>): Promise<T> {
    return $fetch<T>(base + '/admin' + path, {
      params,
      headers: { 'X-Admin-Password': config.public.adminPassword },
    })
  }

  async function adminPost<T>(path: string, body?: Record<string, unknown>): Promise<T> {
    return $fetch<T>(base + '/admin' + path, {
      method: 'POST',
      body,
      headers: { 'X-Admin-Password': config.public.adminPassword },
    })
  }

  async function adminPatch<T>(path: string, body?: Record<string, unknown>): Promise<T> {
    return $fetch<T>(base + '/admin' + path, {
      method: 'PATCH',
      body,
      headers: { 'X-Admin-Password': config.public.adminPassword },
    })
  }

  async function adminDelete<T>(path: string): Promise<T> {
    return $fetch<T>(base + '/admin' + path, {
      method: 'DELETE',
      headers: { 'X-Admin-Password': config.public.adminPassword },
    })
  }

  return { get, post, adminGet, adminPost, adminPatch, adminDelete }
}
