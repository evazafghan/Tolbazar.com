// Auction response models (/api/v1/auctions, /me/auction-*). They mirror the web
// contract (web/packages/api-client/src/schemas.ts, auction section) and are tested
// against the same responses recorded from the real API.
import 'models.dart';

/// draft, pending_review, scheduled, live, won, unsold, cancelled, rejected.
typedef AuctionStatus = String;

/// awaiting_fulfillment, completed, payment_failed, disputed, refunded.
typedef AuctionTransactionStatus = String;

/// Reasons a buyer may give when reporting a problem (same list as the API).
const disputeReasons = ['not_received', 'not_as_described', 'damaged', 'other'];

DateTime? _date(Object? v) => v == null ? null : DateTime.parse(v as String);

class AuctionImage {
  const AuctionImage({required this.uuid, required this.urls});
  factory AuctionImage.fromJson(Json j) => AuctionImage(
    uuid: j['uuid'] as String,
    urls: ImageSet.fromJson(j['urls'] as Json),
  );
  static AuctionImage? maybe(Object? j) =>
      j == null ? null : AuctionImage.fromJson(j as Json);

  final String uuid;
  final ImageSet urls;
}

class AuctionFulfillment {
  const AuctionFulfillment({
    required this.pickup,
    required this.sellerDelivery,
  });
  factory AuctionFulfillment.fromJson(Json j) => AuctionFulfillment(
    pickup: j['pickup'] as bool,
    sellerDelivery: j['seller_delivery'] as bool,
  );
  final bool pickup;
  final bool sellerDelivery;
}

/// What the signed-in customer is to this auction (absent for guests).
class AuctionViewer {
  const AuctionViewer({
    required this.isSeller,
    required this.isLeading,
    required this.watching,
    this.hasBid = false,
  });
  factory AuctionViewer.fromJson(Json j) => AuctionViewer(
    isSeller: j['is_seller'] as bool,
    isLeading: j['is_leading'] as bool,
    watching: j['watching'] as bool,
    hasBid: j['has_bid'] as bool? ?? false,
  );
  final bool isSeller;
  final bool isLeading;
  final bool watching;

  /// Has bid on this auction at all: with [isLeading] false, the customer has been outbid.
  final bool hasBid;
}

/// An auction as listed (summary) or opened (with [description] and anti-sniping rules).
class Auction {
  const Auction({
    required this.uuid,
    required this.number,
    required this.status,
    this.title,
    required this.condition,
    this.categoryName,
    this.provinceName,
    this.sellerUuid,
    this.sellerName,
    required this.startingPrice,
    this.currentPrice,
    this.minimumBid,
    required this.minIncrement,
    required this.bidCount,
    required this.hasReserve,
    required this.reserveMet,
    required this.startsAt,
    required this.endsAt,
    required this.extensionsUsed,
    required this.fulfillment,
    required this.images,
    this.viewer,
    this.description,
    this.antiSnipingWindow,
    this.antiSnipingExtension,
    this.myHighestBid,
    this.details,
  });

  factory Auction.fromJson(Json j) {
    final seller = j['seller'] as Json?;
    final reserve = j['reserve'] as Json;
    final anti = j['anti_sniping'] as Json?;
    return Auction(
      uuid: j['uuid'] as String,
      number: j['number'] as String,
      status: j['status'] as String,
      title: j['title'] as String?,
      condition: j['condition'] as String,
      categoryName: (j['category'] as Json?)?['name'] as String?,
      provinceName: (j['province'] as Json?)?['name'] as String?,
      sellerUuid: seller?['uuid'] as String?,
      sellerName: seller?['display_name'] as String?,
      startingPrice: Money.fromJson(j['starting_price'] as Json),
      currentPrice: Money.maybe(j['current_price']),
      minimumBid: Money.maybe(j['minimum_bid']),
      minIncrement: Money.fromJson(j['min_increment'] as Json),
      bidCount: j['bid_count'] as int,
      hasReserve: reserve['has_reserve'] as bool,
      reserveMet: reserve['met'] as bool,
      startsAt: DateTime.parse(j['starts_at'] as String),
      endsAt: DateTime.parse(j['ends_at'] as String),
      extensionsUsed: j['extensions_used'] as int,
      fulfillment: AuctionFulfillment.fromJson(j['fulfillment'] as Json),
      images: [
        for (final i in j['images'] as List) AuctionImage.fromJson(i as Json),
      ],
      viewer: j['viewer'] == null
          ? null
          : AuctionViewer.fromJson(j['viewer'] as Json),
      description: j['description'] as String?,
      antiSnipingWindow: anti?['window_seconds'] as int?,
      antiSnipingExtension: anti?['extension_seconds'] as int?,
      myHighestBid: Money.maybe(j['my_highest_bid']),
      details: VerticalDetails.maybe(j['details']),
    );
  }

  final String uuid;
  final String number;
  final AuctionStatus status;
  final String? title;
  final String condition;
  final String? categoryName;
  final String? provinceName;
  final String? sellerUuid;
  final String? sellerName;
  final Money startingPrice;

  /// Null until the first bid.
  final Money? currentPrice;

  /// Only while scheduled or live.
  final Money? minimumBid;
  final Money minIncrement;
  final int bidCount;
  final bool hasReserve;
  final bool reserveMet;
  final DateTime startsAt;
  final DateTime endsAt;
  final int extensionsUsed;
  final AuctionFulfillment fulfillment;
  final List<AuctionImage> images;
  final AuctionViewer? viewer;

  // Detail only.
  final String? description;

