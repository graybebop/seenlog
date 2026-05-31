<template>
  <div class="container admin-page">
    <h1 class="admin-title">관리 패널</h1>

    <!-- 탭 -->
    <div class="admin-tabs">
      <button class="admin-tab" :class="{ active: tab === 'add' }" @click="tab = 'add'">
        작품 추가
      </button>
      <button class="admin-tab" :class="{ active: tab === 'list' }" @click="tab = 'list'; loadWorks()">
        등록 목록
      </button>
      <button class="admin-tab" :class="{ active: tab === 'import' }" @click="tab = 'import'">
        CSV 임포트
      </button>
    </div>

    <!-- 작품 추가 탭 -->
    <div v-if="tab === 'add'" class="admin-section">
      <div class="search-bar">
        <input
          v-model="searchQuery"
          class="admin-input"
          placeholder="시리즈/영화 이름 검색 (TMDB)"
          @keyup.enter="doSearch"
        />
        <select v-model="searchType" class="admin-select">
          <option value="tv">시리즈</option>
          <option value="movie">영화</option>
        </select>
        <button class="btn btn--primary" :disabled="searching" @click="doSearch">
          {{ searching ? '검색 중…' : '검색' }}
        </button>
      </div>

      <div v-if="searchResults.length" class="search-results">
        <div
          v-for="result in searchResults"
          :key="result.tmdb_id"
          class="search-result-card"
        >
          <img
            v-if="result.poster_url"
            :src="result.poster_url"
            :alt="result.title"
            class="search-result-card__poster"
          />
          <div v-else class="search-result-card__poster search-result-card__poster--empty" />
          <div class="search-result-card__info">
            <div class="search-result-card__title">{{ result.title }}</div>
            <div class="search-result-card__sub">{{ result.original_title }} · {{ result.first_air_date?.substring(0, 4) }}</div>
            <p v-if="result.overview" class="search-result-card__overview">{{ result.overview.substring(0, 100) }}…</p>
          </div>
          <button
            class="btn btn--primary"
            style="flex-shrink: 0"
            :disabled="saving === result.tmdb_id"
            @click="saveWork(result)"
          >
            {{ saving === result.tmdb_id ? '저장 중…' : '등록' }}
          </button>
        </div>
      </div>
    </div>

    <!-- 등록 목록 탭 -->
    <div v-if="tab === 'list'" class="admin-section">
      <div v-if="loadingWorks" class="admin-loading">불러오는 중…</div>
      <table v-else class="admin-table">
        <thead>
          <tr>
            <th>포스터</th>
            <th>제목</th>
            <th>유형</th>
            <th>별점</th>
            <th>공개</th>
            <th>감상평</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="work in adminWorks" :key="work.id">
            <td>
              <img v-if="work.poster_url" :src="work.poster_url" class="admin-table__poster" :alt="work.title" />
              <div v-else class="admin-table__poster admin-table__poster--empty" />
            </td>
            <td>
              <NuxtLink :to="`/works/${work.id}`" class="admin-table__link">{{ work.title }}</NuxtLink>
            </td>
            <td>{{ work.media_type === 'tv' ? '시리즈' : '영화' }}</td>
            <td>
              <input
                v-model.number="work._editRating"
                type="number"
                min="1"
                max="10"
                class="admin-input admin-input--sm"
                placeholder="1-10"
              />
            </td>
            <td>
              <input type="checkbox" v-model="work._editPublic" />
            </td>
            <td>
              <textarea
                v-model="work._editComment"
                class="admin-input"
                rows="2"
                style="min-width: 200px; resize: vertical;"
                placeholder="감상평 (선택)"
              />
            </td>
            <td>
              <button class="btn btn--primary" style="font-size: 0.8rem; padding: 6px 12px;" @click="saveReview(work)">
                저장
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- CSV 임포트 탭 -->
    <div v-if="tab === 'import'" class="admin-section">
      <p class="admin-desc">넷플릭스 시청 기록 CSV를 업로드하면 시리즈별로 묶어 TMDB 매칭 후보를 반환합니다.</p>
      <div class="import-bar">
        <input type="file" accept=".csv" class="admin-input" @change="onFileChange" />
        <button class="btn btn--primary" :disabled="importing" @click="doImport">
          {{ importing ? '처리 중…' : '임포트' }}
        </button>
      </div>
      <div v-if="importCandidates.length" class="import-results">
        <div
          v-for="candidate in importCandidates"
          :key="candidate.query"
          class="import-candidate"
        >
          <div class="import-candidate__query">🔍 "{{ candidate.query }}"</div>
          <div class="import-candidate__results">
            <div
              v-for="result in candidate.results"
              :key="result.tmdb_id"
              class="import-result"
            >
              <img v-if="result.poster_url" :src="result.poster_url" class="import-result__poster" :alt="result.title" />
              <div class="import-result__info">
                <div>{{ result.title }}</div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ result.original_title }}</div>
              </div>
              <button class="btn btn--primary" style="font-size: 0.78rem; padding: 5px 10px;" @click="saveWork(result)">
                등록
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 알림 토스트 -->
    <div v-if="toast" class="toast" :class="`toast--${toast.type}`">
      {{ toast.msg }}
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const { adminGet, adminPost, adminPatch } = useApi()

