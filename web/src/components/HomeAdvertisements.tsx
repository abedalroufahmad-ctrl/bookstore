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

function destination(ad: Advertisement) {
  const custom = (ad.link_url || '').trim()
  if (custom) return custom
  if (ad.kind === 'book' && ad.book_id) return `/books/${ad.book_id}`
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

  return (
    <div className="home-promos">
      {items.map((ad) => {
        const title = pick(i18n.language, ad.title, ad.title_en)
        const eyebrow = pick(i18n.language, ad.eyebrow, ad.eyebrow_en)
        const description = pick(i18n.language, ad.description, ad.description_en)
        const cta = pick(i18n.language, ad.cta_label, ad.cta_label_en) || (i18n.language.startsWith('en') ? 'View' : 'عرض')
        const href = destination(ad)
        const cover = resolveCoverUrl(ad.image || ad.book?.cover_image || ad.book?.cover_image_thumb || '')
        const external = /^https?:\/\//i.test(href)
        const action = href
          ? external
            ? <a className="promo-cta" href={href} target="_blank" rel="noreferrer">{cta}</a>
            : <Link className="promo-cta" to={href}>{cta}</Link>
          : null

        return (
          <section key={ad._id} className={`promo-band promo-band--${ad.kind}`}>
            <div className="promo-copy">
              {eyebrow && <p className="promo-kicker">{eyebrow}</p>}
              <h2>{title}</h2>
              {description && <p className="promo-lead">{description}</p>}
              {lines(i18n.language, ad).length > 0 && (
                <ul>
                  {lines(i18n.language, ad).map((line) => (
                    <li key={line}>{line}</li>
                  ))}
                </ul>
              )}
              {action}
            </div>
            <div className="promo-stage" aria-hidden={!cover}>
              {cover ? <img src={cover} alt="" /> : <div className="promo-stage-fallback">{title}</div>}
            </div>
          </section>
        )
      })}
    </div>
  )
}
