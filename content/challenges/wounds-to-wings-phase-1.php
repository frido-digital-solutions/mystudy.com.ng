<?php
/**
 * The Wounds to Wings challenge - Phase 1.
 *
 * This is our first open challenge: it can be taken only in the app, it is
 * completely free, and the prize pool of N35,000 is shared among the first
 * three students on the board.
 *
 * Every question below was written from the real printed pages of the book
 * (assets/img/novels/wounds-to-wings/p005.jpg to p031.jpg - Chapters One to
 * Four, the first half of the extract), so a student who has read the novel
 * can answer all thirty, and a student who has not will find them hard.
 *
 * The questions are written in the JAMB Use of English comprehension style:
 * one reading of the text is right and the other three are plausible.
 *
 * 'correct' is the zero-based index of the right option in 'options'.
 */

return [
    'challenge' => [
        'slug'             => 'wounds-to-wings-phase-1',
        'title'            => 'Wounds to Wings - Phase 1',
        'subject'          => 'Use of English',
        'level'            => 'General',
        'type'             => 'both',
        'is_prize'         => 1,
        'prize_type'       => 'money',
        'prize_amount'     => 35000.00,
        'prize_text'       => 'N35,000 shared among the first three',
        'total_phases'     => 1,
        'current_phase'    => 1,
        'is_paid'          => 0,
        'entry_fee'        => 0.00,
        'entry_by_ad'      => 0,
        'max_participants' => 500,
        'required_level'   => 0,
        'duration_seconds' => 1800,
        'event_start'      => '2026-12-17 00:00:00',
        'event_end'        => '2026-12-31 23:59:59',
        'novel_slug'       => 'wounds-to-wings',
        'description'      => "This is our FIRST OPEN CHALLENGE. It can be taken ONLY in the app - there is no paper version and no website entry - and it is COMPLETELY FREE: there is no entry fee, nothing to pay and nothing to buy. The prize pool is N35,000, and it is shared among the FIRST THREE students on the board: first place takes the largest share, second the next, and third the next.\n\nEvery question in this challenge is taken from the novel Wounds to Wings by Samuel Adekoya, the 2027 JAMB novel - so every student who enters should read the novel first. Phase 1 covers Chapters One to Four, the first half of the book. The questions are not simple ones: they test the details, the characters, the words and the lessons of the story, and they cannot be answered by guessing or by memorising a summary. Read the novel, and then come for the prize.",
    ],

    'questions' => [
        [
            'chapter' => 1,
            'question' => 'The novel opens in a hospital reception. Who shouts "HE\'S CHOKING, PLEASE!", and to whom is he speaking?',
            'options' => [
                'Ade, calling to the doctors at the zoo',
                'Uncle Deji, to the hospital staff as his own brother is brought in',
                'Jerry, to the boys in his school',
                'Mr Fredrick, to the school counsellor',
            ],
            'correct' => 1,
            'explanation' => 'Chapter One begins in the hospital, where Uncle Deji is shouting at the staff as his brother - Ade\'s father - is wheeled in on a stretcher.',
        ],
        [
            'chapter' => 1,
            'question' => 'The Monday morning trip to the zoo was planned to celebrate...',
            'options' => [
                'Ade\'s admission to the university',
                'Ade\'s WAEC result of eight A\'s and one B in nine subjects',
                'Uncle Deji\'s return from a long business trip',
                'David gaining admission to the university',
            ],
            'correct' => 1,
            'explanation' => 'The zoo trip was the father\'s gift for a son who had made him proud with eight A\'s and one B in nine subjects - a gift that, as Ade says, turned out making him fatherless.',
        ],
        [
            'chapter' => 1,
            'question' => 'According to the post-mortem report, Ade\'s father died of...',
            'options' => [
                'A heart attack brought on by the excitement of the trip',
                'A fall from the car during the journey',
                'Asphyxia due to laryngospasm-induced airway obstruction',
                'Poisoning from food eaten at the zoo',
            ],
            'correct' => 2,
            'explanation' => 'The report gave asphyxia due to laryngospasm-induced airway obstruction, a rare life-threatening condition; because there was no immediate medical attention within thirty minutes of the incident, it led to his death.',
        ],
        [
            'chapter' => 1,
            'question' => '"Anyone brought into a hospital as a patient either comes to leave healthier or to die peacefully." Who says this?',
            'options' => [
                'The nurse who performed the cardiopulmonary resuscitation',
                'A classmate whose father is a medical doctor',
                'Uncle Deji',
                'Ade\'s father, in his last words',
            ],
            'correct' => 1,
            'explanation' => 'It is the classmate whose father is a medical doctor, and the line frames the whole book: Ade\'s father is the patient who does neither.',
        ],
        [
            'chapter' => 1,
            'question' => 'Ade and Jerry became friends over...',
            'options' => [
                'A football match in secondary school',
                'A book that Jerry lent him',
                'A doughnut that Jerry could not return because his money fell through a leaky pocket, which Ade paid for',
                'A school prize that Ade gave away',
            ],
            'correct' => 2,
            'explanation' => 'Jerry nibbled the doughnut, his money fell through a leaky pocket, and he could not return it - so Ade paid for it instead, and that was where the friendship began.',
        ],
        [
            'chapter' => 1,
            'question' => 'In the story of the ten blocks that Ade\'s father tells, who finished the work?',
            'options' => [
                'Agbara, the strong one who went to the gym',
                'Ara, the disciplined one who carried a single block each day',
                'Both of them, because a second contractor paid double',
                'Neither of them, for the consultant walked away',
            ],
            'correct' => 1,
            'explanation' => 'The point of the story is that hard work does not mean self-sabotage: it is wiser to give a task a set number of minutes and keep to that task, and the reward is what we get when we achieve our goals at the right time.',
        ],
        [
            'chapter' => 1,
            'question' => 'Jerry\'s warning about posterity was aimed at a man who...',
            'options' => [
                'was preparing for the talent hunt',
                'neglects the talents placed on his part in order to make wealth quickly',
                'travels for his business meetings and leaves his wife at home',
                'settles the question of failure with his son',
            ],
            'correct' => 1,
            'explanation' => 'Jerry argues that the history makers saw wealth as a by-product of their inputs, and warns that posterity would not forgive the man who, in his greediness, neglected the beautiful treasures and potentials which fate placed on his part.',
        ],
        [
            'chapter' => 1,
            'question' => 'Which of the following is NOT true of Ade\'s father?',
            'options' => [
                'He worked as a secretary',
                'He called Ade "Doctor"',
                'He promised never to remarry after Ade\'s mother\'s death',
                'He was in his early fifties',
            ],
            'correct' => 3,
            'explanation' => 'The grey-haired man in his early fifties at the talent hunt is JERRY\'s father, the organiser of the competition. Ade\'s father is a secretary, but his age is never given in the book.',
        ],
        [
            'chapter' => 2,
            'question' => 'Ade\'s mother was...',
            'options' => [
                'a lawyer from Lagos',
                'an orphan raised in an orphanage home',
                'the sister of Mr Fredrick Induibuisi',
                'a nurse in Katsina State',
            ],
            'correct' => 1,
            'explanation' => 'His father met her at the orphanage, where she had been raised, and he never stopped loving her; after her death he promised never to remarry.',
        ],
        [
            'chapter' => 2,
            'question' => 'What turned Ade\'s ambition towards ophthalmology?',
            'options' => [
                'His father\'s promise to buy him a car',
                'His uncle\'s business contacts',
                'A blind drummer at a talent hunt whose eye illness had never been diagnosed early',
                'A school lesson on the human body',
            ],
            'correct' => 2,
            'explanation' => 'The drummer was not born blind; he had suffered from an eye illness which was not diagnosed early, and from that day Ade\'s passion for ophthalmology grew harder.',
        ],
        [
            'chapter' => 2,
            'question' => '"Doctors don\'t get to know how to treat people after being given the title." According to Ade\'s father, the title is...',
            'options' => [
                'a name given at birth by the family',
                'what a man earns after several years of learning how to treat certain conditions',
                'a reward for the sacrifices of the family',
                'a word that only money can buy',
            ],
            'correct' => 1,
            'explanation' => 'The father joked about prescribing medicine for his itchy eyes and asked, "My doctor, please, where is your license?" The title is what is earned after years of learning.',
        ],
        [
            'chapter' => 2,
            'question' => 'In Chapter Two, Ade asks his uncle NOT to telephone his wife. Why?',
            'options' => [
                'Because the news must not leave the family',
                'Because "If you do, then everything becomes true"',
                'Because Mrs Deji had already heard it',
                'Because the call would cost money the family did not have',
            ],
            'correct' => 1,
            'explanation' => 'Until the call is made the loss can stay unspoken; the moment it is made it becomes real, and nothing can be undone.',
        ],
        [
            'chapter' => 2,
            'question' => 'Which of these people is NOT mentioned anywhere in Chapter Two?',
            'options' => [
                'Uncle Deji',
                'Mrs Deji',
                'David',
                'Mr Fredrick Induibuisi',
            ],
            'correct' => 3,
            'explanation' => 'Chapter Two is the death, the post-mortem and the move to Uncle Deji\'s house. Mr Fredrick first appears in Chapter Three, where he gives Ade 5,000 naira and later invites him to his house.',
        ],
        [
            'chapter' => 3,
            'question' => 'When Ade arrives at Uncle Deji\'s house, Mrs Deji greets him...',
            'options' => [
                'in Igbo',
                'in Hausa',
                'in Yoruba - "Ekabo, baba okomi"',
                'in English',
            ],
            'correct' => 2,
            'explanation' => 'Her Yoruba accent was so fluent, and the warmth of her smile put Ade at ease.',
        ],
        [
            'chapter' => 3,
            'question' => 'What were Simi\'s first words to Ade when he arrived?',
            'options' => [
                '"Welcome, bro Ade"',
                '"Cousin brother, you are welcome"',
                '"My brother, finally"',
                '"Doctor, we are proud of you"',
            ],
            'correct' => 0,
            'explanation' => 'Simi came through the adjacent door, took his bag with a warm smile and said, "Welcome, bro Ade". It was Uncle Deji who called Simi "your cousin sister".',
        ],
        [
            'chapter' => 3,
            'question' => 'David is best described as...',
            'options' => [
                'lazy but generous',
                'hostile and proud, and unaccommodating towards Ade',
                'sickly and wholly dependent on his mother',
                'friendly but careless',
            ],
            'correct' => 1,
            'explanation' => 'He had always been hostile and unaccommodating. When Ade asked to borrow his phone to reach his father, he said, "Your Dad? Our Dad? Or My Dad? I don\'t get", and walked out on him.',
        ],
        [
            'chapter' => 3,
            'question' => 'Mrs Deji earns her money as...',
            'options' => [
                'a schoolteacher and a drinks seller',
                'a lawyer and a drinks seller',
                'a lawyer and a shareholder in De-Classic Group',
                'the manager of a hotel',
            ],
            'correct' => 1,
            'explanation' => 'She earned more than her husband both from her profession as a lawyer and her drink business, and that was what made her boss everyone around.',
        ],
        [
            'chapter' => 3,
            'question' => 'The books that Ade reads while hawking are brought to him by...',
            'options' => [
                'Mr Fredrick',
                'Mr Gideon',
                'Simi, who promised to come home with a book in Medicine every Friday from school',
                'Amaka',
            ],
            'correct' => 2,
            'explanation' => 'Simi kept her promise every Friday, but Ade was too weak after a day of hawking: the letters of the book became blurry and he gave in to sleep.',
        ],
        [
            'chapter' => 3,
            'question' => 'Why did Ade withdraw from the graphic design training for two months?',
            'options' => [
                'To help his uncle in the shop',
                'To raise money for a laptop',
                'To sit for the WAEC result',
                'To stay at home and look after Simi',
            ],
            'correct' => 1,
            'explanation' => 'He needed a laptop to take part well in the practicals, so he withdrew for two months, working in Mrs Deji\'s drinks shop and selling drinks in pieces on the street after 7 p.m.',
        ],
        [
            'chapter' => 3,
            'question' => 'How much did Ade have in all when his boss asked him how far he had got?',
            'options' => [
                '9,000 naira',
                '30,000 naira',
                '39,000 naira',
                '46,000 naira',
            ],
            'correct' => 2,
            'explanation' => '9,000 naira from his little business on the street plus the 30,000 naira wage made 39,000 naira. The 46,000 on the receipt came later, after Mrs Deji added foodstuffs to his pay.',
        ],
        [
            'chapter' => 3,
            'question' => 'The money that Mr Fredrick gave Ade was...',
            'options' => [
                '5,000 naira, with a promise of 6,000 more',
                '9,000 naira, with a promise of 5,000 more',
                '30,000 naira, with a promise of 10,000 more',
                '50,000 naira, with no promise of more',
            ],
            'correct' => 0,
            'explanation' => 'He gave Ade 5,000 naira as support and said, "I will also support you with the remaining 6,000 NGN, Ade."',
        ],
        [
            'chapter' => 3,
            'question' => 'The Yoruba adage Mr Fredrick used to praise Ade was...',
            'options' => [
                '"The child who spreads his arms is the one we carry"',
                '"Character is like smoke, later or sooner it will spread"',
                '"Those who scurry between cars on that street are way better than you"',
                '"A man is not a man until he has suffered"',
            ],
            'correct' => 0,
            'explanation' => 'That was Mr Fredrick\'s adage. The one about smoke is Mrs Deji\'s, and so is the one about the cars on the street.',
        ],
        [
            'chapter' => 3,
            'question' => 'The letter that ends Chapter Three was signed...',
            'options' => [
                'Mr Gideon',
                'Uncle Deji',
                'Mr Fredrick Induibuisi',
                'Amaka',
            ],
            'correct' => 2,
            'explanation' => 'Simi slipped the envelope into his room at night; it ended, "Best regards, Mr Fredrick Induibuisi", and invited him to come over the next day.',
        ],
        [
            'chapter' => 4,
            'question' => 'Mr Fredrick\'s rule for managing time is best summed as...',
            'options' => [
                '"Five minutes to save hours"',
                '"One minute is better than a whole day"',
                '"Never make a plan you cannot keep"',
                '"Discipline is what you do when nobody is watching"',
            ],
            'correct' => 0,
            'explanation' => 'He drafts his daily agenda in the five minutes after morning devotion and calls it a time management chart: "I use just five minutes to save hours." He also says that one minute, when utilized, is better than hours one cannot account for.',
        ],
        [
            'chapter' => 4,
            'question' => 'In Mr Fredrick\'s teaching, SMART stands for...',
            'options' => [
                'Simple, Measurable, Achievable, Realistic, Time-bound',
                'Specific, Measurable, Achievable, Relevant, Time-bound',
                'Systematic, Methodical, Accurate, Reliable, Tested',
                'Strong, Manageable, Ambitious, Realistic, Targeted',
            ],
            'correct' => 1,
            'explanation' => 'He writes the word on the paper in front of Ade and quotes Andre Gide: everything has been said before, but since everyone refused to listen, we have to keep going back and beginning all over again.',
        ],
        [
            'chapter' => 4,
            'question' => 'Mr Fredrick\'s father taught him that the worst day of a man\'s life is...',
            'options' => [
                'the day he was beaten, insulted or embarrassed',
                'the day he wakes peacefully, breathes well all day and goes back to sleep at night without learning anything',
                'the day his business failed',
                'the day his parents died',
            ],
            'correct' => 1,
            'explanation' => 'His father said the worst day is NOT the day he was beaten, insulted or embarrassed, because if he could learn through all of those they would have contributed to his growth. It is the day he wakes peacefully and sleeps at night having learned nothing.',
        ],
        [
            'chapter' => 4,
            'question' => 'In the story of the hunter and the wolf, what finally made the hunter succeed?',
            'options' => [
                'He was the strongest hunter in the village',
                'He fought the wolf together with more men',
                'He analysed his reasons and the reality he had to face, and his reasons were bigger than the pain',
                'The villagers gave him more farm produce to work with',
            ],
            'correct' => 2,
            'explanation' => '"My reasons were more, they were bigger than the reality, so I had to get my mind off the pain and focus more on my reasons." He wanted to solve the problem and not go back to the people to say that he could not do it.',
        ],
        [
            'chapter' => 4,
            'question' => 'What did Mr Fredrick mean by the hunter\'s scars?',
            'options' => [
                'That a hunter should hide the wounds of his past',
                'That wounds should be shared while they are still fresh',
                'That the scars show healing and resilience, and a story told with wounds only earns pity while the man is still in adversity',
                'That the hunter was wounded because he was careless',
            ],
            'correct' => 2,
            'explanation' => 'Your story will only inspire the world if you share it when you have overcome adversity; if you share it while you are still in adversity, you will only earn pity. Those who tell their stories with their wounds are still trapped by it.',
        ],
        [
            'chapter' => 4,
            'question' => 'The false drug charge against Ade was built on...',
            'options' => [
                'a packet of cannabis found in his school bag',
                'Mrs Deji\'s missing golden necklace, found in his bag together with a small packet of white substance',
                'a telephone call intercepted by the police',
                'a confession made by Amaka',
            ],
            'correct' => 1,
            'explanation' => 'On the Monday morning of the event Mrs Deji shouted that her golden necklace was missing, and a small wrapped paper with a small quantity of white substance was found in Ade\'s bag.',
        ],
        [
            'chapter' => 4,
            'question' => 'Who first named the substance that Ade was accused of, and how?',
            'options' => [
                'Uncle Deji, by threatening to telephone the NDLEA',
                'David, who shouted "Mom, it\'s cocaine!"',
                'Mrs Deji, who said that it was heroin',
                'Ade himself, in his denial',
            ],
            'correct' => 1,
            'explanation' => 'It was David who named it. Uncle Deji\'s threat of the NDLEA made the charge real, and Mrs Deji then decided that they should just let him go his way and send him out instead.',
        ],
    ],
];
