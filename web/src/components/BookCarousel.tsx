import { useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { BookCard } from './BookCard'
import type { Book } from '../lib/api'
import { useAddToCart } from '../hooks/useAddToCart'
import { categoryDisplayName, getPublisherEntries, getWarehouseId } from '../lib/utils'

interface BookCarouselProps {
    title: string
    books: Book[]
    globalDiscount: number
    showAllLink?: string
}

export function BookCarousel({
    title,
    books,
    globalDiscount,
    showAllLink,
}: BookCarouselProps) {
    const scrollRef = useRef<HTMLDivElement>(null)
    const { i18n } = useTranslation()
    const { handleAddToCart, isAddingToCart, isInCart } = useAddToCart()

    const scroll = (direction: 'left' | 'right') => {
        if (!scrollRef.current) return
        const scrollAmount = 600
        // In RTL, scroll directions are inverted
        const delta = direction === 'left' ? scrollAmount : -scrollAmount
        scrollRef.current.scrollBy({ left: delta, behavior: 'smooth' })
    }

    if (books.length === 0) return null

    return (
        <div className="mb-10">
            <div className="section-header">
                <h2 className="section-title">{title}</h2>
                {showAllLink && (
                    <a href={showAllLink} className="section-link">
                        عرض المزيد ←
                    </a>
                )}
            </div>

            <div style={{ position: 'relative' }}>
                {/* Right arrow (scrolls forward in RTL) */}
                <button
                    className="carousel-arrow carousel-arrow-left"
                    onClick={() => scroll('left')}
                    aria-label="التالي"
                >
                    ‹
                </button>

                <div
                    ref={scrollRef}
                    className="carousel-scroll"
                    style={{
                        display: 'flex',
                        gap: 20,
                        overflowX: 'auto',
                        scrollSnapType: 'x mandatory',
                        padding: '8px 4px',
                    }}
                >
                    {books.map((book) => (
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
                            authorName={book.authors?.map((a) => a.name).join('، ') || ''}
                            authors={book.authors}
                            publishers={getPublisherEntries(book)}
                            warehouseName={book.warehouse?.name}
                            warehouseId={getWarehouseId(book)}
                            weight={book.weight}
                            categoryName={categoryDisplayName(book.category, i18n.language)}
                            discountPercent={book.discount_percent}
                            globalDiscount={globalDiscount}
                            condition={book.condition}
                            isSold={book.is_sold}
                            onAddToCart={handleAddToCart}
                            isAddingToCart={isAddingToCart(book._id)}
                            isInCart={isInCart(book._id)}
                        />
                    ))}
                </div>

                {/* Left arrow (scrolls backward in RTL) */}
                <button
                    className="carousel-arrow carousel-arrow-right"
                    onClick={() => scroll('right')}
                    aria-label="السابق"
                >
                    ›
                </button>
            </div>
        </div>
    )
}
