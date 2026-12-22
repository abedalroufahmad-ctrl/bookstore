import axios from 'axios'
import i18n from '../i18n'

const API_BASE = import.meta.env.VITE_API_URL || '/api/v1'

export const api = axios.create({
  baseURL: API_BASE,
  headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const requestPath = (config.url ?? '').replace(/\?.*$/, '')
  const isAuthAttempt = AUTH_ATTEMPT_PATH.test(requestPath)
  const token = localStorage.getItem('token')
  if (token && !isAuthAttempt) config.headers.Authorization = `Bearer ${token}`
  const lang = (i18n.language || localStorage.getItem('lang') || 'ar').startsWith('ar')
    ? 'ar'
    : 'en'
  config.headers['Accept-Language'] = lang
  config.headers['X-Locale'] = lang
  return config
})

const AUTH_ATTEMPT_PATH = /^\/(customers|employees)\/(login|register)$/

api.interceptors.response.use(
  (r) => r,
  (e) => {
    if (e.response?.status === 401) {
      const requestPath = (e.config?.url ?? '').replace(/\?.*$/, '')
      const isAuthAttempt = AUTH_ATTEMPT_PATH.test(requestPath)
      const hadToken = Boolean(localStorage.getItem('token'))

      // Wrong login credentials also return 401 — show the form error, don't reload the page.
      if (!isAuthAttempt && hadToken) {
        localStorage.removeItem('token')
        localStorage.removeItem('userType')
        window.location.href = '/login'
      }
    }
    return Promise.reject(e)
  }
)

export interface ApiResponse<T = unknown> {
  success: boolean
  message: string
  data: T
}

export interface PaginatedResponse<T> {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
  /** Public catalog: max offset page the API will serve. */
  max_page?: number
  /** Optional seek token for the next page (avoids deep SKIP). */
  next_cursor?: string
}

export const books = {
  list: (params?: Record<string, string | number | boolean>) =>
    api.get<ApiResponse<PaginatedResponse<Book>>>('/books', { params }),
  get: (id: string) => api.get<ApiResponse<Book>>(`/books/${id}`),
}

export const categories = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<Category>>>('/categories', { params }),
  get: (id: string) => api.get<ApiResponse<Category>>(`/categories/${id}`),
}

export const warehousesPublic = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<Warehouse>>>('/warehouses', { params }),
  get: (id: string) => api.get<ApiResponse<Warehouse>>(`/warehouses/${id}`),
}

export const publishersPublic = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<Publisher>>>('/publishers', { params }),
  get: (id: string) => api.get<ApiResponse<Publisher>>(`/publishers/${id}`),
}

export const authors = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<Author>>>('/authors', { params }),
  get: (id: string) => api.get<ApiResponse<Author>>(`/authors/${id}`),
}

/** Public settings (no auth) - for global_discount etc. */
export const settings = {
  get: () => api.get<ApiResponse<Record<string, unknown>>>('/settings'),
}

export interface Advertisement {
  _id: string
  kind: 'book' | 'news' | 'service'
  eyebrow?: string | null
  eyebrow_en?: string | null
  title: string
  title_en?: string | null
  description?: string | null
  description_en?: string | null
  bullets?: string[]
  bullets_en?: string[]
  cta_label?: string | null
  cta_label_en?: string | null
  link_url?: string | null
  book_id?: string | null
  image?: string | null
  is_active: boolean
  sort_order: number
  book?: { _id: string; title: string; cover_image?: string | null; cover_image_thumb?: string | null } | null
}

export type AdvertisementInput = Omit<Advertisement, '_id' | 'book'>

export const advertisements = {
  list: () => api.get<ApiResponse<Advertisement[]>>('/advertisements'),
}

export const auth = {
  customerLogin: (email: string, password: string, rememberMe = false) =>
    api.post<ApiResponse<{ customer: Customer; token: string }>>('/customers/login', {
      email,
      password,
      remember_me: rememberMe,
    }),
  customerRegister: (data: RegisterData) =>
    api.post<ApiResponse<{ customer: Customer; token: string }>>('/customers/register', data),
  employeeLogin: (email: string, password: string) =>
    api.post<ApiResponse<{ employee: Employee; token: string }>>('/employees/login', {
      email,
      password,
    }),
  customerLogout: () => api.post<ApiResponse<null>>('/customers/logout'),
  employeeLogout: () => api.post<ApiResponse<null>>('/employees/logout'),
  customerMe: () => api.get<ApiResponse<Customer>>('/customers/me'),
  updateProfile: (data: CustomerProfileUpdateData) =>
    api.put<ApiResponse<Customer>>('/customers/profile', data),
  employeeMe: () => api.get<ApiResponse<Employee>>('/employees/me'),
}

