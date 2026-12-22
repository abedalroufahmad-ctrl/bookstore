import 'package:material_ui/material_ui.dart';

import '../api/api_service.dart';
import '../l10n/app_localizations.dart';

class AdminSettingsScreen extends StatefulWidget {
  const AdminSettingsScreen({super.key});

  @override
  State<AdminSettingsScreen> createState() => _AdminSettingsScreenState();
}

class _AdminSettingsScreenState extends State<AdminSettingsScreen> {
  final _discountCtrl = TextEditingController();
  final _shippingCtrl = TextEditingController();
  final _booksPerPageCtrl = TextEditingController();
  final _booksPerRowCtrl = TextEditingController();
  final _authorsPerPageCtrl = TextEditingController();
  final _authorsPerRowCtrl = TextEditingController();
  final _categoriesPerPageCtrl = TextEditingController();
  final _categoriesPerRowCtrl = TextEditingController();
  final _warehousesPerPageCtrl = TextEditingController();
  final _warehousesPerRowCtrl = TextEditingController();
  bool _loading = true;
  bool _saving = false;
  String? _error;
  Map<String, dynamic> _settings = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _discountCtrl.dispose();
    _shippingCtrl.dispose();
    _booksPerPageCtrl.dispose();
    _booksPerRowCtrl.dispose();
    _authorsPerPageCtrl.dispose();
    _authorsPerRowCtrl.dispose();
    _categoriesPerPageCtrl.dispose();
    _categoriesPerRowCtrl.dispose();
    _warehousesPerPageCtrl.dispose();
    _warehousesPerRowCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final res = await ApiService.instance.adminGetSettings();
    if (!mounted) return;
    setState(() {
      _loading = false;
      if (res.success && res.data != null) {
        _settings = Map<String, dynamic>.from(res.data!);
        _discountCtrl.text = '${_settings['global_discount'] ?? ''}';
        _shippingCtrl.text = '${_settings['invoice_shipping_fee'] ?? ''}';
        _booksPerPageCtrl.text = '${_settings['books_per_page'] ?? _settings['catalog_items_per_page'] ?? ''}';
        _booksPerRowCtrl.text = '${_settings['books_per_row'] ?? ''}';
        _authorsPerPageCtrl.text = '${_settings['authors_per_page'] ?? ''}';
        _authorsPerRowCtrl.text = '${_settings['authors_per_row'] ?? ''}';
        _categoriesPerPageCtrl.text = '${_settings['categories_per_page'] ?? ''}';
        _categoriesPerRowCtrl.text = '${_settings['categories_per_row'] ?? ''}';
        _warehousesPerPageCtrl.text = '${_settings['warehouses_per_page'] ?? ''}';
        _warehousesPerRowCtrl.text = '${_settings['warehouses_per_row'] ?? ''}';
      } else {
        _error = res.message;
      }
    });
  }

  Future<void> _save() async {
    final t = AppLocalizations.of(context);
    final discountRaw = _discountCtrl.text.trim().replaceAll(',', '.');
    final discount = double.tryParse(discountRaw);
    if (discount == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(t.invalidNumber)),
      );
      return;
    }
    if (discount < 0 || discount > 100) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(t.mustBeBetween0And100)),
      );
      return;
    }

    final shippingRaw = _shippingCtrl.text.trim().replaceAll(',', '.');
    final shipping = shippingRaw.isEmpty ? 0.0 : double.tryParse(shippingRaw);
    if (shipping == null || shipping < 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(t.invalidNumber)),
      );
      return;
    }

    final body = <String, dynamic>{
      ..._settings,
      'global_discount': discount,
      'invoice_shipping_fee': shipping,
    };

    final layoutFields = <String, TextEditingController>{
      'books_per_page': _booksPerPageCtrl,
      'books_per_row': _booksPerRowCtrl,
      'authors_per_page': _authorsPerPageCtrl,
      'authors_per_row': _authorsPerRowCtrl,
      'categories_per_page': _categoriesPerPageCtrl,
      'categories_per_row': _categoriesPerRowCtrl,
      'warehouses_per_page': _warehousesPerPageCtrl,
      'warehouses_per_row': _warehousesPerRowCtrl,
    };
    for (final entry in layoutFields.entries) {
      final raw = entry.value.text.trim();
      if (raw.isEmpty) continue;
      final parsed = int.tryParse(raw);
      final isRow = entry.key.endsWith('_row');
      if (parsed == null || parsed < 1 || (isRow ? parsed > 8 : parsed > 100)) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(t.invalidNumber)),
        );
        return;
      }
      body[entry.key] = parsed;
    }

    setState(() => _saving = true);
    final res = await ApiService.instance.adminUpdateSettings(body);
    if (!mounted) return;
    setState(() => _saving = false);

    if (res.success) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(t.adminSettingsSaved)),
      );
      _load();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res.message.isNotEmpty ? res.message : t.adminFailedSave),
        ),
      );
    }
  }

  Widget _layoutPair(
    String title,
    TextEditingController perPage,
    TextEditingController perRow,
    AppLocalizations t,
  ) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: Theme.of(context).textTheme.titleSmall),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: TextField(
                  controller: perPage,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(labelText: t.adminItemsPerPage),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: TextField(
                  controller: perRow,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(labelText: t.adminItemsPerRow),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.adminSettingsTitle),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      body: _loading
          ? Center(child: Text(t.loading))
          : _error != null
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(_error!.isNotEmpty ? _error! : t.error),
                      const SizedBox(height: 12),
                      FilledButton(onPressed: _load, child: Text(t.retry)),
                    ],
                  ),
                )
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Text(
                      t.adminGlobalSettingsHeading,
                      style: Theme.of(context).textTheme.titleLarge,
                    ),
                    const SizedBox(height: 16),
                    TextField(
                      controller: _discountCtrl,
                      keyboardType: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      decoration: InputDecoration(
                        labelText: t.adminGlobalDiscount,
                        helperText: t.adminGlobalDiscountHint,
                      ),
                    ),
                    const SizedBox(height: 16),
                    TextField(
                      controller: _shippingCtrl,
                      keyboardType: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      decoration: InputDecoration(
                        labelText: t.adminInvoiceShippingFee,
                        helperText: t.adminInvoiceShippingFeeHint,
                      ),
                    ),
                    const SizedBox(height: 24),
                    Text(t.adminCatalogLayout, style: Theme.of(context).textTheme.titleMedium),
                    const SizedBox(height: 12),
                    _layoutPair(t.navBooks, _booksPerPageCtrl, _booksPerRowCtrl, t),
                    _layoutPair(t.navAuthors, _authorsPerPageCtrl, _authorsPerRowCtrl, t),
                    _layoutPair(t.navCategories, _categoriesPerPageCtrl, _categoriesPerRowCtrl, t),
                    _layoutPair(t.navWarehouses, _warehousesPerPageCtrl, _warehousesPerRowCtrl, t),
                    const SizedBox(height: 24),
                    FilledButton(
                      onPressed: _saving ? null : _save,
                      child: _saving
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : Text(t.adminSave),
                    ),
                  ],
                ),
    );
  }
}
