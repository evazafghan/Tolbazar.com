import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../api/auction_models.dart';
import '../widgets/async_view.dart';
import '../widgets/auction_widgets.dart';
import '../widgets/scope.dart';
import 'auction_screen.dart';

/// The customer's auctions: bids, watching, won (as buyer) and sold (as seller), with the
/// steps after a sale. Listing an item for auction is on the website for now.
class MyAuctionsScreen extends StatefulWidget {
  const MyAuctionsScreen({super.key, this.tab = 'bids'});

  /// bids, watching, won or sold.
  final String tab;

  static const tabs = ['bids', 'watching', 'won', 'sold'];

  static Future<void> open(BuildContext context, {String tab = 'bids'}) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => MyAuctionsScreen(tab: tab)));

  @override
  State<MyAuctionsScreen> createState() => _MyAuctionsScreenState();
}

class _MyAuctionsScreenState extends State<MyAuctionsScreen> {
  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final labels = {
      'bids': l.auctions_my_tabs_bids,
      'watching': l.auctions_my_tabs_watching,
      'won': l.auctions_my_tabs_won,
      'sold': l.auctions_my_tabs_sold,
    };
    return DefaultTabController(
      length: MyAuctionsScreen.tabs.length,
      initialIndex: MyAuctionsScreen.tabs.indexOf(widget.tab).clamp(0, 3),
      child: Scaffold(
        appBar: AppBar(
          title: Text(l.auctions_my_title),
          bottom: TabBar(
            tabs: [
              for (final t in MyAuctionsScreen.tabs)
                Tab(key: Key('my-tab-$t'), text: labels[t]),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            _AuctionList(
              key: const Key('my-bids'),
              load: (api) => api.myAuctionBids(),
              empty: l.auctions_my_empty_bids,
              footer: (a) => _BidFooter(auction: a),
            ),
            _AuctionList(
              key: const Key('my-watching'),
              load: (api) => api.auctionWatchlist(),
              empty: l.auctions_my_empty_watching,
            ),
            _Transactions(role: 'buyer', empty: l.auctions_my_empty_won),
            _Transactions(role: 'seller', empty: l.auctions_my_empty_sold),
          ],
        ),
      ),
    );
  }
}

class _BidFooter extends StatelessWidget {
  const _BidFooter({required this.auction});
  final Auction auction;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final a = auction;
    final mine = a.myHighestBid;
    final leading = a.viewer?.isLeading ?? false;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (mine != null)
          Text(
            l.auctions_my_highestBid(mine.formatted),
            style: Theme.of(context).textTheme.bodySmall,
          ),
        if (a.status == 'live')
          StatusBadge(
            label: leading ? l.auctions_leading : l.auctions_my_outbid,
            tone: leading ? TbTone.success : TbTone.danger,
          ),
      ],
    );
  }
}

class _AuctionList extends StatelessWidget {
  const _AuctionList({
    super.key,
    required this.load,
    required this.empty,
    this.footer,
  });
  final Future<List<Auction>> Function(ApiClient api) load;
  final String empty;
  final Widget? Function(Auction a)? footer;

  @override
  Widget build(BuildContext context) {
    return AsyncView<List<Auction>>(
      reloadKey: context.session.locale,
      load: () => load(context.readSession.api),
      builder: (context, list, reload) => RefreshIndicator(
        onRefresh: reload,
        child: list.isEmpty
            ? ListView(
                children: [
                  EmptyState(icon: Icons.gavel_outlined, title: empty),
                ],
              )
            : CustomScrollView(
                slivers: [
                  SliverPadding(
                    padding: const EdgeInsetsDirectional.all(TbSpace.s4),
                    sliver: AuctionGrid(auctions: list, footer: footer),
                  ),
                ],
              ),
      ),
    );
  }
}

class _Transactions extends StatelessWidget {
  const _Transactions({required this.role, required this.empty});
  final String role;
  final String empty;

  @override
  Widget build(BuildContext context) {
    return AsyncView<List<AuctionTransaction>>(
      reloadKey: context.session.locale,
      load: () => context.readSession.api.auctionTransactions(role: role),
      builder: (context, list, reload) => RefreshIndicator(
        onRefresh: reload,
        child: ListView(
          padding: const EdgeInsetsDirectional.all(TbSpace.s4),
          children: [
            if (list.isEmpty)
              EmptyState(icon: Icons.gavel_outlined, title: empty)
            else
              for (final tx in list)
                TransactionCard(
                  key: Key('tx-${tx.uuid}'),
                  tx: tx,
                  onChanged: reload,
                ),
          ],
        ),
      ),
    );
  }
}

