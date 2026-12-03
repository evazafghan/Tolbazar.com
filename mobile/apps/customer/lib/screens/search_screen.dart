import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../widgets/listing_grid.dart';
import '../widgets/scope.dart';

/// What to search for when the tab is opened from elsewhere (a category chip, "See all").
class SearchRequest {
  const SearchRequest({
    this.query,
    this.category,
    this.categoryName,
    this.sort,
  });
  final String? query;
  final String? category;
  final String? categoryName;
  final String? sort;
}

class SearchScreen extends StatefulWidget {
  const SearchScreen({super.key, required this.request});
  final SearchRequest request;

  @override
  State<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends State<SearchScreen> {
  static const _perPage = 20;
  final _text = TextEditingController();
  String? _category;
  String? _categoryName;
  String _sort = 'relevance';
  bool _inStock = false;

  final List<Offer> _results = [];
  int _total = 0;
  int _page = 0;
  bool _loading = false;
  Object? _error;
  Locale? _locale;
  int _generation = 0;

  @override
  void initState() {
    super.initState();
    _apply(widget.request);
  }

  @override
  void didUpdateWidget(SearchScreen old) {
    super.didUpdateWidget(old);
    if (!identical(old.request, widget.request)) _apply(widget.request);
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final locale = context.session.locale;
    if (_locale != null && _locale != locale) _search();
    _locale = locale;
  }

  void _apply(SearchRequest r) {
    _text.text = r.query ?? '';
    _category = r.category;
    _categoryName = r.categoryName;
    _sort = r.sort ?? 'relevance';
    WidgetsBinding.instance.addPostFrameCallback((_) => _search());
  }

  Future<void> _search({bool more = false}) async {
    final gen = more ? _generation : ++_generation;
    final page = more ? _page + 1 : 1;
    setState(() {
      _loading = true;
      _error = null;
      if (!more) _results.clear();
    });
    try {
      final r = await context.readSession.api.products(
        q: _text.text.trim(),
        category: _category,
        sort: _sort == 'relevance' ? null : _sort,
        inStock: _inStock ? true : null,
        page: page,
        perPage: _perPage,
      );
      if (!mounted || gen != _generation) return;
      setState(() {
        _results.addAll(r.data);
        _total = r.total;
        _page = page;
      });
    } catch (e) {
      if (mounted && gen == _generation) setState(() => _error = e);
    } finally {
      if (mounted && gen == _generation) setState(() => _loading = false);
    }
  }

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final sorts = {
      'relevance': l.search_sortRelevance,
      'price_asc': l.search_sortPriceAsc,
      'price_desc': l.search_sortPriceDesc,
      'newest': l.search_sortNewest,
    };
    return Scaffold(
      appBar: AppBar(
        title: TextField(
          controller: _text,
          textInputAction: TextInputAction.search,
          onSubmitted: (_) => _search(),
          decoration: InputDecoration(
            hintText: l.search_placeholder,
            prefixIcon: const Icon(Icons.search),
            isDense: true,
          ),
        ),
      ),
      body: CustomScrollView(
        slivers: [
          SliverPadding(
            padding: const EdgeInsetsDirectional.fromSTEB(
              TbSpace.s4,
              TbSpace.s2,
              TbSpace.s4,
              0,
            ),
            // Filters scroll sideways instead of wrapping or overflowing on narrow phones.
            sliver: SliverToBoxAdapter(
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children:
                      [
                            if (_category != null)
                              InputChip(
                                label: Text(_categoryName ?? _category!),
                                onDeleted: () {
                                  setState(
                                    () => _category = _categoryName = null,
                                  );
                                  _search();
                                },
                              ),
                            DropdownButton<String>(
                              value: _sort,
                              underline: const SizedBox.shrink(),
                              items: [
                                for (final e in sorts.entries)
                                  DropdownMenuItem(
                                    value: e.key,
                                    child: Text(e.value),
                                  ),
                              ],
                              onChanged: (v) {
                                setState(() => _sort = v!);
                                _search();
                              },
                            ),
                            FilterChip(
                              label: Text(l.search_inStockOnly),
                              selected: _inStock,
                              onSelected: (v) {
                                setState(() => _inStock = v);
                                _search();
                              },
                            ),
                          ]
                          .expand((w) => [w, const SizedBox(width: TbSpace.s2)])
                          .toList(),
                ),
              ),
            ),
          ),
          if (_results.isNotEmpty || (!_loading && _error == null))
            SliverPadding(
              padding: const EdgeInsetsDirectional.symmetric(
                horizontal: TbSpace.s4,
                vertical: TbSpace.s2,
              ),
              sliver: SliverToBoxAdapter(
                child: Text(
                  l.search_results(_total, context.digits(_total)),
                  style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
                ),
              ),
            ),
          if (!_loading && _error == null && _results.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: EmptyState(
                icon: Icons.search_off,
                title: l.search_noResults,
                message: l.search_noResultsHint,
              ),
            ),
          SliverPadding(
            padding: const EdgeInsetsDirectional.symmetric(
              horizontal: TbSpace.s4,
            ),
            sliver: ListingGrid(offers: _results),
          ),
          SliverPadding(
            padding: const EdgeInsetsDirectional.all(TbSpace.s4),
            sliver: SliverToBoxAdapter(
              child: Center(
                child: _loading
                    ? CircularProgressIndicator(
                        semanticsLabel: l.common_loading,
                      )
                    : _error != null
                    ? EmptyState(
                        icon: Icons.cloud_off_outlined,
                        title: l.error_title,
                        message: context.errorText(_error!),
                        actionLabel: l.common_retry,
                        onAction: () => _search(more: _results.isNotEmpty),
                      )
                    : _page * _perPage < _total
                    ? OutlinedButton(
                        onPressed: () => _search(more: true),
                        child: Text(l.common_next),
                      )
                    : const SizedBox.shrink(),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
