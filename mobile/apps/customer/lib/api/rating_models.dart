// Rating response models (/api/v1/me/rating-opportunities, /me/ratings, /ratings,
// /stores/{slug}/ratings). Ratings are 1–5 feedback, not Stars (loyalty points). They mirror
// the web contract (web/packages/api-client/src/schemas.ts, Ratings section) and are tested
// against the same responses recorded from the real API.
import 'models.dart';

/// store or driver.
typedef RatingSubject = String;

/// Topic codes seeded in rating_categories (RATING_SYSTEM.md §A2).
const ratingTopics = <RatingSubject, List<String>>{
  'store': ['quality', 'communication', 'packaging', 'preparation'],
  'driver': ['speed', 'behavior', 'handling', 'communication'],
};

class RatingStoreRef {
  const RatingStoreRef({required this.uuid, required this.slug, this.name});
  factory RatingStoreRef.fromJson(Json j) => RatingStoreRef(
    uuid: j['uuid'] as String,
    slug: j['slug'] as String,
    name: j['name'] as String?,
  );
  final String uuid;
  final String slug;
  final String? name;
}

/// Something the customer may rate now: a completed store order or a delivered courier.
class RatingOpportunity {
  const RatingOpportunity({
    required this.subject,
    required this.vendorOrderUuid,
    required this.vendorOrderNumber,
    this.store,
    this.driverName,
    required this.rateBy,
  });
  factory RatingOpportunity.fromJson(Json j) {
    final vo = j['vendor_order'] as Json;
    final s = j['store'] as Json?;
    return RatingOpportunity(
      subject: j['subject'] as String,
      vendorOrderUuid: vo['uuid'] as String,
      vendorOrderNumber: vo['number'] as String,
      store: s == null ? null : RatingStoreRef.fromJson(s),
      driverName: (j['driver'] as Json?)?['name'] as String?,
      rateBy: DateTime.parse(j['rate_by'] as String),
    );
  }
  final RatingSubject subject;
  final String vendorOrderUuid;
  final String vendorOrderNumber;
  final RatingStoreRef? store;
  final String? driverName;
  final DateTime rateBy;
}

/// A published rating as everyone sees it (the rater as "First L.").
class PublicRating {
  const PublicRating({
    required this.uuid,
    required this.overall,
    required this.scores,
    this.comment,
    this.raterName,
    required this.edited,
    required this.createdAt,
    this.reply,
  });
  factory PublicRating.fromJson(Json j) => PublicRating(
    uuid: j['uuid'] as String,
    overall: j['overall'] as int,
    scores: {
      for (final e in (j['scores'] as Json).entries) e.key: e.value as int,
    },
    comment: j['comment'] as String?,
    raterName: (j['rater'] as Json)['name'] as String?,
    edited: j['edited'] as bool,
    createdAt: DateTime.parse(j['created_at'] as String),
    reply: (j['response'] as Json?)?['body'] as String?,
  );
  final String uuid;
  final int overall;
  final Map<String, int> scores;
  final String? comment;
  final String? raterName;
  final bool edited;
  final DateTime createdAt;

  /// The store's public reply, if any.
  final String? reply;
}

/// The customer's own rating, with its moderation status and edit window.
class MyRating extends PublicRating {
  const MyRating({
    required super.uuid,
    required super.overall,
    required super.scores,
    super.comment,
    super.raterName,
    required super.edited,
    required super.createdAt,
    super.reply,
    required this.subjectType,
    this.store,
    required this.status,
    required this.editableUntil,
    required this.canEdit,
  });
  factory MyRating.fromJson(Json j) {
    final p = PublicRating.fromJson(j);
    final s = j['subject'] as Json;
    final store = s['store'] as Json?;
    return MyRating(
      uuid: p.uuid,
      overall: p.overall,
      scores: p.scores,
      comment: p.comment,
      raterName: p.raterName,
      edited: p.edited,
      createdAt: p.createdAt,
      reply: p.reply,
      subjectType: s['type'] as String,
      store: store == null ? null : RatingStoreRef.fromJson(store),
      status: j['status'] as String,
      editableUntil: DateTime.parse(j['editable_until'] as String),
      canEdit: j['can_edit'] as bool,
    );
  }

  /// store, driver or vendor_driver.
  final String subjectType;
  final RatingStoreRef? store;

  /// published, pending_moderation, hidden or removed.
  final String status;
  final DateTime editableUntil;
  final bool canEdit;

  /// The topic set this rating uses (a store's own courier is rated like a driver).
  RatingSubject get topicSubject => subjectType == 'store' ? 'store' : 'driver';
}

class MyRatingPage {
  const MyRatingPage({required this.data, this.nextCursor});
  factory MyRatingPage.fromJson(Json j) => MyRatingPage(
    data: [for (final r in j['data'] as List) MyRating.fromJson(r as Json)],
    nextCursor: (j['meta'] as Json)['next_cursor'] as String?,
  );
  final List<MyRating> data;
  final String? nextCursor;
}

class RatingCategoryAverage {
  const RatingCategoryAverage({
    required this.code,
    this.name,
    required this.average,
    required this.count,
  });
  final String code;
  final String? name;
  final num average;
  final int count;
}

class RatingSummary {
  const RatingSummary({
    this.average,
    required this.count,
    required this.distribution,
    required this.categories,
  });
  factory RatingSummary.fromJson(Json j) => RatingSummary(
    average: j['average'] as num?,
    count: j['count'] as int,
    distribution: {
      for (final e in (j['distribution'] as Json).entries)
        int.parse(e.key): e.value as int,
    },
    categories: [
      for (final c in j['categories'] as List)
        RatingCategoryAverage(
          code: (c as Json)['code'] as String,
          name: c['name'] as String?,
          average: c['average'] as num,
          count: c['count'] as int,
        ),
    ],
  );
  final num? average;
  final int count;

  /// How many ratings gave each score, 1 to 5.
  final Map<int, int> distribution;
  final List<RatingCategoryAverage> categories;
}

class StoreRatingPage {
  const StoreRatingPage({
    required this.data,
    this.nextCursor,
    required this.summary,
  });
  factory StoreRatingPage.fromJson(Json j) {
    final meta = j['meta'] as Json;
    return StoreRatingPage(
      data: [
        for (final r in j['data'] as List) PublicRating.fromJson(r as Json),
      ],
      nextCursor: meta['next_cursor'] as String?,
      summary: RatingSummary.fromJson(meta['summary'] as Json),
    );
  }
  final List<PublicRating> data;
  final String? nextCursor;
  final RatingSummary summary;
}
