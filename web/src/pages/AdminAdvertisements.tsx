import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { admin, type Advertisement, type AdvertisementInput } from '../lib/api'
import { useAuth } from '../contexts/authContextCore'
import { Navigate } from 'react-router-dom'

const emptyForm = (): AdvertisementInput => ({
  kind: 'book',
  eyebrow: '',
  eyebrow_en: '',
  title: '',
  title_en: '',
  description: '',
  description_en: '',
  bullets: [],
  bullets_en: [],
  cta_label: '',
  cta_label_en: '',
  link_url: '',
  book_id: '',
  image: '',
  is_active: true,
  sort_order: 0,
})

function linesToText(lines?: string[]) {
  return (lines ?? []).join('\n')
}

function textToLines(value: string) {
  return value.split('\n').map((line) => line.trim()).filter(Boolean)
}

export function AdminAdvertisements() {
  const { t } = useTranslation()
  const { user, userType } = useAuth()
  const role = userType === 'employee' ? (user as { role?: string } | null)?.role : undefined
  const queryClient = useQueryClient()
  const [editingId, setEditingId] = useState<string | null>(null)
  const [form, setForm] = useState<AdvertisementInput>(emptyForm)
  const [bullets, setBullets] = useState('')
  const [bulletsEn, setBulletsEn] = useState('')
  const [bookQuery, setBookQuery] = useState('')
  const [message, setMessage] = useState('')
  const [error, setError] = useState('')

  const { data, isLoading } = useQuery({
    queryKey: ['admin-advertisements'],
    queryFn: async () => (await admin.advertisements.list()).data.data,
    enabled: role === 'manager',
  })

  const { data: bookMatches } = useQuery({
    queryKey: ['ad-book-search', bookQuery],
    queryFn: async () => (await admin.books.list({ search: bookQuery, per_page: 8 })).data.data,
    enabled: role === 'manager' && form.kind === 'book' && bookQuery.trim().length >= 2,
  })

  const save = useMutation({
    mutationFn: async () => {
      const payload: AdvertisementInput = {
        ...form,
        book_id: form.kind === 'book' ? form.book_id || null : null,
        bullets: textToLines(bullets),
        bullets_en: textToLines(bulletsEn),
        link_url: form.link_url || null,
        image: form.image || null,
      }
      if (editingId) return admin.advertisements.update(editingId, payload)
      return admin.advertisements.create(payload)
    },
    onSuccess: async () => {
      setMessage(t('admin.ads.saved'))
      setError('')
      setEditingId(null)
      setForm(emptyForm())
      setBullets('')
      setBulletsEn('')
      setBookQuery('')
      await queryClient.invalidateQueries({ queryKey: ['admin-advertisements'] })
      await queryClient.invalidateQueries({ queryKey: ['advertisements'] })
    },
    onError: (err: { response?: { data?: { message?: string } } }) => {
      setError(err.response?.data?.message || t('admin.ads.saveFailed'))
      setMessage('')
    },
  })

  const remove = useMutation({
    mutationFn: (id: string) => admin.advertisements.delete(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['admin-advertisements'] })
      await queryClient.invalidateQueries({ queryKey: ['advertisements'] })
    },
  })

  const reorder = useMutation({
    mutationFn: (ids: string[]) => admin.advertisements.reorder(ids),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['admin-advertisements'] })
      await queryClient.invalidateQueries({ queryKey: ['advertisements'] })
    },
    onError: (err: { response?: { data?: { message?: string } } }) => {
      setError(err.response?.data?.message || t('admin.ads.saveFailed'))
    },
  })

  if (role !== 'manager') return <Navigate to="/admin" replace />

  const items = Array.isArray(data) ? data : []
  const books = Array.isArray(bookMatches)
    ? bookMatches
    : Array.isArray(bookMatches?.data)
      ? bookMatches.data
      : []

  const startEdit = (ad: Advertisement) => {
    setEditingId(ad._id)
    setForm({
      kind: ad.kind,
      eyebrow: ad.eyebrow ?? '',
      eyebrow_en: ad.eyebrow_en ?? '',
      title: ad.title,
      title_en: ad.title_en ?? '',
      description: ad.description ?? '',
      description_en: ad.description_en ?? '',
      bullets: ad.bullets ?? [],
      bullets_en: ad.bullets_en ?? [],
      cta_label: ad.cta_label ?? '',
      cta_label_en: ad.cta_label_en ?? '',
      link_url: ad.link_url ?? '',
      book_id: ad.book_id ?? '',
      image: ad.image ?? '',
      is_active: ad.is_active,
      sort_order: ad.sort_order,
    })
    setBullets(linesToText(ad.bullets))
    setBulletsEn(linesToText(ad.bullets_en))
    setBookQuery(ad.book?.title ?? '')
    setMessage('')
    setError('')
  }

  const field = (key: keyof AdvertisementInput, label: string) => (
    <label className="block text-sm">
      <span className="mb-1 block text-slate-600">{label}</span>
      <input
        className="w-full rounded-lg border border-slate-300 px-3 py-2"
        value={String(form[key] ?? '')}
        onChange={(event) => setForm((current) => ({ ...current, [key]: event.target.value }))}
      />
    </label>
  )

  return (
    <div className="space-y-8">
      <div>
        <h1 className="text-2xl font-bold text-slate-900">{t('admin.ads.title')}</h1>
        <p className="mt-1 text-sm text-slate-500">{t('admin.ads.hint')}</p>
      </div>

      <form
        className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
        onSubmit={(event) => {
          event.preventDefault()
          save.mutate()
        }}
      >
        <div className="grid gap-4 md:grid-cols-2">
          <label className="block text-sm">
            <span className="mb-1 block text-slate-600">{t('admin.ads.kind')}</span>
            <select
              className="w-full rounded-lg border border-slate-300 px-3 py-2"
              value={form.kind}
              onChange={(event) => setForm((current) => ({ ...current, kind: event.target.value as AdvertisementInput['kind'] }))}
            >
              <option value="book">{t('admin.ads.kindBook')}</option>
              <option value="news">{t('admin.ads.kindNews')}</option>
              <option value="service">{t('admin.ads.kindService')}</option>
            </select>
          </label>
          <label className="block text-sm">
            <span className="mb-1 block text-slate-600">{t('admin.ads.sort')}</span>
            <input
              type="number"
              min={0}
              className="w-full rounded-lg border border-slate-300 px-3 py-2"
              value={form.sort_order}
              onChange={(event) => setForm((current) => ({ ...current, sort_order: Number(event.target.value) || 0 }))}
            />
          </label>
        </div>

        {form.kind === 'book' && (
          <div className="space-y-2">
            <label className="block text-sm">
              <span className="mb-1 block text-slate-600">{t('admin.ads.book')}</span>
              <input
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
                value={bookQuery}
                placeholder={t('admin.ads.bookSearch')}
                onChange={(event) => setBookQuery(event.target.value)}
              />
            </label>
            {books.length > 0 && (
              <ul className="rounded-lg border border-slate-200">
                {books.map((book) => (
                  <li key={book._id}>
                    <button
                      type="button"
                      className="w-full px-3 py-2 text-start text-sm hover:bg-slate-100"
                      onClick={() => {
                        setForm((current) => ({ ...current, book_id: book._id, title: current.title || book.title }))
                        setBookQuery(book.title)
                      }}
                    >
                      {book.title}
                    </button>
                  </li>
                ))}
              </ul>
            )}
            {form.book_id && <p className="text-xs text-slate-500">{t('admin.ads.selectedBook')}: {form.book_id}</p>}
          </div>
        )}

        <div className="grid gap-4 md:grid-cols-2">
          {field('eyebrow', t('admin.ads.eyebrow'))}
          {field('eyebrow_en', t('admin.ads.eyebrowEn'))}
          {field('title', t('admin.ads.adTitle'))}
          {field('title_en', t('admin.ads.adTitleEn'))}
          {field('cta_label', t('admin.ads.cta'))}
          {field('cta_label_en', t('admin.ads.ctaEn'))}
        </div>
        <label className="block text-sm">
          <span className="mb-1 block text-slate-600">{t('admin.ads.description')}</span>
          <textarea
            className="w-full rounded-lg border border-slate-300 px-3 py-2"
            rows={3}
            value={form.description ?? ''}
            onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))}
          />
        </label>
        <label className="block text-sm">
          <span className="mb-1 block text-slate-600">{t('admin.ads.descriptionEn')}</span>
          <textarea
            className="w-full rounded-lg border border-slate-300 px-3 py-2"
            rows={3}
            value={form.description_en ?? ''}
            onChange={(event) => setForm((current) => ({ ...current, description_en: event.target.value }))}
          />
        </label>
        <div className="grid gap-4 md:grid-cols-2">
          <label className="block text-sm">
            <span className="mb-1 block text-slate-600">{t('admin.ads.bullets')}</span>
            <textarea className="w-full rounded-lg border border-slate-300 px-3 py-2" rows={4} value={bullets} onChange={(event) => setBullets(event.target.value)} />
          </label>
          <label className="block text-sm">
            <span className="mb-1 block text-slate-600">{t('admin.ads.bulletsEn')}</span>
            <textarea className="w-full rounded-lg border border-slate-300 px-3 py-2" rows={4} value={bulletsEn} onChange={(event) => setBulletsEn(event.target.value)} />
          </label>
        </div>
        {field('link_url', t('admin.ads.link'))}
        <label className="block text-sm">
          <span className="mb-1 block text-slate-600">{t('admin.ads.image')}</span>
          <input
            type="file"
            accept="image/*"
            onChange={async (event) => {
              const file = event.target.files?.[0]
              if (!file) return
              const response = await admin.advertisements.uploadImage(file)
              setForm((current) => ({ ...current, image: response.data.data.image }))
            }}
          />
          {form.image && <img src={form.image} alt="" className="mt-3 h-28 rounded-lg object-cover" />}
        </label>
        <label className="flex items-center gap-2 text-sm">
          <input
            type="checkbox"
            checked={form.is_active}
            onChange={(event) => setForm((current) => ({ ...current, is_active: event.target.checked }))}
          />
          {t('admin.ads.active')}
        </label>
        {message && <p className="text-sm text-emerald-700">{message}</p>}
        {error && <p className="text-sm text-red-600">{error}</p>}
        <div className="flex gap-3">
          <button type="submit" className="header-cta" disabled={save.isPending}>
            {editingId ? t('common.save') : t('admin.ads.create')}
          </button>
          {editingId && (
            <button
              type="button"
              className="rounded-lg border border-slate-300 px-4 py-2 text-sm"
              onClick={() => {
                setEditingId(null)
                setForm(emptyForm())
                setBullets('')
                setBulletsEn('')
              }}
            >
              {t('common.cancel', 'Cancel')}
            </button>
          )}
        </div>
      </form>

      <div className="space-y-3">
        {isLoading && <p className="text-sm text-slate-500">{t('common.loading')}</p>}
        {items.map((ad, index) => (
          <article key={ad._id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
            <div>
              <p className="text-xs uppercase tracking-wide text-slate-500">{t(`admin.ads.kind${ad.kind === 'book' ? 'Book' : ad.kind === 'news' ? 'News' : 'Service'}`)}</p>
              <h2 className="font-semibold text-slate-900">{ad.title}</h2>
              <p className="text-sm text-slate-500">{ad.is_active ? t('admin.ads.active') : t('admin.ads.hidden')}</p>
            </div>
            <div className="flex gap-2">
              <button
                type="button"
                className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm disabled:opacity-40"
                disabled={index === 0 || reorder.isPending}
                onClick={() => {
                  const next = [...items]
                  const [item] = next.splice(index, 1)
                  next.splice(index - 1, 0, item)
                  reorder.mutate(next.map((entry) => entry._id))
                }}
              >
                {t('admin.ads.moveUp')}
              </button>
              <button
                type="button"
                className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm disabled:opacity-40"
                disabled={index === items.length - 1 || reorder.isPending}
                onClick={() => {
                  const next = [...items]
                  const [item] = next.splice(index, 1)
                  next.splice(index + 1, 0, item)
                  reorder.mutate(next.map((entry) => entry._id))
                }}
              >
                {t('admin.ads.moveDown')}
              </button>
              <button type="button" className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" onClick={() => startEdit(ad)}>{t('common.edit', 'Edit')}</button>
              <button type="button" className="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700" onClick={() => remove.mutate(ad._id)}>{t('common.delete', 'Delete')}</button>
            </div>
          </article>
        ))}
        {!isLoading && items.length === 0 && <p className="text-sm text-slate-500">{t('admin.ads.empty')}</p>}
      </div>
    </div>
  )
}
