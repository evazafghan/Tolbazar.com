import 'dart:async';

import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/rating_models.dart';
import '../l10n/app_localizations.dart';
import '../widgets/async_view.dart';
import '../widgets/scope.dart';

/// Ratings (1–5 feedback; RATING_SYSTEM.md): what is waiting to be rated and what the customer
/// rated. Not Stars: nothing here reads or changes loyalty points.
class RatingsScreen extends StatefulWidget {
  const RatingsScreen({super.key});

  static Future<void> open(BuildContext context) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => const RatingsScreen()));

  @override
  State<RatingsScreen> createState() => _RatingsScreenState();
}

typedef _RatingsData = (List<RatingOpportunity>, MyRatingPage);

class _RatingsScreenState extends State<RatingsScreen> {
  int _reload = 0;
  final _older = <MyRating>[];
  String? _olderCursor;
  bool _loadingMore = false;

  Future<_RatingsData> _load() async {
    final api = context.readSession.api;
    _older.clear();
    _olderCursor = null;
    try {
      return await (api.ratingOpportunities(), api.myRatings()).wait;
    } on ParallelWaitError<dynamic, dynamic> catch (e) {
      final errors = e.errors as (AsyncError?, AsyncError?);
      throw (errors.$1 ?? errors.$2)!.error;
    }
  }

