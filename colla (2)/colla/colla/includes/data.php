<?php
/**
 * Static text only (titles, module name, marketing copy). Not per-user data.
 *
 * Keys: project (branding), group (default group label), copy (paragraphs for home/stats).
 */
return [
    'project' => [
        'title' => 'Smart Study Planner With AI-Based Simulation for University Students',
        'nav_brand' => 'Study Planner',
        'hero_headline' => 'Plan your study time with confidence',
        'module_code' => 'EEC10212',
        'module_name' => 'Integrated Project 1',
        'aim' => 'Design and develop a web-based study planner that creates a personalized timetable by analysing user input, helping students manage their time efficiently, and improving their academic performance.',
    ],
    'group' => [
        'name' => 'AMU_B4_G9',
        'members' => 'Reem Khalid Al-Shabibi, Noor Khamis Al-Fazari, Wajd Mahfoudh Al-Hasani',
    ],
    /** Student-facing explanation — matches proposal bullets */
    'copy' => [
        'welcome_line' => 'Plan your study time smartly — see what to focus on first, and split your week in a way that fits real life.',
        'pitch' => 'This study planner helps you organise revision without guesswork. Add what you are studying, and it suggests priorities and a day-by-day split from your exam dates, difficulty, and daily hours.',
        'what_you_enter' => [
            'Your subjects (modules)',
            'All the exam dates',
            'Level of difficulty for each subject — Easy, Medium, or Hard',
            'How many hours per day you can study',
        ],
        'algorithm_intro' => 'A rule-based scoring approach (with AI-style prioritisation) decides how much “acceleration” each subject deserves. The score uses:',
        'algorithm_factors' => [
            'The urgency of the exam',
            'The weight of difficulty',
            'The remaining days to study',
        ],
        'planner_delivers' => [
            'Rank subjects according to their priority',
            'Automatically allocate study time',
            'Create a daily study plan',
            'Provide study time recommendations and alerts',
        ],
        'dynamic' => 'Unlike a static wall planner, this system updates when you change subjects, dates, difficulty, or daily hours — so the priority list and timetable stay in sync with your situation.',
        /** Optional marketing / policy line (not currently shown on a page). */
        'data_storage' => 'When you are logged in, your subjects and study hours are saved automatically and appear whenever you use this site.',
        'applications' => [
            'University academic planning',
            'Exam preparation assistance',
            'Improved time management',
            'Reduced academic stress',
            'Improved productivity',
        ],
        'future' => 'In future, the same ideas could power a mobile app or plug into a university student portal — this web version is the core planning engine.',
    ],
];
