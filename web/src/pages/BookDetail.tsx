import { useState, useEffect } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useParams, useNavigate, Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { books, cart } from '../lib/api'
import { useAuth } from '../contexts/authContextCore'
import { useSettings } from '../contexts/settingsContextCore'
import { formatWeight } from '../contexts/settingsUtils'
import { calculateDiscountedPrice, categoryDisplayName, formatBookPrice, getCurrencySymbol, resolveBookPriceOffer, resolveCoverUrl, getPublisherEntries, getWarehouseId } from '../lib/utils'
import { useCurrencyPreference } from '../hooks/useCurrencyPreference'

const InfoRow = ({ label, value, alwaysShow }: { label: string; value: React.ReactNode; alwaysShow?: boolean }) => {
  const show = alwaysShow || (value != null && value !== '')
  return show ? (
    <div className="flex gap-2 py-1">
      <span className="font-medium w-28" style={{ color: 'var(--color-text-muted)' }}>{label}:</span>
      <span style={{ color: 'var(--color-text)' }}>{value ?? '—'}</span>
    </div>
  ) : null
}

export function BookDetail() {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const { userType } = useAuth()
  const { settings } = useSettings()
  const { currencyCode } = useCurrencyPreference()
  const [showOriginal, setShowOriginal] = useState(false)
  const { t, i18n } = useTranslation()

  useEffect(() => {
    const onEsc = (e: KeyboardEvent) => e.key === 'Escape' && setShowOriginal(false)
    if (showOriginal) {
      document.addEventListener('keydown', onEsc)
      document.body.style.overflow = 'hidden'
    }
    return () => {
      document.removeEventListener('keydown', onEsc)
      document.body.style.overflow = ''
    }
  }, [showOriginal])

  const { data, isLoading, error } = useQuery({
    queryKey: ['book', id],
    queryFn: async () => {
      const res = await books.get(id!)
      return res.data
    },
    enabled: !!id,
  })

  const addToCart = async () => {
    if (userType !== 'customer') {
      navigate('/login')
      return
    }
    try {
      const current = data?.data
      const defaultCode = current?.publisher?.public_settings?.default_currency_code ?? 'USD'
      const currentOffer = current
        ? resolveBookPriceOffer(current.price, current.prices, defaultCode, currencyCode)
        : null
      await cart.addItem(id!, 1, currentOffer?.currencyCode ?? currencyCode)
      navigate('/cart')
    } catch {
      alert(t('common.error'))
    }
  }

  if (isLoading) return <div className="text-center py-12" style={{ color: 'var(--color-text-muted)' }}>{t('common.loading')}</div>
  if (error || !data?.data) return <div className="text-center py-12" style={{ color: 'var(--color-discount)' }}>{t('common.notFound')}</div>

  const book = data.data
  const defaultCurrencyCode = book.publisher?.public_settings?.default_currency_code ?? 'USD'
  const offer = resolveBookPriceOffer(book.price, book.prices, defaultCurrencyCode, currencyCode)
  const selectedPrice = offer?.amount ?? null
  const offerCurrency = offer?.currencyCode ?? currencyCode
  const currencySymbol = getCurrencySymbol(
    offerCurrency,
    book.publisher?.public_settings?.currencies,
    book.publisher?.public_settings?.currency_symbol,
    defaultCurrencyCode,
  )
  const authors = Array.isArray(book.authors) ? book.authors : []
  const category = book.category
  const warehouse = book.warehouse
  const publisherEntries = getPublisherEntries(book)
  const warehouseId = getWarehouseId(book)
  const warehouseLabel =
    warehouse != null
      ? [warehouse.name, [warehouse.city, warehouse.country].filter(Boolean).join(', ')].filter(Boolean).join(' · ')
      : null

  const thumbUrl = book.cover_image_thumb ?? book.cover_image
  const originalUrl = book.cover_image
  const hasOriginal = originalUrl && originalUrl !== thumbUrl

  const { finalPrice, discountUsed } = selectedPrice === null
    ? { finalPrice: 0, discountUsed: 0 }
    : calculateDiscountedPrice(selectedPrice, book.discount_percent, settings.global_discount)

  return (
    <div className="max-w-4xl">
      {showOriginal && originalUrl && (
        <div
          className="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4"
          onClick={() => setShowOriginal(false)}
          role="presentation"
        >
          <button
            type="button"
            className="absolute top-4 end-4 text-white text-2xl hover:opacity-80"
            onClick={() => setShowOriginal(false)}
          >
            ×
          </button>
          <img
            src={resolveCoverUrl(originalUrl)}
            alt={book.title}
            className="max-w-full max-h-[90vh] object-contain"
            onClick={(e) => e.stopPropagation()}
          />
        </div>
      )}

      <div className="flex flex-col sm:flex-row gap-8 items-start">
        {/* Cover Image */}
        {thumbUrl && (
          <div className="flex-shrink-0">
            <button
              type="button"
              onClick={() => hasOriginal && setShowOriginal(true)}
              className={`block text-left ${hasOriginal ? 'cursor-zoom-in' : 'cursor-default'}`}
            >
              <img
                src={resolveCoverUrl(thumbUrl)}
                alt={book.title}
                className="rounded-lg w-[200px] h-[280px] object-cover shadow-md"
                onError={(e) => (e.currentTarget.style.display = 'none')}
              />
              {hasOriginal && (
                <p className="text-xs text-slate-500 mt-1 text-center">{t('bookDetail.clickToViewOriginal')}</p>
              )}
            </button>
          </div>
        )}

        {/* Book Details */}
        <div className="flex-1 min-w-0">
          <div className="flex items-start justify-between gap-4 mb-2">
            <h1 className="text-2xl font-bold" style={{ color: 'var(--color-text)' }}>{book.title}</h1>
            {userType === 'employee' && (
              <Link
                to={`/admin/books/${book._id}/edit`}
                className="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg border border-slate-300 transition-colors flex-shrink-0"
              >
                ✏️ {t('admin.edit', 'Edit')}
              </Link>
            )}
          </div>
          <div className="flex items-baseline gap-3 mb-6">
            {discountUsed > 0 && selectedPrice !== null && (
              <span className="text-xl line-through" style={{ color: 'var(--color-text-muted)' }}>
                {formatBookPrice(selectedPrice, currencySymbol, offerCurrency)}
              </span>
            )}
            <span className="text-3xl font-bold" style={{ color: 'var(--color-primary)' }}>
              {selectedPrice === null
                ? t('bookDetail.currencyUnavailable', 'Not offered in this currency')
                : formatBookPrice(finalPrice, currencySymbol, offerCurrency)}
            </span>
            {offer?.usingAlternate && (
              <span className="text-sm" style={{ color: 'var(--color-text-muted)' }}>
                  {t('bookDetail.pricedIn', { currency: offerCurrency })}
              </span>
            )}
            {discountUsed > 0 && (
              <span
                className="px-2 py-1 rounded text-sm font-bold"
                style={{ background: 'var(--color-primary-light)', color: 'var(--color-primary)' }}
              >
                {t('discount.special', { percent: discountUsed })}
              </span>
            )}
          </div>
          <div className="space-y-0 mb-4" style={{ color: 'var(--color-text)' }}>
            <InfoRow
              label={t('bookDetail.authors')}
              alwaysShow
              value={
                authors.length > 0 ? (
                  <>
                    {authors.map((a: { _id?: string; id?: string; name?: string }, i) => {
                      const authorId = a._id ?? a.id
                      return (
                        <span key={authorId ?? i}>
                          {i > 0 && ', '}
                          {authorId ? (
                            <Link to={`/authors/${authorId}`} style={{ color: 'var(--color-primary)' }} className="hover:underline">
                              {a.name || t('common.unknown')}
                            </Link>
                          ) : (
                            <span>{a.name || t('common.unknown')}</span>
                          )}
                        </span>
                      )
                    })}
                  </>
                ) : '—'
              }
            />
            <InfoRow
              label={t('bookDetail.category')}
              value={
                category && (category._id ? (
                  <Link to={`/categories/${category._id}`} style={{ color: 'var(--color-primary)' }} className="hover:underline">
                    {categoryDisplayName(category, i18n.language)}
                  </Link>
                ) : (
                  categoryDisplayName(category, i18n.language)
                ))
              }
            />
            <InfoRow label={t('bookDetail.isbn')} value={book.isbn} />
            <InfoRow
              label={t('bookDetail.publisher')}
              alwaysShow
              value={
                publisherEntries.length > 0 ? (
                  <>
                    {publisherEntries.map((p, i) => (
                      <span key={p.id ?? p.name}>
                        {i > 0 && '، '}
                        {p.id ? (
                          <Link to={`/publishers/${p.id}`} style={{ color: 'var(--color-primary)' }} className="hover:underline">
                            {p.name}
                          </Link>
                        ) : (
                          <span>{p.name}</span>
                        )}
                      </span>
                    ))}
                  </>
                ) : '—'
              }
            />
            <InfoRow label={t('bookDetail.year')} value={book.publish_year} />
            <InfoRow label={t('bookDetail.pages')} value={book.pages != null ? String(book.pages) : null} />
            <InfoRow label={t('bookDetail.size')} value={book.size} />
            <InfoRow label={t('bookDetail.weight')} value={book.weight != null ? formatWeight(book.weight, settings.weight_unit) : null} />
            <InfoRow label={t('bookDetail.edition')} value={book.edition_number != null ? String(book.edition_number) : null} />
            <InfoRow label={t('bookDetail.bindingType')} value={book.binding_type} />
            <InfoRow label={t('bookDetail.paperType')} value={book.paper_type} />
            <InfoRow
              label={t('bookDetail.condition')}
              alwaysShow
              value={
                book.condition === 'used'
                  ? t('bookDetail.conditionUsed')
                  : t('bookDetail.conditionNew')
              }
            />
            <InfoRow
              label={t('bookDetail.warehouse')}
              value={
                warehouseLabel
                  ? warehouseId
                    ? (
                      <Link to={`/warehouses/${warehouseId}`} style={{ color: 'var(--color-primary)' }} className="hover:underline">
                        {warehouseLabel}
                      </Link>
                      )
                    : warehouseLabel
                  : null
              }
            />
            <InfoRow
              label={t('bookDetail.stock')}
              value={
                book.is_sold
                  ? t('bookDetail.sold')
                  : book.stock_quantity !== undefined
                    ? book.stock_quantity > 0
                      ? t('bookDetail.inStock', { count: book.stock_quantity })
                      : t('bookDetail.outOfStock')
                    : null
              }
            />
          </div>
          {book.description && <p className="text-slate-600 mb-4">{book.description}</p>}
          {book.is_sold && (
            <p className="mb-4 text-sm font-semibold" style={{ color: 'var(--color-discount)' }}>
              {t('bookDetail.sold')}
            </p>
          )}
          {userType === 'customer' &&
            !book.is_sold &&
            book.stock_quantity > 0 && (
            <button
              onClick={addToCart}
              disabled={selectedPrice === null}
              className="px-6 py-2.5 rounded-lg font-medium text-white transition-colors hover:opacity-90"
              style={{ background: 'var(--color-primary)', opacity: selectedPrice === null ? 0.5 : 1 }}
            >
              {t('bookDetail.addToCart')}
            </button>
          )}
          {userType !== 'customer' &&
            userType !== 'employee' &&
            !book.is_sold &&
            book.stock_quantity > 0 && (
            <button
              onClick={() => navigate('/login')}
              className="px-6 py-2.5 rounded-lg font-medium text-white flex items-center gap-2 transition-colors hover:opacity-90"
              style={{ background: 'var(--color-primary)' }}
            >
              <span>🔒</span> {t('bookDetail.loginToAddToCart')}
            </button>
          )}
        </div>
      </div>
    </div>
  )
}
