'use client';

import { boundaryMessages } from '@tolbazar/i18n/boundary';
import { buttonClass } from '@tolbazar/ui';
import { useParams } from 'next/navigation';

export default function Error({ reset }: { error: Error; reset: () => void }) {
  const { locale } = useParams<{ locale: string }>();
  const s = boundaryMessages[locale === 'fa' || locale === 'en' ? locale : 'ps'];
  return (
    <div role="alert" className="flex flex-col items-center gap-3 rounded-lg border border-danger bg-surface px-6 py-8 text-center">
      <p className="text-lg font-bold">{s.title}</p>
      <p className="text-sm text-text-muted-strong">{s.hint}</p>
      <button type="button" className={buttonClass('secondary')} onClick={reset}>
        {s.retry}
      </button>
    </div>
  );
}