const tab = ref<'add' | 'list' | 'import'>('add')

// --- 검색 ---
const searchQuery = ref('')
const searchType = ref<'tv' | 'movie'>('tv')
const searching = ref(false)
const searchResults = ref<any[]>([])
const saving = ref<number | null>(null)

async function doSearch() {
  if (!searchQuery.value.trim()) return
  searching.value = true
  try {
    searchResults.value = await adminGet<any[]>('/tmdb/search', {
      query: searchQuery.value,
      type: searchType.value,
    })
  } catch {
    showToast('검색 실패', 'error')
  } finally {
    searching.value = false
  }
}

async function saveWork(result: any) {
  saving.value = result.tmdb_id
  try {
    await adminPost('/works', { tmdb_id: result.tmdb_id, media_type: result.media_type ?? searchType.value })
    showToast(`"${result.title}" 등록 완료`, 'success')
  } catch (e: any) {
    const msg = e?.data?.message ?? '등록 실패'
    showToast(msg, 'error')
  } finally {
    saving.value = null
  }
}

// --- 목록 ---
const adminWorks = ref<any[]>([])
const loadingWorks = ref(false)

async function loadWorks() {
  loadingWorks.value = true
  try {
    const res = await adminGet<{ data: any[] }>('/works')
    adminWorks.value = (res.data ?? []).map((w: any) => ({
      ...w,
      _editRating: w.review?.rating ?? null,
      _editPublic: w.review?.is_public ?? true,
      _editComment: w.review?.comment ?? '',
    }))
  } catch {
    showToast('목록 로드 실패', 'error')
  } finally {
    loadingWorks.value = false
  }
}

async function saveReview(work: any) {
  try {
    await adminPatch(`/works/${work.id}/review`, {
      rating: work._editRating || null,
      comment: work._editComment || null,
      is_public: work._editPublic,
    })
    showToast('저장 완료', 'success')
  } catch {
    showToast('저장 실패', 'error')
  }
}

// --- CSV 임포트 ---
const csvFile = ref<File | null>(null)
const importing = ref(false)
const importCandidates = ref<any[]>([])

function onFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  csvFile.value = input.files?.[0] ?? null
}

async function doImport() {
  if (!csvFile.value) return showToast('파일을 선택하세요', 'error')
  importing.value = true
  try {
    const form = new FormData()
    form.append('file', csvFile.value)
    const res = await $fetch<{ candidates: any[] }>(
      useRuntimeConfig().public.apiBase + '/admin/import/netflix',
      {
        method: 'POST',
        body: form,
        headers: { 'X-Admin-Password': useRuntimeConfig().public.adminPassword },
      }
    )
    importCandidates.value = res.candidates
  } catch {
    showToast('임포트 실패', 'error')
  } finally {
    importing.value = false
  }
}