  /// Vertical details (opened auctions only).
  final VerticalDetails? details;
  final int? antiSnipingWindow;
  final int? antiSnipingExtension;

  /// "My bids" only.
  final Money? myHighestBid;

  /// The price to show: the current bid, or the starting price before any bid.
  Money get shownPrice => currentPrice ?? startingPrice;
}

class AuctionPage {
  const AuctionPage({
    required this.data,
    required this.page,
    required this.lastPage,
    required this.total,
  });
  factory AuctionPage.fromJson(Json j) {
    final meta = j['meta'] as Json;
    return AuctionPage(
      data: [for (final a in j['data'] as List) Auction.fromJson(a as Json)],
      page: meta['page'] as int,
      lastPage: meta['last_page'] as int,
      total: meta['total'] as int,
    );
  }
  final List<Auction> data;
  final int page;
  final int lastPage;
  final int total;
}

class AuctionBid {
  const AuctionBid({
    required this.uuid,
    required this.bidder,
    required this.isYou,
    required this.amount,
    required this.placedAt,
  });
  factory AuctionBid.fromJson(Json j) => AuctionBid(
    uuid: j['uuid'] as String,
    bidder: j['bidder'] as String,
    isYou: j['is_you'] as bool,
    amount: Money.fromJson(j['amount'] as Json),
    placedAt: DateTime.parse(j['placed_at'] as String),
  );
  final String uuid;

  /// Masked per auction: "Bidder 1", "Bidder 2", … (see [bidderNumber]).
  final String bidder;
  final bool isYou;
  final Money amount;
  final DateTime placedAt;

  /// The number in the masked alias, shown with local digits.
  int get bidderNumber =>
      int.tryParse(RegExp(r'(\d+)$').firstMatch(bidder)?[1] ?? '') ?? 0;
}

class SellerPublic {
  const SellerPublic({
    required this.uuid,
    required this.displayName,
    this.bio,
    this.provinceName,
    required this.memberSince,
    this.liveAuctions,
    this.completedSales,
  });
  factory SellerPublic.fromJson(Json j) => SellerPublic(
    uuid: j['uuid'] as String,
    displayName: j['display_name'] as String,
    bio: j['bio'] as String?,
    provinceName: (j['province'] as Json?)?['name'] as String?,
    memberSince: DateTime.parse(j['member_since'] as String),
    liveAuctions: j['live_auctions'] as int?,
    completedSales: j['completed_sales'] as int?,
  );
  final String uuid;
  final String displayName;
  final String? bio;
  final String? provinceName;
  final DateTime memberSince;
  final int? liveAuctions;
  final int? completedSales;
}

class AuctionDispute {
  const AuctionDispute({
    required this.status,
    required this.reason,
    required this.description,
    this.resolution,
  });
  factory AuctionDispute.fromJson(Json j) => AuctionDispute(
    status: j['status'] as String,
    reason: j['reason'] as String,
    description: j['description'] as String,
    resolution: j['resolution'] as String?,
  );

  /// open, resolved_buyer, resolved_seller.
  final String status;
  final String reason;
  final String description;
  final String? resolution;
}

/// A won auction: the cash sale between the buyer and the seller.
class AuctionTransaction {
  const AuctionTransaction({
    required this.uuid,
    this.role,
    required this.status,
    required this.auctionUuid,
    required this.auctionNumber,
    this.auctionTitle,
    this.image,
    required this.fulfillment,
    required this.price,
    required this.paymentDueAt,
    this.fulfillmentMethod,
    this.handedOverAt,
    this.completedAt,
    this.counterpartyName,
    this.counterpartyPhone,
    this.dispute,
    this.commission,
  });
  factory AuctionTransaction.fromJson(Json j) {
    final a = j['auction'] as Json;
    final cp = j['counterparty'] as Json?;
    return AuctionTransaction(
      uuid: j['uuid'] as String,
      role: j['role'] as String?,
      status: j['status'] as String,
      auctionUuid: a['uuid'] as String,
      auctionNumber: a['number'] as String,
      auctionTitle: a['title'] as String?,
      image: AuctionImage.maybe(a['image']),
      fulfillment: AuctionFulfillment.fromJson(a['fulfillment'] as Json),
      price: Money.fromJson(j['price'] as Json),
      paymentDueAt: DateTime.parse(j['payment_due_at'] as String),
      fulfillmentMethod: j['fulfillment_method'] as String?,
      handedOverAt: _date(j['handed_over_at']),
      completedAt: _date(j['completed_at']),
      counterpartyName: cp?['name'] as String?,
      counterpartyPhone: cp?['phone'] as String?,
      dispute: j['dispute'] == null
          ? null
          : AuctionDispute.fromJson(j['dispute'] as Json),
      commission: j['commission'] == null
          ? null
          : Money.fromJson((j['commission'] as Json)['amount'] as Json),
    );
  }

  final String uuid;

  /// buyer or seller (the viewer's side).
  final String? role;
  final AuctionTransactionStatus status;
  final String auctionUuid;
  final String auctionNumber;
  final String? auctionTitle;
  final AuctionImage? image;
  final AuctionFulfillment fulfillment;
  final Money price;
  final DateTime paymentDueAt;

  /// pickup or seller_delivery, once handed over.
  final String? fulfillmentMethod;
  final DateTime? handedOverAt;
  final DateTime? completedAt;
  final String? counterpartyName;
  final String? counterpartyPhone;
  final AuctionDispute? dispute;

  /// Seller only.
  final Money? commission;

  bool get isSeller => role == 'seller';
}
