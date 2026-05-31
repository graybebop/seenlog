<template>
  <div>
    <!-- 히어로 배너: 가장 최근 공개 작품 -->
    <section v-if="featured" class="hero">
      <img
        v-if="featured.backdrop_url"
        :src="featured.backdrop_url"
        :alt="featured.title"
        class="hero__backdrop"
      />
      <div v-else class="hero__backdrop hero__backdrop--empty" />
      <div class="hero__gradient" />
      <div class="hero__content container">
        <h1 class="hero__title">{{ featured.title }}</h1>
        <p class="hero__meta">
          <span v-if="featured.review?.rating" class="stars">{{ starString(featured.review.rating) }}</span>
          <span v-if="featured.first_air_date"> · {{ featured.first_air_date?.substring(0, 4) }}</span>
          <span v-if="featured.number_of_seasons"> · 시즌 {{ featured.number_of_seasons }}</span>
        </p>
        <NuxtLink :to="`/works/${featured.id}`" class="btn btn--primary">자세히 보기</NuxtLink>
      </div>
    </section>

    <div class="container">
      <!-- 최근 기록 행 -->
      <section class="mb-section">
        <h2 class="section-title">최근 기록</h2>
        <div class="scroll-row">
          <NuxtLink
            v-for="work in recent"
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
      </section>

      <!-- 장르별 행 (첫 3개 장르만) -->
      <section
        v-for="genre in topGenres"
        :key="genre"
        class="mb-section"
      >
        <h2 class="section-title">{{ genre }}</h2>
        <div class="scroll-row">
          <NuxtLink
            v-for="work in byGenre[genre]"
            :key="work.id"
            :to="`/works/${work.id}`"
            class="poster-card"
          >
            <img v-if="work.poster_url" :src="work.poster_url" :alt="work.title" loading="lazy" />
            <div v-else class="poster-placeholder">{{ work.title }}</div>
            <div class="poster-card__overlay">
              <div class="poster-card__title">{{ work.title }}</div>
            </div>
          </NuxtLink>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const { get } = useApi()

interface Work {
  id: number
  title: string
  poster_url: string | null
  backdrop_url: string | null
  first_air_date: string | null
  number_of_seasons: number | null
  genres: { id: number; name: string }[] | null
  review?: { rating: number | null; comment: string | null; is_public: boolean }
}

interface PageResponse {
  data: Work[]
}

const { data } = await useAsyncData('home', () =>
  get<PageResponse>('/works', { per_page: 60 })
)

const works = computed(() => data.value?.data ?? [])

const featured = computed(() => works.value[0] ?? null)
const recent = computed(() => works.value.slice(0, 12))

const byGenre = computed(() => {
  const map: Record<string, Work[]> = {}
  for (const work of works.value) {
    for (const g of work.genres ?? []) {
      const list = map[g.name] ?? (map[g.name] = [])
      if (list.length < 12) list.push(work)
    }
  }
  return map
})

const topGenres = computed(() =>
  Object.keys(byGenre.value)
    .sort((a, b) => (byGenre.value[b]?.length ?? 0) - (byGenre.value[a]?.length ?? 0))
    .slice(0, 4)
)

function starString(rating: number): string {
  const full = Math.round(rating / 2)
  return '★'.repeat(full) + '☆'.repeat(5 - full)
}
</script>

<style scoped>
.mb-section { margin-bottom: 48px; }

.hero__backdrop--empty {
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, #1a1a2e, #16213e);
}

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
</style>
