import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/auction_models.dart';
import '../widgets/async_view.dart';
import '../widgets/auction_widgets.dart';
import '../widgets/scope.dart';

/// A private seller's public page: name, province, member since, counts and live auctions.
class SellerScreen extends StatelessWidget {
  const SellerScreen({super.key, required this.uuid});
  final String uuid;

  static Future<void> open(BuildContext context, String uuid) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => SellerScreen(uuid: uuid)));

  Future<(SellerPublic, AuctionPage)> _load(BuildContext context) async {
    final api = context.readSession.api;
    final r = await Future.wait<Object>([
      api.seller(uuid),
      api.auctions(seller: uuid, status: 'live'),
    ], eagerError: true);
    return (r[0] as SellerPublic, r[1] as AuctionPage);
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    return Scaffold(
      appBar: AppBar(title: Text(l.auctions_seller)),
      body: AsyncView<(SellerPublic, AuctionPage)>(
        reloadKey: context.session.locale,
        load: () => _load(context),
        builder: (context, d, reload) {
          final (s, page) = d;
          final muted = t.bodySmall?.copyWith(color: TbColors.textMutedStrong);
          return RefreshIndicator(
            onRefresh: reload,
            child: CustomScrollView(
              slivers: [
                SliverPadding(
                  padding: const EdgeInsetsDirectional.all(TbSpace.s4),
                  sliver: SliverList.list(
                    children: [
                      Text(s.displayName, style: t.titleLarge),
                      if (s.provinceName != null)
                        Text(s.provinceName!, style: muted),
                      Text(
                        l.auctions_memberSince(
                          formatKabulDate(s.memberSince, context.locale),
                        ),
                        style: muted,
                      ),
                      if (s.liveAuctions != null)
                        Text(
                          l.auctions_liveCount(
                            s.liveAuctions!,
                            context.digits(s.liveAuctions!),
                          ),
                          style: t.bodyMedium,
                        ),
                      if (s.completedSales != null)
                        Text(
                          l.auctions_salesCount(
                            s.completedSales!,
                            context.digits(s.completedSales!),
                          ),
                          style: t.bodyMedium,
                        ),
                      if ((s.bio ?? '').isNotEmpty) ...[
                        const SizedBox(height: TbSpace.s2),
                        Text(s.bio!, style: t.bodyMedium),
                      ],
                      SectionHeader(title: l.auctions_tabs_live),
                      if (page.data.isEmpty) Text(l.auctions_empty),
                    ],
                  ),
                ),
                SliverPadding(
                  padding: const EdgeInsetsDirectional.symmetric(
                    horizontal: TbSpace.s4,
                  ),
                  sliver: AuctionGrid(auctions: page.data),
                ),
                const SliverToBoxAdapter(child: SizedBox(height: TbSpace.s6)),
              ],
            ),
          );
        },
      ),
    );
  }
}
