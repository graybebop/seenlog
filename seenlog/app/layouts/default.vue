<template>
  <div>
    <header class="site-header">
      <div class="container">
        <nav class="site-nav">
          <NuxtLink to="/" class="site-logo">SeenLog</NuxtLink>
          <div class="site-nav__links">
            <NuxtLink to="/works">아카이브</NuxtLink>
            <NuxtLink to="/admin" class="site-nav__admin">관리</NuxtLink>
          </div>
          <button class="theme-toggle" :aria-label="`${theme === 'dark' ? '라이트' : '다크'} 모드로 전환`" @click="toggle">
            {{ theme === 'dark' ? '☀️' : '🌙' }}
          </button>
        </nav>
      </div>
    </header>

    <main>
      <slot />
    </main>

    <footer class="site-footer">
      <div class="container">
        <p class="site-footer__text">
          본 사이트의 영화·시리즈 정보는
          <a href="https://www.themoviedb.org" target="_blank" rel="noopener">TMDB</a>에서 제공됩니다.
        </p>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
const { theme, initTheme, toggle } = useTheme()
onMounted(initTheme)
</script>

<style scoped>
.site-header {
  position: sticky;
  top: 0;
  z-index: 100;
  background: rgba(20, 20, 20, 0.92);
  backdrop-filter: blur(8px);
  border-bottom: 1px solid var(--border);
}

[data-theme="light"] .site-header {
  background: rgba(244, 244, 244, 0.95);
}

.site-nav {
  display: flex;
  align-items: center;
  gap: 24px;
  height: 56px;
}

.site-logo {
  font-size: 1.4rem;
  font-weight: 900;
  color: var(--accent);
  letter-spacing: -0.04em;
  margin-right: auto;
}

.site-nav__links {
  display: flex;
  gap: 20px;
  font-size: 0.9rem;
}

.site-nav__links a {
  color: var(--text-muted);
  transition: color 0.15s;
}
.site-nav__links a:hover,
.site-nav__links a.router-link-active {
  color: var(--text);
}

.site-nav__admin {
  font-size: 0.8rem !important;
  opacity: 0.5;
}

.theme-toggle {
  font-size: 1.1rem;
  padding: 4px;
  border-radius: var(--radius);
  transition: background 0.15s;
}
.theme-toggle:hover { background: var(--bg-hover); }

.site-footer {
  margin-top: 80px;
  padding: 32px 0;
  border-top: 1px solid var(--border);
}

.site-footer__text {
  font-size: 0.8rem;
  color: var(--text-dim);
  text-align: center;
}

.site-footer__text a { color: var(--text-muted); }
.site-footer__text a:hover { color: var(--text); }
</style>
