import '../config.dart';

class Book {
  Book({
    required this.id,
    required this.title,
    required this.price,
    this.stockQuantity = 0,
    this.isbn,
    this.category,
    this.authors,
    this.warehouse,
    this.description,
    this.pages,
    this.publishYear,
    this.publisher,
    this.publishers,
    this.publisherIds,
    this.size,
    this.weight,
    this.coverImage,
    this.coverImageThumb,
    this.prices = const {},
    this.editionNumber,
    this.discountPercent,
    this.condition = 'new',
    this.isVisible = true,
    this.isSold = false,
  });

  final String id;
  final String title;
  final double price;
  final int stockQuantity;
  final String? isbn;
  final Category? category;
  final List<Author>? authors;
  final Publisher? publisher;
  final List<Publisher>? publishers;
  final List<String>? publisherIds;
  final Warehouse? warehouse;
  final String? description;
  final int? pages;
  final int? publishYear;
  final String? size;
  final double? weight;
  final String? coverImage;
  final String? coverImageThumb;
  /// ISO currency code → amount. Missing codes are not offered.
  final Map<String, double> prices;
  final int? editionNumber;
  final int? discountPercent;
  final String condition;
  final bool isVisible;
  final bool isSold;

  bool get isUsed => condition.toLowerCase() == 'used';

  bool get isPurchasable => isVisible && !isSold && stockQuantity > 0;

  String get defaultCurrencyCode {
    final code = publisher?.defaultCurrencyCode ??
        publishers
            ?.map((p) => p.defaultCurrencyCode)
            .whereType<String>()
            .map((c) => c.trim().toUpperCase())
            .firstWhere((c) => c.isNotEmpty, orElse: () => '');
    return (code == null || code.isEmpty) ? 'USD' : code;
  }

  /// Price in the shopper currency, or in another currency this book is sold in.
  BookPriceOffer? offerForCurrency(String currencyCode) {
    final preferred = currencyCode.toUpperCase();
    final preferredAmount = _amountIn(preferred);
    if (preferredAmount != null) {
      return BookPriceOffer(
        amount: preferredAmount,
        currencyCode: preferred,
        usingAlternate: false,
      );
    }
    final fallback = defaultCurrencyCode;
    final fallbackAmount = _amountIn(fallback);
    if (fallbackAmount != null) {
      return BookPriceOffer(
        amount: fallbackAmount,
        currencyCode: fallback,
        usingAlternate: true,
      );
    }
    for (final entry in prices.entries) {
      return BookPriceOffer(
        amount: entry.value,
        currencyCode: entry.key,
        usingAlternate: entry.key != preferred,
      );
    }
    return null;
  }

  double? _amountIn(String currencyCode) {
    final code = currencyCode.toUpperCase();
    final explicit = prices[code];
    if (explicit != null) return explicit;
    if (code == defaultCurrencyCode) return price;
    return null;
  }

  /// Price in [currencyCode]. Null when this publisher does not sell the book in it.
  double? priceForCurrency(String currencyCode) {
    final offer = offerForCurrency(currencyCode);
    if (offer == null || offer.usingAlternate) return null;
    return offer.amount;
  }

  String symbolForCurrency(String currencyCode) {
    final code = currencyCode.toUpperCase();
    final lists = [
      publisher?.currencies ?? const <ShopCurrencyInfo>[],
      ...?publishers?.map((p) => p.currencies),
    ];
    for (final list in lists) {
      for (final currency in list) {
        if (currency.code == code && currency.symbol.trim().isNotEmpty) {
          return currency.symbol.trim();
        }
      }
    }
    if (code == defaultCurrencyCode) {
      final fallback = currencySymbol.trim();
      if (fallback.isNotEmpty) return fallback;
    }
    return code;
  }

  String get currencySymbol {
    final symbol = [
      publisher?.currencySymbol,
      ...?publishers?.map((publisher) => publisher.currencySymbol),
    ].whereType<String>().map((symbol) => symbol.trim()).firstWhere(
          (symbol) => symbol.isNotEmpty,
          orElse: () => r'$',
        );
    return symbol;
  }

  /// Well-known placeholder hosts that don't count as real covers.
  static const _placeholderHosts = [
    'via.placeholder.com',
    'placeholder.com',
    'placehold.co',
    'placehold.it',
    'placekitten.com',
    'dummyimage.com',
  ];

  static bool _isRealCoverUrl(String? url) {
    if (url == null || url.isEmpty) return false;
    final l = url.toLowerCase();
    if (l == 'null' || l == 'undefined') return false;
    return !_placeholderHosts.any((h) => l.contains(h));
  }

