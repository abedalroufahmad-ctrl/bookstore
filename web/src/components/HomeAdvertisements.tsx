import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { advertisements, type Advertisement } from '../lib/api'
import { resolveCoverUrl } from '../lib/utils'

function pick(language: string, primary?: string | null, english?: string | null) {
  if (language.startsWith('en')) return (english || primary || '').trim()
  return (primary || english || '').trim()
}

function lines(language: string, ad: Advertisement) {
  const source = language.startsWith('en') ? ad.bullets_en : ad.bullets
  const fallback = language.startsWith('en') ? ad.bullets : ad.bullets_en
  const chosen = (source && source.length > 0 ? source : fallback) ?? []
  return chosen.map((line) => line.trim()).filter(Boolean)
}

function safeDestination(raw: string): string {
  const value = raw.trim()
  if (value === '') return ''
  if (value.startsWith('/') && !value.startsWith('//') && !value.includes('\\')) return value
  try {
    const url = new URL(value)
    if (url.protocol === 'https:' || url.protocol === 'http:') return url.href
  } catch {
    return ''
  }
  return ''
}

function destination(ad: Advertisement): string {
  const custom = safeDestination(ad.link_url ?? '')
  if (custom !== '') return custom
  if (ad.kind === 'book' && ad.book_id != null && ad.book_id !== '') return `/books/${ad.book_id}`
  return ''
}

export function HomeAdvertisements() {
  const { i18n } = useTranslation()
  const { data } = useQuery({
    queryKey: ['advertisements'],
    queryFn: async () => (await advertisements.list()).data.data,
    staleTime: 60_000,
  })

  const items = Array.isArray(data) ? data : []
  if (items.length === 0) return null
  const english = i18n.language.startsWith('en')
  const kindName = (kind: Advertisement['kind']) =>
    kind === 'book' ? (english ? 'Book' : 'كتاب')
      : kind === 'news' ? (english ? 'News' : 'خبر')
        : (english ? 'Service' : 'خدمة')

  return (
    <div className="product-rows">
      {items.map((ad, index) => {
        const title = pick(i18n.language, ad.title, ad.title_en)
        const eyebrow = pick(i18n.language, ad.eyebrow, ad.eyebrow_en)
        const description = pick(i18n.language, ad.description, ad.description_en)
        const cta = pick(i18n.language, ad.cta_label, ad.cta_label_en) || (english ? 'View' : 'عرض')
        const href = destination(ad)
        const cover = resolveCoverUrl(ad.image || ad.book?.cover_image || ad.book?.cover_image_thumb || '')
        const external = /^https?:\/\//i.test(href)
        const arrow = english ? '→' : '←'
        const action = href
          ? external
            ? <a className="product-row__cta" href={href} target="_blank" rel="noreferrer">{cta} <span aria-hidden>{arrow}</span></a>
            : <Link className="product-row__cta" to={href}>{cta} <span aria-hidden>{arrow}</span></Link>
          : null

        return (
          <article key={ad._id} className={`product-row product-row--${ad.kind}${index % 2 === 1 ? ' product-row--flip' : ''}`}>
            <div className="product-row__content">
              <div className="product-row__header">
                <div className="product-row__name-block">
                  <h3 className="product-row__name">{kindName(ad.kind)}</h3>
                  {eyebrow && <span className="product-row__en-name">{eyebrow}</span>}
                </div>
              </div>
              <p className="product-row__pitch">{title}</p>
              {description && <p className="product-row__desc">{description}</p>}
              {lines(i18n.language, ad).length > 0 && (
                <ul className="product-row__features">
                  {lines(i18n.language, ad).map((line) => (
                    <li key={line}>{line}</li>
                  ))}
                </ul>
              )}
              {action}
            </div>
            <div className="product-row__visual">
              {cover ? <img src={cover} alt="" /> : <div className="product-row__fallback">{title}</div>}
            </div>
          </article>
        )
      })}
    </div>
  )
}
