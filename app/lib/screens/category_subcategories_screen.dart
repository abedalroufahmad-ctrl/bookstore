import 'package:flutter/material.dart';

import '../api/api_service.dart';
import '../l10n/app_localizations.dart';
import '../models/book.dart';

class CategorySubcategoriesScreen extends StatefulWidget {
  const CategorySubcategoriesScreen({super.key, required this.parentId, this.parentTitle});

  final String parentId;
  final String? parentTitle;

  @override
  State<CategorySubcategoriesScreen> createState() => _CategorySubcategoriesScreenState();
}

class _CategorySubcategoriesScreenState extends State<CategorySubcategoriesScreen> {
  Category? _parent;
  List<Category> _children = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      _parent = await ApiService.instance.getCategory(widget.parentId);
      _children = await ApiService.instance.listCategoriesPage(
        parentId: widget.parentId,
        perPage: 100,
      );
    } catch (e) {
      _error = e.toString();
    }
    if (mounted) {
      setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final localeCode = Localizations.localeOf(context).languageCode;

    if (_loading) {
      return Scaffold(
        appBar: AppBar(title: Text(widget.parentTitle ?? t.navCategories)),
        body: const Center(child: CircularProgressIndicator()),
      );
    }

    if (_error != null) {
      return Scaffold(
        appBar: AppBar(title: Text(t.navCategories)),
        body: Center(child: Text(_error!)),
      );
    }

    final parent = _parent;
    final parentTitle = parent == null
        ? widget.parentTitle ?? ''
        : (localeCode == 'ar' &&
                parent.subjectTitleAr != null &&
                parent.subjectTitleAr!.isNotEmpty
            ? parent.subjectTitleAr!
            : parent.subjectTitleEn ?? '');

    return Scaffold(
      appBar: AppBar(
        title: Text(parent?.deweyCode != null ? '${parent!.deweyCode} — $parentTitle' : parentTitle),
      ),
      body: _children.isEmpty
          ? Center(child: Text(t.noCategories))
          : ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: _children.length,
              separatorBuilder: (_, _) => const Divider(height: 1),
              itemBuilder: (context, i) {
                final cat = _children[i];
                final title = localeCode == 'ar' &&
                        cat.subjectTitleAr != null &&
                        cat.subjectTitleAr!.isNotEmpty
                    ? cat.subjectTitleAr!
                    : cat.subjectTitleEn ?? cat.deweyCode ?? '';
                return ListTile(
                  title: Text(title),
                  subtitle: cat.deweyCode != null ? Text(cat.deweyCode!) : null,
                  trailing: const Icon(Icons.chevron_left),
                  onTap: () {
                    Navigator.pushNamed(
                      context,
                      '/category/${cat.id}',
                      arguments: {'title': title},
                    );
                  },
                );
              },
            ),
    );
  }
}