import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/auction_models.dart';
import '../widgets/async_view.dart';
import '../widgets/auction_widgets.dart';
import '../widgets/scope.dart';
import 'my_auctions_screen.dart';
import 'signin_screen.dart';

/// Browse auctions: live, starting soon or ended, sorted, a page at a time.
class AuctionsScreen extends StatefulWidget {
  const AuctionsScreen({super.key});

  static Future<void> open(BuildContext context) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => const AuctionsScreen()));

  @override
  State<AuctionsScreen> createState() => _AuctionsScreenState();
}

class _AuctionsScreenState extends State<AuctionsScreen> {
  String _status = 'live';
  String _sort = 'ending_soon';
  int _page = 1;

  static const _sorts = [
    'ending_soon',
    'newest',
    'price_asc',
    'price_desc',
    'most_bids',
  ];

  String _sortLabel(String s) {
    final l = context.l10n;
    return switch (s) {
      'newest' => l.auctions_sort_newest,
      'price_asc' => l.auctions_sort_price_asc,
      'price_desc' => l.auctions_sort_price_desc,
      'most_bids' => l.auctions_sort_most_bids,
      _ => l.auctions_sort_ending_soon,
    };
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final session = context.session;
    final tabs = {
      'live': l.auctions_tabs_live,
      'scheduled': l.auctions_tabs_scheduled,
      'ended': l.auctions_tabs_ended,
    };
    return Scaffold(
      appBar: AppBar(
        title: Text(l.auctions_title),
        actions: [
          IconButton(
            key: const Key('my-auctions'),
            tooltip: l.auctions_my_title,
            icon: const Icon(Icons.gavel_outlined),
            onPressed: () => session.signedIn
                ? MyAuctionsScreen.open(context)
                : SignInScreen.open(context),
          ),
          PopupMenuButton<String>(
            key: const Key('auction-sort'),
            tooltip: l.auctions_sort_label,
            icon: const Icon(Icons.sort),
            initialValue: _sort,
            onSelected: (s) => setState(() {
              _sort = s;
              _page = 1;
            }),
            itemBuilder: (_) => [
              for (final s in _sorts)
                PopupMenuItem(value: s, child: Text(_sortLabel(s))),
            ],
          ),
        ],
      ),
      body: AsyncView<AuctionPage>(
        reloadKey: (_status, _sort, _page, session.locale, session.signedIn),
        load: () => context.readSession.api.auctions(
          status: _status,
          sort: _sort,
          page: _page,
        ),
        builder: (context, page, reload) => RefreshIndicator(
          onRefresh: reload,
          child: CustomScrollView(
            slivers: [
              SliverPadding(
                padding: const EdgeInsetsDirectional.fromSTEB(
                  TbSpace.s4,
                  TbSpace.s3,
                  TbSpace.s4,
                  TbSpace.s3,
                ),
                sliver: SliverToBoxAdapter(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l.auctions_subtitle,
                        style: Theme.of(context).textTheme.bodySmall,
                      ),
                      const SizedBox(height: TbSpace.s2),
                      Wrap(
                        spacing: TbSpace.s2,
                        runSpacing: TbSpace.s2,
                        children: [
                          for (final e in tabs.entries)
                            ChoiceChip(
                              key: Key('auction-tab-${e.key}'),
                              label: Text(e.value),
                              selected: _status == e.key,
                              onSelected: (_) => setState(() {
                                _status = e.key;
                                _page = 1;
                              }),
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
              if (page.data.isEmpty)
                SliverFillRemaining(
                  hasScrollBody: false,
                  child: EmptyState(
                    icon: Icons.gavel_outlined,
                    title: l.auctions_empty,
                  ),
                )
              else
                SliverPadding(
                  padding: const EdgeInsetsDirectional.symmetric(
                    horizontal: TbSpace.s4,
                  ),
                  sliver: AuctionGrid(auctions: page.data),
                ),
              if (page.lastPage > 1)
                SliverPadding(
                  padding: const EdgeInsetsDirectional.all(TbSpace.s4),
                  sliver: SliverToBoxAdapter(
                    child: Row(
                      children: [
                        TextButton(
                          onPressed: _page > 1
                              ? () => setState(() => _page--)
                              : null,
                          child: Text(l.common_previous),
                        ),
                        Expanded(
                          child: Text(
                            l.common_pageOf(
                              context.digits(page.page),
                              context.digits(page.lastPage),
                            ),
                            textAlign: TextAlign.center,
                          ),
                        ),
                        TextButton(
                          onPressed: _page < page.lastPage
                              ? () => setState(() => _page++)
                              : null,
                          child: Text(l.common_next),
                        ),
                      ],
                    ),
                  ),
                ),
              const SliverToBoxAdapter(child: SizedBox(height: TbSpace.s6)),
            ],
          ),
        ),
      ),
    );
  }
}
