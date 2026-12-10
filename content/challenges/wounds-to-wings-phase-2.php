<?php
/**
 * The Wounds to Wings challenge - Phase 2 questions.
 *
 * These twenty questions are drawn from Chapters Five to Eleven, the second
 * half of the extract (assets/img/novels/wounds-to-wings/p032.jpg to p066.jpg).
 *
 * They are written and checked here so that the second phase of the challenge
 * can be published later as a separate challenge, in the same way as Phase 1
 * is published by cli/seed_novel_challenge.php.
 *
 * 'correct' is the zero-based index of the right option in 'options'.
 */

return [
    'challenge' => [
        'slug'             => 'wounds-to-wings-phase-2',
        'title'            => 'Wounds to Wings - Phase 2',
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
        'duration_seconds' => 1500,
        'event_start'      => '2027-01-04 00:00:00',
        'event_end'        => '2027-01-31 23:59:59',
        'novel_slug'       => 'wounds-to-wings',
        'description'      => "This is the second phase of our open challenge on the 2027 JAMB novel, Wounds to Wings by Samuel Adekoya. Like Phase 1 it can be taken ONLY in the app, it is COMPLETELY FREE, and the prize pool of N35,000 is shared among the FIRST THREE students on the board.\n\nThese twenty questions are taken from the second half of the novel - Chapters Five to Eleven, from Through the Milestone to Collision. Every student who enters should read the whole book first: the questions come from it, and they test the details, the characters, the words and the lessons of the story.",
    ],

    'questions' => [
        [
            'chapter' => 5,
            'question' => 'Why does the name "The Pathfinder Orphanage" matter so much to Ade?',
            'options' => [
                'It is the institution where Ade himself was born and raised',
                'It is where his father met his mother, an orphan who was raised there',
                'It is the home of Mr Fredrick Induibuisi',
                'It is the college that later sent him to the university',
            ],
            'correct' => 1,
            'explanation' => 'His father visited the orphanage with a token and was given a card by a beautiful lady. He told Ade that beauty and character are like the exterior and interior views of a building, and that his mother was a good symphony of both.',
        ],
        [
            'chapter' => 4,
            'question' => 'Why did the hunter\'s FIRST adventure in the wolf story fail?',
            'options' => [
                'The wolf was stronger than any hunter in the village',
                'The king called the hunt off before it was finished',
                'His brain had registered seven lacerations as his limit, so he could not stand the eighth',
                'The villagers refused to give him food while he was hunting',
            ],
            'correct' => 2,
            'explanation' => 'He had reasoned that six was the highest laceration the worst-affected hunter had, so if he could persevere to seven the wolf would be tired. He got seven, but the wolf was not tired even after the eighth, because his brain had registered seven as his limit.',
        ],
        [
            'chapter' => 4,
            'question' => 'The conclusion Mr Fredrick draws from the hunter\'s story is best expressed as...',
            'options' => [
                '"When you have a reason greater than your reality, then no challenge can stop you from achieving your goal"',
                '"A single hunter can never bring down a wolf"',
                '"The village must always pay for the hunter\'s wounds"',
                '"Discipline is what you are when you are bleeding"',
            ],
            'correct' => 0,
            'explanation' => 'This is the exact conclusion in the book, and it is the argument of the chapter title Reasons and Reality.',
        ],
        [
            'chapter' => 5,
            'question' => 'Jerry\'s strongest argument for recruiting Ade into his crew was that...',
            'options' => [
                'Ade had scored eight A\'s and one B in nine subjects',
                'Ade had money from the graphic design training',
                'Ade never missed a target when he threw the javelin in secondary school',
                'Ade was the only one who still spoke to him',
            ],
            'correct' => 2,
            'explanation' => '"You are good at marking the right target. Remember our secondary school days during sports, you would always come first in throwing javelin. You might not miss any target when you handle a gun, Ade."',
        ],
        [
            'chapter' => 5,
            'question' => 'The weapon that Jerry pressed against Ade\'s head was...',
            'options' => [
                'a hunting dart',
                'a pistol taken from his waistband',
                'a kitchen knife',
                'an iron bar from the compound',
            ],
            'correct' => 1,
            'explanation' => 'It was Jerry\'s own men who could not stand it and told him to set Ade free, and Ade ran until he dropped.',
        ],
        [
            'chapter' => 7,
            'question' => 'The evidence that turned the case in Mrs Bunmi\'s favour was...',
            'options' => [
                'a set of bank slips and hotel registers collected by Barrister Jide Bode',
                'a diary found in the hotel offices',
                'the voice recording Ade had made at the hotel gate',
                'the testimony of five hotel staff',
            ],
            'correct' => 2,
            'explanation' => 'The first trial was adjourned because they could not obtain valid evidence and had no witnesses, not even from the hotel workers. Ade gave sworn testimony, narrated the conversation between Mr Dominic and his friend, and then presented the voice record before the jury.',
        ],
        [
            'chapter' => 5,
            'question' => 'At the hotel gate, the driver called the man who said, "I, Dominic Otche, have perfected my part"...',
            'options' => [
                'The fool',
                'The smart killer',
                'The poor man',
                'The driver',
            ],
            'correct' => 1,
            'explanation' => '"Hmm! The smart killer," the driver remarked with a chuckle. When he asked why Dominic wanted the woman to suffer, the answer was: "The fools need wisdom."',
        ],
        [
            'chapter' => 6,
            'question' => 'Mr Nagoma Maikasua first appears in the story as...',
            'options' => [
                'the manager of the hotel',
                'the gateman who takes Ade in at about 6.30 in the morning',
                'one of the officers at the prison',
                'Mrs Bunmi\'s lawyer',
            ],
            'correct' => 1,
            'explanation' => 'Ade wakes at about 6.30 a.m. to find a gateman in worn leather shoes with a large torchlight. Only later does he learn that the gateman is really Mrs Bunmi\'s driver.',
        ],
        [
            'chapter' => 6,
            'question' => 'What do the names "Nagoma" and "Maikasua" mean to Mr Nagoma?',
            'options' => [
                '"the tenth child" and "a child born on a market day"',
                '"the first son" and "a child born at dawn"',
                '"the farmer" and "a child of the river"',
                '"the stranger" and "a child born in war"',
            ],
            'correct' => 0,
            'explanation' => 'He is from Katsina State. In his culture Nagoma means "the tenth child", while Maikasua, his father\'s name, refers to a child born on a market day.',
        ],
        [
            'chapter' => 6,
            'question' => 'The gateman\'s rule about judging people was that...',
            'options' => [
                '"Never tell a stranger your name"',
                '"We are like books that shouldn\'t be judged by their covers"',
                '"Appearances reveal true character"',
                '"A dangerous place is made dangerous by the people in it"',
            ],
            'correct' => 1,
            'explanation' => 'He said the world is a dangerous place only because we humans exist in it, and that appearances do not reveal true character - which is exactly why he took the risk.',
        ],
        [
            'chapter' => 8,
            'question' => 'Mrs Bunmi Akintunde was on trial for the murder of...',
            'options' => [
                'a guest who had stayed at her hotel',
                'her own friend and business partner, Clara',
                'Mr Dominic Otche',
                'one of the officers at the prison',
            ],
            'correct' => 1,
            'explanation' => 'The allegation was that Mrs Bunmi had poisoned their friend and business partner, Clara, leading to her death, so that she would increase her shares in the company and gain a larger portion of the contract they had just won.',
        ],
        [
            'chapter' => 7,
            'question' => 'Which of these is TRUE of the drink that killed Clara?',
            'options' => [
                'Mrs Bunmi ordered it and drank it herself before the meeting',
                'Mrs Bunmi does not drink alcohol, and the drink was replaced to keep the hotel\'s sales records accurate',
                'It was a private bottle that Mr Dominic bought himself',
                'It was served by Barrister Jide Bode at the conference table',
            ],
            'correct' => 1,
            'explanation' => 'The defence objected that the defendant does not drink alcohol, that the drink was ordered by her business partners, and that she had it replaced to maintain accurate sales records in the hotel, as it was her pleasure to sponsor the meeting herself.',
        ],
        [
            'chapter' => 7,
            'question' => 'The person who offered the drink and was later called to the witness stand was...',
            'options' => [
                'Zani, one of the room service staff',
                'Amaka',
                'Officer Duke',
                'Barrister Tony Otche',
            ],
            'correct' => 0,
            'explanation' => 'Barrister Otche asked to call Miss Zani, one of the room service staff in the hotel, and Mr Nagoma cried out in surprise and disappointment, "Kai, Zani!"',
        ],
        [
            'chapter' => 7,
            'question' => 'Who conducted the prosecution in the murder case?',
            'options' => [
                'Barrister Jide Bode',
                'Barrister Tony Otche, a dark-complexioned man',
                'Mr Dominic Otche, the hotel\'s legal officer',
                'Officer Otche, who later received the family at the prison',
            ],
            'correct' => 1,
            'explanation' => 'Barrister Tony Otche prosecuted and Barrister Jide Bode defended. Mr Dominic was the complainant, and it is Ade\'s recognition of him at the trial that changes the case.',
        ],
        [
            'chapter' => 8,
            'question' => 'After the trial, what did Mrs Bunmi do for Ade?',
            'options' => [
                'She sent him back to school at her own expense',
                'She had a list of recommended books sent and arranged classes that prepared him for his renewed academic pursuit',
                'She gave him a job in the hotel',
                'She paid his school fees for the whole of his course',
            ],
            'correct' => 1,
            'explanation' => 'She put a call through, a list of recommended books was obtained, and a week later he engaged in classes that prepared him for his renewed academic pursuit. A few months later he was admitted into one of the best universities in Nigeria to study medicine and surgery.',
        ],
        [
            'chapter' => 10,
            'question' => 'The four inmates Ade meets in the first cell room are...',
            'options' => [
                'Jimmy, Tope, Emeka and Bayo',
                'Jerry, Jimmy, Tope and Amaka',
                'Tope, Bayo, Zani and Dominick',
                'Emeka, Bayo, Officer Duke and Officer Otche',
            ],
            'correct' => 0,
            'explanation' => 'Tope is skilled in fashion design, Emeka and Bayo discuss their business plans, and Jimmy is the number one artist whose picture reads "Home Away from Home".',
        ],
        [
            'chapter' => 10,
            'question' => 'Jimmy, the artist in the cell, was sentenced to fifteen years for...',
            'options' => [
                'armed robbery',
                'cocaine possession with the intent to distribute',
                'murder',
                'burglary at the hotel',
            ],
            'correct' => 1,
            'explanation' => 'He was convicted of drug trafficking, particularly cocaine possession with the intent to distribute, and sentenced to fifteen years in prison.',
        ],
        [
            'chapter' => 9,
            'question' => 'Why did Ade, Mrs Bunmi and Mr Nagoma go to the prison that Saturday morning?',
            'options' => [
                'To pay the bail of a friend of the family',
                'To extend their love and care to the prisoners, in celebration of the new hospital for people with visual impairments',
                'To meet the lawyer who had defended Mrs Bunmi',
                'To collect Jerry\'s personal belongings',
            ],
            'correct' => 1,
            'explanation' => 'They had just completed the hospital, an institution founded on a mission beyond its walls to serve as a beacon of hope for people with visual impairments, and the visit was to extend their love and care to the prisoners.',
        ],
        [
            'chapter' => 11,
            'question' => 'What had happened to Mrs Deji\'s sight, and what did Ade do about it?',
            'options' => [
                'She had lost her sight in an accident, and he prescribed glasses',
                'She was blind after a careless surgery for Endophthalmitis, and a B-scan ultrasound test showed complete retinal detachment in both eyes',
                'She had cataract, and he operated on one eye only',
                'She was blinded by the glare of the sun, and he treated her with drops',
            ],
            'correct' => 1,
            'explanation' => 'The doctor had been so careless that she suffered retinal detachment in both eyes, and because of the delay in seeking treatment it was irreversible. Ade conducted a B-scan ultrasound test and told Simi, "Mum will see again."',
        ],
        [
            'chapter' => 11,
            'question' => 'Which of these is TRUE of Uncle Deji and David by the end of the novel?',
            'options' => [
                'Uncle Deji has taken over the drinks business, and David has returned from the university',
                'Uncle Deji is struggling with addiction, and David is abroad on a scholarship and has never called',
                'Both have gone into the church full-time',
                'Both have moved to Katsina State with Mrs Deji',
            ],
            'correct' => 1,
            'explanation' => 'Simi says their father is now struggling with addiction and must have gone to the streets, and that David is out of the country on a scholarship and since then not once have they heard from him - no calls and not even a text.',
        ],
    ],
];
