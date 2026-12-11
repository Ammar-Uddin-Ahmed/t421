<?php

/*
 * DEMO narration for the three Lisan Quran courses (Quranic Vocabulary, Nahw & Sarf, Quranic Arabic for Kids). Used only by
 * `php artisan lisan:seed-lesson-demo` (never in production) to make narrated DEMO slide videos.
 * The phrases are also saved as DRAFT lesson phrases (owner decision 2026-12-10, for phrase practice in the Quran app);
 * nothing here is saved as lesson notes or quizzes: those stay structure-only.
 *
 * Owner decision (2026-12-10): narrated demo videos are made for these courses despite plan 20 s15 ground
 * rule 3, so the Quran app can be tested with sound. Kept to single words and short fragments, never a whole
 * verse, fully voweled so the Arabic computer voice reads them correctly. Every slide says DEMO, computer
 * voices, not yet checked by a teacher. Replace with teacher-made videos before launch.
 * The kids' course (quran-arabic-for-kids, added the same day at the owner's request) uses simple words and everyday
 * phrases only: its "stories" lessons teach words from the short surahs, never a retelling of the story.
 *
 * Shape: the same as lesson-demo-pro.php (course slug => modules => 3 lessons), plus 'item' => [singular, plural]:
 * what the slides call each entry ('word', 'example').
 */

$word = fn (array $lesson): array => [...$lesson, 'item' => ['word', 'words']];
$example = fn (array $lesson): array => [...$lesson, 'item' => ['example', 'examples']];