export const cart = {
  get: (currencyCode = 'USD') => api.get<ApiResponse<{ cart: Cart; items: CartItemDetail[]; total: number | null }>>('/customers/cart', {
    params: { currency_code: currencyCode },
  }),
  addItem: (bookId: string, quantity: number, currencyCode = 'USD') =>
    api.post<ApiResponse<{ cart: Cart; total: number | null }>>('/customers/cart/items', {
      book_id: bookId,
      quantity,
      currency_code: currencyCode,
    }),
  removeItem: (bookId: string, currencyCode = 'USD') =>
    api.delete<ApiResponse<{ cart: Cart; total: number | null }>>(`/customers/cart/items/${bookId}`, {
      params: { currency_code: currencyCode },
    }),
  updateItem: (bookId: string, quantity: number, currencyCode = 'USD') =>
    api.patch<ApiResponse<{ cart: Cart; total: number | null }>>(`/customers/cart/items/${bookId}`, {
      quantity,
      currency_code: currencyCode,
    }),
}

export type PaymentMethodId = string

export const orders = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<Order>>>('/customers/orders', { params }),
  get: (id: string) => api.get<ApiResponse<Order>>(`/customers/orders/${id}`),
  checkout: (
    shippingAddress: ShippingAddress,
    paymentMethod: PaymentMethodId,
    currencyCode = 'USD',
    paymentInfo?: object
  ) =>
    api.post<ApiResponse<{ orders: Order[]; count: number }>>('/customers/orders/checkout', {
      shipping_address: shippingAddress,
      payment_method: paymentMethod,
      currency_code: currencyCode,
      payment_info: paymentInfo,
    }),
  confirmQuote: (id: string) =>
    api.post<ApiResponse<Order>>(`/customers/orders/${id}/confirm-quote`),
  paypalStartQuoted: (orderIds: string[]) =>
    api.post<
      ApiResponse<{
        orders: Order[]
        count: number
        paypal_order_id: string
        approval_url: string
      }>
    >('/customers/orders/paypal/start', { order_ids: orderIds }),
  paypalSimulateSandbox: (id: string) =>
    api.post<ApiResponse<Order>>(`/customers/orders/${id}/paypal/simulate`),
  stripeStart: (id: string) =>
    api.post<ApiResponse<{ checkout_url: string }>>(`/customers/orders/${id}/stripe/start`),
  stripeVerify: (id: string, sessionId: string) =>
    api.post<ApiResponse<Order>>(`/customers/orders/${id}/stripe/verify`, { session_id: sessionId }),
}

