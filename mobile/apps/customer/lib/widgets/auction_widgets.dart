import 'dart:async';

import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/auction_models.dart';
import '../screens/auction_screen.dart';
import 'scope.dart';

/// Badge colour for an auction status (always shown with its text label). Same mapping as
/// the website (web/apps/customer/src/lib/auctions.ts).
TbTone auctionTone(AuctionStatus status) => switch (status) {
  'live' => TbTone.success,
  'scheduled' || 'pending_review' => TbTone.pending,
  'rejected' || 'cancelled' => TbTone.danger,
  _ => TbTone.info,
};

TbTone transactionTone(AuctionTransactionStatus status) => switch (status) {
  'completed' => TbTone.success,
  'awaiting_fulfillment' => TbTone.pending,
  'disputed' => TbTone.info,
  _ => TbTone.danger,
};

/// Time until [end] from [now]; null once it has passed.
({int days, int hours, int minutes, int seconds})? timeLeft(
  DateTime end,
  DateTime now,
) {
  final s = end.difference(now).inSeconds;
  if (s <= 0) return null;
  return (
    days: s ~/ 86400,
    hours: (s % 86400) ~/ 3600,
    minutes: (s % 3600) ~/ 60,
    seconds: s % 60,
  );
}

/// Whole afghani typed by people (Latin, Persian or Arabic digits, with or without
/// separators) → minor units; null if it is not a positive amount of at most 9 digits.
int? parseAfn(String input) {
  final western = asciiDigits(input.trim()).replaceAll(RegExp(r'[,٬،\s]'), '');
  if (!RegExp(r'^\d{1,9}$').hasMatch(western)) return null;
  final n = int.parse(western);
  return n > 0 ? n * 100 : null;
}

extension AuctionText on BuildContext {
  String auctionStatusLabel(AuctionStatus s) {
    final l = l10n;
    return switch (s) {
      'draft' => l.auctions_status_draft,
      'pending_review' => l.auctions_status_pending_review,
      'scheduled' => l.auctions_status_scheduled,
      'live' => l.auctions_status_live,
      'won' => l.auctions_status_won,
      'unsold' => l.auctions_status_unsold,
      'cancelled' => l.auctions_status_cancelled,
      _ => l.auctions_status_rejected,
    };
  }

  String transactionStatusLabel(AuctionTransactionStatus s) {
    final l = l10n;
    return switch (s) {
      'awaiting_fulfillment' => l.auctions_tx_status_awaiting_fulfillment,
      'completed' => l.auctions_tx_status_completed,
      'payment_failed' => l.auctions_tx_status_payment_failed,
      'disputed' => l.auctions_tx_status_disputed,
      _ => l.auctions_tx_status_refunded,
    };
  }

  String disputeReasonLabel(String r) {
    final l = l10n;
    return switch (r) {
      'not_received' => l.auctions_tx_reason_not_received,
      'not_as_described' => l.auctions_tx_reason_not_as_described,
      'damaged' => l.auctions_tx_reason_damaged,
      _ => l.auctions_tx_reason_other,
    };
  }

  String conditionLabel(String c) => switch (c) {
    'used' => l10n.product_condition_used,
    'refurbished' => l10n.product_condition_refurbished,
    _ => l10n.product_condition_new,
  };

  /// "2 d 4 h", "3 h 10 min", "5 min 9 s" with local digits, or "Ending now".
  String timeLeftText(DateTime end, DateTime now) {
    final l = l10n;
    final t = timeLeft(end, now);
    if (t == null) return l.auctions_endingNow;
    if (t.days > 0) {
      return l.auctions_time_days(digits(t.days), digits(t.hours));
    }
    if (t.hours > 0) {
      return l.auctions_time_hours(digits(t.hours), digits(t.minutes));
    }
    return l.auctions_time_minutes(digits(t.minutes), digits(t.seconds));
  }

