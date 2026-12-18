/** Well-known placeholder / dummy image hosts that don't count as real covers. */
const PLACEHOLDER_HOSTS = [
  'via.placeholder.com',
  'placeholder.com',
  'placehold.co',
  'placehold.it',
  'placekitten.com',
  'dummyimage.com',
]

function isRealCoverUrl(url: string): boolean {
  if (!url) return false
  const lower = url.toLowerCase()
  if (lower === 'null' || lower === 'undefined') return false
  return !PLACEHOLDER_HOSTS.some((h) => lower.includes(h))
}

/**
 * Only follow PayPal approval links that really point at PayPal over HTTPS, so a
 * tampered or misconfigured API response cannot redirect buyers to a phishing page.
 */
export function isTrustedPayPalUrl(raw: string): boolean {
  try {
    const url = new URL(raw)
    const host = url.hostname.toLowerCase()
    return url.protocol === 'https:' && (host === 'paypal.com' || host.endsWith('.paypal.com'))
  } catch {
    return false
  }
}

export function isTrustedStripeCheckoutUrl(raw: string): boolean {
  try {
    const url = new URL(raw)
    return url.protocol === 'https:' && url.hostname.toLowerCase() === 'checkout.stripe.com'
  } catch {
    return false
  }
}

export function paymentMethodLabel(method: string | undefined, t: (key: string) => string): string {
  switch (method?.toLowerCase()) {
    case 'cod':
      return t('checkout.paymentCOD')
    case 'paypal':
      return t('checkout.paymentPayPal')
    case 'card':
    case 'stripe':
      return t('checkout.paymentCard')
    default:
      return method || '-'
  }
}

export function paymentStatusLabel(status: string | undefined, t: (key: string) => string): string {
  switch (status?.toLowerCase()) {
    case 'pending':
      return t('admin.paymentPending')
    case 'paid':
      return t('admin.paymentPaid')
    case 'failed':
      return t('admin.paymentFailed')
    default:
      return status || '-'
  }
}

/** Constant-time string equality, so comparing secrets does not leak how many leading characters match. */
export function secureEquals(a: string, b: string): boolean {
  const length = Math.max(a.length, b.length)
  let diff = a.length ^ b.length
  for (let i = 0; i < length; i++) {
    diff |= (a.charCodeAt(i) || 0) ^ (b.charCodeAt(i) || 0)
  }
  return diff === 0
}

/** True when the book has at least one cover image URL (thumb or full). */
export function hasCover(book: { cover_image?: string; cover_image_thumb?: string }): boolean {
  return (
    isRealCoverUrl((book.cover_image_thumb || '').trim()) ||
    isRealCoverUrl((book.cover_image || '').trim())
  )
}

/**
 * Resolves cover image URL to work when accessed from network (e.g. 192.168.1.109).
 * Converts full URLs with localhost/127.0.0.1 to relative paths so they go through
 * the Vite proxy and load correctly from any device on the LAN.
 */
function sitePath(pathname: string): string {
  const base = (import.meta.env.BASE_URL || '/').replace(/\/$/, '')
  const path = pathname.startsWith('/') ? pathname : `/${pathname}`
  if (!base || path === base || path.startsWith(`${base}/`)) return path
  return `${base}${path}`
}

/** Map cPanel filesystem paths to the public /storage URL the site serves. */
export function canonicalStoragePath(pathname: string): string {
  const withSlash = pathname.startsWith('/') ? pathname : `/${pathname}`
  const fromDisk = withSlash.match(/\/storage\/app\/public\/(.+)$/i)
  if (fromDisk) return `/storage/${fromDisk[1]}`
  const fromLaravel = withSlash.match(/\/laravel\/storage\/app\/public\/(.+)$/i)
  if (fromLaravel) return `/storage/${fromLaravel[1]}`
  return withSlash
}

