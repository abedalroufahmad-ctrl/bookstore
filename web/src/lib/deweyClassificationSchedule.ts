/** Dewey Decimal Classification — main classes and standard subdivisions (×10). */

export type DeweyDivision = {
  code: string
  parent: string
  nameAr: string
  nameEn: string
}

export type DeweyMainClass = {
  code: string
  range: readonly [number, number]
  nameAr: string
  nameEn: string
  icon: string
  divisions: readonly DeweyDivision[]
}

export const DEWEY_MAIN_CLASSES: readonly DeweyMainClass[] = [
  {
    code: '000',
    range: [0, 99],
    nameAr: 'المعارف العامة وعلم الحاسوب والمعلومات',
    nameEn: 'Computer science, information & general works',
    icon: '💻',
    divisions: [
      { code: '010', parent: '000', nameAr: 'الببليوغرافيا', nameEn: 'Bibliography' },
      { code: '020', parent: '000', nameAr: 'علم المكتبات والمعلومات', nameEn: 'Library & information science' },
      { code: '030', parent: '000', nameAr: 'الموسوعات', nameEn: 'Encyclopedias' },
      { code: '040', parent: '000', nameAr: '(غير محدد)', nameEn: 'Unspecified' },
      { code: '050', parent: '000', nameAr: 'المنشورات الدورية العامة', nameEn: 'General serial publications' },
      { code: '060', parent: '000', nameAr: 'المنظمات العامة والمتاحف', nameEn: 'General organizations & museums' },
      { code: '070', parent: '000', nameAr: 'الإعلام والصحافة والنشر', nameEn: 'News media, journalism & publishing' },
      { code: '080', parent: '000', nameAr: 'المجموعات العامة', nameEn: 'General collections' },
      { code: '090', parent: '000', nameAr: 'المخطوطات والكتب النادرة', nameEn: 'Manuscripts & rare books' },
    ],
  },
  {
    code: '100',
    range: [100, 199],
    nameAr: 'الفلسفة وعلم النفس',
    nameEn: 'Philosophy & psychology',
    icon: '🧠',
    divisions: [
      { code: '110', parent: '100', nameAr: 'الميتافيزيقا', nameEn: 'Metaphysics' },
      { code: '120', parent: '100', nameAr: 'نظرية المعرفة', nameEn: 'Epistemology' },
      { code: '130', parent: '100', nameAr: 'الظواهر الخارقة للطبيعة', nameEn: 'Parapsychology' },
      { code: '140', parent: '100', nameAr: 'المدارس الفلسفية', nameEn: 'Philosophical schools' },
      { code: '150', parent: '100', nameAr: 'علم النفس', nameEn: 'Psychology' },
      { code: '160', parent: '100', nameAr: 'المنطق', nameEn: 'Logic' },
      { code: '170', parent: '100', nameAr: 'الأخلاق', nameEn: 'Ethics' },
      { code: '180', parent: '100', nameAr: 'الفلسفة القديمة والعصور الوسطى والشرقية', nameEn: 'Ancient, medieval & eastern philosophy' },
      { code: '190', parent: '100', nameAr: 'الفلسفة الغربية الحديثة', nameEn: 'Modern western philosophy' },
    ],
  },
  {
    code: '200',
    range: [200, 299],
    nameAr: 'الدين',
    nameEn: 'Religion',
    icon: '🕌',
    divisions: [
      { code: '210', parent: '200', nameAr: 'فلسفة الدين', nameEn: 'Philosophy of religion' },
      { code: '220', parent: '200', nameAr: 'الكتاب المقدس', nameEn: 'Bible' },
      { code: '230', parent: '200', nameAr: 'العقيدة المسيحية', nameEn: 'Christian theology' },
      { code: '240', parent: '200', nameAr: 'العقيدة والتقوى المسيحية', nameEn: 'Christian moral & devotional theology' },
      { code: '250', parent: '200', nameAr: 'الكنيسة المحلية', nameEn: 'Christian orders & local church' },
      { code: '260', parent: '200', nameAr: 'اللاهوت الاجتماعي', nameEn: 'Social theology' },
      { code: '270', parent: '200', nameAr: 'تاريخ الكنيسة', nameEn: 'Church history' },
      { code: '280', parent: '200', nameAr: 'الطوائف المسيحية', nameEn: 'Christian denominations' },
      { code: '290', parent: '200', nameAr: 'الديانات الأخرى', nameEn: 'Other religions' },
      { code: '291', parent: '200', nameAr: 'القرآن الكريم وعلومه', nameEn: "Qur'an & Qur'anic sciences" },
      { code: '292', parent: '200', nameAr: 'الحديث الشريف وعلومه', nameEn: 'Hadith & hadith sciences' },
      { code: '293', parent: '200', nameAr: 'الفقه الإسلامي وأصوله', nameEn: 'Islamic jurisprudence (fiqh) & legal theory' },
      { code: '294', parent: '200', nameAr: 'العقيدة وأصول الدين', nameEn: 'Islamic creed (aqidah)' },
      { code: '295', parent: '200', nameAr: 'التفسير وعلومه', nameEn: 'Quranic exegesis (tafsir)' },
      { code: '296', parent: '200', nameAr: 'السيرة النبوية وتاريخ الإسلام', nameEn: 'Prophetic biography & Islamic history' },
      { code: '297', parent: '200', nameAr: 'الفرق والمذاهب الإسلامية', nameEn: 'Islamic sects & schools' },
      { code: '298', parent: '200', nameAr: 'التصوف والأخلاق الإسلامية', nameEn: 'Sufism, spirituality & Islamic ethics' },
      { code: '299', parent: '200', nameAr: 'الدراسات الإسلامية العامة', nameEn: 'General Islamic studies' },
    ],
  },
  {
    code: '300',
    range: [300, 399],
    nameAr: 'العلوم الاجتماعية',
    nameEn: 'Social sciences',
    icon: '🌍',
    divisions: [
      { code: '310', parent: '300', nameAr: 'الإحصاء', nameEn: 'Statistics' },
      { code: '320', parent: '300', nameAr: 'العلوم السياسية', nameEn: 'Political science' },
      { code: '330', parent: '300', nameAr: 'الاقتصاد', nameEn: 'Economics' },
      { code: '340', parent: '300', nameAr: 'القانون', nameEn: 'Law' },
      { code: '350', parent: '300', nameAr: 'الإدارة العامة', nameEn: 'Public administration' },
      { code: '360', parent: '300', nameAr: 'المشكلات الاجتماعية والخدمات', nameEn: 'Social problems & services' },
      { code: '370', parent: '300', nameAr: 'التعليم', nameEn: 'Education' },
      { code: '380', parent: '300', nameAr: 'التجارة والاتصالات والنقل', nameEn: 'Commerce, communications & transport' },
      { code: '390', parent: '300', nameAr: 'العادات والفلكلور', nameEn: 'Customs & folklore' },
    ],
  },
  {
    code: '400',
    range: [400, 499],
    nameAr: 'اللغات',
    nameEn: 'Languages',
    icon: '🗣️',
    divisions: [
      { code: '410', parent: '400', nameAr: 'علم اللغة', nameEn: 'Linguistics' },
      { code: '420', parent: '400', nameAr: 'اللغة الإنجليزية', nameEn: 'English language' },
      { code: '430', parent: '400', nameAr: 'اللغة الألمانية', nameEn: 'German language' },
      { code: '440', parent: '400', nameAr: 'اللغة الفرنسية', nameEn: 'French language' },
      { code: '450', parent: '400', nameAr: 'اللغة الإيطالية', nameEn: 'Italian language' },
      { code: '460', parent: '400', nameAr: 'اللغة الإسبانية والبرتغالية', nameEn: 'Spanish & Portuguese' },
      { code: '470', parent: '400', nameAr: 'اللغة اللاتينية', nameEn: 'Latin language' },
      { code: '480', parent: '400', nameAr: 'اللغة اليونانية', nameEn: 'Greek language' },
      { code: '490', parent: '400', nameAr: 'لغات أخرى', nameEn: 'Other languages' },
    ],
  },
  {
    code: '500',
    range: [500, 599],
    nameAr: 'العلوم البحتة',
    nameEn: 'Pure sciences',
    icon: '🔬',
    divisions: [
      { code: '510', parent: '500', nameAr: 'الرياضيات', nameEn: 'Mathematics' },
      { code: '520', parent: '500', nameAr: 'علم الفلك', nameEn: 'Astronomy' },
      { code: '530', parent: '500', nameAr: 'الفيزياء', nameEn: 'Physics' },
      { code: '540', parent: '500', nameAr: 'الكيمياء', nameEn: 'Chemistry' },
      { code: '550', parent: '500', nameAr: 'علوم الأرض', nameEn: 'Earth sciences' },
      { code: '560', parent: '500', nameAr: 'علم الحفريات', nameEn: 'Paleontology' },
      { code: '570', parent: '500', nameAr: 'علوم الحياة (الأحياء)', nameEn: 'Life sciences (biology)' },
      { code: '580', parent: '500', nameAr: 'علم النبات', nameEn: 'Botany' },
      { code: '590', parent: '500', nameAr: 'علم الحيوان', nameEn: 'Zoology' },
    ],
  },
  {
    code: '600',
    range: [600, 699],
    nameAr: 'التكنولوجيا (العلوم التطبيقية)',
    nameEn: 'Technology (applied sciences)',
    icon: '⚙️',
    divisions: [
      { code: '610', parent: '600', nameAr: 'العلوم الطبية', nameEn: 'Medicine' },
      { code: '620', parent: '600', nameAr: 'الهندسة', nameEn: 'Engineering' },
      { code: '630', parent: '600', nameAr: 'الزراعة', nameEn: 'Agriculture' },
      { code: '640', parent: '600', nameAr: 'الاقتصاد المنزلي', nameEn: 'Home economics' },
      { code: '650', parent: '600', nameAr: 'الإدارة', nameEn: 'Management' },
      { code: '660', parent: '600', nameAr: 'الهندسة الكيميائية', nameEn: 'Chemical engineering' },
      { code: '670', parent: '600', nameAr: 'التصنيع', nameEn: 'Manufacturing' },
      { code: '680', parent: '600', nameAr: 'تصنيع منتجات محددة', nameEn: 'Manufacture for specific uses' },
      { code: '690', parent: '600', nameAr: 'البناء', nameEn: 'Building' },
    ],
  },
  {
    code: '700',
    range: [700, 799],
    nameAr: 'الفنون والترفيه',
    nameEn: 'Arts & recreation',
    icon: '🎨',
    divisions: [
      { code: '710', parent: '700', nameAr: 'تخطيط المدن والمناظر الطبيعية', nameEn: 'Civic & landscape art' },
      { code: '720', parent: '700', nameAr: 'الهندسة المعمارية', nameEn: 'Architecture' },
      { code: '730', parent: '700', nameAr: 'النحت والفنون البلاستيكية', nameEn: 'Sculpture & plastic arts' },
      { code: '740', parent: '700', nameAr: 'الرسم والفنون الزخرفية', nameEn: 'Drawing & decorative arts' },
      { code: '750', parent: '700', nameAr: 'الرسم الزيتي', nameEn: 'Painting' },
      { code: '760', parent: '700', nameAr: 'فنون الجرافيك', nameEn: 'Graphic arts' },
      { code: '770', parent: '700', nameAr: 'التصوير الفوتوغرافي', nameEn: 'Photography' },
      { code: '780', parent: '700', nameAr: 'الموسيقى', nameEn: 'Music' },
      { code: '790', parent: '700', nameAr: 'الرياضة والألعاب', nameEn: 'Sports & games' },
    ],
  },
  {
    code: '800',
    range: [800, 899],
    nameAr: 'الأدب',
    nameEn: 'Literature',
    icon: '📖',
    divisions: [
      { code: '810', parent: '800', nameAr: 'الأدب الأمريكي', nameEn: 'American literature' },
      { code: '820', parent: '800', nameAr: 'الأدب الإنجليزي', nameEn: 'English literature' },
      { code: '830', parent: '800', nameAr: 'الأدب الألماني', nameEn: 'German literature' },
      { code: '840', parent: '800', nameAr: 'الأدب الفرنسي', nameEn: 'French literature' },
      { code: '850', parent: '800', nameAr: 'الأدب الإيطالي', nameEn: 'Italian literature' },
      { code: '860', parent: '800', nameAr: 'الأدب الإسباني والبرتغالي', nameEn: 'Spanish & Portuguese literature' },
      { code: '870', parent: '800', nameAr: 'الأدب اللاتيني', nameEn: 'Latin literature' },
      { code: '880', parent: '800', nameAr: 'الأدب اليوناني', nameEn: 'Greek literature' },
      { code: '890', parent: '800', nameAr: 'آداب اللغات الأخرى', nameEn: 'Literatures of other languages' },
    ],
  },
  {
    code: '900',
    range: [900, 999],
    nameAr: 'التاريخ والجغرافيا',
    nameEn: 'History & geography',
    icon: '🗺️',
    divisions: [
      { code: '910', parent: '900', nameAr: 'الجغرافيا والسفر', nameEn: 'Geography & travel' },
      { code: '920', parent: '900', nameAr: 'التراجم والنسب', nameEn: 'Biography & genealogy' },
      { code: '930', parent: '900', nameAr: 'تاريخ العالم القديم', nameEn: 'Ancient world history' },
      { code: '940', parent: '900', nameAr: 'تاريخ أوروبا', nameEn: 'European history' },
      { code: '950', parent: '900', nameAr: 'تاريخ آسيا', nameEn: 'Asian history' },
      { code: '960', parent: '900', nameAr: 'تاريخ أفريقيا', nameEn: 'African history' },
      { code: '970', parent: '900', nameAr: 'تاريخ أمريكا الشمالية', nameEn: 'North American history' },
      { code: '980', parent: '900', nameAr: 'تاريخ أمريكا الجنوبية', nameEn: 'South American history' },
      { code: '990', parent: '900', nameAr: 'تاريخ المناطق الأخرى', nameEn: 'History of other areas' },
    ],
  },
] as const