/// A won or sold auction: price, cash handover, the other party's name and phone, and
/// the next step (hand over / no-show for the seller; received / report a problem for the
/// buyer).
class TransactionCard extends StatefulWidget {
  const TransactionCard({super.key, required this.tx, required this.onChanged});
  final AuctionTransaction tx;
  final Future<void> Function() onChanged;

  @override
  State<TransactionCard> createState() => _TransactionCardState();
}

class _TransactionCardState extends State<TransactionCard> {
  bool _busy = false;

  Future<void> _run(Future<Object?> Function() action) async {
    setState(() => _busy = true);
    try {
      await action();
      await widget.onChanged();
    } catch (e) {
      if (mounted) context.toast(context.errorText(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _handOver() async {
    final tx = widget.tx;
    final l = context.l10n;
    final methods = [
      if (tx.fulfillment.pickup) 'pickup',
      if (tx.fulfillment.sellerDelivery) 'seller_delivery',
    ];
    final method = methods.length == 1
        ? methods.first
        : await showModalBottomSheet<String>(
            context: context,
            builder: (context) => SafeArea(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Padding(
                    padding: const EdgeInsetsDirectional.all(TbSpace.s4),
                    child: Text(
                      l.auctions_tx_handedOverHow,
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                  ),
                  for (final m in methods)
                    ListTile(
                      key: Key('handover-$m'),
                      title: Text(
                        m == 'pickup'
                            ? l.auctions_pickup
                            : l.auctions_sellerDelivery,
                      ),
                      onTap: () => Navigator.pop(context, m),
                    ),
                ],
              ),
            ),
          );
    if (method == null || !mounted) return;
    final api = context.readSession.api;
    await _run(() => api.markHandedOver(tx.uuid, method));
  }

  Future<void> _dispute() async {
    final api = context.readSession.api;
    final result = await showModalBottomSheet<(String, String)>(
      context: context,
      isScrollControlled: true,
      builder: (_) => const _DisputeSheet(),
    );
    if (result == null || !mounted) return;
    await _run(() => api.openDispute(widget.tx.uuid, result.$1, result.$2));
  }

  @override
  Widget build(BuildContext context) {
    final tx = widget.tx;
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final muted = t.bodySmall?.copyWith(color: TbColors.textMutedStrong);
    final seller = tx.isSeller;
    final open = tx.status == 'awaiting_fulfillment';
    final noShowAllowed =
        seller &&
        tx.handedOverAt == null &&
        !tx.paymentDueAt.isAfter(Ticker.clock());
    final api = context.readSession.api;
    return Card(
      margin: const EdgeInsetsDirectional.only(bottom: TbSpace.s3),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s3),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            InkWell(
              onTap: () => AuctionScreen.open(context, tx.auctionUuid),
              child: Text(tx.auctionTitle ?? '', style: t.titleSmall),
            ),
            const SizedBox(height: TbSpace.s1),
            StatusBadge(
              label: context.transactionStatusLabel(tx.status),
              tone: transactionTone(tx.status),
            ),
            Text(
              tx.price.formatted,
              style: t.titleMedium?.copyWith(fontWeight: TbType.bold),
            ),
            if (open)
              Container(
                width: double.infinity,
                margin: const EdgeInsetsDirectional.only(top: TbSpace.s2),
                padding: const EdgeInsetsDirectional.all(TbSpace.s3),
                decoration: BoxDecoration(
                  color: TbColors.primarySoft,
                  borderRadius: BorderRadius.circular(TbRadius.sm),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      seller
                          ? l.auctions_tx_receiveCash(tx.price.formatted)
                          : l.auctions_tx_payCash(tx.price.formatted),
                      style: t.bodyMedium?.copyWith(fontWeight: TbType.medium),
                    ),
                    if (tx.handedOverAt == null)
                      Text(
                        l.auctions_tx_payBy(
                          formatKabulDate(tx.paymentDueAt, context.locale),
                        ),
                        style: t.bodySmall,
                      ),
                    if (tx.counterpartyPhone != null)
                      Text(
                        '${seller ? l.auctions_tx_buyer : l.auctions_seller}: ${tx.counterpartyName ?? ''}',
                        style: t.bodySmall,
                      ),
                    if (tx.counterpartyPhone != null)
                      Directionality(
                        textDirection: TextDirection.ltr,
                        child: Text(
                          tx.counterpartyPhone!,
                          key: const Key('tx-phone'),
                          style: t.bodyMedium,
                        ),
                      ),
                  ],
                ),
              ),
            if (tx.handedOverAt != null)
              Text(
                [
                  l.auctions_tx_handedOverOn(
                    formatKabulDate(tx.handedOverAt!, context.locale),
                  ),
                  if (tx.fulfillmentMethod != null)
                    tx.fulfillmentMethod == 'pickup'
                        ? l.auctions_pickup
                        : l.auctions_sellerDelivery,
                ].join(' · '),
                style: muted,
              ),
            if (tx.completedAt != null)
              Text(
                l.auctions_tx_completedOn(
                  formatKabulDate(tx.completedAt!, context.locale),
                ),
                style: muted,
              ),
            if (tx.dispute != null)
              Text(
                tx.dispute!.status == 'open'
                    ? l.auctions_tx_disputeOpen
                    : l.auctions_tx_resolution(tx.dispute!.resolution ?? ''),
                style: t.bodySmall,
              ),
            // Nothing to pay (a 0% rule): no trip to a TolBazar office.
            if (seller && (tx.commission?.amount ?? 0) > 0)
              Text(
                '${l.auctions_tx_commission(tx.commission!.formatted)} · ${l.auctions_tx_commissionHint}',
                style: muted,
              ),
            if (open) ...[
              const SizedBox(height: TbSpace.s2),
              Wrap(
                spacing: TbSpace.s2,
                runSpacing: TbSpace.s2,
                children: [
                  if (seller && tx.handedOverAt == null)
                    FilledButton(
                      key: const Key('tx-handed-over'),
                      onPressed: _busy ? null : _handOver,
                      child: Text(l.auctions_tx_handedOver),
                    ),
                  if (noShowAllowed)
                    OutlinedButton(
                      key: const Key('tx-no-show'),
                      onPressed: _busy
                          ? null
                          : () => _run(() => api.reportNoShow(tx.uuid)),
                      child: Text(l.auctions_tx_noShow),
                    ),
                  if (!seller) ...[
                    FilledButton(
                      key: const Key('tx-confirm'),
                      onPressed: _busy
                          ? null
                          : () => _run(() => api.confirmReceived(tx.uuid)),
                      child: Text(l.auctions_tx_confirm),
                    ),
                    OutlinedButton(
                      key: const Key('tx-dispute'),
                      onPressed: _busy ? null : _dispute,
                      child: Text(l.auctions_tx_dispute),
                    ),
                  ],
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Reason and description for a problem report; returns (reason, description).
class _DisputeSheet extends StatefulWidget {
  const _DisputeSheet();

  @override
  State<_DisputeSheet> createState() => _DisputeSheetState();
}

class _DisputeSheetState extends State<_DisputeSheet> {
  String _reason = disputeReasons.first;
  final _text = TextEditingController();

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final ok = _text.text.trim().length >= 10;
    return Padding(
      padding: EdgeInsetsDirectional.only(
        start: TbSpace.s4,
        end: TbSpace.s4,
        top: TbSpace.s4,
        bottom: MediaQuery.viewInsetsOf(context).bottom + TbSpace.s4,
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              l.auctions_tx_disputeReason,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            RadioGroup<String>(
              groupValue: _reason,
              onChanged: (r) => setState(() => _reason = r!),
              child: Column(
                children: [
                  for (final r in disputeReasons)
                    RadioListTile<String>(
                      key: Key('reason-$r'),
                      value: r,
                      title: Text(context.disputeReasonLabel(r)),
                    ),
                ],
              ),
            ),
            TextField(
              key: const Key('dispute-description'),
              controller: _text,
              maxLines: 3,
              maxLength: 2000,
              onChanged: (_) => setState(() {}),
              decoration: InputDecoration(
                labelText: l.auctions_tx_disputeDescription,
              ),
            ),
            Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: Text(l.auctions_tx_keep),
                ),
                const SizedBox(width: TbSpace.s2),
                FilledButton(
                  key: const Key('dispute-send'),
                  onPressed: ok
                      ? () =>
                            Navigator.pop(context, (_reason, _text.text.trim()))
                      : null,
                  child: Text(l.auctions_tx_send),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
