import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../widgets/async_view.dart';
import '../widgets/listing_grid.dart';
import '../widgets/scope.dart';
import 'auctions_screen.dart';
import 'search_screen.dart';

typedef HomeData = ({
  List<Category> categories,
  List<Offer> deals,
  List<Offer> latest,
});

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key, required this.onSearch});

  /// Opens the search tab (optionally filtered).
  final void Function(SearchRequest request) onSearch;

  Future<HomeData> _load(BuildContext context) async {
    final api = context.readSession.api;
    // Future.wait (not record `.wait`) so a failure surfaces as the ApiException itself.
    final r = await Future.wait<Object>([
      api.categories(),
      api.products(sort: 'price_asc', inStock: true, perPage: 20),
      api.products(sort: 'newest', perPage: 10),
    ], eagerError: true);
    final (categories, cheapest, latest) = (
      r[0] as List<Category>,
      r[1] as ListingPage,
      r[2] as ListingPage,
    );
    return (
      categories: categories,
      deals: cheapest.data
          .where((o) => o.price.compareAt != null)
          .take(6)
          .toList(),
      latest: latest.data,
    );
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final locale = context.session.locale;
    return Scaffold(
      appBar: AppBar(
        title: Text(
          l.app_name,
          style: t.titleLarge?.copyWith(color: TbColors.primaryDark),
        ),
        actions: [
          IconButton(
            key: const Key('open-auctions'),
            tooltip: l.nav_auctions,
            icon: const Icon(Icons.gavel_outlined),
            onPressed: () => AuctionsScreen.open(context),
          ),
          IconButton(
            tooltip: l.nav_search,
            icon: const Icon(Icons.search),
            onPressed: () => onSearch(const SearchRequest()),
          ),
        ],
      ),
      body: AsyncView<HomeData>(
        reloadKey: locale,
        load: () => _load(context),
        builder: (context, d, reload) => RefreshIndicator(
          onRefresh: reload,
          child: CustomScrollView(
            slivers: [
              SliverPadding(
                padding: const EdgeInsetsDirectional.all(TbSpace.s4),
                sliver: SliverList.list(
                  children: [
                    Container(
                      padding: const EdgeInsetsDirectional.all(TbSpace.s5),
                      decoration: BoxDecoration(
                        color: TbColors.primaryDark,
                        borderRadius: BorderRadius.circular(TbRadius.lg),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Semantics(
                            header: true,
                            child: Text(
                              l.home_heroTitle,
                              style: t.titleLarge?.copyWith(
                                color: TbColors.onPrimary,
                              ),
                            ),
                          ),
                          const SizedBox(height: TbSpace.s1),
                          Text(
                            l.home_heroSubtitle,
                            style: t.bodyMedium?.copyWith(
                              color: TbColors.onPrimary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    SectionHeader(title: l.home_categories),
                    Wrap(
                      spacing: TbSpace.s2,
                      runSpacing: TbSpace.s2,
                      children: [
                        for (final c in d.categories)
                          ActionChip(
                            label: Text(c.name ?? c.slug),
                            onPressed: () => onSearch(
                              SearchRequest(
                                category: c.slug,
                                categoryName: c.name,
                              ),
                            ),
                          ),
                      ],
                    ),
                    if (d.deals.isNotEmpty) SectionHeader(title: l.home_deals),
                  ],
                ),
              ),
              if (d.deals.isNotEmpty)
                SliverPadding(
                  padding: const EdgeInsetsDirectional.symmetric(
                    horizontal: TbSpace.s4,
                  ),
                  sliver: ListingGrid(offers: d.deals),
                ),
              SliverPadding(
                padding: const EdgeInsetsDirectional.symmetric(
                  horizontal: TbSpace.s4,
                ),
                sliver: SliverToBoxAdapter(
                  child: SectionHeader(
                    title: l.home_latest,
                    actionLabel: l.common_seeAll,
                    onAction: () =>
                        onSearch(const SearchRequest(sort: 'newest')),
                  ),
                ),
              ),
              SliverPadding(
                padding: const EdgeInsetsDirectional.fromSTEB(
                  TbSpace.s4,
                  0,
                  TbSpace.s4,
                  TbSpace.s6,
                ),
                sliver: ListingGrid(offers: d.latest),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