export const DEWEY_OTHER_TOPIC = {
  code: 'Other',
  range: [-1, -1] as const,
  nameAr: 'أخرى',
  nameEn: 'Other',
} as const

export function deweyMainClassName(main: DeweyMainClass, locale: string): string {
  return locale.startsWith('ar') ? main.nameAr : main.nameEn
}

export function deweyDivisionName(division: DeweyDivision, locale: string): string {
  return locale.startsWith('ar') ? division.nameAr : division.nameEn
}

/** Main classes plus an "Other" bucket for non-numeric Dewey codes. */
export function deweyTopicsForBrowse(locale: string) {
  const mains = DEWEY_MAIN_CLASSES.map((main) => ({
    range: main.range,
    code: main.code,
    name: deweyMainClassName(main, locale),
    icon: main.icon,
    divisions: main.divisions.map((d) => ({
      code: d.code,
      name: deweyDivisionName(d, locale),
    })),
  }))
  return [
    ...mains,
    {
      range: DEWEY_OTHER_TOPIC.range,
      code: DEWEY_OTHER_TOPIC.code,
      name: locale.startsWith('ar') ? DEWEY_OTHER_TOPIC.nameAr : DEWEY_OTHER_TOPIC.nameEn,
      icon: undefined as string | undefined,
      divisions: [] as { code: string; name: string }[],
    },
  ]
}