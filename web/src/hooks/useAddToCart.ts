import axios from 'axios'
import { useMutation, useQueryClient, useQuery } from '@tanstack/react-query'
import { cart } from '../lib/api'
import { useAuth } from '../contexts/authContextCore'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { useCurrencyPreference } from './useCurrencyPreference'

export function useAddToCart() {
  const { userType } = useAuth()
  const queryClient = useQueryClient()
  const navigate = useNavigate()
  const { t } = useTranslation()
  const { currencyCode } = useCurrencyPreference()

  const addToCartMutation = useMutation({
    mutationFn: ({ bookId, itemCurrency }: { bookId: string; itemCurrency?: string }) =>
      cart.addItem(bookId, 1, itemCurrency ?? currencyCode),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['cart'] }),
  })

  const { data: cartData } = useQuery({
    queryKey: ['cart', currencyCode],
    queryFn: async () => {
      const res = await cart.get(currencyCode)
      return res.data
    },
    enabled: userType === 'customer',
  })

  const cartBookIds = (cartData?.data?.items ?? []).map((item: { book_id: string }) => item.book_id)

  const handleAddToCart = userType === 'employee' ? undefined : (bookId: string, itemCurrency?: string) => {
    if (userType !== 'customer') {
      navigate('/login')
      return
    }
    addToCartMutation.mutate({ bookId, itemCurrency }, {
      onError: (err: unknown) => {
        if (axios.isAxiosError(err) && err.response?.status === 401) {
          navigate('/login')
          return
        }
        const message = axios.isAxiosError<{ message?: string }>(err)
          ? err.response?.data?.message ?? t('common.error')
          : t('common.error')
        alert(message)
      },
    })
  }

  return {
    handleAddToCart,
    isAddingToCart: (bookId: string) =>
      addToCartMutation.isPending && addToCartMutation.variables?.bookId === bookId,
    isInCart: (bookId: string) => cartBookIds.includes(bookId),
  }
}
