import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { categories as categoriesApi } from '../lib/api'
import { useSettings } from '../contexts/settingsContextCore'
import { catalogGridStyle } from '../contexts/settingsUtils'
import type { Category } from '../lib/api'
import { DEWEY_MAIN_CLASSES } from '../lib/deweyClassificationSchedule'

function categoryIcon(deweyCode: string): string {
  const main = DEWEY_MAIN_CLASSES.find((c) => c.code === deweyCode)
  return main?.icon ?? '📚'
}

const SCHEDULE_MAIN_CODES = new Set(DEWEY_MAIN_CLASSES.map((c) => c.code))

export function CategoryList() {
  const { t, i18n } = useTranslation()
  const { settings } = useSettings()

  const { data, isLoading, error } = useQuery({
    queryKey: ['categories', 'roots'],
    queryFn: async () => {
      const res = await categoriesApi.list({ roots_only: 1, per_page: 200 })
      return res.data
    },
    staleTime: 60_000,
  })

  const items: Category[] = data?.data?.data ?? []

  const mains = items.filter((c) => SCHEDULE_MAIN_CODES.has(c.dewey_code))
  const otherRoots = items.filter(
    (c) => !SCHEDULE_MAIN_CODES.has(c.dewey_code)
  )

  // Before seed-dewey: show schedule labels; links work once rows exist
  const displayMains =
    mains.length > 0
      ? mains.sort((a, b) => a.dewey_code.localeCompare(b.dewey_code))
      : DEWEY_MAIN_CLASSES.map((main) => ({
          _id: `schedule-${main.code}`,
          dewey_code: main.code,
          subject_title_en: main.nameEn,
          subject_title_ar: main.nameAr,
          parent_id: null,
        }))

  if (isLoading) {
    return (
      <div className="text-center py-20" style={{ color: 'var(--color-text-muted)' }}>
        {t('common.loading')}
      </div>
    )
  }

  if (error) {
    return (
      <div className="text-center py-20" style={{ color: 'var(--color-discount)' }}>
        {t('categories.loadError')}
      </div>
    )
  }

  return (
    <div>
      <div className="mb-8">
        <h1 className="text-2xl font-bold" style={{ color: 'var(--color-text)' }}>
          {t('categories.title')}
        </h1>
        <p className="text-sm mt-2" style={{ color: 'var(--color-text-muted)' }}>
          {t('categories.mainTopicsHint')}
        </p>
      </div>

      <div className="catalog-grid" style={catalogGridStyle(settings.categories.per_row)}>
        {displayMains.map((cat) => {
          const title =
            i18n.language === 'ar' && cat.subject_title_ar
              ? cat.subject_title_ar
              : cat.subject_title_en
          const navigable = !String(cat._id).startsWith('schedule-')
          const body = (
            <>
              <div
                style={{
                  width: 56,
                  height: 56,
                  borderRadius: 12,
                  background: 'var(--color-primary-light)',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  fontSize: 26,
                  flexShrink: 0,
                }}
              >
                {categoryIcon(cat.dewey_code)}
              </div>
              <div style={{ flex: 1, minWidth: 0 }}>
                <div style={{ fontSize: 16, fontWeight: 600, color: 'var(--color-text)' }}>
                  {cat.dewey_code} — {title}
                </div>
              </div>
            </>
          )
          if (!navigable) {
            return (
              <div
                key={cat._id}
                className="category-card flex items-center gap-4 opacity-60"
                title={t('categories.seedDeweyHint')}
              >
                {body}
              </div>
            )
          }
          return (
            <Link
              key={cat._id}
              to={`/categories/parent/${cat._id}`}
              className="category-card flex items-center gap-4"
              style={{ textDecoration: 'none', color: 'inherit' }}
            >
              {body}
            </Link>
          )
        })}
      </div>

      {otherRoots.length > 0 && (
        <div className="mt-12">
          <h2 className="text-lg font-semibold mb-4" style={{ color: 'var(--color-text)' }}>
            {t('categories.otherRoots')}
          </h2>
          <div className="catalog-grid" style={catalogGridStyle(settings.categories.per_row)}>
            {otherRoots.map((cat) => {
              const title =
                i18n.language === 'ar' && cat.subject_title_ar ? cat.subject_title_ar : cat.subject_title_en
              return (
                <Link
                  key={cat._id}
                  to={`/categories/${cat._id}`}
                  className="category-card flex items-center gap-4"
                  style={{ textDecoration: 'none', color: 'inherit' }}
                >
                  <div style={{ fontSize: 16, fontWeight: 600 }}>{title}</div>
                  <div style={{ fontSize: 12, color: 'var(--color-text-muted)' }}>
                    {t('categories.deweyCode', { code: cat.dewey_code })}
                  </div>
                </Link>
              )
            })}
          </div>
        </div>
      )}
    </div>
  )
}