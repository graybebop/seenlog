<template>
  <div>
    <!-- 배경 배너 -->
    <div v-if="work.backdrop_url" class="detail-backdrop">
      <img :src="work.backdrop_url" :alt="work.title" />
      <div class="detail-backdrop__gradient" />
    </div>

    <div class="container detail-layout">
      <!-- 좌: 포스터 -->
      <aside class="detail-poster">
        <img
          v-if="work.poster_url"
          :src="work.poster_url"
          :alt="work.title"
          class="detail-poster__img"
        />
        <div v-else class="detail-poster__empty">포스터 없음</div>
      </aside>

      <!-- 우: 정보 -->
      <div class="detail-info">
        <h1 class="detail-title">{{ work.title }}</h1>
        <p v-if="work.original_title && work.original_title !== work.title" class="detail-original">
          {{ work.original_title }}
        </p>

        <!-- 메타 배지들 -->
        <div class="detail-meta">
          <span v-if="work.media_type === 'tv'" class="badge">시리즈</span>
          <span v-else class="badge">영화</span>
          <span v-if="work.first_air_date" class="badge">{{ work.first_air_date.substring(0, 4) }}</span>
          <span v-if="work.number_of_seasons" class="badge">시즌 {{ work.number_of_seasons }}</span>
          <span v-if="work.status" class="badge">{{ work.status }}</span>
        </div>

        <!-- 장르 -->
        <div v-if="work.genres?.length" class="detail-genres">
          <span v-for="g in work.genres" :key="g.id" class="genre-tag">{{ g.name }}</span>
        </div>

        <!-- 시청 기록 -->
        <div v-if="work.review" class="review-box">
          <div v-if="work.review.rating" class="review-rating">
            <span class="stars">{{ starString(work.review.rating) }}</span>
            <span class="review-rating__num">{{ work.review.rating }}/10</span>
          </div>
          <p v-if="work.review.watched_at" class="review-date">
            📅 {{ work.review.watched_at }}
          </p>
          <p v-if="work.review.comment" class="review-comment">{{ work.review.comment }}</p>
        </div>

        <!-- 줄거리 -->
        <div v-if="work.overview" class="detail-overview">
          <h2 class="detail-section-title">줄거리</h2>
          <p>{{ work.overview }}</p>
        </div>

        <!-- 이모지 반응 -->
        <div class="detail-reactions">
          <h2 class="detail-section-title">반응 남기기</h2>
          <div class="reaction-bar">
            <button
              v-for="emoji in emojis"
              :key="emoji.type"
              class="reaction-btn"
              :class="{ active: myReactions.has(emoji.type) }"
              @click="toggleReaction(emoji.type)"
            >
              {{ emoji.icon }}
              <span class="reaction-btn__count">{{ reactionCounts[emoji.type] ?? 0 }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const route = useRoute()
const { get, post } = useApi()

interface Genre { id: number; name: string }
interface Review { rating: number | null; comment: string | null; watched_at: string | null }
interface Work {
  id: number
  title: string
  original_title: string | null
  media_type: 'tv' | 'movie'
  poster_url: string | null
  backdrop_url: string | null
  overview: string | null
  genres: Genre[] | null
  first_air_date: string | null
  number_of_seasons: number | null
  status: string | null
  review?: Review
}

const { data } = await useAsyncData(`work-${route.params.id}`, () =>
  get<{ work: Work; reaction_counts: Record<string, number> }>(`/works/${route.params.id}`)
)

const work = computed(() => data.value!.work)
const reactionCounts = ref<Record<string, number>>(data.value?.reaction_counts ?? {})

useHead({ title: computed(() => `${work.value.title} — SeenLog`) })

const emojis = [
  { type: 'liked', icon: '👍' },
  { type: 'loved', icon: '❤️' },
  { type: 'curious', icon: '🤔' },
  { type: 'meh', icon: '😐' },
]

const visitorToken = useVisitorToken()
const myReactions = ref(new Set<string>())

async function toggleReaction(emojiType: string) {
  try {
    const res = await post<{ toggled: boolean; counts: Record<string, number> }>(
      `/works/${work.value.id}/reactions`,
      { emoji_type: emojiType, visitor_token: visitorToken }
    )
    reactionCounts.value = res.counts
    if (res.toggled) {
      myReactions.value.add(emojiType)
    } else {
      myReactions.value.delete(emojiType)
    }
  } catch {
    // 네트워크 오류 무시
  }
}

function starString(rating: number): string {
  const full = Math.round(rating / 2)
  return '★'.repeat(full) + '☆'.repeat(5 - full)
}
</script>

<style scoped>
.detail-backdrop {
  position: relative;
  height: 45vh;
  min-height: 280px;
  overflow: hidden;
  margin-bottom: -120px;
}
.detail-backdrop img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center 20%;
}
.detail-backdrop__gradient {
  position: absolute;
  inset: 0;
  background: linear-gradient(to bottom, transparent 30%, var(--bg) 100%);
}

.detail-layout {
  display: grid;
  grid-template-columns: 220px 1fr;
  gap: 40px;
  align-items: start;
  padding-top: 32px;
  padding-bottom: 64px;
}

@media (max-width: 600px) {
  .detail-layout { grid-template-columns: 1fr; }
  .detail-backdrop { margin-bottom: -60px; }
}

.detail-poster__img {
  width: 100%;
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow);
}
.detail-poster__empty {
  width: 100%;
  aspect-ratio: 2/3;
  background: var(--surface);
  border-radius: var(--radius-lg);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  font-size: 0.85rem;
}

.detail-title {
  font-size: clamp(1.4rem, 3vw, 2rem);
  font-weight: 700;
  line-height: 1.2;
  margin-bottom: 6px;
}
.detail-original {
  font-size: 0.9rem;
  color: var(--text-muted);
  margin-bottom: 16px;
}

.detail-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 12px;
}

.detail-genres {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 24px;
}
.genre-tag {
  padding: 3px 10px;
  border-radius: 999px;
  font-size: 0.78rem;
  border: 1px solid var(--border);
  color: var(--text-muted);
}

.review-box {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 20px 24px;
  margin-bottom: 28px;
}
.review-rating {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
}
.review-rating .stars { font-size: 1.2rem; }
.review-rating__num { font-size: 0.85rem; color: var(--text-muted); }
.review-date { font-size: 0.82rem; color: var(--text-muted); margin-bottom: 10px; }
.review-comment { font-size: 0.95rem; line-height: 1.7; white-space: pre-wrap; }

.detail-overview {
  margin-bottom: 32px;
}
.detail-overview p {
  font-size: 0.95rem;
  line-height: 1.8;
  color: var(--text-muted);
}

.detail-section-title {
  font-size: 1rem;
  font-weight: 700;
  margin-bottom: 12px;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  font-size: 0.78rem;
}

.detail-reactions { margin-bottom: 32px; }
</style>
