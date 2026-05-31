export function useTheme() {
  const theme = useState<'dark' | 'light'>('theme', () => 'dark')

  function initTheme() {
    if (import.meta.client) {
      const saved = localStorage.getItem('seenlog-theme') as 'dark' | 'light' | null
      if (saved) {
        theme.value = saved
      } else {
        theme.value = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
      }
      applyTheme(theme.value)
    }
  }

  function toggle() {
    theme.value = theme.value === 'dark' ? 'light' : 'dark'
    if (import.meta.client) {
      localStorage.setItem('seenlog-theme', theme.value)
      applyTheme(theme.value)
    }
  }

  function applyTheme(t: 'dark' | 'light') {
    document.documentElement.setAttribute('data-theme', t)
  }

  return { theme, initTheme, toggle }
}
