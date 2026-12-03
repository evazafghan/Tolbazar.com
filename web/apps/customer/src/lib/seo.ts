import { localeTags, locales } from '@tolbazar/i18n';

/** Canonical URL plus hreflang alternates for the same page in every locale. */
export function alternates(locale: string, path: string) {
  return {
    canonical: `/${locale}${path}`,
    languages: {
      ...Object.fromEntries(locales.map((l) => [localeTags[l], `/${l}${path}`])),
      'x-default': `/ps${path}`,
    },
  };
}
