export function useVisitorToken(): string {
  if (!import.meta.client) return ''

  const key = 'seenlog-visitor'
  let token = localStorage.getItem(key)
  if (!token) {
    token = crypto.randomUUID()
    localStorage.setItem(key, token)
  }
  return token
}
