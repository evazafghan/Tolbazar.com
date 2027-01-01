import 'dart:async';
import 'dart:math';

import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../api/auction_models.dart';
import '../widgets/auction_widgets.dart';
import '../widgets/scope.dart';
import '../widgets/vertical_details.dart';
import 'my_auctions_screen.dart';
import 'seller_screen.dart';
import 'signin_screen.dart';

/// One auction: photos, current bid and countdown, the bid form, watch, details, seller
/// and the (masked) bid history. Refreshes about every 10 s while open.
class AuctionScreen extends StatefulWidget {
  const AuctionScreen({super.key, required this.uuid});
  final String uuid;

  /// Tests switch this off: a periodic timer never lets frames settle.
  static bool polling = true;

  static Future<void> open(BuildContext context, String uuid) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => AuctionScreen(uuid: uuid)));

  @override
  State<AuctionScreen> createState() => _AuctionScreenState();
}

class _AuctionScreenState extends State<AuctionScreen> {
  Auction? _auction;
  List<AuctionBid> _bids = const [];
  Object? _loadError;
  Timer? _poll;
  String? _localeLoaded;
  bool? _signedInLoaded;

  final _amount = TextEditingController();
  String? _bidError;
  bool _busy = false;

  /// One key per amount: a retry of the same bid (e.g. after a timeout) is not a second bid.
  String? _bidKey;
  int? _bidKeyAmount;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final s = context.session;
    final locale = s.locale.languageCode;
    if (locale != _localeLoaded || s.signedIn != _signedInLoaded) {
      _localeLoaded = locale;
      _signedInLoaded = s.signedIn;
      _load();
    }
    if (AuctionScreen.polling && _poll == null) {
      _poll = Timer.periodic(const Duration(seconds: 10), (_) {
        if (_auction?.status == 'live' || _auction?.status == 'scheduled') {
          _load();
        }
      });
    }
  }

  @override
  void dispose() {
    _poll?.cancel();
    _amount.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final api = context.readSession.api;
    try {
      final r = await Future.wait<Object>([
        api.auction(widget.uuid),
        api.auctionBids(widget.uuid),
      ], eagerError: true);
      if (!mounted) return;
      setState(() {
        _auction = r[0] as Auction;
        _bids = r[1] as List<AuctionBid>;
        _loadError = null;
      });
    } catch (e) {
      if (mounted && _auction == null) setState(() => _loadError = e);
    }
  }

  String _keyFor(int amount) {
    if (_bidKey == null || _bidKeyAmount != amount) {
      final r = Random.secure();
      _bidKey =
          'bid-${List.generate(16, (_) => r.nextInt(256).toRadixString(16).padLeft(2, '0')).join()}';
      _bidKeyAmount = amount;
    }
    return _bidKey!;
  }

  Future<void> _placeBid() async {
    final a = _auction!;
    final l = context.l10n;
    final amount = parseAfn(_amount.text);
    final min = a.minimumBid?.amount ?? 0;
    if (amount == null || amount < min) {
      setState(
        () => _bidError = l.auctions_minimumBid(a.minimumBid?.formatted ?? ''),
      );
      return;
    }
    setState(() {
      _busy = true;
      _bidError = null;
    });
    try {
      final updated = await context.readSession.api.placeBid(
        a.uuid,
        amount,
        idempotencyKey: _keyFor(amount),
      );
      if (!mounted) return;
      _bidKey = null;
      _amount.clear();
      setState(() => _auction = updated);
      context.toast(l.auctions_bidPlaced);
      await _load();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _bidError = context.errorText(e));
      // Someone else bid first: show the new minimum.
      if (e.code == 'BID_BELOW_MINIMUM' || e.code == 'AUCTION_CLOSED') {
        await _load();
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _toggleWatch() async {
    final a = _auction!;
    final session = context.readSession;
    if (!session.signedIn) {
      await SignInScreen.open(context);
      return;
    }
    final watching = a.viewer?.watching ?? false;
    try {
      if (watching) {
        await session.api.unwatchAuction(a.uuid);
      } else {
        await session.api.watchAuction(a.uuid);
      }
      await _load();
    } catch (e) {
      if (mounted) context.toast(context.errorText(e));
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final a = _auction;
    Widget body;
    if (a == null && _loadError != null) {
      body = EmptyState(
        icon: Icons.cloud_off_outlined,
        title: l.error_title,
        message: context.errorText(_loadError!),
        actionLabel: l.common_retry,
        onAction: () {
          setState(() => _loadError = null);
          _load();
        },
      );
    } else if (a == null) {
      body = Center(
        child: CircularProgressIndicator(semanticsLabel: l.common_loading),
      );
    } else {
      body = RefreshIndicator(onRefresh: _load, child: _content(context, a));
    }
    final watching = a?.viewer?.watching ?? false;
    return Scaffold(
      appBar: AppBar(
        title: Text(a?.title ?? l.auctions_title),
        actions: [
          if (a != null && !(a.viewer?.isSeller ?? false))
            IconButton(
              key: const Key('watch-auction'),
              tooltip: watching ? l.auctions_watching : l.auctions_watch,
              isSelected: watching,
              icon: const Icon(Icons.visibility_outlined),
              selectedIcon: const Icon(Icons.visibility),
              onPressed: _toggleWatch,
            ),
        ],
      ),
      body: body,
    );
  }

  Widget _content(BuildContext context, Auction a) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final muted = t.bodySmall?.copyWith(color: TbColors.textMutedStrong);
    return ListView(
      padding: const EdgeInsetsDirectional.all(TbSpace.s4),
      children: [
        _Photos(auction: a),
        const SizedBox(height: TbSpace.s3),
        Text(a.title ?? '', style: t.titleLarge),
        const SizedBox(height: TbSpace.s1),
        Wrap(
          spacing: TbSpace.s3,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            StatusBadge(
              label: context.auctionStatusLabel(a.status),
              tone: auctionTone(a.status),
            ),
            Text(context.digits(a.number), style: muted),
          ],
        ),
        const SizedBox(height: TbSpace.s3),
        Card(
          child: Padding(
            padding: const EdgeInsetsDirectional.all(TbSpace.s3),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  a.currentPrice == null
                      ? l.auctions_startingPrice
                      : l.auctions_currentBid,
                  style: muted,
                ),
                Text(
                  a.shownPrice.formatted,
                  key: const Key('auction-price'),
                  style: t.headlineSmall?.copyWith(fontWeight: TbType.bold),
                ),
                Text(
                  l.auctions_bids(a.bidCount, context.digits(a.bidCount)),
                  style: muted,
                ),
                const SizedBox(height: TbSpace.s1),
                Ticker(
                  builder: (context, now) => Text(
                    context.auctionTimeText(a, now),
                    key: const Key('auction-time'),
                    style: t.titleSmall,
                  ),
                ),
                if (a.extensionsUsed > 0)
                  Text(l.auctions_extended, style: muted),
                if (a.hasReserve)
                  Padding(
                    padding: const EdgeInsetsDirectional.only(top: TbSpace.s1),
                    child: StatusBadge(
                      label: a.reserveMet
                          ? l.auctions_reserveMet
                          : l.auctions_reserveNotMet,
                      tone: a.reserveMet ? TbTone.success : TbTone.pending,
                    ),
                  ),
                const SizedBox(height: TbSpace.s3),
                _bidPanel(context, a),
              ],
            ),
          ),
        ),
        if ((a.description ?? '').isNotEmpty) ...[
          SectionHeader(title: l.product_description),
          Text(a.description!, style: t.bodyMedium),
        ],
        if (a.details != null) VerticalDetailsCard(details: a.details!),
        const SizedBox(height: TbSpace.s3),
        _Detail(
          label: l.auctions_sell_condition,
          value: context.conditionLabel(a.condition),
        ),
        if (a.categoryName != null)
          _Detail(label: l.auctions_sell_category, value: a.categoryName!),
        if (a.provinceName != null)
          _Detail(label: l.auctions_location, value: a.provinceName!),
        _Detail(
          label: l.auctions_handover,
          value: [
            if (a.fulfillment.pickup) l.auctions_pickup,
            if (a.fulfillment.sellerDelivery) l.auctions_sellerDelivery,
          ].join(' · '),
        ),
        const SizedBox(height: TbSpace.s2),
        Text(l.auctions_cashOnly, style: t.bodySmall),
        if (a.antiSnipingWindow != null && a.antiSnipingExtension != null)
          Text(
            l.auctions_antiSnipe(
              context.digits((a.antiSnipingWindow! / 60).ceil()),
              context.digits((a.antiSnipingExtension! / 60).ceil()),
            ),
            style: muted,
          ),
        if (a.sellerUuid != null) ...[
          SectionHeader(title: l.auctions_seller),
          ListTile(
            key: const Key('auction-seller'),
            contentPadding: EdgeInsetsDirectional.zero,
            leading: const Icon(Icons.storefront_outlined),
            title: Text(a.sellerName ?? ''),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => SellerScreen.open(context, a.sellerUuid!),
          ),
        ],
        SectionHeader(title: l.auctions_history),
        if (_bids.isEmpty)
          Text(l.auctions_noBids, style: t.bodyMedium)
        else
          for (final b in _bids)
            ListTile(
              key: Key('bid-${b.uuid}'),
              dense: true,
              contentPadding: EdgeInsetsDirectional.zero,
              title: Text(
                b.isYou
                    ? l.auctions_you
                    : l.auctions_bidderN(context.digits(b.bidderNumber)),
                style: b.isYou
                    ? t.bodyMedium?.copyWith(fontWeight: TbType.bold)
                    : null,
              ),
              subtitle: Text(formatKabulDate(b.placedAt, context.locale)),
              trailing: Text(b.amount.formatted, style: t.titleSmall),
            ),
        const SizedBox(height: TbSpace.s6),
      ],
    );
  }

  Widget _bidPanel(BuildContext context, Auction a) {
    final l = context.l10n;
    final viewer = a.viewer;
    Widget note(String text, {TbTone tone = TbTone.info}) => Container(
      width: double.infinity,
      padding: const EdgeInsetsDirectional.all(TbSpace.s3),
      decoration: BoxDecoration(
        color: TbColors.primarySoft,
        borderRadius: BorderRadius.circular(TbRadius.sm),
      ),
      child: StatusBadge(label: text, tone: tone),
    );

    if (viewer?.isSeller ?? false) return note(l.auctions_yourAuction);
    if (a.status == 'scheduled') {
      return note(l.auctions_notStarted, tone: TbTone.pending);
    }
    if (a.status != 'live') {
      if (a.status == 'won' && (viewer?.isLeading ?? false)) {
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            note(l.auctions_wonByYou, tone: TbTone.success),
            const SizedBox(height: TbSpace.s2),
            FilledButton(
              key: const Key('see-deal'),
              onPressed: () => MyAuctionsScreen.open(context, tab: 'won'),
              child: Text(l.auctions_seeDeal),
            ),
          ],
        );
      }
      return note(l.auctions_closed, tone: TbTone.danger);
    }
    if (viewer == null) {
      return SizedBox(
        width: double.infinity,
        child: FilledButton(
          key: const Key('signin-to-bid'),
          onPressed: () => SignInScreen.open(context),
          child: Text(l.auctions_signInToBid),
        ),
      );
    }
    if (viewer.isLeading) {
      return note(l.auctions_leading, tone: TbTone.success);
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (viewer.hasBid) ...[
          KeyedSubtree(
            key: const Key('outbid'),
            child: note(l.auctions_my_outbid, tone: TbTone.danger),
          ),
          const SizedBox(height: TbSpace.s3),
        ],
        TextField(
          key: const Key('bid-amount'),
          controller: _amount,
          keyboardType: TextInputType.number,
          textInputAction: TextInputAction.done,
          onSubmitted: (_) => _busy ? null : _placeBid(),
          decoration: InputDecoration(
            labelText: l.auctions_yourBid,
            helperText: l.auctions_minimumBid(a.minimumBid?.formatted ?? ''),
            errorText: _bidError,
            errorMaxLines: 3,
          ),
        ),
        const SizedBox(height: TbSpace.s2),
        FilledButton(
          key: const Key('place-bid'),
          onPressed: _busy ? null : _placeBid,
          child: Text(l.auctions_placeBid),
        ),
      ],
    );
  }
}

class _Detail extends StatelessWidget {
  const _Detail({required this.label, required this.value});
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsetsDirectional.only(bottom: TbSpace.s1),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            flex: 2,
            child: Text(
              label,
              style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
            ),
          ),
          Expanded(flex: 3, child: Text(value, style: t.bodyMedium)),
        ],
      ),
    );
  }
}

/// Swipeable photos (a placeholder when there are none).
class _Photos extends StatelessWidget {
  const _Photos({required this.auction});
  final Auction auction;

  @override
  Widget build(BuildContext context) {
    final images = auction.images;
    if (images.length <= 1) {
      return ProductImageView(
        url: images.isEmpty ? null : images.first.urls.lg,
        semanticLabel: auction.title ?? '',
      );
    }
    return AspectRatio(
      aspectRatio: 1,
      child: PageView(
        children: [
          for (final i in images)
            ProductImageView(
              url: i.urls.lg,
              semanticLabel: auction.title ?? '',
            ),
        ],
      ),
    );
  }
}
