import type { ReactNode } from 'react';
import { Shell } from '@/components/Shell';
import { currentStaff } from '@/lib/api';
import { routeT } from '@/lib/locale';

export default async function StaffLayout({ children, params }: { children: ReactNode; params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const me = await currentStaff(locale);
  return (
    <Shell locale={locale} t={t} me={me}>
      {children}
    </Shell>
  );
}