  /// True when the book has at least one real cover image URL (thumb or full).
  bool get hasCover =>
      _isRealCoverUrl(coverImageThumb?.trim()) ||
      _isRealCoverUrl(coverImage?.trim());

  /// Publishers for display (multi + legacy single).
  List<Publisher> get displayPublishers {
    final multi = publishers
            ?.where((p) => (p.name ?? '').trim().isNotEmpty)
            .toList() ??
        const <Publisher>[];
    if (multi.isNotEmpty) return multi;
    if (publisher != null && (publisher!.name ?? '').trim().isNotEmpty) {
      return [publisher!];
    }
    return const [];
  }

  /// Authors for display.
  List<Author> get displayAuthors =>
      authors?.where((a) => (a.name ?? '').trim().isNotEmpty).toList() ??
      const <Author>[];

  static Map<String, double> _parsePrices(dynamic raw) {
    if (raw is! Map) return const {};
    final prices = <String, double>{};
    raw.forEach((key, value) {
      final code = key.toString().toUpperCase();
      if (!RegExp(r'^[A-Z]{3}$').hasMatch(code)) return;
      if (value is num) prices[code] = value.toDouble();
    });
    return prices;
  }

  static String? _fixUrl(String? url) {
    if (url == null || url.isEmpty) return null;
    final parsed = Uri.tryParse(url);
    if (parsed == null) return url;
    if (parsed.host == 'localhost' || parsed.host == '127.0.0.1') {
      final base = Uri.parse(apiBaseUrl);
      return Uri(
        scheme: base.scheme,
        host: base.host,
        port: base.hasPort ? base.port : null,
        path: parsed.path,
        query: parsed.query.isEmpty ? null : parsed.query,
      ).toString();
    }
    return url;
  }

  factory Book.fromJson(Map<String, dynamic> json) {
    return Book(
      id: '${json['_id'] ?? json['id'] ?? ''}',
      title: json['title'] ?? '',
      price: (json['price'] as num?)?.toDouble() ?? 0.0,
      stockQuantity: (json['stock_quantity'] as num?)?.toInt() ?? 0,
      isbn: json['isbn']?.toString(),
      category: json['category'] is Map
          ? Category.fromJson(Map<String, dynamic>.from(json['category'] as Map))
          : null,
      authors: (json['authors'] as List?)
          ?.whereType<Map>()
          .map((e) => Author.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
      warehouse: json['warehouse'] is Map
          ? Warehouse.fromJson({
              ...Map<String, dynamic>.from(json['warehouse'] as Map),
              if ((json['warehouse'] as Map)['_id'] == null &&
                  (json['warehouse'] as Map)['id'] == null &&
                  json['warehouse_id'] != null)
                '_id': json['warehouse_id'],
            })
          : (json['warehouse_id'] != null
              ? Warehouse(id: '${json['warehouse_id']}', name: null)
              : null),
      description: json['description']?.toString(),
      pages: (json['pages'] as num?)?.toInt(),
      publishYear: (json['publish_year'] as num?)?.toInt(),
      publisher: json['publisher'] != null
          ? (json['publisher'] is String
              ? Publisher(id: '${json['publisher_id'] ?? ''}', name: json['publisher'])
              : Publisher.fromJson({
                  ...Map<String, dynamic>.from(json['publisher'] as Map),
                  if ((json['publisher'] as Map)['_id'] == null &&
                      (json['publisher'] as Map)['id'] == null &&
                      json['publisher_id'] != null)
                    '_id': json['publisher_id'],
                }))
          : (json['publisher_id'] != null
              ? Publisher(id: '${json['publisher_id']}', name: null)
              : null),
      publishers: () {
        if (json['publishers'] is List) {
          return (json['publishers'] as List)
              .whereType<Map>()
              .map((e) => Publisher.fromJson(Map<String, dynamic>.from(e)))
              .toList();
        }
        return null;
      }(),
      publisherIds: () {
        if (json['publisher_ids'] is List) {
          return (json['publisher_ids'] as List)
              .map((e) => e.toString())
              .where((e) => e.isNotEmpty)
              .toList();
        }
        if (json['publisher_id'] != null) {
          return ['${json['publisher_id']}'];
        }
        return null;
      }(),
      size: json['size']?.toString(),
      weight: (json['weight'] as num?)?.toDouble(),
      coverImage: _fixUrl(json['cover_image']?.toString()),
      coverImageThumb: _fixUrl(json['cover_image_thumb']?.toString()),
      prices: _parsePrices(json['prices']),
      editionNumber: (json['edition_number'] as num?)?.toInt(),
      discountPercent: (json['discount_percent'] as num?)?.toInt(),
      condition: (json['condition']?.toString().toLowerCase() == 'used') ? 'used' : 'new',
      isVisible: json['is_visible'] == null ? true : json['is_visible'] == true,
      isSold: json['is_sold'] == true,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      '_id': id,
      'title': title,
      'price': price,
      'stock_quantity': stockQuantity,
      'isbn': isbn,
      'author_ids': authors?.map((a) => a.id).toList(),
      'category_id': category?.id,
      'description': description,
      'pages': pages,
      'publish_year': publishYear,
      'publisher': publisher,
      'size': size,
      'weight': weight,
      'cover_image': coverImage,
      'cover_image_thumb': coverImageThumb,
      'edition_number': editionNumber,
      'discount_percent': discountPercent,
      'condition': condition,
      'is_visible': isVisible,
      'is_sold': isSold,
    };
  }
}


class BookPriceOffer {
  const BookPriceOffer({
    required this.amount,
    required this.currencyCode,
    required this.usingAlternate,
  });

