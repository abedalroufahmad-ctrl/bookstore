import { useQuery, useQueryClient } from '@tanstack/react-query'
import { cursorForNextCatalogPage } from '../lib/catalogCursor'
import { useParams, Link, useSearchParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { authors as authorsApi, books as booksApi } from '../lib/api'
import { categoryDisplayName, resolveCoverUrl, getPublisherEntries, getWarehouseId } from '../lib/utils'
import { useSettings } from '../contexts/settingsContextCore'
import { catalogGridStyle } from '../contexts/settingsUtils'
import { useAuth } from '../contexts/authContextCore'
import { BookCard } from '../components/BookCard'
import { Pagination } from '../components/Pagination'
import { useAddToCart } from '../hooks/useAddToCart'
import type { Author, Book } from '../lib/api'

export function AuthorBooks() {
    const { id } = useParams<{ id: string }>()
    const [searchParams, setSearchParams] = useSearchParams()
    const queryClient = useQueryClient()
    const { handleAddToCart, isAddingToCart, isInCart } = useAddToCart()
    const { userType } = useAuth()

    const search = searchParams.get('search') ?? ''
    const page = parseInt(searchParams.get('page') ?? '1', 10)
    const setPage = (p: number) => {
        const params = new URLSearchParams(searchParams)
        params.set('page', String(p))
        setSearchParams(params)
    }

    const { t, i18n } = useTranslation()
    const { settings } = useSettings()
    const perPage = settings.books.per_page

    const { data: authorData, isLoading: authorLoading } = useQuery({
        queryKey: ['author', id],
        queryFn: async () => {
            const res = await authorsApi.get(id!)
            return res.data
        },
        enabled: !!id,
        staleTime: 60_000,
    })

    const booksQueryKey = ['books', 'author', id, search, perPage] as const
    const cursor = page > 1
        ? cursorForNextCatalogPage(queryClient, [...booksQueryKey, page - 1])
        : undefined

    const { data: booksData, isLoading: booksLoading } = useQuery({
        queryKey: [...booksQueryKey, page],
        queryFn: async () => {
            const params: Record<string, string | number> = { author_id: id!, page, per_page: perPage }
            if (cursor) params.cursor = cursor
            if (search) params.search = search
            const res = await booksApi.list(params)
            return res.data
        },
        enabled: !!id,
        placeholderData: (previousData) => previousData,
        staleTime: 60_000,
    })

    const author: Author | undefined = authorData?.data
    const paginated = booksData?.data
    const bookItems: Book[] = paginated?.data ?? []
    const meta = paginated && 'current_page' in paginated ? paginated : null

    const isLoading = authorLoading || booksLoading

    if (isLoading) {
        return (
            <div style={{ textAlign: 'center', padding: '60px 0', color: '#64748b' }}>
                <div
                    style={{
                        width: 40,
                        height: 40,
                        border: '3px solid #e2e8f0',
                        borderTopColor: '#1f2f58',
                        borderRadius: '50%',
                        animation: 'spin 0.8s linear infinite',
                        margin: '0 auto 16px',
                    }}
                />
                <style>{`@keyframes spin { to { transform: rotate(360deg); } }`}</style>
                {t('common.loading')}
            </div>
        )
    }

    // Generate a deterministic color from the name
    const getColor = (name: string) => {
        const colors = [
            '#0e162d', '#172344', '#1f2f58', '#283d70',
            '#344e8a', '#4865a6', '#1e293b', '#334155',
            '#475569', '#1e3a8a', '#1e40af', '#312e81',
        ]
        let hash = 0
        for (let i = 0; i < name.length; i++) hash = name.charCodeAt(i) + ((hash << 5) - hash)
        return colors[Math.abs(hash) % colors.length]
    }

    const getInitials = (name: string) => {
        const parts = name.trim().split(/\s+/)
        if (parts.length >= 2) return parts[0][0] + parts[parts.length - 1][0]
        return name.substring(0, 2)
    }

    return (
        <div>
            {/* Breadcrumb */}
            <div style={{ marginBottom: 24, fontSize: 14, color: '#64748b' }}>
                <Link to="/" style={{ color: '#1f2f58', textDecoration: 'none' }}>
                    {t('nav.bookStore')}
                </Link>
                {' '}
                /{' '}
                <Link to="/authors" style={{ color: '#1f2f58', textDecoration: 'none' }}>
                    {t('authors.title')}
                </Link>
                {' '}
                / {author?.name}
            </div>

            {/* Author Header */}
            {author && (
                <div
                    style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: 20,
                        marginBottom: 32,
                        padding: '24px 28px',
                        background: '#fff',
                        borderRadius: 12,
                        border: '1px solid #e2e8f0',
                    }}
                >
                    {/* Avatar - show image when available, fallback to initials on error */}
                    <div
                        style={{
                            width: 80,
                            height: 80,
                            borderRadius: '50%',
                            flexShrink: 0,
                            position: 'relative',
                            overflow: 'hidden',
                        }}
                    >
                        {author.photo && (
                            <img
                                loading="lazy"
                                decoding="async"
                                src={resolveCoverUrl(author.photo)}
                                alt={author.name}
                                style={{
                                    width: '100%',
                                    height: '100%',
                                    objectFit: 'cover',
                                    position: 'absolute',
                                    inset: 0,
                                }}
                                onError={(e) => {
                                    e.currentTarget.style.display = 'none'
                                    const fallback = e.currentTarget.nextElementSibling as HTMLElement
                                    if (fallback) fallback.style.display = 'flex'
                                }}
                            />
                        )}
                        <div
                            style={{
                                width: '100%',
                                height: '100%',
                                borderRadius: '50%',
                                background: getColor(author.name),
                                color: '#fff',
                                display: author.photo ? 'none' : 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                fontSize: 26,
                                fontWeight: 700,
                                position: 'absolute',
                                inset: 0,
                            }}
                        >
                            {getInitials(author.name)}
                        </div>
                    </div>

                    <div className="flex-1 min-w-0 flex justify-between items-start gap-4">
                        <div>
                            <h1 style={{ fontSize: 24, fontWeight: 700, color: '#1e293b', margin: 0 }}>
                                {author.name}
                            </h1>
                            {(author.date_of_birth || author.date_of_death) && (
                                <p style={{ fontSize: 13, color: '#94a3b8', marginTop: 4 }}>
                                    {author.date_of_birth && (
                                        <span>{t('authors.born')}: {new Date(author.date_of_birth).toLocaleDateString()}</span>
                                    )}
                                    {author.date_of_birth && author.date_of_death && ' · '}
                                    {author.date_of_death && (
                                        <span>{t('authors.died')}: {new Date(author.date_of_death).toLocaleDateString()}</span>
                                    )}
                                </p>
                            )}
                            {author.biography && (
                                <p style={{ fontSize: 14, color: '#64748b', marginTop: 6, lineHeight: 1.6 }}>
                                    {author.biography}
                                </p>
                            )}
                            <p style={{ fontSize: 13, color: '#94a3b8', marginTop: 6 }}>
                                {t('authors.booksByAuthor', { name: '' }).replace('{{name}}', '').trim()} {meta?.total ?? bookItems.length}
                            </p>
                        </div>
                        {userType === 'employee' && (
                            <Link
                                to={`/admin/authors/${author._id}/edit`}
                                className="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg border border-slate-300 transition-colors flex-shrink-0"
                            >
                                ✏️ {t('admin.edit', 'Edit')}
                            </Link>
                        )}
                    </div>
                </div>
            )}

            {/* Books Grid */}
            {bookItems.length > 0 ? (
                <div className="books-grid" style={catalogGridStyle(settings.books.per_row)}>
                    {bookItems.map((book) => (
                        <BookCard
                            key={book._id}
                            id={book._id}
                            title={book.title}
                            price={book.price}
                            prices={book.prices}
                            defaultCurrencyCode={book.publisher?.public_settings?.default_currency_code}
                            currencyOptions={book.publisher?.public_settings?.currencies}
                            currencySymbol={book.publisher?.public_settings?.currency_symbol}
                            coverImage={book.cover_image}
                            coverImageThumb={book.cover_image_thumb}
                            authorName={book.authors?.map((a) => a.name).join('، ')}
                            authors={book.authors}
                            publishers={getPublisherEntries(book)}
                            warehouseName={book.warehouse?.name}
                            warehouseId={getWarehouseId(book)}
                            weight={book.weight}
                            categoryName={categoryDisplayName(book.category, i18n.language)}
                            discountPercent={book.discount_percent ?? 0}
                            globalDiscount={settings.global_discount ?? 0}
                            condition={book.condition}
                            isSold={book.is_sold}
                            onAddToCart={handleAddToCart}
                            isAddingToCart={isAddingToCart(book._id)}
                            isInCart={isInCart(book._id)}
                        />
                    ))}
                </div>
            ) : (
                <div style={{ textAlign: 'center', padding: '60px 0', color: '#64748b' }}>
                    <div style={{ fontSize: 48, marginBottom: 16 }}>📚</div>
                    <p style={{ fontSize: 16 }}>{t('authors.noBooksForAuthor')}</p>
                </div>
            )}
            {meta && (
                <div style={{ marginTop: 24 }}>
                        <Pagination
                            currentPage={meta.current_page}
                            lastPage={meta.last_page}
                            total={meta.total}
                            perPage={meta.per_page}
                            onPageChange={setPage}
                            maxNavigablePage={typeof (meta as { max_page?: number }).max_page === 'number'
                              ? (meta as { max_page: number }).max_page
                              : 200}
                        />
                </div>
            )}
        </div>
    )
}