export function resolveCoverUrl(path: string | undefined, apiBase?: string): string {
  if (!path) return ''
  if (path.startsWith('http://') || path.startsWith('https://')) {
    try {
      const url = new URL(path)
      const publicPath = canonicalStoragePath(url.pathname)
      const pageOrigin = typeof window !== 'undefined' ? window.location.origin : ''
      // Use a site path when the API origin differs from the page (localhost:8000 vs :5173, or a subdirectory deploy).
      if (pageOrigin && url.origin !== pageOrigin) {
        return sitePath(publicPath)
      }
      if (url.hostname === 'localhost' || url.hostname === '127.0.0.1') {
        return sitePath(publicPath)
      }
      if (publicPath !== url.pathname) {
        return sitePath(publicPath)
      }
      return path
    } catch {
      return path
    }
  }
  const normalizedPath = canonicalStoragePath(path.startsWith('/') ? path : `/${path}`)
  // Uploads live on the API disk; Vite proxies /storage to the API in dev.
  if (normalizedPath === '/storage' || normalizedPath.startsWith('/storage/')) {
    return sitePath(normalizedPath)
  }
  const base = apiBase || import.meta.env.VITE_API_URL || '/api/v1'
  const baseWithoutApi = base.replace(/\/api\/v1$/, '')
  return baseWithoutApi ? `${baseWithoutApi}${normalizedPath}` : sitePath(normalizedPath)
}

export function categoryDisplayName(
  category:
    | {
        subject_title_en?: string | null
        subject_title_ar?: string | null
        dewey_code?: string | null
      }
    | null
    | undefined,
  language?: string | null,
): string | undefined {
  if (!category) return undefined
  const arabic = (language ?? '').toLowerCase().startsWith('ar')
  const title = arabic
    ? category.subject_title_ar || category.subject_title_en
    : category.subject_title_en || category.subject_title_ar
  return title || category.dewey_code || undefined
}

export type PublisherRef = { _id?: string; id?: string; name?: string }

/** All publishers on a book (multi + legacy single). */
export function getPublisherEntries(
  book: {
    publisher_ids?: string[]
    publishers?: PublisherRef[] | null
    publisher_id?: string
    publisher?: string | PublisherRef | null
  }
): { id?: string; name: string }[] {
  const out: { id?: string; name: string }[] = []
  const seen = new Set<string>()

  const push = (id?: string, name?: string) => {
    const n = (name ?? '').trim()
    if (!n) return
    const key = id ? `id:${id}` : `name:${n.toLowerCase()}`
    if (seen.has(key)) return
    seen.add(key)
    out.push({ id, name: n })
  }

  if (Array.isArray(book.publishers) && book.publishers.length > 0) {
    for (const p of book.publishers) {
      if (!p) continue
      push(
        p._id != null ? String(p._id) : p.id != null ? String(p.id) : undefined,
        p.name
      )
    }
  }

  // Fall back / merge legacy single publisher when relation is missing or empty.
  if (book.publisher) {
    if (typeof book.publisher === 'string') {
      push(book.publisher_id ? String(book.publisher_id) : undefined, book.publisher)
    } else {
      push(
        book.publisher._id != null
          ? String(book.publisher._id)
          : book.publisher.id != null
            ? String(book.publisher.id)
            : book.publisher_id
              ? String(book.publisher_id)
              : undefined,
        book.publisher.name
      )
    }
  }

  return out
}

export function getPublisherLabel(
  book: {
    publishers?: PublisherRef[] | null
    publisher?: string | { name?: string } | null
  }
): string | undefined {
  const entries = getPublisherEntries(book)
  if (entries.length) return entries.map((e) => e.name).join('، ')
  return undefined
}

export function getPublisherId(
  book: {
    publisher_ids?: string[]
    publisher_id?: string
    publishers?: PublisherRef[] | null
    publisher?: string | { _id?: string; id?: string } | null
  }
): string | undefined {
  const entries = getPublisherEntries(book)
  if (entries[0]?.id) return entries[0].id
  if (book.publisher_ids?.[0]) return String(book.publisher_ids[0])
  if (book.publisher_id) return String(book.publisher_id)
  if (!book.publisher || typeof book.publisher === 'string') return undefined
  const id = book.publisher._id ?? book.publisher.id
  return id ? String(id) : undefined
}

