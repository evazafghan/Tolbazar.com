import 'dart:async';

import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../api/stars_models.dart';
import '../widgets/async_view.dart';
import '../widgets/scope.dart';

/// Stars (loyalty points; STARS_ENGINE.md): balance, rewards to redeem, coupons and history.
/// Not ratings: nothing here reads or shows feedback.
class StarsScreen extends StatefulWidget {
  const StarsScreen({super.key});

  static Future<void> open(BuildContext context) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => const StarsScreen()));

  @override
  State<StarsScreen> createState() => _StarsScreenState();
}

typedef _StarsData = (
  StarsWallet,
  List<StarReward>,
  List<Coupon>,
  StarTransactionPage,
);

class _StarsScreenState extends State<StarsScreen> {
  int _reload = 0;

  /// Older history pages loaded with "Show more".
  final _older = <StarTransaction>[];
  String? _olderCursor;
  bool _loadingMore = false;

  Future<_StarsData> _load() async {
    final api = context.readSession.api;
    _older.clear();
    _olderCursor = null;
    try {
      return await (
        api.stars(),
        api.starRewards(),
        api.coupons(),
        api.starTransactions(),
      ).wait;
    } on ParallelWaitError<dynamic, dynamic> catch (e) {
      final errors =
          e.errors as (AsyncError?, AsyncError?, AsyncError?, AsyncError?);
      throw (errors.$1 ?? errors.$2 ?? errors.$3 ?? errors.$4)!.error;
    }
  }