  final double amount;
  final String currencyCode;
  final bool usingAlternate;
}

class Category {
  Category({
    required this.id,
    this.parentId,
    this.deweyCode,
    this.subjectTitleEn,
    this.subjectTitleAr,
    this.subjectNumber,
  });

  final String id;
  final int? parentId;
  final String? deweyCode;
  final String? subjectTitleEn;
  final String? subjectTitleAr;
  final String? subjectNumber;

  /// Arabic title in Arabic mode, otherwise English, then the Dewey code.
  String displayTitle(String languageCode) {
    final arabic = languageCode.toLowerCase().startsWith('ar');
    final preferred = arabic ? subjectTitleAr : subjectTitleEn;
    final fallback = arabic ? subjectTitleEn : subjectTitleAr;
    for (final value in [preferred, fallback, deweyCode]) {
      final text = value?.trim() ?? '';
      if (text.isNotEmpty) return text;
    }
    return '';
  }

  factory Category.fromJson(Map<String, dynamic> json) {
    final id = json['_id'] ?? json['id'] ?? '';
    final parentRaw = json['parent_id'];
    return Category(
      id: id.toString(),
      parentId: parentRaw == null ? null : int.tryParse(parentRaw.toString()),
      deweyCode: json['dewey_code'],
      subjectTitleEn: json['subject_title_en'],
      subjectTitleAr: json['subject_title_ar'],
      subjectNumber: json['subject_number']?.toString(),
    );
  }
}

class Publisher {
  Publisher({
    required this.id,
    this.name,
    this.currencySymbol,
    this.defaultCurrencyCode,
    this.currencies = const [],
  });

  final String id;
  final String? name;
  final String? currencySymbol;
  final String? defaultCurrencyCode;
  final List<ShopCurrencyInfo> currencies;

  factory Publisher.fromJson(Map<String, dynamic> json) {
    final id = json['_id'] ?? json['id'] ?? '';
    final settings = json['public_settings'] ?? json['settings'];
    final currencies = <ShopCurrencyInfo>[];
    if (settings is Map) {
      final rawList = settings['currencies'];
      if (rawList is List) {
        for (final item in rawList) {
          if (item is Map) {
            final code = item['code']?.toString().toUpperCase() ?? '';
            if (RegExp(r'^[A-Z]{3}$').hasMatch(code)) {
              currencies.add(
                ShopCurrencyInfo(
                  code: code,
                  symbol: item['symbol']?.toString() ?? code,
                  name: item['name']?.toString() ?? code,
                ),
              );
            }
          }
        }
      }
    }
    return Publisher(
      id: id.toString(),
      name: json['name'],
      currencySymbol: settings is Map
          ? settings['currency_symbol']?.toString()
          : json['currency_symbol']?.toString(),
      defaultCurrencyCode: settings is Map
          ? settings['default_currency_code']?.toString().toUpperCase()
          : null,
      currencies: currencies,
    );
  }
}

class ShopCurrencyInfo {
  const ShopCurrencyInfo({
    required this.code,
    required this.symbol,
    this.name = '',
  });

  final String code;
  final String symbol;
  final String name;
}

class Warehouse {
  Warehouse({required this.id, this.name, this.city, this.country});

  final String id;
  final String? name;
  final String? city;
  final String? country;

  factory Warehouse.fromJson(Map<String, dynamic> json) {
    final id = json['_id'] ?? json['id'] ?? '';
    return Warehouse(
      id: id.toString(),
      name: json['name'],
      city: json['city'],
      country: json['country'],
    );
  }
}

class Author {
  Author({required this.id, this.name});

  final String id;
  final String? name;

  factory Author.fromJson(Map<String, dynamic> json) {
    final id = json['_id'] ?? json['id'] ?? '';
    return Author(id: id.toString(), name: json['name']);
  }
}
