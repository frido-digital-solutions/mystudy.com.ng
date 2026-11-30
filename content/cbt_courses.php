<?php
/**
 * The courses Nigerian students apply for, and the subjects each one is
 * examined with.
 *
 * HOW A COURSE IS WRITTEN
 *
 *   'required'  the subjects the student always writes. They are already
 *               ticked when the course is chosen.
 *   'groups'    the choices the student still has to make. A group is a set
 *               of subjects the JAMB subject combination leaves open, and the
 *               student picks 'pick' of them (usually one).
 *
 *   For example Computer Science is Use of English, Mathematics and Physics,
 *   plus one of Biology, Chemistry, Agricultural Science, Economics or
 *   Geography. That is one group of five, and the student picks one.
 *
 * WHERE THE SUBJECTS COME FROM
 *
 *   Every slug below is a subject the Study library actually holds for JAMB.
 *   A course whose subjects are not all in the library is left out rather
 *   than shown with a subject the student cannot sit.
 *
 * WHERE THE COMBINATIONS COME FROM
 *
 *   Each combination is the one JAMB publishes for the course, cross-checked
 *   against the JAMB brochure as it is reproduced by the universities and by
 *   the JAMB subject-combination guides. Where JAMB itself leaves the choice
 *   open, the group says so instead of pretending there is one answer.
 */

$arts = [
    'literature', 'history', 'government', 'civic-education', 'crs', 'irs',
    'french', 'arabic', 'hausa', 'igbo', 'yoruba', 'art', 'music',
];

$social = [
    'economics', 'geography', 'commerce', 'accounting', 'insurance',
];

$artsOrSocial = array_merge($arts, $social);