// --- 토스트 ---
const toast = ref<{ msg: string; type: 'success' | 'error' } | null>(null)
let toastTimer: ReturnType<typeof setTimeout>

function showToast(msg: string, type: 'success' | 'error') {
  toast.value = { msg, type }
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => { toast.value = null }, 3000)
}
</script>

<style scoped>
.admin-page {
  padding-top: 32px;
  padding-bottom: 64px;
}
.admin-title {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 24px;
}

.admin-tabs {
  display: flex;
  gap: 2px;
  border-bottom: 1px solid var(--border);
  margin-bottom: 28px;
}
.admin-tab {
  padding: 10px 20px;
  font-size: 0.9rem;
  color: var(--text-muted);
  border-bottom: 2px solid transparent;
  transition: color 0.15s, border-color 0.15s;
  margin-bottom: -1px;
}
.admin-tab.active { color: var(--text); border-bottom-color: var(--accent); }
.admin-tab:hover { color: var(--text); }

.admin-section { padding-top: 4px; }

.search-bar {
  display: flex;
  gap: 8px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.admin-input {
  padding: 8px 12px;
  border-radius: var(--radius);
  border: 1px solid var(--border);
  background: var(--bg-card);
  color: var(--text);
  font-size: 0.9rem;
  font-family: inherit;
  flex: 1;
  min-width: 200px;
}
.admin-input--sm { flex: 0 0 60px; min-width: 60px; text-align: center; }
.admin-select {
  padding: 8px 12px;
  border-radius: var(--radius);
  border: 1px solid var(--border);
  background: var(--bg-card);
  color: var(--text);
  font-size: 0.9rem;
  font-family: inherit;
}

.search-results { display: flex; flex-direction: column; gap: 12px; }
.search-result-card {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 12px;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--bg-card);
}
.search-result-card__poster {
  width: 60px;
  height: 90px;
  object-fit: cover;
  border-radius: var(--radius);
  flex-shrink: 0;
}
.search-result-card__poster--empty {
  background: var(--surface);
}
.search-result-card__info { flex: 1; }
.search-result-card__title { font-weight: 700; margin-bottom: 2px; }
.search-result-card__sub { font-size: 0.8rem; color: var(--text-muted); margin-bottom: 4px; }
.search-result-card__overview { font-size: 0.8rem; color: var(--text-dim); line-height: 1.5; }

.admin-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.88rem;
}
.admin-table th, .admin-table td {
  padding: 10px 12px;
  border-bottom: 1px solid var(--border);
  text-align: left;
  vertical-align: middle;
}
.admin-table th { color: var(--text-muted); font-weight: 600; font-size: 0.78rem; text-transform: uppercase; }
.admin-table__poster {
  width: 40px;
  height: 60px;
  object-fit: cover;
  border-radius: 4px;
}
.admin-table__poster--empty { background: var(--surface); }
.admin-table__link { font-weight: 600; }
.admin-table__link:hover { color: var(--accent); }

.admin-loading { color: var(--text-muted); padding: 40px 0; text-align: center; }

.admin-desc { font-size: 0.9rem; color: var(--text-muted); margin-bottom: 20px; }
.import-bar { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
.import-results { display: flex; flex-direction: column; gap: 20px; }
.import-candidate__query { font-weight: 700; margin-bottom: 10px; }
.import-candidate__results { display: flex; flex-direction: column; gap: 8px; }
.import-result {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 8px 12px;
  border: 1px solid var(--border);
  border-radius: var(--radius);
  background: var(--bg-card);
}
.import-result__poster { width: 36px; height: 54px; object-fit: cover; border-radius: 4px; flex-shrink: 0; }
.import-result__info { flex: 1; font-size: 0.88rem; }

.toast {
  position: fixed;
  bottom: 32px;
  left: 50%;
  transform: translateX(-50%);
  padding: 10px 24px;
  border-radius: 999px;
  font-size: 0.9rem;
  font-weight: 600;
  z-index: 9999;
  box-shadow: var(--shadow);
}
.toast--success { background: #22c55e; color: #fff; }
.toast--error { background: var(--accent); color: #fff; }
</style>