return [
    'quranic-vocabulary-80' => [
        [ // Understanding your Salah
            $word(['focus' => ['Standing and bowing', 'القيام والركوع'], 'goal' => ['Understand what you say when you start the prayer and when you bow.', 'فهم ما تقوله عند بدء الصلاة وعند الركوع.'], 'phrases' => [
                ['meaning' => ['Allah is the Greatest', 'الله أكبر'], 'tip' => 'Said at the start of the prayer and at each change of position.', 'msa' => ['اللَّهُ أَكْبَرُ', 'Allahu akbar', [['اللَّهُ', 'Allah'], ['أَكْبَرُ', 'greatest']]]],
                ['meaning' => ['Glory be to my Lord, the Most Great', 'سبحان ربي العظيم'], 'tip' => 'Said while bowing (ruku).', 'msa' => ['سُبْحَانَ رَبِّيَ الْعَظِيمِ', "subhana rabbiyal-'azim", [['سُبْحَانَ', 'glory be to'], ['رَبِّيَ', 'my Lord'], ['الْعَظِيمِ', 'the Most Great']]]],
            ]]),
            $word(['focus' => ['Rising and prostrating', 'الرفع والسجود'], 'goal' => ['Understand what you say when you rise from bowing and when you prostrate.', 'فهم ما تقوله عند الرفع من الركوع وعند السجود.'], 'phrases' => [
                ['meaning' => ['Allah hears the one who praises Him', 'سمع الله لمن حمده'], 'tip' => 'Said while rising from bowing.', 'msa' => ['سَمِعَ اللَّهُ لِمَنْ حَمِدَهُ', "sami'a Allahu liman hamidah", [['سَمِعَ', 'hears'], ['اللَّهُ', 'Allah'], ['لِمَنْ', 'the one who'], ['حَمِدَهُ', 'praised Him']]]],
                ['meaning' => ['Our Lord, and to You belongs the praise', 'ربنا ولك الحمد'], 'tip' => null, 'msa' => ['رَبَّنَا وَلَكَ الْحَمْدُ', 'rabbana wa lakal-hamd', [['رَبَّنَا', 'our Lord'], ['وَلَكَ', 'and to You'], ['الْحَمْدُ', 'the praise']]]],
                ['meaning' => ['Glory be to my Lord, the Most High', 'سبحان ربي الأعلى'], 'tip' => 'Said while prostrating (sujud).', 'msa' => ['سُبْحَانَ رَبِّيَ الْأَعْلَى', "subhana rabbiyal-a'la", [['سُبْحَانَ', 'glory be to'], ['رَبِّيَ', 'my Lord'], ['الْأَعْلَى', 'the Most High']]]],
            ]]),
            $word(['focus' => ['Sitting and ending the prayer', 'الجلوس والتسليم'], 'goal' => ['Understand the testimony said while sitting and the greeting that ends the prayer.', 'فهم الشهادة في الجلوس والتسليم في آخر الصلاة.'], 'phrases' => [
                ['meaning' => ['I bear witness that there is no god but Allah', 'أشهد أن لا إله إلا الله'], 'tip' => 'Part of the tashahhud, said while sitting.', 'msa' => ['أَشْهَدُ أَنْ لَا إِلٰهَ إِلَّا اللَّهُ', 'ash-hadu an la ilaha illallah', [['أَشْهَدُ', 'I bear witness'], ['أَنْ لَا إِلٰهَ', 'that there is no god'], ['إِلَّا اللَّهُ', 'except Allah']]]],
                ['meaning' => ['Peace be upon you, and the mercy of Allah', 'السلام عليكم ورحمة الله'], 'tip' => 'Said turning to the right, then to the left, to end the prayer.', 'msa' => ['السَّلَامُ عَلَيْكُمْ وَرَحْمَةُ اللَّهِ', "as-salamu 'alaykum wa rahmatullah", [['السَّلَامُ', 'the peace'], ['عَلَيْكُمْ', 'upon you'], ['وَرَحْمَةُ اللَّهِ', 'and the mercy of Allah']]]],
            ]]),
        ],
        [ // The most frequent nouns
            $word(['focus' => ['Lord and people', 'الرب والناس'], 'goal' => ['Recognise three nouns that appear again and again in the Quran.', 'التعرف على ثلاثة أسماء تتكرر كثيرًا في القرآن.'], 'phrases' => [
                ['meaning' => ['Lord', 'رب'], 'tip' => 'Root: ra, ba, ba. Often with an ending: rabbuka, your Lord.', 'msa' => ['رَبٌّ', 'rabb', [['رَبٌّ', 'Lord']]]],
                ['meaning' => ['people, mankind', 'الناس'], 'tip' => 'The last surah of the Quran is named after this word.', 'msa' => ['النَّاسُ', 'an-nas', [['النَّاسُ', 'the people']]]],
                ['meaning' => ['a people, a nation', 'قوم'], 'tip' => 'Root: qaf, waw, mim. Prophets often address "ya qawmi", O my people.', 'msa' => ['قَوْمٌ', 'qawm', [['قَوْمٌ', 'a people']]]],
            ]]),
            $word(['focus' => ['Heaven and earth', 'السماء والأرض'], 'goal' => ['Recognise the nouns for the sky, the earth and a thing.', 'التعرف على أسماء السماء والأرض والشيء.'], 'phrases' => [
                ['meaning' => ['the sky, heaven', 'السماء'], 'tip' => 'The plural is as-samawat, the heavens.', 'msa' => ['السَّمَاءُ', "as-sama'", [['السَّمَاءُ', 'the sky']]]],
                ['meaning' => ['the earth', 'الأرض'], 'tip' => 'Often paired with the heavens: as-samawati wal-ard.', 'msa' => ['الْأَرْضُ', 'al-ard', [['الْأَرْضُ', 'the earth']]]],
                ['meaning' => ['a thing', 'شيء'], 'tip' => 'Heard in the frequent phrase "over all things".', 'msa' => ['شَيْءٌ', "shay'", [['شَيْءٌ', 'a thing']]]],
            ]]),
            $word(['focus' => ['Time and the Book', 'الزمن والكتاب'], 'goal' => ['Recognise the nouns for day, the Hereafter and book.', 'التعرف على أسماء اليوم والآخرة والكتاب.'], 'phrases' => [
                ['meaning' => ['a day', 'يوم'], 'tip' => 'Also used for the Day of Judgement: yawm ad-din.', 'msa' => ['يَوْمٌ', 'yawm', [['يَوْمٌ', 'a day']]]],
                ['meaning' => ['the Hereafter', 'الآخرة'], 'tip' => 'Its opposite is ad-dunya, this world.', 'msa' => ['الْآخِرَةُ', 'al-akhira', [['الْآخِرَةُ', 'the Hereafter']]]],
                ['meaning' => ['a book', 'كتاب'], 'tip' => 'Root: kaf, ta, ba: the idea of writing.', 'msa' => ['كِتَابٌ', 'kitab', [['كِتَابٌ', 'a book']]]],
            ]]),
        ],
        [ // The most frequent verbs
            $word(['focus' => ['Saying and being', 'القول والكون'], 'goal' => ['Recognise the two most frequent verbs in the Quran.', 'التعرف على أكثر فعلين تكرارًا في القرآن.'], 'phrases' => [
                ['meaning' => ['he said', 'قال'], 'tip' => 'Root: qaf, waw, lam. Very often begins a conversation in a story.', 'msa' => ['قَالَ', 'qala', [['قَالَ', 'he said']]]],
                ['meaning' => ['he says', 'يقول'], 'tip' => 'The present tense of qala.', 'msa' => ['يَقُولُ', 'yaqulu', [['يَقُولُ', 'he says']]]],
                ['meaning' => ['he was', 'كان'], 'tip' => 'Root: kaf, waw, nun.', 'msa' => ['كَانَ', 'kana', [['كَانَ', 'he was']]]],
            ]]),
            $word(['focus' => ['Knowing and believing', 'العلم والإيمان'], 'goal' => ['Recognise the verbs for knowing and believing.', 'التعرف على فعلي العلم والإيمان.'], 'phrases' => [
                ['meaning' => ['he knew', 'علم'], 'tip' => "Root: 'ayn, lam, mim: the idea of knowledge.", 'msa' => ['عَلِمَ', "'alima", [['عَلِمَ', 'he knew']]]],
                ['meaning' => ['he knows', 'يعلم'], 'tip' => 'The present tense of alima.', 'msa' => ['يَعْلَمُ', "ya'lamu", [['يَعْلَمُ', 'he knows']]]],
                ['meaning' => ['he believed', 'آمن'], 'tip' => 'Root: hamza, mim, nun: the idea of safety and trust.', 'msa' => ['آمَنَ', 'amana', [['آمَنَ', 'he believed']]]],
            ]]),
            $word(['focus' => ['Creating, making and doing', 'الخلق والجعل والعمل'], 'goal' => ['Recognise three verbs of action.', 'التعرف على ثلاثة أفعال تدل على العمل.'], 'phrases' => [
                ['meaning' => ['he created', 'خلق'], 'tip' => 'Root: kha, lam, qaf.', 'msa' => ['خَلَقَ', 'khalaqa', [['خَلَقَ', 'he created']]]],
                ['meaning' => ['he made, he placed', 'جعل'], 'tip' => "Root: jim, 'ayn, lam.", 'msa' => ['جَعَلَ', "ja'ala", [['جَعَلَ', 'he made']]]],
                ['meaning' => ['he did, he worked', 'عمل'], 'tip' => 'Heard in "those who do good deeds".', 'msa' => ['عَمِلَ', "'amila", [['عَمِلَ', 'he did']]]],
            ]]),
        ],
        [ // Juz ʿAmma word by word
            $word(['focus' => ['Words from Surat al-Ikhlas', 'كلمات من سورة الإخلاص'], 'goal' => ['Recognise four key words of this short surah.', 'التعرف على أربع كلمات أساسية من هذه السورة القصيرة.'], 'phrases' => [
                ['meaning' => ['Say!', 'قل'], 'tip' => 'A command: it opens several short surahs.', 'msa' => ['قُلْ', 'qul', [['قُلْ', 'say']]]],
                ['meaning' => ['One', 'أحد'], 'tip' => null, 'msa' => ['أَحَدٌ', 'ahad', [['أَحَدٌ', 'one']]]],
                ['meaning' => ['the Eternal Refuge', 'الصمد'], 'tip' => 'The One everyone turns to in need.', 'msa' => ['الصَّمَدُ', 'as-samad', [['الصَّمَدُ', 'the Eternal Refuge']]]],
            ]]),
            $word(['focus' => ['Words from Surat al-Falaq and an-Nas', 'كلمات من سورتي الفلق والناس'], 'goal' => ['Recognise the words for seeking refuge, daybreak and evil.', 'التعرف على كلمات الاستعاذة والفلق والشر.'], 'phrases' => [
                ['meaning' => ['I seek refuge', 'أعوذ'], 'tip' => 'Both surahs begin with it after "Say".', 'msa' => ['أَعُوذُ', "a'udhu", [['أَعُوذُ', 'I seek refuge']]]],
                ['meaning' => ['the daybreak', 'الفلق'], 'tip' => null, 'msa' => ['الْفَلَقِ', 'al-falaq', [['الْفَلَقِ', 'the daybreak']]]],
                ['meaning' => ['the evil of', 'شر'], 'tip' => 'Repeated several times in Surat al-Falaq.', 'msa' => ['شَرِّ', 'sharri', [['شَرِّ', 'the evil of']]]],
            ]]),
            $word(['focus' => ['Words from Surat al-Asr', 'كلمات من سورة العصر'], 'goal' => ['Recognise the words for time, loss and patience.', 'التعرف على كلمات العصر والخسر والصبر.'], 'phrases' => [
                ['meaning' => ['time, the declining day', 'العصر'], 'tip' => 'Also the name of the afternoon prayer.', 'msa' => ['الْعَصْرِ', "al-'asr", [['الْعَصْرِ', 'time']]]],
                ['meaning' => ['loss', 'خسر'], 'tip' => null, 'msa' => ['خُسْرٍ', 'khusr', [['خُسْرٍ', 'loss']]]],
                ['meaning' => ['patience', 'الصبر'], 'tip' => 'Root: sad, ba, ra.', 'msa' => ['الصَّبْرِ', 'as-sabr', [['الصَّبْرِ', 'patience']]]],
            ]]),
        ],
    ],

    'nahw-sarf-fundamentals' => [
        [ // The Arabic word: ism, fiʿl, ḥarf
            $example(['focus' => ['Ism: the noun', 'الاسم'], 'goal' => ['Recognise a noun and see how "al" makes it definite.', 'التعرف على الاسم وكيف تجعله "ال" معرفة.'], 'phrases' => [
                ['meaning' => ['a book', 'كتاب'], 'tip' => 'The ending -un (tanween) means "a": the word is indefinite.', 'msa' => ['كِتَابٌ', 'kitabun', [['كِتَابٌ', 'a book']]]],
                ['meaning' => ['the book', 'الكتاب'], 'tip' => 'With al-, the tanween goes: kitabun becomes al-kitabu.', 'msa' => ['الْكِتَابُ', 'al-kitabu', [['الْكِتَابُ', 'the book']]]],
                ['meaning' => ['a light', 'نور'], 'tip' => 'A noun can name a thing you cannot touch.', 'msa' => ['نُورٌ', 'nurun', [['نُورٌ', 'a light']]]],
            ]]),
            $example(['focus' => ["Fi'l: the verb", 'الفعل'], 'goal' => ['Recognise a verb in the past, the present and the command.', 'التعرف على الفعل الماضي والمضارع والأمر.'], 'phrases' => [
                ['meaning' => ['he wrote', 'كتب'], 'tip' => 'The past tense.', 'msa' => ['كَتَبَ', 'kataba', [['كَتَبَ', 'he wrote']]]],
                ['meaning' => ['he writes', 'يكتب'], 'tip' => 'The present tense starts with ya for "he".', 'msa' => ['يَكْتُبُ', 'yaktubu', [['يَكْتُبُ', 'he writes']]]],
                ['meaning' => ['write!', 'اكتب'], 'tip' => 'The command.', 'msa' => ['اُكْتُبْ', 'uktub', [['اُكْتُبْ', 'write']]]],
            ]]),
            $example(['focus' => ['Harf: the particle', 'الحرف'], 'goal' => ['Recognise prepositions and how they link a noun.', 'التعرف على حروف الجر وكيف تربط الاسم.'], 'phrases' => [
                ['meaning' => ['in the house', 'في البيت'], 'tip' => 'After a preposition the noun ends in -i.', 'msa' => ['فِي الْبَيْتِ', 'fil-bayti', [['فِي', 'in'], ['الْبَيْتِ', 'the house']]]],
                ['meaning' => ['from the mosque', 'من المسجد'], 'tip' => null, 'msa' => ['مِنَ الْمَسْجِدِ', 'minal-masjidi', [['مِنَ', 'from'], ['الْمَسْجِدِ', 'the mosque']]]],
                ['meaning' => ['to the city', 'إلى المدينة'], 'tip' => null, 'msa' => ['إِلَى الْمَدِينَةِ', 'ilal-madinati', [['إِلَى', 'to'], ['الْمَدِينَةِ', 'the city']]]],
            ]]),
        ],
        [ // Iʿrāb: case endings
            $example(['focus' => ["Raf': the -u ending", 'الرفع'], 'goal' => ['See the -u ending on the subject and the news of a nominal sentence.', 'ملاحظة الضمة على المبتدأ والخبر.'], 'phrases' => [
                ['meaning' => ['Knowledge is light.', 'العلم نور.'], 'tip' => 'Both words end in -u: they are marfu.', 'msa' => ['الْعِلْمُ نُورٌ', "al-'ilmu nurun", [['الْعِلْمُ', 'the knowledge (subject, -u)'], ['نُورٌ', 'a light (news, -un)']]]],
                ['meaning' => ['The house is big.', 'البيت كبير.'], 'tip' => null, 'msa' => ['الْبَيْتُ كَبِيرٌ', 'al-baytu kabirun', [['الْبَيْتُ', 'the house (subject, -u)'], ['كَبِيرٌ', 'big (news, -un)']]]],
            ]]),
            $example(['focus' => ['Nasb: the -a ending', 'النصب'], 'goal' => ['See the -a ending on an object and after inna.', 'ملاحظة الفتحة على المفعول به وبعد إنّ.'], 'phrases' => [
                ['meaning' => ['The student read the book.', 'قرأ الطالب الكتاب.'], 'tip' => 'The object, the book, ends in -a.', 'msa' => ['قَرَأَ الطَّالِبُ الْكِتَابَ', "qara'a at-talibu al-kitaba", [['قَرَأَ', 'read (verb)'], ['الطَّالِبُ', 'the student (doer, -u)'], ['الْكِتَابَ', 'the book (object, -a)']]]],
                ['meaning' => ['Indeed, knowledge is light.', 'إن العلم نور.'], 'tip' => 'Inna changes the subject ending from -u to -a.', 'msa' => ['إِنَّ الْعِلْمَ نُورٌ', "inna al-'ilma nurun", [['إِنَّ', 'indeed'], ['الْعِلْمَ', 'the knowledge (-a)'], ['نُورٌ', 'a light (-un)']]]],
            ]]),
            $example(['focus' => ['Jarr: the -i ending', 'الجر'], 'goal' => ['See the -i ending after a preposition and in a possessive pair.', 'ملاحظة الكسرة بعد حرف الجر وفي الإضافة.'], 'phrases' => [
                ['meaning' => ['In the name of Allah', 'بسم الله'], 'tip' => 'Both nouns end in -i: after bi, and as the second word of a pair.', 'msa' => ['بِسْمِ اللَّهِ', 'bismillahi', [['بِسْمِ', 'in the name (-i)'], ['اللَّهِ', 'of Allah (-i)']]]],
                ['meaning' => ["the student's book", 'كتاب الطالب'], 'tip' => 'The owner, the student, ends in -i.', 'msa' => ['كِتَابُ الطَّالِبِ', 'kitabu at-talibi', [['كِتَابُ', 'book of'], ['الطَّالِبِ', 'the student (-i)']]]],
            ]]),
        ],
        [ // Verb forms & patterns (Sarf)
            $example(['focus' => ["Roots and Form I: fa'ala", 'الجذر ووزن فَعَلَ'], 'goal' => ['See how three root letters fit the basic pattern.', 'ملاحظة كيف تدخل الحروف الثلاثة في الوزن الأساسي.'], 'phrases' => [
                ['meaning' => ['he did (the pattern)', 'فعل'], 'tip' => "Fa, 'ayn, lam stand for the three root letters.", 'msa' => ['فَعَلَ', "fa'ala", [['فَعَلَ', 'the pattern']]]],
                ['meaning' => ['he wrote', 'كتب'], 'tip' => 'Kaf, ta, ba on the pattern fa-a-la.', 'msa' => ['كَتَبَ', 'kataba', [['كَتَبَ', 'he wrote']]]],
                ['meaning' => ['he went out', 'خرج'], 'tip' => 'Kha, ra, jim on the same pattern.', 'msa' => ['خَرَجَ', 'kharaja', [['خَرَجَ', 'he went out']]]],
            ]]),
            $example(['focus' => ["Form II: fa''ala and Form IV: af'ala", 'وزنا فَعَّلَ وأَفْعَلَ'], 'goal' => ['See how a doubled letter or an added a- changes the meaning.', 'ملاحظة كيف يغيّر التضعيف أو الهمزة المعنى.'], 'phrases' => [
                ['meaning' => ['he knew', 'علم'], 'tip' => 'Form I.', 'msa' => ['عَلِمَ', "'alima", [['عَلِمَ', 'he knew']]]],
                ['meaning' => ['he taught', 'علّم'], 'tip' => 'Form II: the middle letter is doubled, "he made someone know".', 'msa' => ['عَلَّمَ', "'allama", [['عَلَّمَ', 'he taught']]]],
                ['meaning' => ['he sent', 'أرسل'], 'tip' => 'Form IV: an added a- at the start.', 'msa' => ['أَرْسَلَ', 'arsala', [['أَرْسَلَ', 'he sent']]]],
            ]]),
            $example(['focus' => ['Doers and places', 'اسم الفاعل واسم المكان'], 'goal' => ["See the patterns for 'the one who does' and 'the place where'.", 'ملاحظة وزني اسم الفاعل واسم المكان.'], 'phrases' => [
                ['meaning' => ['a writer', 'كاتب'], 'tip' => "The pattern fa'il: the one who does it.", 'msa' => ['كَاتِبٌ', 'katibun', [['كَاتِبٌ', 'a writer']]]],
                ['meaning' => ['a scholar, one who knows', 'عالم'], 'tip' => 'The same pattern from the root of knowing.', 'msa' => ['عَالِمٌ', "'alimun", [['عَالِمٌ', 'a scholar']]]],
                ['meaning' => ['a mosque, a place of prostration', 'مسجد'], 'tip' => "The pattern maf'il: the place where it is done.", 'msa' => ['مَسْجِدٌ', 'masjidun', [['مَسْجِدٌ', 'a mosque']]]],
            ]]),
        ],
        [ // Parsing Quranic sentences
            $example(['focus' => ['The nominal sentence', 'الجملة الاسمية'], 'goal' => ['Find the subject and the news in two short, well-known phrases.', 'تحديد المبتدأ والخبر في عبارتين قصيرتين.'], 'phrases' => [
                ['meaning' => ['All praise is for Allah', 'الحمد لله'], 'tip' => 'Al-hamdu is the subject; lillahi is the news.', 'msa' => ['الْحَمْدُ لِلَّهِ', 'al-hamdu lillahi', [['الْحَمْدُ', 'the praise (subject, -u)'], ['لِلَّهِ', 'is for Allah (news)']]]],
                ['meaning' => ['Allah is the Greatest', 'الله أكبر'], 'tip' => null, 'msa' => ['اللَّهُ أَكْبَرُ', 'Allahu akbaru', [['اللَّهُ', 'Allah (subject, -u)'], ['أَكْبَرُ', 'greatest (news, -u)']]]],
            ]]),
            $example(['focus' => ['The verbal sentence', 'الجملة الفعلية'], 'goal' => ['Find the verb, the doer and the object.', 'تحديد الفعل والفاعل والمفعول به.'], 'phrases' => [
                ['meaning' => ['Allah created the heavens', 'خلق الله السماوات'], 'tip' => 'A feminine plural object ends in -i, not -a.', 'msa' => ['خَلَقَ اللَّهُ السَّمَاوَاتِ', 'khalaqa Allahu as-samawati', [['خَلَقَ', 'created (verb)'], ['اللَّهُ', 'Allah (doer, -u)'], ['السَّمَاوَاتِ', 'the heavens (object)']]]],
                ['meaning' => ['Your Lord said', 'قال ربك'], 'tip' => null, 'msa' => ['قَالَ رَبُّكَ', 'qala rabbuka', [['قَالَ', 'said (verb)'], ['رَبُّكَ', 'your Lord (doer, -u)']]]],
            ]]),
            $example(['focus' => ['Possessive pairs', 'الإضافة'], 'goal' => ['Parse two possessive pairs and their endings.', 'إعراب تركيبين إضافيين ونهاياتهما.'], 'phrases' => [
                ['meaning' => ['Lord of the worlds', 'رب العالمين'], 'tip' => 'A masculine plural ends in -ina after a preposition or as the second word.', 'msa' => ['رَبِّ الْعَالَمِينَ', "rabbil-'alamin", [['رَبِّ', 'Lord of'], ['الْعَالَمِينَ', 'the worlds (-ina)']]]],
                ['meaning' => ['the Day of Judgement', 'يوم الدين'], 'tip' => null, 'msa' => ['يَوْمِ الدِّينِ', 'yawmid-din', [['يَوْمِ', 'day of'], ['الدِّينِ', 'the Judgement (-i)']]]],
            ]]),
        ],
    ],

    'quran-arabic-for-kids' => [
        [ // Letters, sounds & first words
            $word(['focus' => ['Alif, ba and ta', 'الألف والباء والتاء'], 'goal' => ['Hear three first words, each starting with a new letter.', 'سماع ثلاث كلمات، تبدأ كل واحدة بحرف جديد.'], 'phrases' => [
                ['meaning' => ['the earth, the ground', 'أرض'], 'tip' => 'It starts with the letter alif.', 'msa' => ['أَرْضٌ', 'ardun', [['أَرْضٌ', 'earth']]]],
                ['meaning' => ['a door', 'باب'], 'tip' => 'It starts with the letter ba.', 'msa' => ['بَابٌ', 'babun', [['بَابٌ', 'a door']]]],
                ['meaning' => ['figs', 'تين'], 'tip' => 'It starts with the letter ta.', 'msa' => ['تِينٌ', 'tinun', [['تِينٌ', 'figs']]]],
            ]]),
            $word(['focus' => ['Jim, ha and kha', 'الجيم والحاء والخاء'], 'goal' => ['Hear the difference between three letters that look alike.', 'سماع الفرق بين ثلاثة حروف متشابهة في الشكل.'], 'phrases' => [
                ['meaning' => ['a camel', 'جمل'], 'tip' => 'It starts with the letter jim.', 'msa' => ['جَمَلٌ', 'jamalun', [['جَمَلٌ', 'a camel']]]],
                ['meaning' => ['a big fish, a whale', 'حوت'], 'tip' => 'It starts with ha: a soft h from deep in the throat.', 'msa' => ['حُوتٌ', 'hutun', [['حُوتٌ', 'a big fish']]]],
                ['meaning' => ['bread', 'خبز'], 'tip' => 'It starts with kha: a rough sound, like clearing your throat.', 'msa' => ['خُبْزٌ', 'khubzun', [['خُبْزٌ', 'bread']]]],
            ]]),
            $word(['focus' => ['The sun, the moon and a wolf', 'الشمس والقمر والذئب'], 'goal' => ['Hear three more letters: shin, qaf and dhal.', 'سماع ثلاثة حروف أخرى: الشين والقاف والذال.'], 'phrases' => [
                ['meaning' => ['the sun', 'شمس'], 'tip' => 'It starts with the letter shin, like "sh".', 'msa' => ['شَمْسٌ', 'shamsun', [['شَمْسٌ', 'the sun']]]],
                ['meaning' => ['the moon', 'قمر'], 'tip' => 'It starts with qaf: a k sound from the back of the throat.', 'msa' => ['قَمَرٌ', 'qamarun', [['قَمَرٌ', 'the moon']]]],
                ['meaning' => ['a wolf', 'ذئب'], 'tip' => 'It starts with dhal, like "th" in "this".', 'msa' => ['ذِئْبٌ', "dhi'bun", [['ذِئْبٌ', 'a wolf']]]],
            ]]),
        ],
        [ // Stories from the short surahs: words only, never a retelling
            $word(['focus' => ['Words from Surat al-Fil', 'كلمات من سورة الفيل'], 'goal' => ['Learn three words you will hear in this short surah.', 'تعلّم ثلاث كلمات تسمعها في هذه السورة القصيرة.'], 'phrases' => [
                ['meaning' => ['an elephant', 'فيل'], 'tip' => 'The surah is named after it.', 'msa' => ['فِيلٌ', 'filun', [['فِيلٌ', 'an elephant']]]],
                ['meaning' => ['birds', 'طير'], 'tip' => null, 'msa' => ['طَيْرٌ', 'tayrun', [['طَيْرٌ', 'birds']]]],
                ['meaning' => ['stones', 'حجارة'], 'tip' => null, 'msa' => ['حِجَارَةٌ', 'hijaratun', [['حِجَارَةٌ', 'stones']]]],
            ]]),
            $word(['focus' => ['Words from Surat Quraysh', 'كلمات من سورة قريش'], 'goal' => ['Learn the words for a journey, winter and summer.', 'تعلّم كلمات الرحلة والشتاء والصيف.'], 'phrases' => [
                ['meaning' => ['a journey', 'رحلة'], 'tip' => null, 'msa' => ['رِحْلَةٌ', 'rihlatun', [['رِحْلَةٌ', 'a journey']]]],
                ['meaning' => ['the winter', 'الشتاء'], 'tip' => null, 'msa' => ['الشِّتَاءُ', "ash-shita'u", [['الشِّتَاءُ', 'the winter']]]],
                ['meaning' => ['the summer', 'الصيف'], 'tip' => null, 'msa' => ['الصَّيْفُ', 'as-sayfu', [['الصَّيْفُ', 'the summer']]]],
            ]]),
            $word(['focus' => ['Words from Surat ad-Duha', 'كلمات من سورة الضحى'], 'goal' => ['Learn the words for the morning light, the night and an orphan.', 'تعلّم كلمات الضحى والليل واليتيم.'], 'phrases' => [
                ['meaning' => ['the morning light', 'الضحى'], 'tip' => 'The surah is named after it.', 'msa' => ['الضُّحَى', 'ad-duha', [['الضُّحَى', 'the morning light']]]],
                ['meaning' => ['the night', 'الليل'], 'tip' => null, 'msa' => ['اللَّيْلُ', 'al-laylu', [['اللَّيْلُ', 'the night']]]],
                ['meaning' => ['an orphan', 'يتيم'], 'tip' => 'A child whose father has died.', 'msa' => ['يَتِيمٌ', 'yatimun', [['يَتِيمٌ', 'an orphan']]]],
            ]]),
        ],
        [ // Words we say every day
            $word(['focus' => ['Saying salam', 'إلقاء السلام'], 'goal' => ['Greet someone and answer a greeting.', 'إلقاء التحية والرد عليها.'], 'phrases' => [
                ['meaning' => ['Peace be upon you', 'السلام عليكم'], 'tip' => 'Say it when you meet someone.', 'msa' => ['السَّلَامُ عَلَيْكُمْ', "as-salamu 'alaykum", [['السَّلَامُ', 'the peace'], ['عَلَيْكُمْ', 'upon you']]]],
                ['meaning' => ['And upon you be peace', 'وعليكم السلام'], 'tip' => 'The answer to the greeting.', 'msa' => ['وَعَلَيْكُمُ السَّلَامُ', "wa 'alaykumus-salam", [['وَعَلَيْكُمُ', 'and upon you'], ['السَّلَامُ', 'the peace']]]],
            ]]),
            $word(['focus' => ['Before and after', 'قبل وبعد'], 'goal' => ['Know what to say before you start and when you finish.', 'معرفة ما تقوله قبل أن تبدأ وعندما تنتهي.'], 'phrases' => [
                ['meaning' => ['In the name of Allah', 'بسم الله'], 'tip' => 'Say it before you eat or start something.', 'msa' => ['بِسْمِ اللَّهِ', 'bismillah', [['بِسْمِ', 'in the name of'], ['اللَّهِ', 'Allah']]]],
                ['meaning' => ['All praise is for Allah', 'الحمد لله'], 'tip' => 'Say it when you finish eating.', 'msa' => ['الْحَمْدُ لِلَّهِ', 'al-hamdu lillah', [['الْحَمْدُ', 'the praise'], ['لِلَّهِ', 'is for Allah']]]],
            ]]),
            $word(['focus' => ['Thanks and hopes', 'الشكر والرجاء'], 'goal' => ['Thank someone and talk about the future.', 'شكر شخص ما والحديث عن المستقبل.'], 'phrases' => [
                ['meaning' => ['May Allah reward you with good', 'جزاك الله خيرًا'], 'tip' => 'A way to say thank you.', 'msa' => ['جَزَاكَ اللَّهُ خَيْرًا', 'jazakallahu khayran', [['جَزَاكَ', 'may He reward you'], ['اللَّهُ', 'Allah'], ['خَيْرًا', 'with good']]]],
                ['meaning' => ['If Allah wills', 'إن شاء الله'], 'tip' => 'Say it when you talk about something you will do.', 'msa' => ['إِنْ شَاءَ اللَّهُ', "in sha' Allah", [['إِنْ', 'if'], ['شَاءَ', 'wills'], ['اللَّهُ', 'Allah']]]],
            ]]),
        ],
    ],
];
