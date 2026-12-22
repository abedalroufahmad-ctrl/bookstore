import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { categories as categoriesApi } from '../lib/api'
import { useSettings } from '../contexts/settingsContextCore'
import { catalogGridStyle } from '../contexts/settingsUtils'
import type { Category } from '../lib/api'

function categoryIcon(deweyCode: string): string {
  const code = parseInt(deweyCode, 10)
  if (Number.isNaN(code)) return '📚'
  if (code < 100) return '💻'
  if (code < 200) return '🧠'
  if (code < 300) return '🕌'
  if (code < 400) return '🌍'
  if (code < 500) return '🗣️'
  if (code < 600) return '🔬'
  if (code < 700) return '⚙️'
  if (code < 800) return '🎨'
  if (code < 900) return '📖'
  return '🗺️'
}

export function CategorySubcategories() {
  const { parentId } = useParams<{ parentId: string }>()
  const { t, i18n } = useTranslation()
  const { settings } = useSettings()

  const { data: parentRes, isLoading: parentLoading, error: parentError } = useQuery({
    queryKey: ['category', parentId],
    enabled: !!parentId,
    queryFn: async () => {
      const res = await categoriesApi.get(parentId!)
      return res.data.data
    },
    staleTime: 60_000,
  })

  const { data: childrenRes, isLoading: childrenLoading, error: childrenError } = useQuery({
    queryKey: ['categories', 'children', parentId],
    enabled: !!parentId,
    queryFn: async () => {
      const res = await categoriesApi.list({ parent_id: parentId!, per_page: 100 })
      return res.data.data
    },
    staleTime: 60_000,
  })

  const parent = parentRes as Category | undefined
  const children: Category[] = childrenRes?.data ?? []

  if (parentLoading || childrenLoading) {
    return (
      <div className="text-center py-20" style={{ color: 'var(--color-text-muted)' }}>
        {t('common.loading')}
      </div>
    )
  }

  if (parentError || childrenError || !parent) {
    return (
      <div className="text-center py-20" style={{ color: 'var(--color-discount)' }}>
        {t('categories.loadError')}
      </div>
    )
  }

  const parentTitle =
    i18n.language === 'ar' && parent.subject_title_ar
      ? parent.subject_title_ar
      : parent.subject_title_en

  return (
    <div>
      <p className="text-sm mb-2" style={{ color: 'var(--color-text-muted)' }}>
        <Link to="/categories">{t('categories.title')}</Link>
        {' / '}
        <span>{parentTitle}</span>
      </p>
      <h1 className="text-2xl font-bold mb-6" style={{ color: 'var(--color-text)' }}>
        {parent.dewey_code} — {parentTitle}
      </h1>

      {children.length === 0 ? (
        <p style={{ color: 'var(--color-text-muted)' }}>{t('categories.noCategories')}</p>
      ) : (
        <div className="catalog-grid" style={catalogGridStyle(settings.categories.per_row)}>
          {children.map((cat) => {
            const title =
              i18n.language === 'ar' && cat.subject_title_ar ? cat.subject_title_ar : cat.subject_title_en
            return (
              <Link
                key={cat._id}
                to={`/categories/${cat._id}`}
                className="category-card flex items-center gap-4"
                style={{ textDecoration: 'none', color: 'inherit' }}
              >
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
                  <div style={{ fontSize: 16, fontWeight: 600, color: 'var(--color-text)' }}>{title}</div>
                  <div style={{ fontSize: 12, color: 'var(--color-text-muted)', marginTop: 4 }}>
                    {t('categories.deweyCode', { code: cat.dewey_code })}
                  </div>
                </div>
              </Link>
            )
          })}
        </div>
      )}
    </div>
  )
}