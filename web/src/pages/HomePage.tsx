import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { books as booksApi, warehousesPublic as warehousesApi, publishersPublic as publishersApi, categories as categoriesApi } from '../lib/api'
import { resolveCoverUrl, getPublisherEntries, hasCover, resolveBookPriceOffer, getCurrencySymbol } from '../lib/utils'
import { BookCarousel } from '../components/BookCarousel'
import { HomeAdvertisements } from '../components/HomeAdvertisements'
import { useSettings } from '../contexts/settingsContextCore'
import { formatBookPrice } from '../lib/utils'
import type { Book, Warehouse, Publisher } from '../lib/api'
import { useCurrencyPreference } from '../hooks/useCurrencyPreference'
import { DEWEY_MAIN_CLASSES, deweyTopicsForBrowse } from '../lib/deweyClassificationSchedule'

export function HomePage() {
    const { t, i18n } = useTranslation()
    const { settings } = useSettings()
    const { currencyCode } = useCurrencyPreference()
    const { data, isLoading, error } = useQuery({
        queryKey: ['books', settings.books.per_page],
        queryFn: async () => {
            const res = await booksApi.list({ per_page: settings.books.per_page })
            return res.data
        },
        staleTime: 60_000,
    })

    const { data: rootCategoriesData } = useQuery({
        queryKey: ['categories', 'roots'],
        queryFn: async () => {
            const res = await categoriesApi.list({ roots_only: 1, per_page: 50 })
            return res.data.data?.data ?? []
        },
        staleTime: 300_000,
    })

    const { data: warehousesData } = useQuery({
        queryKey: ['warehouses-home', settings.catalog_items_per_page],
        queryFn: async () => {
            const res = await warehousesApi.list({ per_page: settings.catalog_items_per_page })
            return res.data
        },
        staleTime: 300_000,
    })

    const { data: publishersData } = useQuery({
        queryKey: ['publishers-home', settings.catalog_items_per_page],
        queryFn: async () => {
            const res = await publishersApi.list({ per_page: settings.catalog_items_per_page })
            return res.data
        },
        staleTime: 300_000,
    })

    const paginated = data?.data
    const items: Book[] = (Array.isArray(paginated)
        ? paginated
        : (paginated?.data ?? [])
    ).filter(hasCover)

    const warehouseItems: Warehouse[] = warehousesData?.data?.data ?? []
    const publisherItems: Publisher[] = publishersData?.data?.data ?? []

    if (isLoading) {
        return (
            <div className="text-center py-20" style={{ color: 'var(--color-text-muted)' }}>
                <div
                    className="mx-auto mb-4 rounded-full border-2 animate-spin"
                    style={{
                        width: 44,
                        height: 44,
                        borderColor: 'var(--color-border)',
                        borderTopColor: 'var(--color-primary)',
                    }}
                />
                {t('home.loading')}
            </div>
        )
    }

    if (error) {
        return (
            <div className="text-center py-20" style={{ color: 'var(--color-discount)' }}>
                {t('home.loadError')}
            </div>
        )
    }

    const featuredBooks = items.slice(0, 10)
    const newestBooks = [...items].reverse().slice(0, 10)
    const youMightLike = items.slice(0, 8)

    const rootsByCode = new Map(
        (rootCategoriesData ?? [])
            .filter((c: { dewey_code: string }) => DEWEY_MAIN_CLASSES.some((m) => m.code === c.dewey_code))
            .map((c: { dewey_code: string; _id: string }) => [c.dewey_code, c._id]),
    )
    const mainTopics = deweyTopicsForBrowse(i18n.language)
        .filter((t) => t.code !== 'Other')
        .map((t) => ({
            code: t.code,
            name: t.name,
            icon: t.icon ?? '📚',
            categoryId: rootsByCode.get(t.code) as string | undefined,
        }))

    return (
        <div className="home-three-column">
            {/* Left sidebar - Categories (right in RTL) */}
            <aside className="home-sidebar home-sidebar-categories">
                <div className="flex items-center gap-2 mb-4">
                    <span className="text-lg">☰</span>
                    <h3 className="font-bold text-lg" style={{ color: 'var(--color-text)' }}>
                        {t('home.allCategories')}
                    </h3>
                </div>
                <p className="text-sm mb-4" style={{ color: 'var(--color-text-muted)' }}>
                    10 main topics
                </p>
                <ul className="space-y-1">
                    {mainTopics.map((topic) => (
                        <li key={topic.code}>
                            <Link
                                to={topic.categoryId ? `/categories/parent/${topic.categoryId}` : '/categories'}
                                className="flex items-center gap-2 py-2 px-2 rounded hover:bg-[var(--color-primary-light)] transition-colors"
                                style={{ textDecoration: 'none', color: 'var(--color-text)' }}
                            >
                                <span style={{ fontSize: 18 }}>{topic.icon}</span>
                                <span className="text-sm truncate">{topic.name}</span>
                            </Link>
                        </li>
                    ))}
                </ul>
                <Link
                    to="/categories"
                    className="block mt-4 text-sm font-medium"
                    style={{ color: 'var(--color-primary)' }}
                >
                    {t('home.moreCategories')} →
                </Link>
                <div className="flex items-center gap-2 mt-6 mb-2">
                    <span className="text-lg">🏭</span>
                    <h3 className="font-bold text-lg" style={{ color: 'var(--color-text)' }}>
                        {t('nav.warehouses')}
                    </h3>
                </div>
                <ul className="space-y-1">
                    {warehouseItems.slice(0, 10).map((w) => (
                        <li key={w._id}>
                            <Link
                                to={`/warehouses/${w._id}`}
                                className="flex items-center gap-2 py-2 px-2 rounded hover:bg-[var(--color-primary-light)] transition-colors"
                                style={{ textDecoration: 'none', color: 'var(--color-text)' }}
                            >
                                <span style={{ fontSize: 16 }}>🏭</span>
                                <span className="text-sm truncate">{w.name}</span>
                            </Link>
                        </li>
                    ))}
                </ul>
                <Link
                    to="/warehouses"
                    className="block mt-3 text-sm font-medium"
                    style={{ color: 'var(--color-primary)' }}
                >
                    {t('home.viewAllWarehouses')} →
                </Link>
                <div className="flex items-center gap-2 mt-6 mb-2">
                    <span className="text-lg">🏛️</span>
                    <h3 className="font-bold text-lg" style={{ color: 'var(--color-text)' }}>
                        {t('nav.publishers')}
                    </h3>
                </div>
                <ul className="space-y-1">
                    {publisherItems.slice(0, 10).map((p) => (
                        <li key={p._id}>
                            <Link
                                to={`/publishers/${p._id}`}
                                className="flex items-center gap-2 py-2 px-2 rounded hover:bg-[var(--color-primary-light)] transition-colors"
                                style={{ textDecoration: 'none', color: 'var(--color-text)' }}
                            >
                                <span style={{ fontSize: 16 }}>🏛️</span>
                                <span className="text-sm truncate">{p.name}</span>
                            </Link>
                        </li>
                    ))}
                </ul>
                <Link
                    to="/publishers"
                    className="block mt-3 text-sm font-medium"
                    style={{ color: 'var(--color-primary)' }}
                >
                    {t('home.viewAllPublishers')} →
                </Link>
            </aside>

            {/* Center - Hero + Content */}
            <main className="home-center">
                <section className="home-hero">
                    <p className="home-eyebrow">{t('nav.bookStore')}</p>
                    <h1>
                        <span>{t('home.heroLine1')}</span>
                        <span>{t('home.heroLine2')}</span>
                        <span>{t('home.heroLine3')}</span>
                    </h1>
                    <p className="home-hero-lead">{t('home.heroSubtitle')}</p>
                    <div className="home-hero-actions">
                        <Link to="/books" className="header-cta">{t('home.browseBooks')}</Link>
                        <Link to="/categories" className="home-hero-secondary">{t('home.categories')}</Link>
                    </div>
                </section>

                <section className="home-block">
                    <p className="home-eyebrow">{t('home.chooseEyebrow')}</p>
                    <h2 className="home-block-title">{t('home.chooseTitle')}</h2>
                    <p className="home-block-lead">{t('home.chooseLead')}</p>
                    <div className="chooser-grid">
                        <Link to="/books" className="chooser-card">
                            <span className="chooser-card__who">{t('home.chooseBooksWho')}</span>
                            <span className="chooser-card__product">{t('nav.books')}</span>
                            <span className="chooser-card__hint">{t('home.chooseBooksHint')}</span>
                        </Link>
                        <Link to="/authors" className="chooser-card">
                            <span className="chooser-card__who">{t('home.chooseAuthorsWho')}</span>
                            <span className="chooser-card__product">{t('nav.authors')}</span>
                            <span className="chooser-card__hint">{t('home.chooseAuthorsHint')}</span>
                        </Link>
                        <Link to="/categories" className="chooser-card">
                            <span className="chooser-card__who">{t('home.chooseCategoriesWho')}</span>
                            <span className="chooser-card__product">{t('nav.categories')}</span>
                            <span className="chooser-card__hint">{t('home.chooseCategoriesHint')}</span>
                        </Link>
                        <Link to="/publishers" className="chooser-card">
                            <span className="chooser-card__who">{t('home.choosePublishersWho')}</span>
                            <span className="chooser-card__product">{t('nav.publishers')}</span>
                            <span className="chooser-card__hint">{t('home.choosePublishersHint')}</span>
                        </Link>
                        <Link to="/warehouses" className="chooser-card">
                            <span className="chooser-card__who">{t('home.chooseWarehousesWho')}</span>
                            <span className="chooser-card__product">{t('nav.warehouses')}</span>
                            <span className="chooser-card__hint">{t('home.chooseWarehousesHint')}</span>
                        </Link>
                    </div>
                </section>

                <section className="home-block">
                    <p className="home-eyebrow">{t('home.spotlightEyebrow')}</p>
                    <h2 className="home-block-title">{t('home.spotlightTitle')}</h2>
                    <p className="home-block-lead">{t('home.spotlightLead')}</p>
                    <HomeAdvertisements />
                </section>

                {/* Featured Books */}
                <div className="home-section">
                    <BookCarousel
                        title={t('home.featuredBooks')}
                        books={featuredBooks}
                        globalDiscount={settings.global_discount}
                    />
                </div>

                {/* Newest Books */}
                <div className="home-section">
                    <BookCarousel
                        title={t('home.newestBooks')}
                        books={newestBooks}
                        globalDiscount={settings.global_discount}
                    />
                </div>

                {items.length === 0 && (
                    <div className="text-center py-20" style={{ color: 'var(--color-text-muted)' }}>
                        <div className="text-5xl mb-4">📚</div>
                        <p className="text-lg">{t('home.noBooks')}</p>
                    </div>
                )}
            </main>

            {/* Right sidebar - You might like (left in RTL) */}
            <aside className="home-sidebar home-sidebar-you-might-like">
                <h3 className="font-bold text-lg mb-4" style={{ color: 'var(--color-text)' }}>
                    {t('home.youMightLike')}
                </h3>
                <div className="space-y-3 overflow-y-auto" style={{ maxHeight: 480 }}>
                    {youMightLike.map((book) => (
                        <div
                            key={book._id}
                            className="flex gap-3 p-2 rounded-lg hover:bg-[var(--color-primary-light)] transition-colors"
                        >
                            <Link
                                to={`/books/${book._id}`}
                                className="shrink-0 rounded overflow-hidden relative"
                                style={{ width: 56, height: 80, background: '#0d2038', textDecoration: 'none' }}
                            >
                                {(() => {
                                    const c = (book.cover_image_thumb || book.cover_image)?.trim()
                                    const valid = c && c.toLowerCase() !== 'null' && c.toLowerCase() !== 'undefined'
                                    return valid ? (
                                        <img
                                            loading="lazy"
                                            decoding="async"
                                            src={resolveCoverUrl(c)}
                                            alt={book.title}
                                            className="w-full h-full object-cover absolute inset-0"
                                            onError={(e) => {
                                                e.currentTarget.style.display = 'none'
                                                const next = e.currentTarget.nextElementSibling as HTMLElement
                                                if (next) next.style.display = 'block'
                                            }}
                                        />
                                    ) : null
                                })()}
                                <img
                                    src="/favicon.png"
                                    alt=""
                                    className="w-full h-full object-cover absolute inset-0"
                                    style={{
                                        display: (book.cover_image_thumb || book.cover_image)?.trim() &&
                                            (book.cover_image_thumb || book.cover_image)?.toLowerCase() !== 'null' &&
                                            (book.cover_image_thumb || book.cover_image)?.toLowerCase() !== 'undefined'
                                            ? 'none'
                                            : 'block',
                                    }}
                                />
                            </Link>
                            <div className="min-w-0 flex-1">
                                <Link
                                    to={`/books/${book._id}`}
                                    className="text-sm font-medium truncate block"
                                    style={{ color: 'var(--color-text)', textDecoration: 'none' }}
                                >
                                    {book.title}
                                </Link>
                                {getPublisherEntries(book).length > 0 && (
                                    <div className="text-xs mt-0.5 truncate" style={{ color: 'var(--color-text-muted)' }}>
                                        {getPublisherEntries(book).map((p, i) => (
                                            <span key={p.id ?? p.name}>
                                                {i > 0 && '، '}
                                                {i === 0 ? '🏢 ' : ''}
                                                {p.id ? (
                                                    <Link
                                                        to={`/publishers/${p.id}`}
                                                        className="hover:underline"
                                                        style={{ color: 'var(--color-primary)' }}
                                                    >
                                                        {p.name}
                                                    </Link>
                                                ) : (
                                                    p.name
                                                )}
                                            </span>
                                        ))}
                                    </div>
                                )}
                                <div className="text-xs mt-0.5 font-medium" style={{ color: 'var(--color-primary)' }}>
                                    {(() => {
                                      const defaultCode = book.publisher?.public_settings?.default_currency_code ?? 'USD'
                                      const offer = resolveBookPriceOffer(
                                        book.price,
                                        book.prices,
                                        defaultCode,
                                        currencyCode,
                                      )
                                      if (!offer) return t('bookDetail.currencyUnavailable', 'Not offered in this currency')
                                      const label = formatBookPrice(
                                        offer.amount,
                                        getCurrencySymbol(
                                          offer.currencyCode,
                                          book.publisher?.public_settings?.currencies,
                                          book.publisher?.public_settings?.currency_symbol,
                                          defaultCode,
                                        ),
                                        offer.currencyCode,
                                      )
                                      return offer.usingAlternate
                                        ? `${label} · ${t('bookDetail.pricedIn', { currency: offer.currencyCode })}`
                                        : label
                                    })()}
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            </aside>
        </div>
    )
}
