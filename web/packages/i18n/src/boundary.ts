/**
 * The few strings the client-side error boundary needs, for every locale, without bundling
 * the full catalogs. test/i18n.test.ts keeps these identical to messages/*.json.
 */
export const boundaryMessages = {
  ps: { title: 'یوه ستونزه رامنځته شوه', hint: 'مهرباني وکړئ لږ وروسته بیا هڅه وکړئ.', retry: 'بیا هڅه وکړئ' },
  fa: { title: 'مشکلی پیش آمد', hint: 'لطفاً کمی بعد دوباره تلاش کنید.', retry: 'دوباره تلاش کنید' },
  en: { title: 'Something went wrong', hint: 'Please try again in a moment.', retry: 'Try again' },
} as const;