export const admin = {
  uploadCover: (file: File) => {
    const formData = new FormData()
    formData.append('cover_image', file)
    return api.post<ApiResponse<{ cover_image: string; cover_image_thumb: string }>>(
      '/admin/upload-cover',
      formData,
      { headers: { 'Content-Type': 'multipart/form-data' } }
    )
  },
  analyzeCover: (file: File) => {
    const formData = new FormData()
    formData.append('cover_image', file)
    return api.post<
      ApiResponse<{
        cover_image: string
        cover_image_thumb: string
        ocr_text?: string | null
        suggested?: {
          title?: string
          isbn?: string
          authors?: string[]
          publish_year?: number
          pages?: number
          description?: string
          publisher?: string
          publishers?: string[]
        }
      }>
    >('/admin/analyze-cover', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
  },
  uploadAuthorPhoto: (file: File) => {
    const formData = new FormData()
    formData.append('photo', file)
    return api.post<ApiResponse<{ photo: string }>>(
      '/admin/upload-author-photo',
      formData,
      { headers: { 'Content-Type': 'multipart/form-data' } }
    )
  },
  books: {
    list: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<Book>>>('/admin/books', { params }),
    get: (id: string) => api.get<ApiResponse<Book>>(`/admin/books/${id}`),
    create: (data: BookFormData) => api.post<ApiResponse<Book>>('/admin/books', data),
    update: (id: string, data: Partial<BookFormData>) =>
      api.put<ApiResponse<Book>>(`/admin/books/${id}`, data),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/books/${id}`),
    bulkDelete: (ids: string[]) =>
      api.post<ApiResponse<{ deleted: number; forbidden: number; missing: number }>>(
        '/admin/books/bulk-delete',
        { ids }
      ),
    import: (file: File, warehouseId: string, skipCover = true) => {
      const form = new FormData()
      form.append('file', file)
      form.append('warehouse_id', warehouseId)
      form.append('skip_cover', skipCover ? '1' : '0')
      return api.post<
        ApiResponse<{ created: number; skipped: number; errors: number; messages: string[] }>
      >('/admin/books/import', form, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    },
  },
  warehouses: {
    list: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<Warehouse>>>('/admin/warehouses', { params }),
    get: (id: string) => api.get<ApiResponse<Warehouse>>(`/admin/warehouses/${id}`),
    create: (data: WarehouseFormData) =>
      api.post<ApiResponse<Warehouse>>('/admin/warehouses', data),
    update: (id: string, data: Partial<WarehouseFormData>) =>
      api.put<ApiResponse<Warehouse>>(`/admin/warehouses/${id}`, data),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/warehouses/${id}`),
  },
  orders: {
    list: (params?: Record<string, string | number | boolean>) =>
      api.get<ApiResponse<PaginatedResponse<Order>>>('/admin/orders', { params }),
    get: (id: string) => api.get<ApiResponse<Order>>(`/admin/orders/${id}`),
    updateStatus: (id: string, status: string) =>
      api.patch<ApiResponse<Order>>(`/admin/orders/${id}/status`, { status }),
    assign: (id: string, employeeId: string) =>
      api.post<ApiResponse<Order>>(`/admin/orders/${id}/assign`, {
        employee_id: employeeId,
      }),
    submitWarehouseQuote: (
      id: string,
      body: { shipping_fee: number; shipping_method?: string; payment_method?: string },
    ) => api.post<ApiResponse<Order>>(`/admin/orders/${id}/warehouse-quote`, body),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/orders/${id}`),
    bulkDelete: (ids: string[]) =>
      api.post<ApiResponse<{ deleted: number; forbidden: number; missing: number }>>(
        '/admin/orders/bulk-delete',
        { ids },
      ),
  },
  employees: {
    list: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<Employee>>>('/admin/employees', { params }),
    create: (data: {
      name: string
      email: string
      password: string
      password_confirmation: string
      role: string
      warehouse_id?: string | null
      warehouse_ids?: string[] | null
      publisher_id?: string | null
    }) => api.post<ApiResponse<Employee>>('/admin/employees', data),
    update: (id: string, data: {
      name?: string
      email?: string
      password?: string
      password_confirmation?: string
      role?: string
      warehouse_id?: string | null
      warehouse_ids?: string[] | null
      publisher_id?: string | null
    }) => api.put<ApiResponse<Employee>>(`/admin/employees/${id}`, data),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/employees/${id}`),
  },
  customers: {
    list: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<Customer>>>('/admin/customers', { params }),
    get: (id: string) => api.get<ApiResponse<Customer>>(`/admin/customers/${id}`),
    update: (id: string, data: {
      name?: string
      email?: string
      phone?: string
      address?: string
      city?: string
      country?: string
      postal_code?: string
      password?: string
      password_confirmation?: string
    }) => api.put<ApiResponse<Customer>>(`/admin/customers/${id}`, data),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/customers/${id}`),
    convertToEmployee: (id: string, data: {
      role: string
      warehouse_id: string
      password?: string
      password_confirmation?: string
    }) => api.post<ApiResponse<Employee>>(`/admin/customers/${id}/convert-to-employee`, data),
  },
  authors: {
    list: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<Author>>>('/admin/authors', { params }),
    get: (id: string) => api.get<ApiResponse<Author>>(`/admin/authors/${id}`),
    create: (data: { name: string; biography?: string; date_of_birth?: string; date_of_death?: string; photo?: string | null }) =>
      api.post<ApiResponse<Author>>('/admin/authors', data),
    update: (id: string, data: { name?: string; biography?: string; date_of_birth?: string; date_of_death?: string; photo?: string | null }) =>
      api.put<ApiResponse<Author>>(`/admin/authors/${id}`, data),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/authors/${id}`),
  },
  categories: {
    list: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<Category>>>('/admin/categories', { params }),
    create: (data: { dewey_code: string; subject_title_en: string; subject_title_ar?: string; subject_number?: string; parent_id?: number | null }) =>
      api.post<ApiResponse<Category>>('/admin/categories', data),
    update: (id: string, data: { dewey_code?: string; subject_title_en?: string; subject_title_ar?: string; subject_number?: string; parent_id?: number | null }) =>
      api.put<ApiResponse<Category>>(`/admin/categories/${id}`, data),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/categories/${id}`),
  },
  publishers: {
    list: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<Publisher>>>('/admin/publishers', { params }),
    get: (id: string) => api.get<ApiResponse<Publisher>>(`/admin/publishers/${id}`),
    create: (data: { name: string; address?: string; phone?: string; email?: string; website?: string }) =>
      api.post<ApiResponse<Publisher>>('/admin/publishers', data),
    update: (id: string, data: { name?: string; address?: string; phone?: string; email?: string; website?: string }) =>
      api.put<ApiResponse<Publisher>>(`/admin/publishers/${id}`, data),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/publishers/${id}`),
    commissionAccount: (id: string, params?: Record<string, string | number>) =>
      api.get<ApiResponse<PublisherCommissionAccountResponse>>(
        `/admin/publishers/${id}/commission-account`,
        { params },
      ),
    orderTotals: (
      id: string,
      params: { period: 'all' | 'day' | 'month' | 'year'; date?: string; page?: number; per_page?: number },
    ) =>
      api.get<ApiResponse<{
        total_sum: number | null
        totals_by_currency: Record<string, number>
        orders: PaginatedResponse<{ total: number; currency_code: string; created_at?: string }>
      }>>(`/admin/publishers/${id}/order-totals`, { params }),
    recordCommissionSettlement: (
      id: string,
      data: { amount: number; currency_code: string; note?: string; reference?: string },
    ) =>
      api.post<ApiResponse<{ entry: PublisherCommissionEntry; account: PublisherCommissionAccount }>>(
        `/admin/publishers/${id}/commission-settlements`,
        data,
      ),
  },
  settings: {
    get: () => api.get<ApiResponse<Record<string, unknown>>>('/admin/settings'),
    update: (data: Record<string, unknown>) => api.put<ApiResponse<null>>('/admin/settings', data),
    orderTotals: (params: {
      period: 'day' | 'month' | 'year'
      date: string
      publisher_id?: string
      page?: number
      per_page?: number
    }) =>
      api.get<ApiResponse<{
        publishers: { id: string; name: string }[]
        total_sum: number | null
        commission_sum: number | null
        totals_by_currency: Record<string, { total: number; commission: number }>
        orders: PaginatedResponse<{ total: number; commission: number; currency_code: string; publisher_name: string }>
      }>>('/admin/settings/order-totals', { params }),
  },
  countries: {
    list: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<Country>>>('/admin/countries', { params }),
    get: (id: string) => api.get<ApiResponse<Country>>(`/admin/countries/${id}`),
    create: (data: CountryFormData) => api.post<ApiResponse<Country>>('/admin/countries', data),
    update: (id: string, data: CountryFormData) =>
      api.put<ApiResponse<Country>>(`/admin/countries/${id}`, data),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/countries/${id}`),
    syncFromNetwork: (dryRun?: boolean) =>
      api.post<ApiResponse<{ message: string; output: string }>>('/admin/countries/sync-from-network', null, {
        params: dryRun ? { dry_run: 1 } : undefined,
      }),
    syncCitiesFromDataset: (opts?: { dry_run?: boolean; limit?: number }) =>
      api.post<ApiResponse<{ message: string; output: string }>>(
        '/admin/countries/sync-cities-from-dataset',
        null,
        { params: opts },
      ),
  },
  pos: {
    books: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<Book>>>('/admin/pos/books', { params }),
    createInvoice: (data: { items: { book_id: string; quantity: number }[]; warehouse_id: string; customer_name?: string }) =>
      api.post<ApiResponse<PosInvoice>>('/admin/pos/invoices', data),
    invoices: (params?: Record<string, string | number>) =>
      api.get<ApiResponse<PaginatedResponse<PosInvoice>>>('/admin/pos/invoices', { params }),
    getInvoice: (id: string) => api.get<ApiResponse<PosInvoice>>(`/admin/pos/invoices/${id}`),
    reports: (params?: { type: string; warehouse_id?: string; timezone?: string }) => {
      const query: Record<string, string> = {}
      if (params?.type) query.type = params.type
      if (params?.warehouse_id) query.warehouse_id = params.warehouse_id
      if (params?.timezone) query.timezone = params.timezone
      return api.get<ApiResponse<PosReportResponse>>('/admin/pos/reports', { params: query })
    },
  },
  advertisements: {
    list: () => api.get<ApiResponse<Advertisement[]>>('/admin/advertisements'),
    create: (data: AdvertisementInput) =>
      api.post<ApiResponse<Advertisement>>('/admin/advertisements', data),
    update: (id: string, data: AdvertisementInput) =>
      api.put<ApiResponse<Advertisement>>(`/admin/advertisements/${id}`, data),
    reorder: (ids: string[]) =>
      api.put<ApiResponse<null>>('/admin/advertisements/order', { ids }),
    delete: (id: string) => api.delete<ApiResponse<null>>(`/admin/advertisements/${id}`),
    uploadImage: (file: File) => {
      const form = new FormData()
      form.append('image', file)
      return api.post<ApiResponse<{ image: string }>>('/admin/advertisements/image', form, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    },
  },
}

export interface Book {
  _id: string
  title: string
  price: number
  prices?: Record<string, number>
  stock_quantity: number
  isbn?: string
  author_ids?: string[]
  category_id?: string
  category?: Category
  authors?: Author[]
  warehouse_id?: string
  warehouse?: Warehouse
  description?: string
  pages?: number
  publish_year?: number
  publisher_id?: string
  publisher_ids?: string[]
  publisher?: Publisher
  publishers?: Publisher[]
  size?: string
  weight?: number
  cover_image?: string
  cover_image_thumb?: string
  edition_number?: number
  discount_percent?: number
  binding_type?: string
  paper_type?: string
  condition?: 'new' | 'used'
  is_visible?: boolean
  is_sold?: boolean
}

export interface Warehouse {
  _id: string
  name: string
  address?: string
  country?: string
  city?: string
  phone?: string
  email?: string
  publisher_id?: string
  publisher?: Publisher
  manager_id?: string | null
  manager?: Employee | null
  employees?: Employee[]
}

export interface PosInvoiceItem {
  book_title?: string
  book_id?: string
  quantity?: number
  price?: number
  weight?: number | null
}

export interface PosInvoice {
  _id?: string
  id?: string
  created_at?: string
  customer_name?: string | null
  warehouse_id?: string
  warehouse?: Warehouse
  items?: PosInvoiceItem[]
  books_subtotal?: number
  shipping_fee?: number
  total?: number
  currency_code?: string
}

export interface PosReportBucket {
  period?: string
  total: number | null
  totals_by_currency?: Record<string, number>
  count: number
}

export interface PosReportResponse {
  summary?: {
    today?: PosReportBucket
    month?: PosReportBucket
    year?: PosReportBucket
    all?: PosReportBucket
  }
  periods?: PosReportBucket[]
}

export interface WarehouseFormData {
  name: string
  address: string
  country: string
  city: string
  phone?: string
  email: string
  publisher_id: string
  manager_id?: string | null
  employee_ids?: string[]
}

export interface CountryCity {
  id?: string
  name: string
}

export interface Country {
  _id: string
  name: string
  code?: string
  currency_code: string
  currency_name?: string
  cities?: CountryCity[]
}

export interface CountryFormData {
  name: string
  code: string
  currency_code: string
  currency_name: string
  cities: CountryCity[]
}

export interface BookFormData {
  title: string
  author_ids: string[]
  category_id: string
  warehouse_id: string
  warehouse_ids?: string[]
  price: number
  prices?: Record<string, number>
  isbn: string
  stock_quantity: number
  description?: string
  pages?: number
  publish_year?: number
  publisher_id?: string
  publisher_ids?: string[]
  cover_image?: string
  cover_image_thumb?: string
  size?: string
  weight?: number
  edition_number?: number
  discount_percent?: number
  condition?: 'new' | 'used'
  is_visible?: boolean
  is_sold?: boolean
}

export interface Category {
  _id: string
  id?: number | string
  parent_id?: number | null
  dewey_code: string
  subject_title_en: string
  subject_title_ar?: string
  subject_number?: string | null
  books_count?: number
  parent?: Category | null
}

export interface Publisher {
  _id: string
  name: string
  address?: string
  phone?: string
  email?: string
  website?: string
  public_settings?: {
    currency_symbol?: string
    default_currency_code?: string
    currencies?: CurrencyOption[]
  }
  warehouses_count?: number
  warehouses?: Warehouse[]
}

export interface CurrencyOption {
  code: string
  name: string
  symbol: string
}

export interface PublisherCommissionAccount {
  publisher_id: string
  commission_owed: number
  commission_accrued_total: number
  commission_paid_total: number
  platform_commission_percent: number
  currency_balances?: Record<string, {
    commission_owed: number
    commission_accrued_total: number
    commission_paid_total: number
  }>
}

export interface PublisherCommissionEntry {
  _id: string
  publisher_id: string
  order_id?: string | null
  type: 'sale_accrual' | 'settlement' | string
  amount: number
  currency_code?: string
  note?: string | null
  reference?: string | null
  created_by?: string | null
  created_at?: string
}

export interface PublisherCommissionAccountResponse {
  account: PublisherCommissionAccount
  ledger: PaginatedResponse<PublisherCommissionEntry>
}

export interface Author {
  _id: string
  name: string
  biography?: string
  date_of_birth?: string
  date_of_death?: string
  photo?: string
  books_count?: number
  books?: Book[]
}

export interface Customer {
  _id: string
  name: string
  email: string
  address?: string
  city?: string
  country?: string
  postal_code?: string
  phone?: string
}

export interface Employee {
  _id: string
  name: string
  email: string
  role: string
  warehouse_id?: string
  warehouse_ids?: string[]
  publisher_id?: string
  warehouse?: Warehouse
  publisher?: Publisher
}

export interface Cart {
  _id: string
  items: { book_id: string; quantity: number; price: number; currency_code?: string }[]
}

export interface CartItemDetail {
  book_id: string
  quantity: number
  price: number | null
  subtotal: number | null
  currency_code: string
  currency_symbol?: string
  currency_available: boolean
  book?: {
    id: string
    title: string
    price: number
    prices?: Record<string, number>
    discount_percent?: number
    warehouse?: { id?: string; name?: string; currency_code?: string; currency_symbol?: string } | null
    publisher?: { id?: string; name?: string; settings?: Publisher['public_settings'] } | null
  }
}

export interface Order {
  _id: string
  status: string
  total: number
  currency_code?: string
  books_subtotal?: number
  shipping_fee?: number
  shipping_method?: string | null
  items: { book_id: string; quantity: number; price: number; currency_code?: string; book_title?: string }[]
  shipping_address?: { address?: string; city?: string; country?: string; postal_code?: string }
  customer?: Customer
  employee?: Employee
  customer_id?: string
  employee_id?: string
  warehouse_id?: string
  warehouse?: {
    _id: string
    name: string
    publisher?: {
      _id: string
      name: string
    }
  }
  created_at?: string
  payment_method?: string
  payment_status?: string
  platform_commission_percent?: number
  platform_commission_amount?: number
  publisher_payout_amount?: number
  payout_paypal_email?: string
}

export interface RegisterData {
  name: string
  email: string
  password: string
  password_confirmation: string
  address?: string
  city?: string
  country?: string
}

export interface CustomerProfileUpdateData {
  name?: string
  email?: string
  password?: string
  password_confirmation?: string
  address?: string | null
  city?: string | null
  country?: string | null
  postal_code?: string | null
  phone?: string | null
}

export interface ShippingAddress {
  address: string
  city: string
  country: string
  postal_code?: string
}
