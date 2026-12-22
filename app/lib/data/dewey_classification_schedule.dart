// Dewey Decimal Classification — main classes and standard subdivisions (×10).

class DeweyDivision {
  const DeweyDivision({
    required this.code,
    required this.parent,
    required this.nameAr,
    required this.nameEn,
  });

  final String code;
  final String parent;
  final String nameAr;
  final String nameEn;

  String label(String languageCode) =>
      languageCode.startsWith('ar') ? nameAr : nameEn;
}

class DeweyMainClass {
  const DeweyMainClass({
    required this.code,
    required this.rangeStart,
    required this.rangeEnd,
    required this.nameAr,
    required this.nameEn,
    required this.icon,
    required this.divisions,
  });

  final String code;
  final int rangeStart;
  final int rangeEnd;
  final String nameAr;
  final String nameEn;
  final String icon;
  final List<DeweyDivision> divisions;

  String label(String languageCode) =>
      languageCode.startsWith('ar') ? nameAr : nameEn;
}

const List<DeweyMainClass> deweyMainClasses = [
  DeweyMainClass(
    code: '000',
    rangeStart: 0,
    rangeEnd: 99,
    nameAr: 'المعارف العامة وعلم الحاسوب والمعلومات',
    nameEn: 'Computer science, information & general works',
    icon: '💻',
    divisions: [
      DeweyDivision(code: '010', parent: '000', nameAr: 'الببليوغرافيا', nameEn: 'Bibliography'),
      DeweyDivision(code: '020', parent: '000', nameAr: 'علم المكتبات والمعلومات', nameEn: 'Library & information science'),
      DeweyDivision(code: '030', parent: '000', nameAr: 'الموسوعات', nameEn: 'Encyclopedias'),
      DeweyDivision(code: '040', parent: '000', nameAr: '(غير محدد)', nameEn: 'Unspecified'),
      DeweyDivision(code: '050', parent: '000', nameAr: 'المنشورات الدورية العامة', nameEn: 'General serial publications'),
      DeweyDivision(code: '060', parent: '000', nameAr: 'المنظمات العامة والمتاحف', nameEn: 'General organizations & museums'),
      DeweyDivision(code: '070', parent: '000', nameAr: 'الإعلام والصحافة والنشر', nameEn: 'News media, journalism & publishing'),
      DeweyDivision(code: '080', parent: '000', nameAr: 'المجموعات العامة', nameEn: 'General collections'),
      DeweyDivision(code: '090', parent: '000', nameAr: 'المخطوطات والكتب النادرة', nameEn: 'Manuscripts & rare books'),
    ],
  ),
  DeweyMainClass(
    code: '100',
    rangeStart: 100,
    rangeEnd: 199,
    nameAr: 'الفلسفة وعلم النفس',
    nameEn: 'Philosophy & psychology',
    icon: '🧠',
    divisions: [
      DeweyDivision(code: '110', parent: '100', nameAr: 'الميتافيزيقا', nameEn: 'Metaphysics'),
      DeweyDivision(code: '120', parent: '100', nameAr: 'نظرية المعرفة', nameEn: 'Epistemology'),
      DeweyDivision(code: '130', parent: '100', nameAr: 'الظواهر الخارقة للطبيعة', nameEn: 'Parapsychology'),
      DeweyDivision(code: '140', parent: '100', nameAr: 'المدارس الفلسفية', nameEn: 'Philosophical schools'),
      DeweyDivision(code: '150', parent: '100', nameAr: 'علم النفس', nameEn: 'Psychology'),
      DeweyDivision(code: '160', parent: '100', nameAr: 'المنطق', nameEn: 'Logic'),
      DeweyDivision(code: '170', parent: '100', nameAr: 'الأخلاق', nameEn: 'Ethics'),
      DeweyDivision(code: '180', parent: '100', nameAr: 'الفلسفة القديمة والعصور الوسطى والشرقية', nameEn: 'Ancient, medieval & eastern philosophy'),
      DeweyDivision(code: '190', parent: '100', nameAr: 'الفلسفة الغربية الحديثة', nameEn: 'Modern western philosophy'),
    ],
  ),
  DeweyMainClass(
    code: '200',
    rangeStart: 200,
    rangeEnd: 299,
    nameAr: 'الدين',
    nameEn: 'Religion',
    icon: '🕌',
    divisions: [
      DeweyDivision(code: '210', parent: '200', nameAr: 'فلسفة الدين', nameEn: 'Philosophy of religion'),
      DeweyDivision(code: '220', parent: '200', nameAr: 'الكتاب المقدس', nameEn: 'Bible'),
      DeweyDivision(code: '230', parent: '200', nameAr: 'العقيدة المسيحية', nameEn: 'Christian theology'),
      DeweyDivision(code: '240', parent: '200', nameAr: 'العقيدة والتقوى المسيحية', nameEn: 'Christian moral & devotional theology'),
      DeweyDivision(code: '250', parent: '200', nameAr: 'الكنيسة المحلية', nameEn: 'Christian orders & local church'),
      DeweyDivision(code: '260', parent: '200', nameAr: 'اللاهوت الاجتماعي', nameEn: 'Social theology'),
      DeweyDivision(code: '270', parent: '200', nameAr: 'تاريخ الكنيسة', nameEn: 'Church history'),
      DeweyDivision(code: '280', parent: '200', nameAr: 'الطوائف المسيحية', nameEn: 'Christian denominations'),
      DeweyDivision(code: '290', parent: '200', nameAr: 'الديانات الأخرى', nameEn: 'Other religions'),
      DeweyDivision(code: '291', parent: '200', nameAr: 'القرآن الكريم وعلومه', nameEn: "Qur'an & Qur'anic sciences"),
      DeweyDivision(code: '292', parent: '200', nameAr: 'الحديث الشريف وعلومه', nameEn: 'Hadith & hadith sciences'),
      DeweyDivision(code: '293', parent: '200', nameAr: 'الفقه الإسلامي وأصوله', nameEn: 'Islamic jurisprudence (fiqh) & legal theory'),
      DeweyDivision(code: '294', parent: '200', nameAr: 'العقيدة وأصول الدين', nameEn: 'Islamic creed (aqidah)'),
      DeweyDivision(code: '295', parent: '200', nameAr: 'التفسير وعلومه', nameEn: 'Quranic exegesis (tafsir)'),
      DeweyDivision(code: '296', parent: '200', nameAr: 'السيرة النبوية وتاريخ الإسلام', nameEn: 'Prophetic biography & Islamic history'),
      DeweyDivision(code: '297', parent: '200', nameAr: 'الفرق والمذاهب الإسلامية', nameEn: 'Islamic sects & schools'),
      DeweyDivision(code: '298', parent: '200', nameAr: 'التصوف والأخلاق الإسلامية', nameEn: 'Sufism, spirituality & Islamic ethics'),
      DeweyDivision(code: '299', parent: '200', nameAr: 'الدراسات الإسلامية العامة', nameEn: 'General Islamic studies'),
    ],
  ),
  DeweyMainClass(
    code: '300',
    rangeStart: 300,
    rangeEnd: 399,
    nameAr: 'العلوم الاجتماعية',
    nameEn: 'Social sciences',
    icon: '🌍',
    divisions: [
      DeweyDivision(code: '310', parent: '300', nameAr: 'الإحصاء', nameEn: 'Statistics'),
      DeweyDivision(code: '320', parent: '300', nameAr: 'العلوم السياسية', nameEn: 'Political science'),
      DeweyDivision(code: '330', parent: '300', nameAr: 'الاقتصاد', nameEn: 'Economics'),
      DeweyDivision(code: '340', parent: '300', nameAr: 'القانون', nameEn: 'Law'),
      DeweyDivision(code: '350', parent: '300', nameAr: 'الإدارة العامة', nameEn: 'Public administration'),
      DeweyDivision(code: '360', parent: '300', nameAr: 'المشكلات الاجتماعية والخدمات', nameEn: 'Social problems & services'),
      DeweyDivision(code: '370', parent: '300', nameAr: 'التعليم', nameEn: 'Education'),
      DeweyDivision(code: '380', parent: '300', nameAr: 'التجارة والاتصالات والنقل', nameEn: 'Commerce, communications & transport'),
      DeweyDivision(code: '390', parent: '300', nameAr: 'العادات والفلكلور', nameEn: 'Customs & folklore'),
    ],
  ),
  DeweyMainClass(
    code: '400',
    rangeStart: 400,
    rangeEnd: 499,
    nameAr: 'اللغات',
    nameEn: 'Languages',
    icon: '🗣️',
    divisions: [
      DeweyDivision(code: '410', parent: '400', nameAr: 'علم اللغة', nameEn: 'Linguistics'),
      DeweyDivision(code: '420', parent: '400', nameAr: 'اللغة الإنجليزية', nameEn: 'English language'),
      DeweyDivision(code: '430', parent: '400', nameAr: 'اللغة الألمانية', nameEn: 'German language'),
      DeweyDivision(code: '440', parent: '400', nameAr: 'اللغة الفرنسية', nameEn: 'French language'),
      DeweyDivision(code: '450', parent: '400', nameAr: 'اللغة الإيطالية', nameEn: 'Italian language'),
      DeweyDivision(code: '460', parent: '400', nameAr: 'اللغة الإسبانية والبرتغالية', nameEn: 'Spanish & Portuguese'),
      DeweyDivision(code: '470', parent: '400', nameAr: 'اللغة اللاتينية', nameEn: 'Latin language'),
      DeweyDivision(code: '480', parent: '400', nameAr: 'اللغة اليونانية', nameEn: 'Greek language'),
      DeweyDivision(code: '490', parent: '400', nameAr: 'لغات أخرى', nameEn: 'Other languages'),
    ],
  ),
  DeweyMainClass(
    code: '500',
    rangeStart: 500,
    rangeEnd: 599,
    nameAr: 'العلوم البحتة',
    nameEn: 'Pure sciences',
    icon: '🔬',
    divisions: [
      DeweyDivision(code: '510', parent: '500', nameAr: 'الرياضيات', nameEn: 'Mathematics'),
      DeweyDivision(code: '520', parent: '500', nameAr: 'علم الفلك', nameEn: 'Astronomy'),
      DeweyDivision(code: '530', parent: '500', nameAr: 'الفيزياء', nameEn: 'Physics'),
      DeweyDivision(code: '540', parent: '500', nameAr: 'الكيمياء', nameEn: 'Chemistry'),
      DeweyDivision(code: '550', parent: '500', nameAr: 'علوم الأرض', nameEn: 'Earth sciences'),
      DeweyDivision(code: '560', parent: '500', nameAr: 'علم الحفريات', nameEn: 'Paleontology'),
      DeweyDivision(code: '570', parent: '500', nameAr: 'علوم الحياة (الأحياء)', nameEn: 'Life sciences (biology)'),
      DeweyDivision(code: '580', parent: '500', nameAr: 'علم النبات', nameEn: 'Botany'),
      DeweyDivision(code: '590', parent: '500', nameAr: 'علم الحيوان', nameEn: 'Zoology'),
    ],
  ),
  DeweyMainClass(
    code: '600',
    rangeStart: 600,
    rangeEnd: 699,
    nameAr: 'التكنولوجيا (العلوم التطبيقية)',
    nameEn: 'Technology (applied sciences)',
    icon: '⚙️',
    divisions: [
      DeweyDivision(code: '610', parent: '600', nameAr: 'العلوم الطبية', nameEn: 'Medicine'),
      DeweyDivision(code: '620', parent: '600', nameAr: 'الهندسة', nameEn: 'Engineering'),
      DeweyDivision(code: '630', parent: '600', nameAr: 'الزراعة', nameEn: 'Agriculture'),
      DeweyDivision(code: '640', parent: '600', nameAr: 'الاقتصاد المنزلي', nameEn: 'Home economics'),
      DeweyDivision(code: '650', parent: '600', nameAr: 'الإدارة', nameEn: 'Management'),
      DeweyDivision(code: '660', parent: '600', nameAr: 'الهندسة الكيميائية', nameEn: 'Chemical engineering'),
      DeweyDivision(code: '670', parent: '600', nameAr: 'التصنيع', nameEn: 'Manufacturing'),
      DeweyDivision(code: '680', parent: '600', nameAr: 'تصنيع منتجات محددة', nameEn: 'Manufacture for specific uses'),
      DeweyDivision(code: '690', parent: '600', nameAr: 'البناء', nameEn: 'Building'),
    ],
  ),
  DeweyMainClass(
    code: '700',
    rangeStart: 700,
    rangeEnd: 799,
    nameAr: 'الفنون والترفيه',
    nameEn: 'Arts & recreation',
    icon: '🎨',
    divisions: [
      DeweyDivision(code: '710', parent: '700', nameAr: 'تخطيط المدن والمناظر الطبيعية', nameEn: 'Civic & landscape art'),
      DeweyDivision(code: '720', parent: '700', nameAr: 'الهندسة المعمارية', nameEn: 'Architecture'),
      DeweyDivision(code: '730', parent: '700', nameAr: 'النحت والفنون البلاستيكية', nameEn: 'Sculpture & plastic arts'),
      DeweyDivision(code: '740', parent: '700', nameAr: 'الرسم والفنون الزخرفية', nameEn: 'Drawing & decorative arts'),
      DeweyDivision(code: '750', parent: '700', nameAr: 'الرسم الزيتي', nameEn: 'Painting'),
      DeweyDivision(code: '760', parent: '700', nameAr: 'فنون الجرافيك', nameEn: 'Graphic arts'),
      DeweyDivision(code: '770', parent: '700', nameAr: 'التصوير الفوتوغرافي', nameEn: 'Photography'),
      DeweyDivision(code: '780', parent: '700', nameAr: 'الموسيقى', nameEn: 'Music'),
      DeweyDivision(code: '790', parent: '700', nameAr: 'الرياضة والألعاب', nameEn: 'Sports & games'),
    ],
  ),
  DeweyMainClass(
    code: '800',
    rangeStart: 800,
    rangeEnd: 899,
    nameAr: 'الأدب',
    nameEn: 'Literature',
    icon: '📖',
    divisions: [
      DeweyDivision(code: '810', parent: '800', nameAr: 'الأدب الأمريكي', nameEn: 'American literature'),
      DeweyDivision(code: '820', parent: '800', nameAr: 'الأدب الإنجليزي', nameEn: 'English literature'),
      DeweyDivision(code: '830', parent: '800', nameAr: 'الأدب الألماني', nameEn: 'German literature'),
      DeweyDivision(code: '840', parent: '800', nameAr: 'الأدب الفرنسي', nameEn: 'French literature'),
      DeweyDivision(code: '850', parent: '800', nameAr: 'الأدب الإيطالي', nameEn: 'Italian literature'),
      DeweyDivision(code: '860', parent: '800', nameAr: 'الأدب الإسباني والبرتغالي', nameEn: 'Spanish & Portuguese literature'),
      DeweyDivision(code: '870', parent: '800', nameAr: 'الأدب اللاتيني', nameEn: 'Latin literature'),
      DeweyDivision(code: '880', parent: '800', nameAr: 'الأدب اليوناني', nameEn: 'Greek literature'),
      DeweyDivision(code: '890', parent: '800', nameAr: 'آداب اللغات الأخرى', nameEn: 'Literatures of other languages'),
    ],
  ),
  DeweyMainClass(
    code: '900',
    rangeStart: 900,
    rangeEnd: 999,
    nameAr: 'التاريخ والجغرافيا',
    nameEn: 'History & geography',
    icon: '🗺️',
    divisions: [
      DeweyDivision(code: '910', parent: '900', nameAr: 'الجغرافيا والسفر', nameEn: 'Geography & travel'),
      DeweyDivision(code: '920', parent: '900', nameAr: 'التراجم والنسب', nameEn: 'Biography & genealogy'),
      DeweyDivision(code: '930', parent: '900', nameAr: 'تاريخ العالم القديم', nameEn: 'Ancient world history'),
      DeweyDivision(code: '940', parent: '900', nameAr: 'تاريخ أوروبا', nameEn: 'European history'),
      DeweyDivision(code: '950', parent: '900', nameAr: 'تاريخ آسيا', nameEn: 'Asian history'),
      DeweyDivision(code: '960', parent: '900', nameAr: 'تاريخ أفريقيا', nameEn: 'African history'),
      DeweyDivision(code: '970', parent: '900', nameAr: 'تاريخ أمريكا الشمالية', nameEn: 'North American history'),
      DeweyDivision(code: '980', parent: '900', nameAr: 'تاريخ أمريكا الجنوبية', nameEn: 'South American history'),
      DeweyDivision(code: '990', parent: '900', nameAr: 'تاريخ المناطق الأخرى', nameEn: 'History of other areas'),
    ],
  ),
];

/// Browse topics: main Dewey classes plus an "Other" bucket.
List<Map<String, dynamic>> deweyTopicsForBrowse(String languageCode) {
  final topics = deweyMainClasses
      .map(
        (main) => {
          'range': [main.rangeStart, main.rangeEnd],
          'code': main.code,
          'name': main.label(languageCode),
          'icon': main.icon,
          'divisions': main.divisions
              .map((d) => {'code': d.code, 'name': d.label(languageCode)})
              .toList(),
        },
      )
      .toList();
  topics.add({
    'range': [-1, -1],
    'code': 'Other',
    'name': languageCode.startsWith('ar') ? 'أخرى' : 'Other',
    'icon': '',
    'divisions': <Map<String, String>>[],
  });
  return topics;
}