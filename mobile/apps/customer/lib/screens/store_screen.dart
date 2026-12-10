import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../widgets/async_view.dart';
import '../widgets/listing_grid.dart';
import '../widgets/scope.dart';
import '../widgets/store_ratings.dart';

typedef StoreData = ({Store store, ListingPage products});

class StoreScreen extends StatelessWidget {
  const StoreScreen({super.key, required this.slug});
  final String slug;

  static Future<void> open(BuildContext context, String slug) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => StoreScreen(slug: slug)));

  Future<StoreData> _load(BuildContext context) async {
    final api = context.readSession.api;
    final r = await Future.wait<Object>([
      api.store(slug),
      api.storeProducts(slug, perPage: 40),
    ], eagerError: true);
    return (store: r[0] as Store, products: r[1] as ListingPage);
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    return Scaffold(
      appBar: AppBar(),
      body: AsyncView<StoreData>(
        reloadKey: context.session.locale,
        load: () => _load(context),
        builder: (context, d, _) {
          final s = d.store;
          return CustomScrollView(
            slivers: [
              SliverPadding(
                padding: const EdgeInsetsDirectional.all(TbSpace.s4),
                sliver: SliverList.list(
                  children: [
                    Semantics(
                      header: true,
                      child: Text(s.name ?? s.slug, style: t.titleLarge),
                    ),
                    if (s.provinceName != null || s.addressText != null)
                      Text(
                        [
                          s.addressText,
                          s.provinceName,
                        ].whereType<String>().join(' · '),
                        style: t.bodySmall?.copyWith(
                          color: TbColors.textMutedStrong,
                        ),
                      ),
                    if (s.description != null)
                      Padding(
                        padding: const EdgeInsetsDirectional.only(
                          top: TbSpace.s2,
                        ),
                        child: Text(s.description!, style: t.bodyMedium),
                      ),
                    const SizedBox(height: TbSpace.s2),
                    Wrap(
                      spacing: TbSpace.s2,
                      runSpacing: TbSpace.s2,
                      children: [
                        for (final m in s.fulfillmentMethods)
                          Chip(
                            label: Text(switch (m) {
                              'pickup' => l.store_pickup,
                              'platform_delivery' => l.store_platformDelivery,
                              _ => l.store_vendorDelivery,
                            }),
                          ),
                      ],
                    ),
                    if (s.minOrder != null)
                      Text(
                        l.store_minOrder(s.minOrder!.formatted),
                        style: t.bodySmall,
                      ),
                    if (s.prepTimeMinutes != null)
                      Text(
                        l.store_prepTime(context.digits(s.prepTimeMinutes!)),
                        style: t.bodySmall,
                      ),
                    SectionHeader(title: l.store_products),
                    if (d.products.data.isEmpty)
                      EmptyState(
                        icon: Icons.inventory_2_outlined,
                        title: l.store_noProducts,
                      ),
                  ],
                ),
              ),
              SliverPadding(
                padding: const EdgeInsetsDirectional.fromSTEB(
                  TbSpace.s4,
                  0,
                  TbSpace.s4,
                  TbSpace.s6,
                ),
                sliver: ListingGrid(offers: d.products.data),
              ),
              SliverPadding(
                padding: const EdgeInsetsDirectional.fromSTEB(
                  TbSpace.s4,
                  0,
                  TbSpace.s4,
                  TbSpace.s6,
                ),
                sliver: SliverToBoxAdapter(child: StoreRatings(slug: slug)),
              ),
            ],
          );
        },
      ),
    );
  }
}