  Future<void> _more(String cursor) async {
    setState(() => _loadingMore = true);
    try {
      final page = await context.readSession.api.myRatings(cursor: cursor);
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

  Future<void> _rate({RatingOpportunity? open, MyRating? mine}) async {
    final saved = await RatingSheet.show(
      context,
      opportunity: open,
      rating: mine,
    );
    if (saved == true && mounted) {
      context.toast(context.l10n.ratings_saved);
      setState(() => _reload++);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final muted = Theme.of(context).textTheme.bodyMedium
        ?.copyWith(color: TbColors.textMutedStrong);
    return Scaffold(
      appBar: AppBar(title: Text(l.ratings_title)),
      body: AsyncView<_RatingsData>(
        reloadKey: (context.session.locale, _reload),
        load: _load,
        builder: (context, data, reload) {
          final (open, page) = data;
          final mine = [...page.data, ..._older];
          final cursor = _older.isEmpty ? page.nextCursor : _olderCursor;
          return RefreshIndicator(
            onRefresh: reload,
            child: ListView(
              key: const Key('ratings-list'),
              padding: const EdgeInsetsDirectional.all(TbSpace.s4),
              children: [
                Text(l.ratings_subtitle, style: muted),
                SectionHeader(title: l.ratings_toRate),
                if (open.isEmpty)
                  Text(
                    l.ratings_toRateEmpty,
                    key: const Key('ratings-open-empty'),
                  )
                else
                  for (final o in open)
                    _OpportunityCard(
                      o: o,
                      onRate: () => _rate(open: o),
                    ),
                SectionHeader(title: l.ratings_yours),
                if (mine.isEmpty)
                  Text(l.ratings_yoursEmpty)
                else
                  for (final r in mine)
                    _MyRatingTile(
                      r: r,
                      onEdit: () => _rate(mine: r),
                    ),
                if (cursor != null)
                  Padding(
                    padding: const EdgeInsetsDirectional.only(top: TbSpace.s2),
                    child: OutlinedButton(
                      key: const Key('ratings-more'),
                      onPressed: _loadingMore ? null : () => _more(cursor),
                      child: Text(l.ratings_more),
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

String _opportunityTitle(AppLocalizations l, RatingOpportunity o) =>
    o.subject == 'store'
    ? l.ratings_rateStore(o.store?.name ?? l.ratings_subjectStore)
    : o.driverName != null
    ? l.ratings_rateDriver(o.driverName!)
    : l.ratings_rateDriverNoName;

class _OpportunityCard extends StatelessWidget {
  const _OpportunityCard({required this.o, required this.onRate});
  final RatingOpportunity o;
  final VoidCallback onRate;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    return Card(
      key: Key('rate-${o.subject}-${o.vendorOrderUuid}'),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(_opportunityTitle(l, o), style: t.titleSmall),
            Text(
              '${l.ratings_order(o.vendorOrderNumber)} · ${l.ratings_rateBy(formatKabulDate(o.rateBy, context.locale))}',
              style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
            ),
            const SizedBox(height: TbSpace.s2),
            FilledButton(
              key: Key('rate-open-${o.subject}-${o.vendorOrderUuid}'),
              onPressed: onRate,
              child: Text(l.ratings_submit),
            ),
          ],
        ),
      ),
    );
  }
}

class _MyRatingTile extends StatelessWidget {
  const _MyRatingTile({required this.r, required this.onEdit});
  final MyRating r;
  final VoidCallback onEdit;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final (status, tone) = switch (r.status) {
      'published' => (l.ratings_status_published, TbTone.success),
      'pending_moderation' => (
        l.ratings_status_pending_moderation,
        TbTone.pending,
      ),
      'hidden' => (l.ratings_status_hidden, TbTone.danger),
      _ => (l.ratings_status_removed, TbTone.danger),
    };
    final title = r.subjectType == 'store'
        ? r.store?.name ?? l.ratings_subjectStore
        : l.ratings_subjectDriver;
    return Padding(
      key: Key('my-rating-${r.uuid}'),
      padding: const EdgeInsetsDirectional.symmetric(vertical: TbSpace.s2),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: TbSpace.s2,
            runSpacing: TbSpace.s1,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Text(title, style: t.titleSmall),
              RatingValue(value: r.overall),
              StatusBadge(label: status, tone: tone),
            ],
          ),
          Text(
            formatKabulDate(r.createdAt, context.locale),
            style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
          ),
          if (r.comment != null) Text(r.comment!),
          if (r.reply != null) StoreReply(body: r.reply!),
          if (r.canEdit)
            TextButton(
              key: Key('edit-${r.uuid}'),
              onPressed: onEdit,
              child: Text(
                '${l.ratings_edit} · ${l.ratings_editableUntil(formatKabulDate(r.editableUntil, context.locale))}',
              ),
            ),
          const Divider(),
        ],
      ),
    );
  }
}

/// "4.6 out of 5": a number with one decimal at most, in the locale's digits.
String ratingNumber(BuildContext context, num v) =>
    context.digits(v == v.roundToDouble() ? v.round() : v.toStringAsFixed(1));

/// A star and the score, read out as "4 out of 5".
class RatingValue extends StatelessWidget {
  const RatingValue({super.key, required this.value});
  final num value;

  @override
  Widget build(BuildContext context) {
    final n = ratingNumber(context, value);
    return Semantics(
      label: context.l10n.ratings_summary(n),
      excludeSemantics: true,
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.star, size: 18, color: TbColors.primaryDark),
          const SizedBox(width: TbSpace.s1),
          Text(n, style: const TextStyle(fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }
}

class StoreReply extends StatelessWidget {
  const StoreReply({super.key, required this.body});
  final String body;

  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsetsDirectional.only(
      start: TbSpace.s4,
      top: TbSpace.s1,
    ),
    padding: const EdgeInsetsDirectional.only(start: TbSpace.s3),
    decoration: const BoxDecoration(
      border: BorderDirectional(
        start: BorderSide(color: TbColors.primary, width: 2),
      ),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          context.l10n.ratings_storeReply,
          style: const TextStyle(fontWeight: FontWeight.w600),
        ),
        Text(body),
      ],
    ),
  );
}

/// The rating form: overall 1–5, optional topic scores and a comment. Pops true when saved.
class RatingSheet extends StatefulWidget {
  const RatingSheet({super.key, this.opportunity, this.rating})
    : assert((opportunity == null) != (rating == null));
  final RatingOpportunity? opportunity;
  final MyRating? rating;

  static Future<bool?> show(
    BuildContext context, {
    RatingOpportunity? opportunity,
    MyRating? rating,
  }) => showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (_) => RatingSheet(opportunity: opportunity, rating: rating),
  );

  @override
  State<RatingSheet> createState() => _RatingSheetState();
}

class _RatingSheetState extends State<RatingSheet> {
  late int? _overall = widget.rating?.overall;
  late final Map<String, int> _scores = {...?widget.rating?.scores};
  late final _comment = TextEditingController(text: widget.rating?.comment);
  bool _busy = false;
  String? _error;

  RatingSubject get _subject =>
      widget.opportunity?.subject ?? widget.rating!.topicSubject;

  @override
  void dispose() {
    _comment.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l = context.l10n;
    if (_overall == null) return setState(() => _error = l.ratings_choose);
    setState(() {
      _busy = true;
      _error = null;
    });
    final api = context.readSession.api;
    final comment = _comment.text.trim().isEmpty ? null : _comment.text.trim();
    try {
      final o = widget.opportunity;
      if (o != null) {
        await api.rate(
          vendorOrder: o.vendorOrderUuid,
          subject: o.subject,
          overall: _overall!,
          scores: _scores,
          comment: comment,
        );
      } else {
        await api.editRating(
          widget.rating!.uuid,
          overall: _overall!,
          scores: _scores,
          comment: comment,
        );
      }
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) setState(() => _error = context.errorText(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  String _topic(AppLocalizations l, String code) => switch (code) {
    'quality' => l.ratings_topic_quality,
    'communication' => l.ratings_topic_communication,
    'packaging' => l.ratings_topic_packaging,
    'preparation' => l.ratings_topic_preparation,
    'speed' => l.ratings_topic_speed,
    'behavior' => l.ratings_topic_behavior,
    _ => l.ratings_topic_handling,
  };

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final o = widget.opportunity;
    return Padding(
      padding: EdgeInsetsDirectional.only(
        start: TbSpace.s4,
        end: TbSpace.s4,
        bottom: MediaQuery.viewInsetsOf(context).bottom + TbSpace.s4,
      ),
      child: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            if (o != null)
              Text(_opportunityTitle(l, o), style: t.titleMedium)
            else
              Text(l.ratings_edit, style: t.titleMedium),
            const SizedBox(height: TbSpace.s2),
            Text(l.ratings_overall, style: t.titleSmall),
            // Star order is the score order, left to right in every locale.
            Directionality(
              textDirection: TextDirection.ltr,
              child: Row(
                children: [
                  for (var v = 1; v <= 5; v++)
                    IconButton(
                      key: Key('rating-overall-$v'),
                      tooltip: l.ratings_outOf(context.digits(v)),
                      isSelected: _overall == v,
                      onPressed: () => setState(() => _overall = v),
                      icon: Icon(
                        _overall != null && v <= _overall!
                            ? Icons.star
                            : Icons.star_border,
                        size: 32,
                        color: _overall != null && v <= _overall!
                            ? TbColors.primaryDark
                            : TbColors.textMutedStrong,
                      ),
                    ),
                ],
              ),
            ),
            if (_overall != null)
              Text(
                l.ratings_outOf(context.digits(_overall!)),
                style: t.bodySmall,
              ),
            const SizedBox(height: TbSpace.s2),
            Text(l.ratings_details, style: t.titleSmall),
            for (final code in ratingTopics[_subject]!)
              Row(
                children: [
                  Expanded(child: Text(_topic(l, code))),
                  DropdownButton<int>(
                    key: Key('rating-topic-$code'),
                    value: _scores[code],
                    hint: const Text('–'),
                    items: [
                      for (var v = 5; v >= 1; v--)
                        DropdownMenuItem(
                          value: v,
                          child: Text(l.ratings_outOf(context.digits(v))),
                        ),
                    ],
                    onChanged: (v) => setState(
                      () =>
                          v == null ? _scores.remove(code) : _scores[code] = v,
                    ),
                  ),
                ],
              ),
            const SizedBox(height: TbSpace.s2),
            TextField(
              key: const Key('rating-comment'),
              controller: _comment,
              maxLength: 1000,
              maxLines: 3,
              decoration: InputDecoration(
                labelText: l.ratings_comment,
                helperText: l.ratings_commentHint,
              ),
            ),
            if (_error != null)
              Padding(
                padding: const EdgeInsetsDirectional.only(top: TbSpace.s2),
                child: Text(
                  _error!,
                  key: const Key('rating-error'),
                  style: const TextStyle(color: TbColors.danger),
                ),
              ),
            const SizedBox(height: TbSpace.s3),
            FilledButton(
              key: const Key('rating-submit'),
              onPressed: _busy ? null : _submit,
              child: Text(
                _busy
                    ? l.ratings_saving
                    : o != null
                    ? l.ratings_submit
                    : l.ratings_save,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
