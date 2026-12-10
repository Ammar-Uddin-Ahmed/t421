<?php

namespace Database\Seeders;

use App\Enums\CohortStatus;
use App\Enums\LearnerType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Dialect;
use App\Models\Track;
use App\Models\User;
use App\Services\ChatService;
use App\Services\LiveSessionService;
use App\Services\Payments\Data\GatewayNotification;
use App\Services\Payments\PaymentService;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo data for the Milestone 1/2 demos. Every account uses the password "password".
 *
 * admin@lisan.test · tutor.omar@lisan.test · tutor.aisha@lisan.test · tutor.yusuf@lisan.test · student@lisan.test
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DialectSeeder::class);

        $tracks = $this->tracks();
        $tutors = $this->users();
        $courses = $this->courses($tracks);
        $this->quizzes($courses);
        $cohorts = $this->cohorts($courses, $tutors);
        $this->demoActivity($cohorts);
    }

    /**
     * One demo quiz on the first lesson of two courses, so the quiz flow can be shown end to end.
     *
     * @param  array<string, Course>  $courses
     */
    private function quizzes(array $courses): void
    {
        $quizzes = [
            'business-arabic-foundations' => [
                ['Greetings quiz', 'اختبار التحيات', [
                    ['What does "مرحباً" mean?', 'ماذا تعني كلمة «مرحباً»؟', ['Hello', 'Goodbye', 'Thank you', 'Please'], ['مرحباً', 'مع السلامة', 'شكراً', 'من فضلك'], 0],
                    ['Which word means "thank you"?', 'أي كلمة تعني «thank you»؟', ['من فضلك', 'شكراً', 'مع السلامة', 'صباح الخير'], ['من فضلك', 'شكراً', 'مع السلامة', 'صباح الخير'], 1],
                    ['When do you say "صباح الخير"?', 'متى نقول «صباح الخير»؟', ['In the evening', 'At night', 'In the morning', 'At midnight'], ['في المساء', 'في الليل', 'في الصباح', 'منتصف الليل'], 2],
                ]],
            ],
            'quranic-vocabulary-80' => [
                ['Al-Fatiha words quiz', 'اختبار كلمات الفاتحة', [
                    ['What does "الحمد" mean?', 'ماذا تعني كلمة «الحمد»؟', ['Praise', 'Path', 'Day', 'Book'], ['الثناء', 'الطريق', 'اليوم', 'الكتاب'], 0],
                    ['What does "رب" mean?', 'ماذا تعني كلمة «رب»؟', ['Book', 'Lord', 'Day', 'Path'], ['الكتاب', 'الرب', 'اليوم', 'الطريق'], 1],
                    ['What does "الصراط" mean?', 'ماذا تعني كلمة «الصراط»؟', ['Day', 'Book', 'The path', 'Praise'], ['اليوم', 'الكتاب', 'الطريق', 'الثناء'], 2],
                ]],
            ],
        ];

        foreach ($quizzes as $slug => [[$titleEn, $titleAr, $questions]]) {
            $lesson = $courses[$slug]->lessons()->first();
            $quiz = $lesson->quiz()->create(['title_en' => $titleEn, 'title_ar' => $titleAr, 'pass_percent' => 70, 'points_reward' => 20]);

            foreach ($questions as $sort => [$promptEn, $promptAr, $optionsEn, $optionsAr, $correct]) {
                $quiz->questions()->create([
                    'prompt_en' => $promptEn,
                    'prompt_ar' => $promptAr,
                    'options' => collect($optionsEn)->map(fn (string $en, int $i): array => ['en' => $en, 'ar' => $optionsAr[$i]])->all(),
                    'correct_index' => $correct,
                    'sort' => $sort,
                ]);
            }
        }
    }

    /** @return array<string, Track> */
    private function tracks(): array
    {
        $pro = Track::create([
            'code' => Track::PRO, 'slug' => 'professionals', 'sort' => 1, 'color' => '#3346A8',
            'name_en' => 'Lisan Pro', 'name_ar' => 'لسان المهني',
            'tagline_en' => 'Arabic for the workplace', 'tagline_ar' => 'العربية لبيئة العمل',
            'description_en' => 'Business communication, workplace vocabulary and confident formal speaking and writing for professionals working in the Arab world.',
            'description_ar' => 'التواصل في الأعمال، ومفردات بيئة العمل، والتحدث والكتابة الرسمية بثقة للمهنيين في العالم العربي.',
        ]);

        $quran = Track::create([
            'code' => Track::QURAN, 'slug' => 'quran', 'sort' => 2, 'color' => '#0F7B5F',
            'name_en' => 'Lisan Quran', 'name_ar' => 'لسان القرآن',
            'tagline_en' => 'Understand the Quran you recite', 'tagline_ar' => 'افهم ما تتلوه من القرآن',
            'description_en' => 'Quranic vocabulary, the fundamentals of Nahw (grammar) and Sarf (morphology), and guided comprehension of the text.',
            'description_ar' => 'مفردات القرآن، وأساسيات النحو والصرف، والفهم الموجَّه للنص القرآني.',
        ]);

        return ['pro' => $pro, 'quran' => $quran];
    }

    /**
     * Staff MFA is required (owner decision D-2). Demo staff set it up themselves at first sign-in in development;
     * only the automated test suite seeds them with the factory test secret so panel tests can sign in.
     */
    private function withTestMfa(User $staff): User
    {
        if (app()->runningUnitTests()) {
            $staff->saveAppAuthenticationSecret(UserFactory::TEST_MFA_SECRET);
        }

        return $staff;
    }

    /** @return array<string, User> */
    private function users(): array
    {
        $this->withTestMfa(User::create([
            'name' => 'Lisan Admin', 'email' => 'admin@lisan.test', 'password' => 'password',
            'role' => UserRole::Admin, 'email_verified_at' => now(),
        ]));

        $tutorData = [
            'omar' => ['Omar Al-Harbi', 'Business Arabic coach · 9 yrs in corporate training', 'مدرب العربية للأعمال · ٩ سنوات في تدريب الشركات', ['business', 'presentations'], 9],
            'aisha' => ['Aisha Rahman', 'Quranic Arabic teacher · Al-Azhar graduate', 'معلمة العربية القرآنية · خريجة الأزهر', ['nahw', 'sarf', 'tafsir'], 12],
            'yusuf' => ['Yusuf Kareem', 'Arabic for kids & beginners specialist', 'متخصص في تعليم الأطفال والمبتدئين', ['kids', 'phonics', 'quran'], 6],
        ];

        $tutors = [];
        foreach ($tutorData as $key => [$name, $headlineEn, $headlineAr, $specialties, $years]) {
            $tutor = User::create([
                'name' => $name, 'email' => "tutor.{$key}@lisan.test", 'password' => 'password',
                'role' => UserRole::Tutor, 'email_verified_at' => now(),
            ]);
            $this->withTestMfa($tutor);
            $tutor->tutorProfile()->create([
                'headline_en' => $headlineEn, 'headline_ar' => $headlineAr,
                'bio_en' => "{$name} has taught Arabic to non-native speakers for {$years} years.",
                'specialties' => $specialties, 'spoken_languages' => ['ar', 'en'], 'years_experience' => $years,
                // F-062: DEMO teachers are marked verified so demo groups work; this is not a real credential check.
                'verification_status' => 'verified', 'verified_at' => now(), 'verification_note' => 'DEMO: not a real check',
            ]);
            $tutors[$key] = $tutor;
        }

        $students = [
            ['Sarah Mitchell', 'student@lisan.test', LearnerType::Professional, 'pro', 'Aramco', 'GB'],
            ['Imran Qureshi', 'imran@lisan.test', LearnerType::General, 'quran', null, 'PK'],
            ['Amina Yusuf', 'amina@lisan.test', LearnerType::General, 'quran', null, 'NG'],
            ['David Chen', 'david@lisan.test', LearnerType::Professional, 'pro', 'NEOM', 'SG'],
            ['Fatima Malik', 'fatima@lisan.test', LearnerType::Child, 'quran', null, 'GB'],
        ];

        foreach ($students as [$name, $email, $type, $track, $company, $country]) {
            $student = User::create([
                'name' => $name, 'email' => $email, 'password' => 'password', 'country' => $country,
                'role' => UserRole::Student, 'email_verified_at' => now(),
            ]);
            $student->studentProfile()->create([
                'learner_type' => $type,
                'preferred_track_id' => Track::where('code', $track)->value('id'),
                'company_name' => $company,
                'guardian_name' => $type === LearnerType::Child ? 'Khalid Malik' : null,
                'institute_name' => $type === LearnerType::Child ? 'Al-Noor Arabic Institute' : null,
            ]);
        }

        return $tutors;
    }

    /**
     * @param  array<string, Track>  $tracks
     * @return array<string, Course>
     */
    private function courses(array $tracks): array
    {
        $catalog = [
            'pro' => [
                ['business-arabic-foundations', 'Business Arabic Foundations', 'أساسيات العربية للأعمال', 'beginner', 'adults', 8, 1200,
                    'Greet, introduce yourself and handle everyday office conversations with confidence.',
                    ['Introduce yourself and your role professionally', 'Read and reply to simple work emails', 'Handle phone calls and scheduling', 'Master 400 high-frequency workplace words'],
                    [['Workplace greetings & introductions', 'التحيات والتعارف في العمل'], ['The office: people, places, things', 'المكتب: الأشخاص والأماكن والأشياء'], ['Numbers, dates & scheduling', 'الأرقام والتواريخ والمواعيد'], ['Phone & email basics', 'أساسيات الهاتف والبريد الإلكتروني']]],
                ['arabic-for-meetings-presentations', 'Arabic for Meetings & Presentations', 'العربية للاجتماعات والعروض', 'intermediate', 'adults', 10, 1650,
                    'Lead meetings, present ideas and negotiate politely in Modern Standard Arabic.',
                    ['Open, run and close a meeting in Arabic', 'Present data and recommendations', 'Use polite negotiation phrases', 'Write minutes and follow-up emails'],
                    [['Meeting vocabulary & etiquette', 'مفردات وآداب الاجتماعات'], ['Presenting numbers & charts', 'عرض الأرقام والرسوم البيانية'], ['Agreeing, disagreeing & negotiating', 'الموافقة والاعتراض والتفاوض'], ['Formal writing: minutes & reports', 'الكتابة الرسمية: المحاضر والتقارير']]],
                ['gulf-workplace-communication', 'Gulf Workplace Communication', 'التواصل في بيئة العمل الخليجية', 'advanced', 'adults', 6, 1450,
                    'Bridge formal Arabic and Gulf dialect for client-facing roles in KSA and the GCC.',
                    ['Understand common Gulf expressions at work', 'Switch register between MSA and dialect', 'Build rapport with Saudi clients and colleagues'],
                    [['Gulf dialect essentials', 'أساسيات اللهجة الخليجية'], ['Client relationships & hospitality', 'العلاقات مع العملاء والضيافة'], ['Cultural nuance in business', 'الفروق الثقافية في الأعمال']]],
            ],
            'quran' => [
                ['quranic-vocabulary-80', 'Quranic Vocabulary: The 80% Words', 'مفردات القرآن: كلمات الـ٨٠٪', 'beginner', 'all', 8, 750,
                    'Learn the ~300 root words that make up most of the Quran’s text and start understanding your daily prayers.',
                    ['Recognise the most frequent Quranic words', 'Understand Al-Fatiha and the short surahs word by word', 'Use root patterns to guess new words'],
                    [['Understanding your Salah', 'فهم الصلاة'], ['The most frequent nouns', 'الأسماء الأكثر تكراراً'], ['The most frequent verbs', 'الأفعال الأكثر تكراراً'], ['Juz ʿAmma word by word', 'جزء عمّ كلمة كلمة']]],
                ['nahw-sarf-fundamentals', 'Nahw & Sarf Fundamentals', 'أساسيات النحو والصرف', 'intermediate', 'adults', 12, 1100,
                    'The grammar (Nahw) and morphology (Sarf) you need to analyse Quranic sentences yourself.',
                    ['Identify noun and verb sentences', 'Understand iʿrāb (case endings)', 'Derive verb forms I–X from roots', 'Parse an āyah independently'],
                    [['The Arabic word: ism, fiʿl, ḥarf', 'الكلمة: اسم وفعل وحرف'], ['Iʿrāb: case endings', 'الإعراب'], ['Verb forms & patterns (Sarf)', 'أوزان الأفعال (الصرف)'], ['Parsing Quranic sentences', 'إعراب الجمل القرآنية']]],
                ['quran-arabic-for-kids', 'Quranic Arabic for Kids (8–12)', 'العربية القرآنية للأطفال (٨–١٢)', 'beginner', 'kids', 10, 600,
                    'A playful, story-based introduction to Quranic words for children enrolled in Arabic institutes.',
                    ['Read and recognise Quranic words', 'Understand short surahs through stories', 'Build a love for the language of the Quran'],
                    [['Letters, sounds & first words', 'الحروف والأصوات والكلمات الأولى'], ['Stories from the short surahs', 'قصص من قصار السور'], ['Words we say every day', 'كلمات نقولها كل يوم']]],
            ],
        ];

        $courses = [];
        foreach ($catalog as $trackCode => $items) {
            foreach ($items as [$slug, $titleEn, $titleAr, $level, $audience, $weeks, $price, $summary, $outcomes, $modules]) {
                $course = Course::create([
                    'track_id' => $tracks[$trackCode]->id,
                    'dialect_id' => Dialect::where('code', $slug === 'gulf-workplace-communication' ? 'gulf' : 'msa')->value('id'),
                    'slug' => $slug, 'title_en' => $titleEn, 'title_ar' => $titleAr,
                    'summary_en' => $summary, 'summary_ar' => $titleAr,
                    'description_en' => $summary.' Each week combines short self-paced lessons with a live class led by your assigned tutor, plus direct chat for questions between classes.',
                    'level' => $level, 'audience' => $audience, 'duration_weeks' => $weeks, 'price' => $price,
                    'outcomes_en' => $outcomes, 'is_published' => true, 'published_at' => now(),
                ]);

                foreach ($modules as $i => [$modEn, $modAr]) {
                    $module = $course->modules()->create(['title_en' => $modEn, 'title_ar' => $modAr, 'sort' => $i]);
                    foreach (range(1, 3) as $n) {
                        $module->lessons()->create([
                            'title_en' => "{$modEn} · Lesson {$n}",
                            'title_ar' => "{$modAr} · الدرس {$n}",
                            'content_en' => "Lesson {$n} of “{$modEn}”. Lesson notes will appear here. Demo content: php artisan lisan:seed-lesson-demo.",
                            'content_ar' => "الدرس {$n} من «{$modAr}». ستظهر ملاحظات الدرس هنا.",
                            'duration_minutes' => 10 + ($n * 5),
                            'is_preview' => $i === 0 && $n === 1,
                            'sort' => $n,
                        ]);
                    }
                }

                $course->materials()->createMany([
                    ['title' => 'Course workbook (PDF)', 'type' => 'pdf', 'url' => 'https://example.com/workbook.pdf'],
                    ['title' => 'Vocabulary flashcards', 'type' => 'link', 'url' => 'https://example.com/flashcards'],
                ]);

                $courses[$slug] = $course;
            }
        }

        return $courses;
    }

    /**
     * @param  array<string, Course>  $courses
     * @param  array<string, User>  $tutors
     * @return array<string, Cohort>
     */
    private function cohorts(array $courses, array $tutors): array
    {
        $live = app(LiveSessionService::class);
        $chat = app(ChatService::class);
        $tutorFor = fn (Course $c): User => match (true) {
            $c->audience === 'kids' => $tutors['yusuf'],
            $c->track->code === Track::QURAN => $tutors['aisha'],
            default => $tutors['omar'],
        };

        $cohorts = [];
        foreach ($courses as $slug => $course) {
            // A running cohort (started 3 weeks ago) and an upcoming one.
            $running = Cohort::create([
                'course_id' => $course->id, 'tutor_id' => $tutorFor($course)->id,
                'name' => 'Nov 2026 · Evening', 'starts_on' => now()->subWeeks(3)->startOfWeek()->toDateString(),
                'ends_on' => now()->subWeeks(3)->addWeeks($course->duration_weeks)->toDateString(),
                'weekly_day' => now()->dayOfWeek, 'weekly_time' => now()->addMinutes(5)->format('H:i'),
                'capacity' => 20, 'status' => CohortStatus::Open,
            ]);
            $live->generateWeeklySessions($running);
            $chat->cohortConversation($running);

            $upcoming = Cohort::create([
                'course_id' => $course->id, 'tutor_id' => $tutorFor($course)->id,
                'name' => 'Jan 2027 · Weekend', 'starts_on' => now()->addWeeks(5)->startOfWeek()->toDateString(),
                'ends_on' => now()->addWeeks(5)->addWeeks($course->duration_weeks)->toDateString(),
                'weekly_day' => 6, 'weekly_time' => '10:00', 'capacity' => 25, 'status' => CohortStatus::Open,
            ]);
            $live->generateWeeklySessions($upcoming);

            $cohorts[$slug] = $running;
        }

        return $cohorts;
    }

    /**
     * Enroll demo students through the real payment pipeline (sandbox) so orders, payments,
     * invoices and chat membership are all consistent.
     *
     * @param  array<string, Cohort>  $cohorts
     */
    private function demoActivity(array $cohorts): void
    {
        $payments = app(PaymentService::class);
        $chat = app(ChatService::class);

        $plan = [
            'student@lisan.test' => ['business-arabic-foundations', 'quranic-vocabulary-80'],
            'imran@lisan.test' => ['quranic-vocabulary-80', 'nahw-sarf-fundamentals'],
            'amina@lisan.test' => ['quranic-vocabulary-80'],
            'david@lisan.test' => ['business-arabic-foundations', 'arabic-for-meetings-presentations'],
            'fatima@lisan.test' => ['quran-arabic-for-kids'],
        ];

        $methods = PaymentMethod::cases();
        foreach ($plan as $email => $slugs) {
            $user = User::where('email', $email)->firstOrFail();
            foreach ($slugs as $slug) {
                $order = $payments->createOrder($user, $cohorts[$slug]);
                $payment = $order->payments()->create([
                    'gateway' => 'sandbox', 'gateway_reference' => 'SBX-'.strtoupper(Str::random(12)),
                    'amount' => $order->total, 'currency' => 'SAR', 'status' => PaymentStatus::Pending,
                ]);
                $method = $methods[array_rand($methods)];
                $payments->apply($payment, new GatewayNotification(
                    eventId: 'seed_'.$payment->id, reference: $payment->gateway_reference,
                    status: PaymentStatus::Captured, signatureValid: true, paymentId: $payment->id,
                    method: $method, cardBrand: $method->value, cardLast4: (string) random_int(1000, 9999),
                    amount: (string) $order->total,
                ));
            }
        }

        // Some chat history in the Business Arabic cohort.
        $cohort = $cohorts['business-arabic-foundations'];
        $conversation = $chat->cohortConversation($cohort);
        $sarah = User::where('email', 'student@lisan.test')->first();
        $david = User::where('email', 'david@lisan.test')->first();
        $tutor = $cohort->tutor;

        foreach ([
            [$tutor, 'Welcome everyone! 👋 Our live class is every week at this time. Please finish Module 1 before we meet.'],
            [$sarah, 'Thank you ustadh Omar! Quick question — when do we use "حضرتك" vs "أنت" with a manager?'],
            [$tutor, 'Great question, Sarah. "حضرتك" is more respectful — use it with managers and clients. We will practise this in the live class.'],
            [$david, 'Looking forward to it. Is the workbook PDF in the materials section?'],
            [$tutor, 'Yes David, under Materials → Course workbook.'],
        ] as [$sender, $body]) {
            $conversation->messages()->create(['user_id' => $sender->id, 'body' => $body]);
        }
        $conversation->update(['last_message_at' => now()]);

        $direct = $chat->directConversation($sarah, $tutor, $cohort);
        $direct->messages()->create(['user_id' => $sarah->id, 'body' => 'Hi ustadh, I might be 5 minutes late to the live class this week — is that OK?']);
        $direct->messages()->create(['user_id' => $tutor->id, 'body' => 'No problem at all, Sarah. The recording will also be available afterwards.']);
        $direct->update(['last_message_at' => now()]);
    }
}
