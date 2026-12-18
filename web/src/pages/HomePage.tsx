import { useQuery } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { books as booksApi } from '../lib/api'
import { hasCover } from '../lib/utils'
import { BookCarousel } from '../components/BookCarousel'
import { HomeAdvertisements } from '../components/HomeAdvertisements'
import { useSettings } from '../contexts/settingsContextCore'
import type { Book } from '../lib/api'

export function HomePage() {
    const { t } = useTranslation()
    const { settings } = useSettings()
    const { data, isLoading, error } = useQuery({
        queryKey: ['books', settings.books.per_page],
        queryFn: async () => {
            const res = await booksApi.list({ per_page: settings.books.per_page })
            return res.data
        },
        staleTime: 60_000,
    })

    const paginated = data?.data
    const items: Book[] = (Array.isArray(paginated)
        ? paginated
        : (paginated?.data ?? [])
    ).filter(hasCover)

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

    const blocks: Record<string, ReactNode> = {
        hero: (
            <section className="home-hero" key="hero">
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
        ),
        chooser: (
            <section className="home-block" key="chooser">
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
        ),
        advertisements: (
            <section className="home-block" key="advertisements">
                <p className="home-eyebrow">{t('home.spotlightEyebrow')}</p>
                <h2 className="home-block-title">{t('home.spotlightTitle')}</h2>
                <p className="home-block-lead">{t('home.spotlightLead')}</p>
                <HomeAdvertisements />
            </section>
        ),
        featured: (
            <div className="home-section" key="featured">
                <BookCarousel
                    title={t('home.featuredBooks')}
                    books={featuredBooks}
                    globalDiscount={settings.global_discount}
                />
            </div>
        ),
        newest: (
            <div className="home-section" key="newest">
                <BookCarousel
                    title={t('home.newestBooks')}
                    books={newestBooks}
                    globalDiscount={settings.global_discount}
                />
            </div>
        ),
    }

    return (
        <div className="home-three-column">
            <main className="home-center">
                {settings.homepage_blocks.map((block) => (block.enabled ? blocks[block.id] : null))}

                {items.length === 0 && (
                    <div className="text-center py-20" style={{ color: 'var(--color-text-muted)' }}>
                        <div className="text-5xl mb-4">📚</div>
                        <p className="text-lg">{t('home.noBooks')}</p>
                    </div>
                )}
            </main>
        </div>
    )
}
