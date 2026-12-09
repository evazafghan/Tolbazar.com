import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../api/rating_models.dart';
import '../screens/ratings_screen.dart'
    show RatingValue, StoreReply, ratingNumber;
import 'scope.dart';

/// A store's customer ratings (feedback, not Stars): summary, ratings and a report action.
/// Loads on its own, so a failure hides this section and never the store.
class StoreRatings extends StatefulWidget {
  const StoreRatings({super.key, required this.slug});
  final String slug;

  @override
  State<StoreRatings> createState() => _StoreRatingsState();
}

class _StoreRatingsState extends State<StoreRatings> {
  StoreRatingPage? _page;
  final _ratings = <PublicRating>[];
  String? _cursor;
  bool _loading = false;
  Object? _locale;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final locale = context.session.locale;
    if (locale != _locale) {
      _locale = locale;
      _ratings.clear();
      _page = null;
      _load();
    }
  }

  Future<void> _load([String? cursor]) async {
    setState(() => _loading = true);
    try {
      final p = await context.readSession.api.storeRatings(
        widget.slug,
        cursor: cursor,
      );
      if (!mounted) return;
      setState(() {
        _page ??= p;
        _ratings.addAll(p.data);
        _cursor = p.nextCursor;
      });
    } catch (_) {
      // Leave the section out; the store page still works.
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final page = _page;
    if (page == null) return const SizedBox.shrink();
    final s = page.summary;
    return Column(
      key: const Key('store-ratings'),
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(title: l.ratings_section),
        if (s.count == 0 || s.average == null)
          Text(l.ratings_none)
        else
          _Summary(summary: s),
        for (final r in _ratings) _RatingTile(rating: r),
        if (_cursor != null)
          OutlinedButton(
            key: const Key('store-ratings-more'),
            onPressed: _loading ? null : () => _load(_cursor),
            child: Text(l.ratings_more),
          ),
      ],
    );
  }
}

class _Summary extends StatelessWidget {
  const _Summary({required this.summary});
  final RatingSummary summary;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final s = summary;
    return Card(
      key: const Key('rating-summary'),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l.ratings_summary(ratingNumber(context, s.average!)),
              style: t.titleLarge?.copyWith(fontWeight: FontWeight.bold),
            ),
            Text(
              l.ratings_count(context.digits(s.count)),
              style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
            ),
            const SizedBox(height: TbSpace.s2),
            for (var v = 5; v >= 1; v--)
              Row(
                children: [
                  SizedBox(width: 16, child: Text(context.digits(v))),
                  Expanded(
                    child: ExcludeSemantics(
                      child: LinearProgressIndicator(
                        value: (s.distribution[v] ?? 0) / s.count,
                        color: TbColors.primaryDark,
                        backgroundColor: TbColors.primarySoft,
                      ),
                    ),
                  ),
                  SizedBox(
                    width: 32,
                    child: Text(
                      context.digits(s.distribution[v] ?? 0),
                      textAlign: TextAlign.end,
                    ),
                  ),
                ],
              ),
            if (s.categories.isNotEmpty) const Divider(height: TbSpace.s6),
            for (final c in s.categories)
              Row(
                children: [
                  Expanded(child: Text(c.name ?? c.code)),
                  Text(l.ratings_summary(ratingNumber(context, c.average))),
                ],
              ),
          ],
        ),
      ),
    );
  }
}

class _RatingTile extends StatelessWidget {
  const _RatingTile({required this.rating});
  final PublicRating rating;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final r = rating;
    return Padding(
      key: Key('rating-${r.uuid}'),
      padding: const EdgeInsetsDirectional.symmetric(vertical: TbSpace.s2),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              RatingValue(value: r.overall),
              const SizedBox(width: TbSpace.s2),
              Expanded(
                child: Text(
                  r.raterName ?? l.ratings_customer,
                  style: t.titleSmall,
                ),
              ),
              IconButton(
                key: Key('report-${r.uuid}'),
                tooltip: l.ratings_report,
                icon: const Icon(Icons.flag_outlined),
                onPressed: () => _report(context, r.uuid),
              ),
            ],
          ),
          Text(
            [
              formatKabulDate(r.createdAt, context.locale),
              if (r.edited) l.ratings_edited,
            ].join(' · '),
            style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
          ),
          if (r.comment != null) Text(r.comment!),
          if (r.reply != null) StoreReply(body: r.reply!),
          const Divider(),
        ],
      ),
    );
  }
}

const _reasons = ['spam', 'abusive', 'personal_info', 'fake', 'other'];

Future<void> _report(BuildContext context, String rating) async {
  final l = context.l10n;
  final reason = await showDialog<String>(
    context: context,
    builder: (ctx) {
      var picked = 'abusive';
      return StatefulBuilder(
        builder: (ctx, set) => AlertDialog(
          title: Text(l.ratings_reportTitle),
          content: RadioGroup<String>(
            groupValue: picked,
            onChanged: (v) => set(() => picked = v ?? picked),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                for (final r in _reasons)
                  RadioListTile<String>(
                    key: Key('report-reason-$r'),
                    value: r,
                    contentPadding: EdgeInsetsDirectional.zero,
                    title: Text(switch (r) {
                      'spam' => l.ratings_reason_spam,
                      'abusive' => l.ratings_reason_abusive,
                      'personal_info' => l.ratings_reason_personal_info,
                      'fake' => l.ratings_reason_fake,
                      _ => l.ratings_reason_other,
                    }),
                  ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: Text(l.ratings_cancel),
            ),
            FilledButton(
              key: const Key('report-send'),
              onPressed: () => Navigator.of(ctx).pop(picked),
              child: Text(l.ratings_report),
            ),
          ],
        ),
      );
    },
  );
  if (reason == null || !context.mounted) return;
  try {
    await context.readSession.api.reportRating(rating, reason);
    if (context.mounted) context.toast(l.ratings_reported);
  } on ApiException catch (e) {
    if (context.mounted) context.toast(context.errorText(e));
  }
}