  Future<void> _more(String cursor) async {
    setState(() => _loadingMore = true);
    try {
      final page = await context.readSession.api.starTransactions(
        cursor: cursor,
      );
      if (!mounted) return;
      setState(() {
        _older.addAll(page.data);
        _olderCursor = page.nextCursor;
      });
    } catch (e) {
      if (mounted) context.toast(context.errorText(e));
    } finally {
      if (mounted) setState(() => _loadingMore = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l.stars_title)),
      body: AsyncView<_StarsData>(
        reloadKey: (context.session.locale, _reload),
        load: _load,
        builder: (context, data, reload) {
          final (wallet, rewards, coupons, history) = data;
          final txs = [...history.data, ..._older];
          final cursor = _older.isEmpty ? history.nextCursor : _olderCursor;
          return RefreshIndicator(
            onRefresh: reload,
            child: ListView(
              key: const Key('stars-list'),
              padding: const EdgeInsetsDirectional.all(TbSpace.s4),
              children: [
                Text(
                  l.stars_subtitle,
                  style: Theme.of(context).textTheme.bodyMedium
                      ?.copyWith(color: TbColors.textMutedStrong),
                ),
                const SizedBox(height: TbSpace.s3),
                _WalletCard(wallet: wallet),
                SectionHeader(title: l.stars_rewards),
                if (rewards.isEmpty)
                  Text(l.stars_rewardsEmpty)
                else
                  for (final r in rewards)
                    _RewardCard(
                      reward: r,
                      wallet: wallet,
                      onRedeemed: () => setState(() => _reload++),
                    ),
                SectionHeader(title: l.stars_coupons),
                if (coupons.isEmpty)
                  Text(l.stars_couponsEmpty)
                else
                  for (final c in coupons) _CouponTile(coupon: c),
                SectionHeader(title: l.stars_history),
                if (txs.isEmpty)
                  Text(l.stars_historyEmpty)
                else
                  for (final t in txs) _HistoryTile(tx: t),
                if (cursor != null)
                  Padding(
                    padding: const EdgeInsetsDirectional.only(top: TbSpace.s2),
                    child: OutlinedButton(
                      key: const Key('stars-more'),
                      onPressed: _loadingMore ? null : () => _more(cursor),
                      child: Text(l.stars_more),
                    ),
                  ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _WalletCard extends StatelessWidget {
  const _WalletCard({required this.wallet});
  final StarsWallet wallet;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final w = wallet;
    return Card(
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l.stars_available,
              style: t.bodyMedium?.copyWith(color: TbColors.textMutedStrong),
            ),
            Row(
              children: [
                const Icon(Icons.auto_awesome, color: TbColors.primaryDark),
                const SizedBox(width: TbSpace.s2),
                Text(
                  context.digits(w.available),
                  key: const Key('stars-available'),
                  style: t.headlineMedium?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
            if (w.frozen) ...[
              const SizedBox(height: TbSpace.s2),
              StatusBadge(label: l.stars_frozen, tone: TbTone.danger),
            ],
            if (w.pending > 0) ...[
              const SizedBox(height: TbSpace.s2),
              Text(l.stars_pending(context.digits(w.pending))),
              Text(
                l.stars_pendingHint,
                style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
              ),
            ],
            if (w.expiringStars != null && w.expiringAt != null) ...[
              const SizedBox(height: TbSpace.s2),
              StatusBadge(
                key: const Key('stars-expiring'),
                label: l.stars_expiring(
                  context.digits(w.expiringStars!),
                  formatKabulDate(w.expiringAt!, context.locale),
                ),
                tone: TbTone.pending,
              ),
            ],
            const Divider(height: TbSpace.s6),
            Row(
              children: [
                for (final (label, v) in [
                  (l.stars_earned, w.totalEarned),
                  (l.stars_redeemed, w.totalRedeemed),
                  (l.stars_expired, w.totalExpired),
                ])
                  Expanded(
                    child: Column(
                      children: [
                        Text(
                          label,
                          style: t.bodySmall?.copyWith(
                            color: TbColors.textMutedStrong,
                          ),
                        ),
                        Text(context.digits(v), style: t.titleSmall),
                      ],
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _RewardCard extends StatefulWidget {
  const _RewardCard({
    required this.reward,
    required this.wallet,
    required this.onRedeemed,
  });
  final StarReward reward;
  final StarsWallet wallet;
  final VoidCallback onRedeemed;

  @override
  State<_RewardCard> createState() => _RewardCardState();
}

class _RewardCardState extends State<_RewardCard> {
  bool _busy = false;

  /// Kept across retries of one attempt: a lost response never spends Stars twice.
  String? _key;

  Future<void> _redeem() async {
    final l = context.l10n;
    setState(() => _busy = true);
    _key ??=
        'redeem-${widget.reward.uuid}-${DateTime.now().microsecondsSinceEpoch}';
    try {
      final r = await context.readSession.api.redeemReward(
        widget.reward.uuid,
        idempotencyKey: _key!,
      );
      _key = null;
      if (!mounted) return;
      context.toast('${l.stars_redeemed_ok} ${l.stars_code}: ${r.coupon.code}');
      widget.onRedeemed();
    } on ApiException catch (e) {
      // A refusal is final for this key; a lost response keeps it for the retry.
      if (e.code != 'NETWORK') _key = null;
      if (mounted) context.toast(context.errorText(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final r = widget.reward;
    final short = r.costStars - widget.wallet.available;
    final muted = t.bodySmall?.copyWith(color: TbColors.textMutedStrong);
    return Card(
      key: Key('star-reward-${r.uuid}'),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(r.name ?? '', style: t.titleSmall),
            Text(l.stars_worth(r.value.formatted)),
            if (r.description != null) Text(r.description!, style: muted),
            if (r.minOrder.amount > 0)
              Text(l.stars_minOrder(r.minOrder.formatted), style: muted),
            Text(l.stars_validDays(context.digits(r.validDays)), style: muted),
            const SizedBox(height: TbSpace.s2),
            Row(
              children: [
                Expanded(
                  child: Text(
                    l.stars_starsCount(context.digits(r.costStars)),
                    style: t.titleSmall?.copyWith(color: TbColors.primaryDark),
                  ),
                ),
                if (!r.inStock)
                  Flexible(child: Text(l.stars_outOfStock, style: muted))
                else if (short > 0)
                  Flexible(
                    child: Text(
                      l.stars_needMore(context.digits(short)),
                      style: muted,
                    ),
                  )
                else
                  FilledButton(
                    key: Key('redeem-${r.uuid}'),
                    onPressed: _busy || widget.wallet.frozen ? null : _redeem,
                    child: Text(_busy ? l.stars_redeeming : l.stars_redeem),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _CouponTile extends StatelessWidget {
  const _CouponTile({required this.coupon});
  final Coupon coupon;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final c = coupon;
    final status = switch (c.status) {
      'issued' => l.stars_couponStatus_issued,
      'used' => l.stars_couponStatus_used,
      _ => l.stars_couponStatus_expired,
    };
    final detail = c.status == 'used' && c.usedAt != null
        ? l.stars_usedOn(formatKabulDate(c.usedAt!, context.locale))
        : '${l.stars_worth(c.value.formatted)} · ${l.stars_useBy(formatKabulDate(c.expiresAt, context.locale))}';
    return ListTile(
      key: Key('coupon-${c.uuid}'),
      contentPadding: EdgeInsetsDirectional.zero,
      title: Text(c.name ?? c.code),
      subtitle: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Codes are Latin: always left-to-right, also in ps/fa.
          Directionality(
            textDirection: TextDirection.ltr,
            child: SelectableText(
              c.code,
              style: const TextStyle(
                fontWeight: FontWeight.bold,
                letterSpacing: 1,
              ),
            ),
          ),
          Text(detail),
        ],
      ),
      trailing: StatusBadge(
        label: status,
        tone: c.status == 'issued' ? TbTone.success : TbTone.info,
      ),
    );
  }
}

class _HistoryTile extends StatelessWidget {
  const _HistoryTile({required this.tx});
  final StarTransaction tx;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final label = switch (tx.type) {
      'earn' => l.stars_type_earn,
      'redeem' => l.stars_type_redeem,
      'expire' => l.stars_type_expire,
      'admin_award' => l.stars_type_admin_award,
      'admin_deduction' => l.stars_type_admin_deduction,
      'refund_reversal' => l.stars_type_refund_reversal,
      _ => l.stars_type_promo_bonus,
    };
    final when = tx.status == 'pending' && tx.availableAt != null
        ? l.stars_usableFrom(formatKabulDate(tx.availableAt!, context.locale))
        : tx.status == 'void'
        ? l.stars_cancelled
        : formatKabulDate(tx.createdAt, context.locale);
    final sign = tx.stars > 0 ? '+' : '−';
    return ListTile(
      contentPadding: EdgeInsetsDirectional.zero,
      title: Text(label),
      subtitle: Text([?tx.note, when].join('\n')),
      trailing: Directionality(
        textDirection: TextDirection.ltr,
        child: Text(
          '$sign${context.digits(tx.stars.abs())}',
          style: Theme.of(context).textTheme.titleSmall?.copyWith(
            color: tx.stars > 0
                ? TbColors.primaryDark
                : TbColors.textMutedStrong,
          ),
        ),
      ),
    );
  }
}
