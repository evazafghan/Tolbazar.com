import { ApiError } from '@tolbazar/api-client';
import { buttonClass } from '@tolbazar/ui';
import { ActionForm } from '@/components/ActionForm';
import { Card, Empty, Ltr, PageHeader, Status, Table, inputClass, td } from '@/components/ui';
import { walletAction } from '@/lib/actions';
import { can, currentStaff, load } from '@/lib/api';
import { dateTime, num } from '@/lib/format';
import { label, problemMessage, routeT } from '@/lib/locale';

interface Wallet {
  customer: string;
  wallet: {
    available: number;
    pending: number;
    total_earned: number;
    total_redeemed: number;
    total_expired: number;
    frozen: boolean;
    frozen_reason: string | null;
  };
  transactions: { uuid: string; type: string; stars: number; status: string; note: string | null; created_at: string }[];
}

const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

/** One customer's Stars wallet (loyalty points, not ratings): balances, recent movements, freeze / unfreeze. */
export default async function WalletPage({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string }>;
  searchParams: Promise<Record<string, string | undefined>>;
}) {
  const { locale, t } = await routeT(params);
  const me = await currentStaff(locale);
  if (!can(me.permissions, 'stars.manage')) return <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
  const customer = (await searchParams).customer?.trim().slice(0, 36) ?? '';
  let wallet: Wallet | null = null;
  let error: string | null = null;
  if (customer) {
    if (!UUID.test(customer)) error = problemMessage(t, 'VALIDATION_FAILED');
    else {
      try {
        wallet = (await load(locale, (api) => api.get<{ data: Wallet }>(`/admin/stars/wallets/${customer}`))).data;
      } catch (e) {
        if (!(e instanceof ApiError && e.status === 404)) throw e;
        error = t('admin.wallet.notFound');
      }
    }
  }
  const labels = {
    confirm: t('admin.action.confirm'),
    cancel: t('admin.action.cancelDialog'),
    optional: t('admin.field.optional'),
    done: t('admin.area.done'),
  };
  const figures: [string, number][] = wallet
    ? [
        [t('admin.wallet.available'), wallet.wallet.available],
        [t('admin.wallet.pending'), wallet.wallet.pending],
        [t('admin.wallet.earned'), wallet.wallet.total_earned],
        [t('admin.wallet.redeemed'), wallet.wallet.total_redeemed],
        [t('admin.wallet.expired'), wallet.wallet.total_expired],
      ]
    : [];

  return (
    <>
      <PageHeader title={t('admin.area.starsWallet')} />
      <form method="get" className="flex flex-wrap items-end gap-2" role="search">
        <label className="grid gap-1 text-sm font-medium">
          {t('admin.field.customerId')}
          <input
            name="customer"
            defaultValue={customer}
            required
            dir="ltr"
            className={`${inputClass} w-80 max-w-full font-mono text-xs`}
            autoComplete="off"
            spellCheck={false}
          />
        </label>
        <button type="submit" className={buttonClass('primary', 'sm')}>
          {t('admin.wallet.open')}
        </button>
      </form>
      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
      {wallet ? (
        <>
          <Card>
            <div className="flex flex-wrap items-center justify-between gap-3">
              <p className="text-sm">
                <Ltr>{wallet.customer}</Ltr>
              </p>
              <Status t={t} value={wallet.wallet.frozen ? 'frozen' : 'active'} />
            </div>
            {wallet.wallet.frozen && wallet.wallet.frozen_reason ? <p className="text-sm">{wallet.wallet.frozen_reason}</p> : null}
            <dl className="grid grid-cols-2 gap-3 sm:grid-cols-5" data-testid="wallet-figures">
              {figures.map(([k, v]) => (
                <div key={k} className="grid gap-1">
                  <dt className="text-xs text-text-muted-strong">{k}</dt>
                  <dd className="text-lg font-bold tabular-nums">{num(v, locale)}</dd>
                </div>
              ))}
            </dl>
            <ActionForm
              key={String(wallet.wallet.frozen)}
              action={walletAction}
              testId={wallet.wallet.frozen ? 'wallet-unfreeze' : 'wallet-freeze'}
              hidden={{ locale, customer: wallet.customer, op: wallet.wallet.frozen ? 'unfreeze' : 'freeze' }}
              label={t(wallet.wallet.frozen ? 'admin.action.unfreeze' : 'admin.action.freeze')}
              tone={wallet.wallet.frozen ? 'primary' : 'danger'}
              field={
                wallet.wallet.frozen
                  ? undefined
                  : { name: 'reason', label: t('admin.field.reason'), required: true, hint: t('admin.field.reasonHint'), multiline: true }
              }
              labels={labels}
            />
          </Card>
          <Card title={t('admin.wallet.movements')}>
            {wallet.transactions.length === 0 ? (
              <Empty text={t('admin.area.empty')} />
            ) : (
              <Table head={[t('admin.col.created'), t('admin.col.type'), t('admin.col.stars'), t('admin.col.note'), t('admin.col.status')]}>
                {wallet.transactions.map((x) => (
                  <tr key={x.uuid}>
                    <td className={td}>{dateTime(x.created_at, locale)}</td>
                    <td className={td}>{label(t, 'admin.opt', x.type)}</td>
                    <td className={`${td} tabular-nums`}>
                      <bdi dir="ltr">{num(x.stars, locale)}</bdi>
                    </td>
                    <td className={td}>{x.note ?? '—'}</td>
                    <td className={td}>
                      <Status t={t} value={x.status} />
                    </td>
                  </tr>
                ))}
              </Table>
            )}
          </Card>
        </>
      ) : null}
    </>
  );
}
