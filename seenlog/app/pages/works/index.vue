<template>
  <div class="container" style="padding-top: 32px; padding-bottom: 48px;">
    <h1 class="section-title" style="font-size: 1.6rem; margin-bottom: 24px;">아카이브</h1>

    <!-- 필터 -->
    <div class="filter-bar">
      <button
        class="filter-chip"
        :class="{ active: !filter.type }"
        @click="setFilter('type', '')"
      >전체</button>
      <button
        class="filter-chip"
        :class="{ active: filter.type === 'tv' }"
        @click="setFilter('type', 'tv')"
      >시리즈</button>
      <button
        class="filter-chip"
        :class="{ active: filter.type === 'movie' }"
        @click="setFilter('type', 'movie')"
      >영화</button>

      <div style="flex: 1" />

      <select class="filter-chip" style="appearance: auto; cursor: pointer;" v-model="filter.year" @change="onFilterChange">
        <option value="">연도</option>
        <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
      </select>
    </div>

    <!-- 그리드 -->
    <div v-if="pending" class="poster-grid">
      <div v-for="n in 24" :key="n" class="poster-skeleton" />
    </div>

    <div v-else-if="works.length" class="poster-grid">
      <NuxtLink
        v-for="work in works"
        :key="work.id"
        :to="`/works/${work.id}`"
        class="poster-card"
      >
        <img v-if="work.poster_url" :src="work.poster_url" :alt="work.title" loading="lazy" />
        <div v-else class="poster-placeholder">{{ work.title }}</div>
        <div class="poster-card__overlay">
          <div class="poster-card__title">{{ work.title }}</div>
          <div v-if="work.review?.rating" class="poster-card__rating">{{ starString(work.review.rating) }}</div>
        </div>
      </NuxtLink>
    </div>

    <p v-else class="empty-msg">아직 공개된 기록이 없습니다.</p>

    <!-- 페이지네이션 -->
    <div v-if="pagination && pagination.last_page > 1" class="pagination">
      <button class="page-btn" :disabled="pagination.current_page === 1" @click="goPage(pagination.current_page - 1)">
        ←
      </button>
      <button
        v-for="p in pageRange"
        :key="p"
        class="page-btn"
        :class="{ active: p === pagination.current_page }"
        @click="goPage(p)"
      >{{ p }}</button>
      <button class="page-btn" :disabled="pagination.current_page === pagination.last_page" @click="goPage(pagination.current_page + 1)">
        →
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const route = useRoute()
const router = useRouter()
const { get } = useApi()

interface Work {
  id: number
  title: string
  poster_url: string | null
  review?: { rating: number | null }
}

interface Pagination {
  current_page: number
  last_page: number
  total: number
}

const filter = reactive({
  type: (route.query.type as string) || '',
  year: (route.query.year as string) || '',
  page: Number(route.query.page) || 1,
})

const years = computed(() => {
  const cur = new Date().getFullYear()
  return Array.from({ length: cur - 2012 }, (_, i) => String(cur - i))
})

const { data, pending, refresh } = await useAsyncData(
  'works-list',
  () => get<{ data: Work[]; current_page: number; last_page: number; total: number }>('/works', {
    type: filter.type || undefined,
    year: filter.year || undefined,
    page: filter.page,
  }),
  { watch: [() => filter.type, () => filter.year, () => filter.page] }
)

const works = computed(() => data.value?.data ?? [])
const pagination = computed<Pagination | null>(() =>
  data.value
    ? { current_page: data.value.current_page, last_page: data.value.last_page, total: data.value.total }
    : null
)

const pageRange = computed(() => {
  if (!pagination.value) return []
  const { current_page, last_page } = pagination.value
  const start = Math.max(1, current_page - 2)
  const end = Math.min(last_page, current_page + 2)
  return Array.from({ length: end - start + 1 }, (_, i) => start + i)
})

function setFilter(key: 'type' | 'year', val: string) {
  filter[key] = val
  filter.page = 1
}

function onFilterChange() {
  filter.page = 1
}

function goPage(p: number) {
  filter.page = p
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function starString(rating: number): string {
  const full = Math.round(rating / 2)
  return '★'.repeat(full) + '☆'.repeat(5 - full)
}
</script>

<style scoped>
.poster-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 8px;
  font-size: 0.75rem;
  text-align: center;
  color: var(--text-muted);
  background: var(--surface);
}

.poster-skeleton {
  aspect-ratio: 2/3;
  border-radius: var(--radius);
  background: var(--surface);
  animation: pulse 1.4s ease-in-out infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.4; }
}

.empty-msg {
  text-align: center;
  color: var(--text-muted);
  margin-top: 80px;
  font-size: 0.95rem;
}
</style>