export function getWarehouseId(
  book: { warehouse_id?: string; warehouse?: { _id?: string; id?: string } | null }
): string | undefined {
  if (book.warehouse_id) return String(book.warehouse_id)
  const id = book.warehouse?._id ?? book.warehouse?.id
  return id ? String(id) : undefined
}

export function calculateDiscountedPrice(
    originalPrice: number,
    bookDiscount: number | undefined,
    globalDiscount: number
): { finalPrice: number; discountUsed: number; isSpecial: boolean } {
    // Use book specific discount if it's explicitly set (even if it's 0, but usually we check if > 0)
    // Actually, per implementation plan: "Use book-specific discount if > 0, otherwise use global discount."

    if (bookDiscount !== undefined && bookDiscount > 0) {
        return {
            finalPrice: originalPrice * (1 - bookDiscount / 100),
            discountUsed: bookDiscount,
            isSpecial: true,
        }
    }

    return {
        finalPrice: originalPrice * (1 - globalDiscount / 100),
        discountUsed: globalDiscount,
        isSpecial: false,
    }
}

export function formatBookPrice(price: number, currencySymbol?: string, currencyCode?: string): string {
  const symbol = currencySymbol?.trim() || '$'
  const separator = symbol.length > 1 ? ' ' : ''
  let fractionDigits = 2
  if (currencyCode) {
    try {
      fractionDigits = new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency: currencyCode,
      }).resolvedOptions().maximumFractionDigits ?? 2
    } catch {
      fractionDigits = 2
    }
  }
  return `${symbol}${separator}${price.toFixed(fractionDigits)}`
}

export type BookPriceOffer = {
  amount: number
  currencyCode: string
  usingAlternate: boolean
}

function amountInCurrency(
  price: number,
  prices: Record<string, number> | undefined,
  defaultCurrencyCode: string,
  currencyCode: string,
): number | null {
  const explicit = prices?.[currencyCode]
  if (typeof explicit === 'number' && Number.isFinite(explicit)) return explicit
  if (currencyCode === defaultCurrencyCode && Number.isFinite(price)) return price
  return null
}

/** Price in the shopper currency, or in another currency the book is actually sold in. */
export function resolveBookPriceOffer(
  price: number,
  prices: Record<string, number> | undefined,
  defaultCurrencyCode: string | undefined,
  currencyCode: string,
): BookPriceOffer | null {
  const preferred = currencyCode.toUpperCase()
  const fallbackCode = (defaultCurrencyCode || 'USD').toUpperCase()
  const normalizedPrices = Object.fromEntries(
    Object.entries(prices ?? {}).map(([code, value]) => [code.toUpperCase(), value]),
  )
  const preferredAmount = amountInCurrency(price, normalizedPrices, fallbackCode, preferred)
  if (preferredAmount != null) {
    return { amount: preferredAmount, currencyCode: preferred, usingAlternate: false }
  }
  const fallbackAmount = amountInCurrency(price, normalizedPrices, fallbackCode, fallbackCode)
  if (fallbackAmount != null) {
    return { amount: fallbackAmount, currencyCode: fallbackCode, usingAlternate: true }
  }
  for (const [code, value] of Object.entries(normalizedPrices)) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return { amount: value, currencyCode: code, usingAlternate: code !== preferred }
    }
  }
  return null
}

export function getBookPriceForCurrency(
  price: number,
  prices: Record<string, number> | undefined,
  defaultCurrencyCode: string | undefined,
  currencyCode: string,
): number | null {
  const offer = resolveBookPriceOffer(price, prices, defaultCurrencyCode, currencyCode)
  return offer && !offer.usingAlternate ? offer.amount : null
}

export function getCurrencySymbol(
  currencyCode: string,
  currencies: { code: string; symbol: string }[] | undefined,
  fallbackSymbol?: string,
  defaultCurrencyCode = 'USD',
): string {
  return currencies?.find((currency) => currency.code === currencyCode)?.symbol
    ?? (currencyCode === defaultCurrencyCode ? fallbackSymbol?.trim() || currencyCode : currencyCode)
}
