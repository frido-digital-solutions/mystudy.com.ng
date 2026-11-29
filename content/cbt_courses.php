<?php
/**
 * The courses Nigerian students apply for, and the subjects each one is
 * examined with.
 *
 * The list is not the whole of Nigeria - it is the courses most students
 * apply for, each one with the four subjects JAMB examines for it, written
 * the way the library writes them (the subject slugs of the Study library).
 *
 * Adding a course is one line. A course with no known combination is simply
 * not listed; the student still picks the subjects by hand.
 */

return [
    'engineering' => [
        'name' => 'Engineering',
        'faculty' => 'Engineering',
        'subjects' => ['mathematics', 'physics', 'chemistry', 'english-language'],
    ],
    'medicine' => [
        'name' => 'Medicine and Surgery',
        'faculty' => 'Health Sciences',
        'subjects' => ['biology', 'chemistry', 'physics', 'english-language'],
    ],
    'law' => [
        'name' => 'Law',
        'faculty' => 'Law',
        'subjects' => ['english-language', 'literature', 'government', 'civic-education'],
    ],
    'computer-science' => [
        'name' => 'Computer Science',
        'faculty' => 'Computing',
        'subjects' => ['mathematics', 'physics', 'english-language', 'computer-studies'],
    ],
    'economics' => [
        'name' => 'Economics',
        'faculty' => 'Social Sciences',
        'subjects' => ['mathematics', 'economics', 'english-language', 'government'],
    ],
    'accounting' => [
        'name' => 'Accounting and Finance',
        'faculty' => 'Management and Social Sciences',
        'subjects' => ['mathematics', 'english-language', 'accounting', 'economics'],
    ],
    'business-administration' => [
        'name' => 'Business Administration',
        'faculty' => 'Management and Social Sciences',
        'subjects' => ['mathematics', 'english-language', 'economics', 'commerce'],
    ],
    'education' => [
        'name' => 'Education',
        'faculty' => 'Education',
        'subjects' => ['english-language', 'civic-education', 'government', 'literature'],
    ],
    'social-sciences' => [
        'name' => 'Social Sciences',
        'faculty' => 'Social Sciences',
        'subjects' => ['english-language', 'civic-education', 'government', 'literature'],
    ],
    'political-science' => [
        'name' => 'Political Science',
        'faculty' => 'Social Sciences',
        'subjects' => ['english-language', 'government', 'civic-education', 'history'],
    ],
    'history-and-international-studies' => [
        'name' => 'History and International Studies',
        'faculty' => 'Social Sciences',
        'subjects' => ['english-language', 'history', 'government', 'literature'],
    ],
    'english' => [
        'name' => 'English Language',
        'faculty' => 'Arts',
        'subjects' => ['english-language', 'literature', 'history', 'civic-education'],
    ],
    'literature-in-english' => [
        'name' => 'Literature in English',
        'faculty' => 'Arts',
        'subjects' => ['english-language', 'literature', 'history', 'civic-education'],
    ],
    'theatre-arts' => [
        'name' => 'Theatre and Film Arts',
        'faculty' => 'Arts',
        'subjects' => ['english-language', 'literature', 'civic-education', 'history'],
    ],
    'music' => [
        'name' => 'Music',
        'faculty' => 'Arts',
        'subjects' => ['english-language', 'literature', 'civic-education', 'history'],
    ],
    'fine-arts' => [
        'name' => 'Fine and Applied Arts',
        'faculty' => 'Arts',
        'subjects' => ['english-language', 'literature', 'civic-education', 'history'],
    ],
    'agricultural-science' => [
        'name' => 'Agricultural Science',
        'faculty' => 'Agriculture',
        'subjects' => ['biology', 'chemistry', 'english-language', 'mathematics'],
    ],
    'veterinary-medicine' => [
        'name' => 'Veterinary Medicine',
        'faculty' => 'Agriculture',
        'subjects' => ['biology', 'chemistry', 'physics', 'english-language'],
    ],
    'pharmacy' => [
        'name' => 'Pharmacy',
        'faculty' => 'Health Sciences',
        'subjects' => ['biology', 'chemistry', 'physics', 'english-language'],
    ],
    'nursing' => [
        'name' => 'Nursing',
        'faculty' => 'Health Sciences',
        'subjects' => ['biology', 'chemistry', 'english-language', 'physics'],
    ],
    'physiotherapy' => [
        'name' => 'Physiotherapy',
        'faculty' => 'Health Sciences',
        'subjects' => ['biology', 'chemistry', 'physics', 'english-language'],
    ],
    'psychology' => [
        'name' => 'Psychology',
        'faculty' => 'Social Sciences',
        'subjects' => ['biology', 'english-language', 'government', 'mathematics'],
    ],
    'microbiology' => [
        'name' => 'Microbiology',
        'faculty' => 'Science',
        'subjects' => ['biology', 'chemistry', 'english-language', 'mathematics'],
    ],
    'biochemistry' => [
        'name' => 'Biochemistry',
        'faculty' => 'Science',
        'subjects' => ['biology', 'chemistry', 'physics', 'english-language'],
    ],
    'physics' => [
        'name' => 'Physics',
        'faculty' => 'Science',
        'subjects' => ['physics', 'mathematics', 'english-language', 'chemistry'],
    ],
    'chemistry' => [
        'name' => 'Chemistry',
        'faculty' => 'Science',
        'subjects' => ['chemistry', 'mathematics', 'english-language', 'physics'],
    ],
    'mathematics' => [
        'name' => 'Mathematics',
        'faculty' => 'Science',
        'subjects' => ['mathematics', 'physics', 'english-language', 'chemistry'],
    ],
    'statistics' => [
        'name' => 'Statistics',
        'faculty' => 'Science',
        'subjects' => ['mathematics', 'physics', 'english-language', 'chemistry'],
    ],
    'industrial-relations-and-personnel-management' => [
        'name' => 'Human Resources Management',
        'faculty' => 'Management and Social Sciences',
        'subjects' => ['english-language', 'government', 'civic-education', 'commerce'],
    ],
    'marketing' => [
        'name' => 'Marketing',
        'faculty' => 'Management and Social Sciences',
        'subjects' => ['english-language', 'economics', 'commerce', 'government'],
    ],
    'banking-and-finance' => [
        'name' => 'Banking and Finance',
        'faculty' => 'Management and Social Sciences',
        'subjects' => ['mathematics', 'english-language', 'accounting', 'economics'],
    ],
    'mass-communication' => [
        'name' => 'Mass Communication',
        'faculty' => 'Social Sciences',
        'subjects' => ['english-language', 'literature', 'civic-education', 'government'],
    ],
    'geography' => [
        'name' => 'Geography',
        'faculty' => 'Social Sciences',
        'subjects' => ['english-language', 'geography', 'government', 'civic-education'],
    ],
    'building-construction' => [
        'name' => 'Building Construction',
        'faculty' => 'Engineering',
        'subjects' => ['mathematics', 'physics', 'chemistry', 'english-language'],
    ],
    'architecture' => [
        'name' => 'Architecture',
        'faculty' => 'Engineering',
        'subjects' => ['mathematics', 'physics', 'english-language', 'art'],
    ],
    'food-science' => [
        'name' => 'Food Science and Technology',
        'faculty' => 'Agriculture',
        'subjects' => ['biology', 'chemistry', 'english-language', 'mathematics'],
    ],
    'microbiology-and-public-health' => [
        'name' => 'Public Health',
        'faculty' => 'Health Sciences',
        'subjects' => ['biology', 'chemistry', 'english-language', 'mathematics'],
    ],
    'crop-production' => [
        'name' => 'Crop Production',
        'faculty' => 'Agriculture',
        'subjects' => ['biology', 'chemistry', 'english-language', 'mathematics'],
    ],
];
