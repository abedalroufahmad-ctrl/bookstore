<?php

/**
 * Correct book.category_id after Dewey migration: restore Islamic sciences and fix mis-linked titles.
 *
 * Apply: php artisan books:apply-category-corrections
 *        php artisan books:apply-category-corrections --dry-run
 */
return [
    /** Path relative to database/ for optional legacy book → category restore from Mongo export. */
    'legacy_mongodb_sql' => 'mongodb_data.sql',

    /**
     * Original Mongo category row id → target Islamic (291–299) or other Dewey division code.
     * Sourced from api2/database/mongodb_data.sql category inserts.
     */
    'legacy_mongo_category_id_to_dewey' => [
        8 => '299',   // 98a  — Islamic studies
        12 => '299',  // 340  — misc. Islamic (refined by title_rules)
        14 => '293',  // c94  — fiqh
        15 => '296',  // 68b  — Prophetic biography
        18 => '291',  // f94  — Qur'an
        20 => '294',  // bac  — aqidah
        41 => '296',  // 4c2  — children with the Prophet
        43 => '292',  // 53e  — hadith
        45 => '297',  // 34a  — Islamic sects
        53 => '298',  // 66a  — Sufism & ethics
        63 => '299',  // 975  — religious sciences
        71 => '295',  // 2af  — tafsir
        114 => '291', // 712  — Qur'an (alt. code)
        11 => '296',  // 723  — history of Arabs & Islam
        10 => '330',  // f80  — Islamic economics → social sciences / economics
        54 => '180',  // 894  — Islamic philosophy → philosophy
    ],

    'legacy_mongo_category_code_to_dewey' => [
        '98a' => '299',
        '340' => '299',
        'c94' => '293',
        '68b' => '296',
        'f94' => '291',
        'bac' => '294',
        '4c2' => '296',
        '53e' => '292',
        '34a' => '297',
        '66a' => '298',
        '975' => '299',
        '2af' => '295',
        '712' => '291',
        '723' => '296',
        'f80' => '330',
        '894' => '180',
    ],

    /**
     * Title/description keyword rules (first match wins). Targets are Dewey codes (291–299 or other).
     * Use `unless` patterns to avoid false positives (e.g. modern poetry "الشعر الحديث").
     */
    'title_rules' => [
        ['target' => '295', 'any' => ['تفسير', 'tafsir', 'exegesis of the qur'], 'unless' => []],
        ['target' => '292', 'any' => ['الحديث الشريف', 'علوم الحديث', 'صحيح ', 'سنن ', 'مسند', 'hadith', 'sunan', 'sahih'], 'unless' => ['الشعر الحديث', 'الفكر الحديث', 'الفلسفة الحديث', 'modern', 'التغذية الحديث', 'الطب الحديث', 'الشعر العربي الحديث']],
        ['target' => '293', 'any' => ['فقه', 'أصول الفقه', 'fiqh', 'فقهي', 'الفقه الإسلامي', 'مذهب', 'الأحكام الفقهية', 'الشريعة', 'فروع الدين'], 'unless' => ['فقه اللغة', 'فقه البلاغة']],
        ['target' => '294', 'any' => ['عقيدة', 'عقائد', 'أصول الدين', 'aqidah', 'creed', 'توحيد', 'إلهيات', 'صفات الله'], 'unless' => []],
        ['target' => '291', 'any' => ['قرآن', 'قرأن', 'qur\'an', 'quran', 'مصحف', 'تجويد', 'قراءات'], 'unless' => []],
        ['target' => '296', 'any' => ['السيرة النبوية', 'سيرة النبي', 'سيرة رسول', 'prophetic biography', 'سيرة الشريف', 'أطلس السيرة', 'الراسخون في العلم', 'تاريخ الإسلام', 'تاريخ العرب والإسلام', 'الخليفة', 'الصلحاء'], 'unless' => ['الاستشراق في السيرة']],
        ['target' => '297', 'any' => ['الفرق الإسلامية', 'فرقة', 'الخوارج', 'الشيعة', 'المعتزلة', 'أهل السنة والجماعة'], 'unless' => []],
        ['target' => '298', 'any' => ['تصوف', 'صوفي', 'sufi', 'تراجم الصوفية', 'الأخلاق الإسلامية', 'إحياء علوم الدين', 'زهد', 'ورع'], 'unless' => []],
        ['target' => '299', 'any' => ['إسلام', 'إسلامي', 'islam', 'islamic', 'مسلم', 'دعوة', 'شهادة', 'حج', 'صوم', 'زكاة', 'عبادات', 'فضائل', 'أخلاق المسلم'], 'unless' => ['اقتصاد إسلامي', 'islamic economics', 'الفلسفة الإسلامية']],
    ],

    /** Dewey codes (mis-assigned divisions) whose books should be re-scanned with title_rules first. */
    'rescan_dewey_codes' => [
        '000', '010', '020', '030', '040', '050', '060', '070', '080', '090',
        '340', '200', '290',
    ],
];