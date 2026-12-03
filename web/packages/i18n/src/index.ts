import en from '../messages/en.json';
import fa from '../messages/fa.json';
import ps from '../messages/ps.json';
import { createTranslator as createWith, type Locale, type Messages, type Translator } from './core';

export * from './core';

/** All catalogs. Server-only in apps: client components receive message subsets. */
export const catalogs: Record<Locale, Messages> = { en, ps, fa };

export function createTranslator(locale: Locale): Translator {
  return createWith(locale, catalogs[locale], catalogs.en);
}

/** A subset of a locale's messages (by top-level namespace) to hand to client components. */
export function pickMessages<K extends keyof Messages>(locale: Locale, namespaces: readonly K[]): Pick<Messages, K> {
  return Object.fromEntries(namespaces.map((n) => [n, catalogs[locale][n]])) as Pick<Messages, K>;
}
