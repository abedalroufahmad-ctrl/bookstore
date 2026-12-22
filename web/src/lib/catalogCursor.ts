import type { QueryClient } from '@tanstack/react-query'

type CachedCatalogPage = {
  data?: {
    next_cursor?: string
  }
}

/**
 * Cursor returned with the previous catalog page. Sending it on the next
 * sequential page lets Mongo seek instead of skipping documents.
 * A direct jump, or a page that was opened cold, keeps offset paging.
 */
export function cursorForNextCatalogPage(
  queryClient: QueryClient,
  previousPageQueryKey: readonly unknown[],
): string | undefined {
  const cached = queryClient.getQueryData<CachedCatalogPage>(previousPageQueryKey)
  const token = cached?.data?.next_cursor
  return typeof token === 'string' && token !== '' ? token : undefined
}
