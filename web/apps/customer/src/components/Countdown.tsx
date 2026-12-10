'use client';

import { createTranslator, formatDate, formatNumber, type Locale, type Messages } from '@tolbazar/i18n/core';
import { useEffect, useState } from 'react';
import { timeLeft } from '@/lib/auctions';

/**
 * "Ends in 2 h 14 min" for live auctions (or "Starts in …" for scheduled ones), ticking every
 * second. The first render shows the end date, so server and browser output match.
 */
export function Countdown({
  locale,
  target,
  mode,
  messages,
  onEnd,
  className,
}: {
  locale: Locale;
  target: string;
  mode: 'ends' | 'starts';
  messages: Pick<Messages, 'auctions'>;
  onEnd?: () => void;
  className?: string;
}) {
  const t = createTranslator(locale, messages);
  const [now, setNow] = useState<number | null>(null);
  useEffect(() => {
    setNow(Date.now());
    const id = window.setInterval(() => setNow(Date.now()), 1000);
    return () => window.clearInterval(id);
  }, []);
  const left = now === null ? undefined : timeLeft(target, now);
  useEffect(() => {
    if (left === null) onEnd?.();
  }, [left === null]); // eslint-disable-line react-hooks/exhaustive-deps

  const n = (v: number) => formatNumber(v, locale);
  let text: string;
  if (left === undefined) {
    text = t('auctions.endsAt', { date: formatDate(target, locale, { dateStyle: 'medium', timeStyle: 'short' }) });
  } else if (left === null) {
    text = t('auctions.endingNow');
  } else {
    const time =
      left.kind === 'days'
        ? t('auctions.time.days', { days: n(left.days), hours: n(left.hours) })
        : left.kind === 'hours'
          ? t('auctions.time.hours', { hours: n(left.hours), minutes: n(left.minutes) })
          : t('auctions.time.minutes', { minutes: n(left.minutes), seconds: n(left.seconds) });
    text = t(mode === 'ends' ? 'auctions.endsIn' : 'auctions.startsIn', { time });
  }
  const urgent = left && left.kind === 'minutes' && mode === 'ends';
  return (
    <time dateTime={target} className={`${className ?? ''} ${urgent ? 'font-bold text-danger' : ''}`}>
      {text}
    </time>
  );
}