return [
    // ------------------------------------------------------------ health sciences
    'medicine-and-surgery' => [
        'name'    => 'Medicine and Surgery',
        'faculty' => 'Health Sciences',
        'note'    => 'Biology, Chemistry and Physics are fixed for this course.',
        'required'=> ['english-language', 'biology', 'chemistry', 'physics'],
        'groups'  => [],
    ],
    'pharmacy' => [
        'name'    => 'Pharmacy',
        'faculty' => 'Health Sciences',
        'note'    => 'Biology, Chemistry and Physics are fixed for this course.',
        'required'=> ['english-language', 'biology', 'chemistry', 'physics'],
        'groups'  => [],
    ],
    'nursing' => [
        'name'    => 'Nursing Science',
        'faculty' => 'Health Sciences',
        'note'    => 'Biology, Chemistry and Physics are fixed for this course.',
        'required'=> ['english-language', 'biology', 'chemistry', 'physics'],
        'groups'  => [],
    ],
    'physiotherapy' => [
        'name'    => 'Physiotherapy',
        'faculty' => 'Health Sciences',
        'note'    => 'Biology, Chemistry and Physics are fixed for this course.',
        'required'=> ['english-language', 'biology', 'chemistry', 'physics'],
        'groups'  => [],
    ],
    'medical-laboratory-science' => [
        'name'    => 'Medical Laboratory Science',
        'faculty' => 'Health Sciences',
        'note'    => 'Biology, Chemistry and Physics are fixed for this course.',
        'required'=> ['english-language', 'biology', 'chemistry', 'physics'],
        'groups'  => [],
    ],
    'dentistry' => [
        'name'    => 'Dentistry and Dental Surgery',
        'faculty' => 'Health Sciences',
        'note'    => 'Biology, Chemistry and Physics are fixed for this course.',
        'required'=> ['english-language', 'biology', 'chemistry', 'physics'],
        'groups'  => [],
    ],
    'radiography' => [
        'name'    => 'Radiography and Radiation Science',
        'faculty' => 'Health Sciences',
        'note'    => 'Biology, Chemistry and Physics are fixed for this course.',
        'required'=> ['english-language', 'biology', 'chemistry', 'physics'],
        'groups'  => [],
    ],
    'veterinary-medicine' => [
        'name'    => 'Veterinary Medicine',
        'faculty' => 'Health Sciences',
        'note'    => 'JAMB allows Physics or Mathematics as the fourth subject for this course.',
        'required'=> ['english-language', 'biology', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose one more subject', 'note' => 'Physics or Mathematics.', 'pick' => 1,
             'choices' => ['physics', 'mathematics']],
        ],
    ],
    'microbiology' => [
        'name'    => 'Microbiology',
        'faculty' => 'Science',
        'note'    => 'JAMB allows Physics or Mathematics as the fourth subject for this course.',
        'required'=> ['english-language', 'biology', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose one more subject', 'note' => 'Physics or Mathematics.', 'pick' => 1,
             'choices' => ['physics', 'mathematics']],
        ],
    ],
    'biochemistry' => [
        'name'    => 'Biochemistry',
        'faculty' => 'Science',
        'note'    => 'JAMB allows Physics or Mathematics as the fourth subject for this course.',
        'required'=> ['english-language', 'biology', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose one more subject', 'note' => 'Physics or Mathematics.', 'pick' => 1,
             'choices' => ['physics', 'mathematics']],
        ],
    ],
    'public-health' => [
        'name'    => 'Public Health',
        'faculty' => 'Health Sciences',
        'note'    => 'JAMB allows Physics or Mathematics as the fourth subject for this course.',
        'required'=> ['english-language', 'biology', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose one more subject', 'note' => 'Physics or Mathematics.', 'pick' => 1,
             'choices' => ['physics', 'mathematics']],
        ],
    ],

    // ------------------------------------------------------------ pure sciences
    'physics' => [
        'name'    => 'Physics',
        'faculty' => 'Science',
        'note'    => 'Mathematics and Chemistry are fixed for this course.',
        'required'=> ['english-language', 'physics', 'mathematics', 'chemistry'],
        'groups'  => [],
    ],
    'chemistry' => [
        'name'    => 'Chemistry',
        'faculty' => 'Science',
        'note'    => 'Mathematics and Physics are fixed for this course.',
        'required'=> ['english-language', 'chemistry', 'mathematics', 'physics'],
        'groups'  => [],
    ],
    'mathematics' => [
        'name'    => 'Mathematics',
        'faculty' => 'Science',
        'note'    => 'JAMB leaves two of the three subjects open for this course.',
        'required'=> ['english-language', 'mathematics'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'note' => 'From the science subjects JAMB lists.', 'pick' => 2,
             'choices' => ['physics', 'chemistry', 'biology', 'economics', 'geography']],
        ],
    ],
    'statistics' => [
        'name'    => 'Statistics',
        'faculty' => 'Science',
        'note'    => 'JAMB leaves two of the three subjects open for this course.',
        'required'=> ['english-language', 'mathematics'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'note' => 'Physics, Chemistry, Agricultural Science, Economics or Biology.', 'pick' => 2,
             'choices' => ['physics', 'chemistry', 'agricultural-science', 'economics', 'biology']],
        ],
    ],
    'environmental-biology' => [
        'name'    => 'Environmental Biology',
        'faculty' => 'Science',
        'note'    => 'JAMB allows Physics or Mathematics as the fourth subject for this course.',
        'required'=> ['english-language', 'biology', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose one more subject', 'note' => 'Physics or Mathematics.', 'pick' => 1,
             'choices' => ['physics', 'mathematics']],
        ],
    ],
    'botany' => [
        'name'    => 'Botany',
        'faculty' => 'Science',
        'note'    => 'JAMB allows Physics or Mathematics as the fourth subject for this course.',
        'required'=> ['english-language', 'biology', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose one more subject', 'note' => 'Physics or Mathematics.', 'pick' => 1,
             'choices' => ['physics', 'mathematics']],
        ],
    ],
    'zoology' => [
        'name'    => 'Zoology',
        'faculty' => 'Science',
        'note'    => 'JAMB allows Physics or Mathematics as the fourth subject for this course.',
        'required'=> ['english-language', 'biology', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose one more subject', 'note' => 'Physics or Mathematics.', 'pick' => 1,
             'choices' => ['physics', 'mathematics']],
        ],
    ],

    // ------------------------------------------------------------ engineering
    'engineering' => [
        'name'    => 'Engineering',
        'faculty' => 'Engineering',
        'note'    => 'Mathematics, Physics and Chemistry are fixed for every engineering course.',
        'required'=> ['english-language', 'mathematics', 'physics', 'chemistry'],
        'groups'  => [],
    ],
    'computer-science' => [
        'name'    => 'Computer Science',
        'faculty' => 'Computing',
        'note'    => 'Mathematics and Physics are fixed. The fourth subject is your choice from the list JAMB gives for Computer Science.',
        'required'=> ['english-language', 'mathematics', 'physics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Biology, Chemistry, Agricultural Science, Economics or Geography. A few universities accept only Biology or Chemistry, so check your own school.',
             'choices' => ['biology', 'chemistry', 'agricultural-science', 'economics', 'geography']],
        ],
    ],
    'architecture' => [
        'name'    => 'Architecture',
        'faculty' => 'Engineering',
        'note'    => 'Mathematics and Physics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'physics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Chemistry, Geography, Fine Art, Biology or Economics.',
             'choices' => ['chemistry', 'geography', 'art', 'biology', 'economics']],
        ],
    ],
    'building-construction' => [
        'name'    => 'Building Construction',
        'faculty' => 'Engineering',
        'note'    => 'Mathematics and Physics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'physics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Chemistry, Geography, Fine Art, Biology or Economics.',
             'choices' => ['chemistry', 'geography', 'art', 'biology', 'economics']],
        ],
    ],
    'quantity-surveying' => [
        'name'    => 'Quantity Surveying',
        'faculty' => 'Engineering',
        'note'    => 'Mathematics and Physics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'physics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Chemistry, Geography or Economics.',
             'choices' => ['chemistry', 'geography', 'economics']],
        ],
    ],
    'estate-management' => [
        'name'    => 'Estate Management',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Geography, Physics or Chemistry.',
             'choices' => ['geography', 'physics', 'chemistry']],
        ],
    ],

    // ------------------------------------------------------------ agriculture
    'agricultural-science' => [
        'name'    => 'Agricultural Science',
        'faculty' => 'Agriculture',
        'note'    => 'Chemistry is fixed. The other two subjects are your choice.',
        'required'=> ['english-language', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose the science subject', 'pick' => 1,
             'note' => 'Biology or Agricultural Science.',
             'choices' => ['biology', 'agricultural-science']],
            ['label' => 'Choose the last subject', 'pick' => 1,
             'note' => 'Physics or Mathematics.',
             'choices' => ['physics', 'mathematics']],
        ],
    ],
    'crop-production' => [
        'name'    => 'Crop Production and Agronomy',
        'faculty' => 'Agriculture',
        'note'    => 'Chemistry is fixed. The other two subjects are your choice.',
        'required'=> ['english-language', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose the science subject', 'pick' => 1,
             'note' => 'Biology or Agricultural Science.',
             'choices' => ['biology', 'agricultural-science']],
            ['label' => 'Choose the last subject', 'pick' => 1,
             'note' => 'Physics or Mathematics.',
             'choices' => ['physics', 'mathematics']],
        ],
    ],
    'animal-science' => [
        'name'    => 'Animal Science and Production',
        'faculty' => 'Agriculture',
        'note'    => 'Chemistry is fixed. The other two subjects are your choice.',
        'required'=> ['english-language', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose the science subject', 'pick' => 1,
             'note' => 'Biology or Agricultural Science.',
             'choices' => ['biology', 'agricultural-science']],
            ['label' => 'Choose the last subject', 'pick' => 1,
             'note' => 'Physics or Mathematics.',
             'choices' => ['physics', 'mathematics']],
        ],
    ],
    'fisheries-and-aquaculture' => [
        'name'    => 'Fisheries and Aquaculture',
        'faculty' => 'Agriculture',
        'note'    => 'Chemistry is fixed. The other two subjects are your choice.',
        'required'=> ['english-language', 'chemistry'],
        'groups'  => [
            ['label' => 'Choose the science subject', 'pick' => 1,
             'note' => 'Biology or Agricultural Science.',
             'choices' => ['biology', 'agricultural-science']],
            ['label' => 'Choose the last subject', 'pick' => 1,
             'note' => 'Physics or Mathematics.',
             'choices' => ['physics', 'mathematics']],
        ],
    ],
    'food-science-and-technology' => [
        'name'    => 'Food Science and Technology',
        'faculty' => 'Agriculture',
        'note'    => 'Chemistry and Agricultural Science are fixed. The last subject is your choice.',
        'required'=> ['english-language', 'chemistry', 'agricultural-science'],
        'groups'  => [
            ['label' => 'Choose the last subject', 'pick' => 1,
             'note' => 'Mathematics or Physics.',
             'choices' => ['mathematics', 'physics']],
        ],
    ],

    // ------------------------------------------------------------ management and social sciences
    'accounting' => [
        'name'    => 'Accounting and Finance',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Commerce, Accounting, Government, Geography, Literature in English, CRS or IRS.',
             'choices' => ['commerce', 'accounting', 'government', 'geography', 'literature', 'crs', 'irs']],
        ],
    ],
    'business-administration' => [
        'name'    => 'Business Administration',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'One Social Science or Commercial subject: Commerce, Accounting, Government, Geography, Literature in English, CRS, IRS or Insurance.',
             'choices' => ['commerce', 'accounting', 'government', 'geography', 'literature', 'crs', 'irs', 'insurance']],
        ],
    ],
    'banking-and-finance' => [
        'name'    => 'Banking and Finance',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'One Social Science or Commercial subject: Commerce, Accounting, Government, Geography, Literature in English, CRS, IRS or Insurance.',
             'choices' => ['commerce', 'accounting', 'government', 'geography', 'literature', 'crs', 'irs', 'insurance']],
        ],
    ],
    'economics' => [
        'name'    => 'Economics',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Government, History, Geography, Literature in English, French, CRS or IRS.',
             'choices' => ['government', 'history', 'geography', 'literature', 'french', 'crs', 'irs']],
        ],
    ],
    'marketing' => [
        'name'    => 'Marketing',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'One other relevant subject: Commerce, Accounting, Government, Geography, History, Literature in English, CRS, IRS or Insurance.',
             'choices' => ['commerce', 'accounting', 'government', 'geography', 'history', 'literature', 'crs', 'irs', 'insurance']],
        ],
    ],
    'insurance' => [
        'name'    => 'Insurance',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'One other relevant subject: Commerce, Accounting, Government, Geography, History or Literature in English.',
             'choices' => ['commerce', 'accounting', 'government', 'geography', 'history', 'literature']],
        ],
    ],
    'industrial-relations' => [
        'name'    => 'Industrial Relations and Personnel Management',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'One other relevant subject: Commerce, Government, Geography, History or Literature in English.',
             'choices' => ['commerce', 'government', 'geography', 'history', 'literature']],
        ],
    ],
    'human-resource-management' => [
        'name'    => 'Human Resources Management',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Economics and Government are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'economics', 'government'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'One other relevant subject: Mathematics, Commerce, Accounting, Geography, History, Literature in English, CRS or IRS.',
             'choices' => ['mathematics', 'commerce', 'accounting', 'geography', 'history', 'literature', 'crs', 'irs']],
        ],
    ],
    'public-administration' => [
        'name'    => 'Public Administration',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Government and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'government', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'One other Social Science or Commercial subject: Commerce, Accounting, Geography, History, Literature in English, CRS or IRS.',
             'choices' => ['commerce', 'accounting', 'geography', 'history', 'literature', 'crs', 'irs']],
        ],
    ],
    'entrepreneurship' => [
        'name'    => 'Entrepreneurship and Business Studies',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'mathematics', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'One other relevant subject: Commerce, Government, Geography, History or Literature in English.',
             'choices' => ['commerce', 'government', 'geography', 'history', 'literature']],
        ],
    ],
    'political-science' => [
        'name'    => 'Political Science',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Government is fixed. Choose two more Arts or Social Science subjects.',
        'required'=> ['english-language', 'government'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Economics, Geography, History, Literature in English, CRS, IRS, Commerce, Accounting or Civic Education.',
             'choices' => ['economics', 'geography', 'history', 'literature', 'crs', 'irs', 'commerce', 'accounting', 'civic-education']],
        ],
    ],
    'sociology' => [
        'name'    => 'Sociology and Anthropology',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'JAMB leaves all three subjects open for this course: any three Arts or Social Science subjects.',
        'required'=> ['english-language'],
        'groups'  => [
            ['label' => 'Choose three subjects', 'pick' => 3,
             'note' => 'Any three Arts or Social Science subjects, for example Government, Economics, Geography or History.',
             'choices' => $artsOrSocial],
        ],
    ],
    'psychology' => [
        'name'    => 'Psychology',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'JAMB lists this as any three Arts or Social Science subjects. Some universities ask for Biology as well, so check your own school.',
        'required'=> ['english-language'],
        'groups'  => [
            ['label' => 'Choose three subjects', 'pick' => 3,
             'note' => 'Any three Arts or Social Science subjects.',
             'choices' => $artsOrSocial],
        ],
    ],
    'social-sciences' => [
        'name'    => 'Social Sciences',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'JAMB leaves all three subjects open for this course: any three Arts or Social Science subjects.',
        'required'=> ['english-language'],
        'groups'  => [
            ['label' => 'Choose three subjects', 'pick' => 3,
             'note' => 'Any three Arts or Social Science subjects.',
             'choices' => $artsOrSocial],
        ],
    ],
    'geography' => [
        'name'    => 'Geography',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Geography is fixed. Choose two more Arts or Social Science subjects.',
        'required'=> ['english-language', 'geography'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Economics, Government, History, Literature in English, CRS, IRS or Commerce.',
             'choices' => ['economics', 'government', 'history', 'literature', 'crs', 'irs', 'commerce']],
        ],
    ],
    'international-relations' => [
        'name'    => 'International Relations',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Economics and Literature in English are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'economics', 'literature'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Geography, Government or History.',
             'choices' => ['geography', 'government', 'history']],
        ],
    ],
    'mass-communication' => [
        'name'    => 'Mass Communication',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Literature in English and Economics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'literature', 'economics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Government, CRS or IRS.',
             'choices' => ['government', 'crs', 'irs']],
        ],
    ],
    'demography-and-social-statistics' => [
        'name'    => 'Demography and Social Statistics',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'Mathematics is fixed. The other two subjects are your choice.',
        'required'=> ['english-language', 'mathematics'],
        'groups'  => [
            ['label' => 'Choose the social science subject', 'pick' => 1,
             'note' => 'Economics or Geography.',
             'choices' => ['economics', 'geography']],
            ['label' => 'Choose the last subject', 'pick' => 1,
             'note' => 'Government, Biology, Physics, Chemistry, History or Literature in English.',
             'choices' => ['government', 'biology', 'physics', 'chemistry', 'history', 'literature']],
        ],
    ],
    'social-work' => [
        'name'    => 'Social Work and Social Administration',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'JAMB leaves all three subjects open for this course: any three Arts or Social Science subjects.',
        'required'=> ['english-language'],
        'groups'  => [
            ['label' => 'Choose three subjects', 'pick' => 3,
             'note' => 'Any three Arts or Social Science subjects.',
             'choices' => $artsOrSocial],
        ],
    ],
    'library-and-information-science' => [
        'name'    => 'Library and Information Science',
        'faculty' => 'Management and Social Sciences',
        'note'    => 'JAMB leaves all three subjects open for this course: any three Arts or Social Science subjects.',
        'required'=> ['english-language'],
        'groups'  => [
            ['label' => 'Choose three subjects', 'pick' => 3,
             'note' => 'Any three Arts or Social Science subjects.',
             'choices' => $artsOrSocial],
        ],
    ],

    // ------------------------------------------------------------ arts and humanities
    'law' => [
        'name'    => 'Law',
        'faculty' => 'Law',
        'note'    => 'JAMB lists Law as any three Arts or Social Science subjects. Most universities require Literature in English as one of them, so it is fixed here.',
        'required'=> ['english-language', 'literature'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Government, History, CRS, IRS, Economics, Civic Education, Geography, French or Arabic.',
             'choices' => ['government', 'history', 'crs', 'irs', 'economics', 'civic-education', 'geography', 'french', 'arabic']],
        ],
    ],
    'english-language' => [
        'name'    => 'English Language and Literary Studies',
        'faculty' => 'Arts',
        'note'    => 'Literature in English is fixed. Choose two more Arts or Social Science subjects.',
        'required'=> ['english-language', 'literature'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Government, History, Literature in English, CRS, IRS, Economics, Geography or French.',
             'choices' => ['government', 'history', 'literature', 'crs', 'irs', 'economics', 'geography', 'french']],
        ],
    ],
    'theatre-arts' => [
        'name'    => 'Theatre and Film Arts',
        'faculty' => 'Arts',
        'note'    => 'Literature in English is fixed. Choose two more relevant subjects.',
        'required'=> ['english-language', 'literature'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Music, Fine Art, Government, History, CRS, IRS, Economics, Geography or Civic Education.',
             'choices' => ['music', 'art', 'government', 'history', 'crs', 'irs', 'economics', 'geography', 'civic-education']],
        ],
    ],
    'music' => [
        'name'    => 'Music',
        'faculty' => 'Arts',
        'note'    => 'Music is fixed. Choose two more Arts or Social Science subjects.',
        'required'=> ['english-language', 'music'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Literature in English, Government, History, CRS, IRS, Economics or Fine Art.',
             'choices' => ['literature', 'government', 'history', 'crs', 'irs', 'economics', 'art']],
        ],
    ],
    'fine-and-applied-arts' => [
        'name'    => 'Fine and Applied Arts',
        'faculty' => 'Arts',
        'note'    => 'Fine Art is fixed. Choose two more Arts or Social Science subjects.',
        'required'=> ['english-language', 'art'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Literature in English, Government, History, CRS, IRS, Economics, Music or Geography.',
             'choices' => ['literature', 'government', 'history', 'crs', 'irs', 'economics', 'music', 'geography']],
        ],
    ],
    'history-and-international-studies' => [
        'name'    => 'History and International Studies',
        'faculty' => 'Arts',
        'note'    => 'History is fixed. Choose two more Arts or Social Science subjects.',
        'required'=> ['english-language', 'history'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Government, Literature in English, CRS, IRS, Economics, Geography or French.',
             'choices' => ['government', 'literature', 'crs', 'irs', 'economics', 'geography', 'french']],
        ],
    ],
    'philosophy' => [
        'name'    => 'Philosophy',
        'faculty' => 'Arts',
        'note'    => 'JAMB leaves all three subjects open for this course: any three Arts or Social Science subjects.',
        'required'=> ['english-language'],
        'groups'  => [
            ['label' => 'Choose three subjects', 'pick' => 3,
             'note' => 'Any three Arts or Social Science subjects.',
             'choices' => $artsOrSocial],
        ],
    ],
    'religious-studies' => [
        'name'    => 'Religious Studies',
        'faculty' => 'Arts',
        'note'    => 'Christian Religious Studies is fixed. Choose two more subjects.',
        'required'=> ['english-language', 'crs'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From History, Government, Literature in English, Economics, Civic Education or Arabic.',
             'choices' => ['history', 'government', 'literature', 'economics', 'civic-education', 'arabic']],
        ],
    ],
    'islamic-studies' => [
        'name'    => 'Islamic Studies',
        'faculty' => 'Arts',
        'note'    => 'Islamic Studies is fixed. Choose two more subjects.',
        'required'=> ['english-language', 'irs'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From History, Government, Literature in English, Economics or Arabic.',
             'choices' => ['history', 'government', 'literature', 'economics', 'arabic']],
        ],
    ],
    'linguistics' => [
        'name'    => 'Linguistics',
        'faculty' => 'Arts',
        'note'    => 'JAMB asks for one language and two other subjects. Choose a language and two more.',
        'required'=> ['english-language'],
        'groups'  => [
            ['label' => 'Choose the language', 'pick' => 1,
             'note' => 'One Nigerian or foreign language.',
             'choices' => ['french', 'arabic', 'hausa', 'igbo', 'yoruba']],
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Literature in English, Government, History, CRS, IRS, Economics or Geography.',
             'choices' => ['literature', 'government', 'history', 'crs', 'irs', 'economics', 'geography']],
        ],
    ],
    'hausa' => [
        'name'    => 'Hausa',
        'faculty' => 'Arts',
        'note'    => 'Hausa is fixed. Choose two more subjects.',
        'required'=> ['english-language', 'hausa'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Literature in English, Government, History, CRS, IRS, Economics or Arabic.',
             'choices' => ['literature', 'government', 'history', 'crs', 'irs', 'economics', 'arabic']],
        ],
    ],
    'igbo' => [
        'name'    => 'Igbo',
        'faculty' => 'Arts',
        'note'    => 'Igbo is fixed. Choose two more subjects.',
        'required'=> ['english-language', 'igbo'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Literature in English, Government, History, CRS, IRS, Economics or Geography.',
             'choices' => ['literature', 'government', 'history', 'crs', 'irs', 'economics', 'geography']],
        ],
    ],
    'yoruba' => [
        'name'    => 'Yoruba',
        'faculty' => 'Arts',
        'note'    => 'Yoruba is fixed. Choose two more subjects.',
        'required'=> ['english-language', 'yoruba'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Literature in English, Government, History, CRS, IRS, Economics or Geography.',
             'choices' => ['literature', 'government', 'history', 'crs', 'irs', 'economics', 'geography']],
        ],
    ],
    'arabic' => [
        'name'    => 'Arabic',
        'faculty' => 'Arts',
        'note'    => 'Arabic is fixed. Choose two more Arts or Social Science subjects.',
        'required'=> ['english-language', 'arabic'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Literature in English, Government, History, CRS, IRS, Economics or Geography.',
             'choices' => ['literature', 'government', 'history', 'crs', 'irs', 'economics', 'geography']],
        ],
    ],
    'french' => [
        'name'    => 'French',
        'faculty' => 'Arts',
        'note'    => 'French is fixed. Choose two more Arts or Social Science subjects.',
        'required'=> ['english-language', 'french'],
        'groups'  => [
            ['label' => 'Choose two more subjects', 'pick' => 2,
             'note' => 'From Literature in English, Government, History, CRS, IRS, Economics or Geography.',
             'choices' => ['literature', 'government', 'history', 'crs', 'irs', 'economics', 'geography']],
        ],
    ],

    // ------------------------------------------------------------ education
    'education' => [
        'name'    => 'Education',
        'faculty' => 'Education',
        'note'    => 'JAMB leaves the three subjects open for most education courses: any three subjects. Check your own school for the exact three it asks for.',
        'required'=> ['english-language'],
        'groups'  => [
            ['label' => 'Choose three subjects', 'pick' => 3,
             'note' => 'Any three Arts or Social Science subjects.',
             'choices' => $artsOrSocial],
        ],
    ],
    'educational-management' => [
        'name'    => 'Educational Management',
        'faculty' => 'Education',
        'note'    => 'Economics and Mathematics are fixed. The fourth subject is your choice.',
        'required'=> ['english-language', 'economics', 'mathematics'],
        'groups'  => [
            ['label' => 'Choose the fourth subject', 'pick' => 1,
             'note' => 'Commerce, Geography, Government, History, Literature in English, CRS or IRS.',
             'choices' => ['commerce', 'geography', 'government', 'history', 'literature', 'crs', 'irs']],
        ],
    ],
    'guidance-and-counselling' => [
        'name'    => 'Guidance and Counselling',
        'faculty' => 'Education',
        'note'    => 'JAMB leaves the three subjects open for this course: any three subjects.',
        'required'=> ['english-language'],
        'groups'  => [
            ['label' => 'Choose three subjects', 'pick' => 3,
             'note' => 'Any three Arts or Social Science subjects.',
             'choices' => $artsOrSocial],
        ],
    ],
];