  /// "Ends in …", "Starts in …" or "Ended …" for an auction.
  String auctionTimeText(Auction a, DateTime now) {
    final l = l10n;
    if (a.status == 'scheduled') {
      return l.auctions_startsIn(timeLeftText(a.startsAt, now));
    }
    if (a.status == 'live') {
      return l.auctions_endsIn(timeLeftText(a.endsAt, now));
    }
    return l.auctions_endedOn(formatKabulDate(a.endsAt, locale));
  }
}

/// Rebuilds every second while mounted, for countdowns. Tests switch [ticking] off so
/// frames can settle (a periodic timer never lets `pumpAndSettle` finish).
class Ticker extends StatefulWidget {
  const Ticker({super.key, required this.builder});
  final Widget Function(BuildContext context, DateTime now) builder;

  static bool ticking = true;

  /// The clock the countdowns read (tests pin it to the recorded responses' time).
  static DateTime Function() clock = DateTime.now;

  @override
  State<Ticker> createState() => _TickerState();
}

class _TickerState extends State<Ticker> {
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    if (Ticker.ticking) {
      _timer = Timer.periodic(
        const Duration(seconds: 1),
        (_) => setState(() {}),
      );
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.builder(context, Ticker.clock());
}

/// An auction tile: photo, title, current price, bid count and time left. The card is one
/// tap target that opens the auction.
class AuctionCard extends StatelessWidget {
  const AuctionCard({super.key, required this.auction, this.footer});
  final Auction auction;

  /// e.g. "Your highest bid" on My bids.
  final Widget? footer;

  @override
  Widget build(BuildContext context) {
    final a = auction;
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final muted = t.bodySmall?.copyWith(color: TbColors.textMutedStrong);
    return Card(
      key: Key('auction-${a.uuid}'),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => AuctionScreen.open(context, a.uuid),
        child: Padding(
          padding: const EdgeInsetsDirectional.all(TbSpace.s2),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ProductImageView(
                url: a.images.isEmpty ? null : a.images.first.urls.md,
                semanticLabel: a.title ?? '',
                radius: TbRadius.sm,
              ),
              const SizedBox(height: TbSpace.s2),
              Text(
                a.title ?? '',
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: t.bodyMedium,
              ),
              const SizedBox(height: TbSpace.s1),
              Text(
                a.currentPrice == null
                    ? l.auctions_startingPrice
                    : l.auctions_currentBid,
                style: muted,
              ),
              Text(
                a.shownPrice.formatted,
                style: t.titleSmall?.copyWith(fontWeight: TbType.bold),
              ),
              Text(
                l.auctions_bids(a.bidCount, context.digits(a.bidCount)),
                style: muted,
              ),
              if (a.status == 'live' || a.status == 'scheduled')
                Ticker(
                  builder: (context, now) =>
                      Text(context.auctionTimeText(a, now), style: t.bodySmall),
                )
              else
                StatusBadge(
                  label: context.auctionStatusLabel(a.status),
                  tone: auctionTone(a.status),
                ),
              ?footer,
            ],
          ),
        ),
      ),
    );
  }
}

/// Two columns on phones, more on wider screens; rows size to their tallest card.
class AuctionGrid extends StatelessWidget {
  const AuctionGrid({super.key, required this.auctions, this.footer});
  final List<Auction> auctions;
  final Widget? Function(Auction auction)? footer;

  @override
  Widget build(BuildContext context) {
    return SliverLayoutBuilder(
      builder: (context, constraints) {
        final cols = (constraints.crossAxisExtent / 180).floor().clamp(2, 6);
        final rows = (auctions.length / cols).ceil();
        return SliverList.separated(
          itemCount: rows,
          separatorBuilder: (_, _) => const SizedBox(height: TbSpace.s3),
          itemBuilder: (context, r) => IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                for (var c = 0; c < cols; c++) ...[
                  if (c > 0) const SizedBox(width: TbSpace.s3),
                  Expanded(
                    child: r * cols + c < auctions.length
                        ? AuctionCard(
                            auction: auctions[r * cols + c],
                            footer: footer?.call(auctions[r * cols + c]),
                          )
                        : const SizedBox.shrink(),
                  ),
                ],
              ],
            ),
          ),
        );
      },
    );
  }
}
