<?php

/*
 * DEMO lesson content for the Lisan Pro (workplace Arabic) demo courses. Used only by `php artisan lisan:seed-lesson-demo`,
 * which refuses to run in production. Everyday and business language only: no religious text of any kind.
 *
 * Shape: course slug => list of modules (in sort order) => list of 3 lessons (in sort order). Each lesson:
 *   focus [en, ar], goal [en, ar], phrases: list of
 *     ['meaning' => [en, ar], 'tip' => ?string, 'msa' => [text_ar, transliteration, [[word_ar, gloss_en], ...]], 'gulf' => ?[text_ar, transliteration]]
 *
 * Phrases are saved as DRAFTS. Learners see them only after a qualified reviewer publishes them in the admin.
 */

return [
    'business-arabic-foundations' => [
        [ // Workplace greetings & introductions
            ['focus' => ['Greeting colleagues', 'تحية الزملاء'], 'goal' => ['Greet colleagues at the start of the day and ask how they are.', 'تحية الزملاء في بداية اليوم والسؤال عن أحوالهم.'], 'phrases' => [
                ['meaning' => ['Good morning', 'صباح الخير'], 'tip' => 'The usual reply is صباح النور (sabah an-nur).', 'msa' => ['صباح الخير', 'sabah al-khayr', [['صباح', 'morning'], ['الخير', 'the good']]]],
                ['meaning' => ['How are you?', 'كيف حالك؟'], 'tip' => null, 'msa' => ['كيف حالك؟', 'kayfa haluk?', [['كيف', 'how'], ['حالك', 'your state']]]],
            ]],
            ['focus' => ['Introducing yourself', 'التعريف بنفسك'], 'goal' => ['Say your name and the department you work in.', 'ذكر اسمك والقسم الذي تعمل فيه.'], 'phrases' => [
                ['meaning' => ['My name is Sarah.', 'اسمي سارة.'], 'tip' => null, 'msa' => ['اسمي سارة', 'ismi Sara', [['اسمي', 'my name'], ['سارة', 'Sarah']]]],
                ['meaning' => ['I work in marketing.', 'أعمل في التسويق.'], 'tip' => null, 'msa' => ['أعمل في التسويق', "a'malu fi at-taswiq", [['أعمل', 'I work'], ['في', 'in'], ['التسويق', 'marketing']]]],
            ]],
            ['focus' => ['Your role and company', 'منصبك وشركتك'], 'goal' => ['Describe your job title and respond politely when you meet someone.', 'وصف مسماك الوظيفي والرد بلباقة عند التعارف.'], 'phrases' => [
                ['meaning' => ['I am a project manager.', 'أنا مدير مشاريع.'], 'tip' => null, 'msa' => ['أنا مدير مشاريع', "ana mudir masari'", [['أنا', 'I'], ['مدير', 'manager'], ['مشاريع', 'projects']]]],
                ['meaning' => ['Nice to meet you.', 'تشرفنا.'], 'tip' => 'Literally "we are honoured".', 'msa' => ['تشرفنا', 'tasharrafna', [['تشرفنا', 'we are honoured']]]],
            ]],
        ],
        [ // The office: people, places, things
            ['focus' => ['People at work', 'الأشخاص في العمل'], 'goal' => ['Ask who someone is and introduce a colleague.', 'السؤال عن الأشخاص وتقديم زميل.'], 'phrases' => [
                ['meaning' => ['Who is the manager?', 'من المدير؟'], 'tip' => null, 'msa' => ['من المدير؟', 'man al-mudir?', [['من', 'who'], ['المدير', 'the manager']]]],
                ['meaning' => ['This is my colleague Ahmed.', 'هذا زميلي أحمد.'], 'tip' => null, 'msa' => ['هذا زميلي أحمد', 'hadha zamili Ahmad', [['هذا', 'this'], ['زميلي', 'my colleague'], ['أحمد', 'Ahmed']]]],
            ]],
            ['focus' => ['Places in the office', 'أماكن في المكتب'], 'goal' => ['Ask for and give simple directions inside the office.', 'السؤال عن الأماكن داخل المكتب ووصفها.'], 'phrases' => [
                ['meaning' => ['Where is the meeting room?', 'أين غرفة الاجتماعات؟'], 'tip' => null, 'msa' => ['أين غرفة الاجتماعات؟', "ayna ghurfat al-ijtima'at?", [['أين', 'where'], ['غرفة', 'room'], ['الاجتماعات', 'the meetings']]]],
                ['meaning' => ['The office is on the second floor.', 'المكتب في الطابق الثاني.'], 'tip' => null, 'msa' => ['المكتب في الطابق الثاني', 'al-maktab fi at-tabiq ath-thani', [['المكتب', 'the office'], ['في', 'on'], ['الطابق', 'the floor'], ['الثاني', 'the second']]]],
            ]],
            ['focus' => ['Things on your desk', 'أشياء على مكتبك'], 'goal' => ['Ask for office items and report a simple problem.', 'طلب أدوات المكتب والإبلاغ عن مشكلة بسيطة.'], 'phrases' => [
                ['meaning' => ['I need a pen, please.', 'أحتاج قلمًا من فضلك.'], 'tip' => null, 'msa' => ['أحتاج قلمًا من فضلك', 'ahtaju qalaman min fadlik', [['أحتاج', 'I need'], ['قلمًا', 'a pen'], ['من', 'from'], ['فضلك', 'your kindness']]]],
                ['meaning' => ['The printer is not working.', 'الطابعة لا تعمل.'], 'tip' => null, 'msa' => ['الطابعة لا تعمل', "at-tabi'a la ta'mal", [['الطابعة', 'the printer'], ['لا', 'not'], ['تعمل', 'works']]]],
            ]],
        ],
        [ // Numbers, dates & scheduling
            ['focus' => ['Numbers and prices', 'الأرقام والأسعار'], 'goal' => ['Understand prices and exchange phone numbers.', 'فهم الأسعار وتبادل أرقام الهواتف.'], 'phrases' => [
                ['meaning' => ['The price is one hundred riyals.', 'السعر مئة ريال.'], 'tip' => null, 'msa' => ['السعر مئة ريال', "as-si'r mi'at riyal", [['السعر', 'the price'], ['مئة', 'one hundred'], ['ريال', 'riyal']]]],
                ['meaning' => ['What is your phone number?', 'ما رقم هاتفك؟'], 'tip' => null, 'msa' => ['ما رقم هاتفك؟', 'ma raqmu hatifik?', [['ما', 'what'], ['رقم', 'number'], ['هاتفك', 'your phone']]]],
            ]],
            ['focus' => ['Days and dates', 'الأيام والتواريخ'], 'goal' => ['Name the days of the week and ask about dates.', 'تسمية أيام الأسبوع والسؤال عن التاريخ.'], 'phrases' => [
                ['meaning' => ['The meeting is on Sunday.', 'الاجتماع يوم الأحد.'], 'tip' => 'In Saudi Arabia the working week starts on Sunday.', 'msa' => ['الاجتماع يوم الأحد', "al-ijtima' yawm al-ahad", [['الاجتماع', 'the meeting'], ['يوم', 'day'], ['الأحد', 'Sunday']]]],
                ['meaning' => ['What is the date today?', 'ما تاريخ اليوم؟'], 'tip' => null, 'msa' => ['ما تاريخ اليوم؟', 'ma tarikh al-yawm?', [['ما', 'what'], ['تاريخ', 'date'], ['اليوم', 'today']]]],
            ]],
            ['focus' => ['Booking appointments', 'تحديد المواعيد'], 'goal' => ['Suggest a meeting time and check that it suits the other person.', 'اقتراح موعد والتأكد من أنه يناسب الطرف الآخر.'], 'phrases' => [
                ['meaning' => ['Can we set an appointment?', 'هل يمكننا تحديد موعد؟'], 'tip' => null, 'msa' => ['هل يمكننا تحديد موعد؟', "hal yumkinuna tahdid maw'id?", [['هل', '(question)'], ['يمكننا', 'can we'], ['تحديد', 'setting'], ['موعد', 'an appointment']]]],
                ['meaning' => ['Is ten o\'clock suitable?', 'هل الساعة العاشرة مناسبة؟'], 'tip' => null, 'msa' => ['هل الساعة العاشرة مناسبة؟', "hal as-sa'a al-'ashira munasiba?", [['هل', '(question)'], ['الساعة', 'the hour'], ['العاشرة', 'the tenth'], ['مناسبة', 'suitable']]]],
            ]],
        ],
        [ // Phone & email basics
            ['focus' => ['Answering the phone', 'الرد على الهاتف'], 'goal' => ['Answer a work call and ask the caller to wait.', 'الرد على مكالمة عمل وطلب الانتظار من المتصل.'], 'phrases' => [
                ['meaning' => ['Hello, who is speaking?', 'ألو، من المتحدث؟'], 'tip' => null, 'msa' => ['ألو، من المتحدث؟', 'alo, man al-mutahaddith?', [['ألو', 'hello (phone)'], ['من', 'who'], ['المتحدث', 'the speaker']]]],
                ['meaning' => ['One moment, please.', 'لحظة من فضلك.'], 'tip' => null, 'msa' => ['لحظة من فضلك', 'lahza min fadlik', [['لحظة', 'a moment'], ['من', 'from'], ['فضلك', 'your kindness']]]],
            ]],
            ['focus' => ['Leaving a message', 'ترك رسالة'], 'goal' => ['Leave a short message and promise to call back.', 'ترك رسالة قصيرة والوعد بمعاودة الاتصال.'], 'phrases' => [
                ['meaning' => ['Can I leave a message?', 'هل يمكنني ترك رسالة؟'], 'tip' => null, 'msa' => ['هل يمكنني ترك رسالة؟', 'hal yumkinuni tark risala?', [['هل', '(question)'], ['يمكنني', 'can I'], ['ترك', 'leaving'], ['رسالة', 'a message']]]],
                ['meaning' => ['I will call you later.', 'سأتصل بك لاحقًا.'], 'tip' => null, 'msa' => ['سأتصل بك لاحقًا', 'sa-attasilu bika lahiqan', [['سأتصل', 'I will call'], ['بك', 'you'], ['لاحقًا', 'later']]]],
            ]],
            ['focus' => ['Simple work emails', 'رسائل بريد بسيطة'], 'goal' => ['Open a formal email and mention an attachment.', 'بدء رسالة بريد رسمية والإشارة إلى مرفق.'], 'phrases' => [
                ['meaning' => ['Dear Mr. Khalid,', 'حضرة السيد خالد،'], 'tip' => null, 'msa' => ['حضرة السيد خالد', 'hadrat as-sayyid Khalid', [['حضرة', 'respected'], ['السيد', 'Mr.'], ['خالد', 'Khalid']]]],
                ['meaning' => ['Please find the file attached.', 'تجدون الملف مرفقًا.'], 'tip' => null, 'msa' => ['تجدون الملف مرفقًا', 'tajidun al-milaff murfaqan', [['تجدون', 'you will find'], ['الملف', 'the file'], ['مرفقًا', 'attached']]]],
            ]],
        ],
    ],

    'arabic-for-meetings-presentations' => [
        [ // Meeting vocabulary & etiquette
            ['focus' => ['Opening a meeting', 'افتتاح الاجتماع'], 'goal' => ['Start a meeting and thank people for attending.', 'بدء الاجتماع وشكر الحاضرين.'], 'phrases' => [
                ['meaning' => ['Let us start the meeting.', 'لنبدأ الاجتماع.'], 'tip' => null, 'msa' => ['لنبدأ الاجتماع', "li-nabda' al-ijtima'", [['لنبدأ', "let's start"], ['الاجتماع', 'the meeting']]]],
                ['meaning' => ['Thank you all for coming.', 'شكرًا لحضوركم جميعًا.'], 'tip' => null, 'msa' => ['شكرًا لحضوركم جميعًا', "shukran li-hudurikum jami'an", [['شكرًا', 'thank you'], ['لحضوركم', 'for your attendance'], ['جميعًا', 'all']]]],
            ]],
            ['focus' => ['The agenda', 'جدول الأعمال'], 'goal' => ['Introduce agenda items and invite questions.', 'عرض بنود جدول الأعمال ودعوة الحاضرين إلى الأسئلة.'], 'phrases' => [
                ['meaning' => ['The first item on the agenda', 'البند الأول في جدول الأعمال'], 'tip' => null, 'msa' => ['البند الأول في جدول الأعمال', "al-band al-awwal fi jadwal al-a'mal", [['البند', 'the item'], ['الأول', 'first'], ['في', 'in'], ['جدول', 'table'], ['الأعمال', 'business']]]],
                ['meaning' => ['Do you have any questions?', 'هل لديكم أي أسئلة؟'], 'tip' => null, 'msa' => ['هل لديكم أي أسئلة؟', "hal ladaykum ayy as'ila?", [['هل', '(question)'], ['لديكم', 'you have'], ['أي', 'any'], ['أسئلة', 'questions']]]],
            ]],
            ['focus' => ['Polite interruptions', 'المقاطعة بأدب'], 'goal' => ['Ask to add a point and hand the floor back.', 'طلب إضافة نقطة وإعادة الكلمة للمتحدث.'], 'phrases' => [
                ['meaning' => ['Excuse me, may I add something?', 'عفوًا، هل لي أن أضيف شيئًا؟'], 'tip' => null, 'msa' => ['عفوًا، هل لي أن أضيف شيئًا؟', "'afwan, hal li an udifa shay'an?", [['عفوًا', 'excuse me'], ['هل', '(question)'], ['لي', 'for me'], ['أن', 'to'], ['أضيف', 'add'], ['شيئًا', 'something']]]],
                ['meaning' => ['Please, go on.', 'تفضل، أكمل.'], 'tip' => null, 'msa' => ['تفضل، أكمل', 'tafaddal, akmil', [['تفضل', 'please'], ['أكمل', 'continue']]]],
            ]],
        ],
        [ // Presenting numbers & charts
            ['focus' => ['Describing figures', 'وصف الأرقام'], 'goal' => ['Say that figures went up or down.', 'التعبير عن ارتفاع الأرقام وانخفاضها.'], 'phrases' => [
                ['meaning' => ['Sales rose by ten percent.', 'ارتفعت المبيعات بنسبة عشرة في المئة.'], 'tip' => null, 'msa' => ['ارتفعت المبيعات بنسبة عشرة في المئة', "irtafa'at al-mabi'at bi-nisbat 'ashara fi al-mi'a", [['ارتفعت', 'rose'], ['المبيعات', 'sales'], ['بنسبة', 'by a rate of'], ['عشرة', 'ten'], ['في', 'in'], ['المئة', 'the hundred']]]],
                ['meaning' => ['Costs fell this quarter.', 'انخفضت التكاليف هذا الربع.'], 'tip' => null, 'msa' => ['انخفضت التكاليف هذا الربع', "inkhafadat at-takalif hadha ar-rub'", [['انخفضت', 'fell'], ['التكاليف', 'the costs'], ['هذا', 'this'], ['الربع', 'quarter']]]],
            ]],
            ['focus' => ['Reading a chart', 'قراءة الرسم البياني'], 'goal' => ['Point the audience to a chart and explain a line.', 'توجيه الحاضرين إلى الرسم البياني وشرح أحد خطوطه.'], 'phrases' => [
                ['meaning' => ['As you can see in the chart', 'كما ترون في الرسم البياني'], 'tip' => null, 'msa' => ['كما ترون في الرسم البياني', 'kama tarawna fi ar-rasm al-bayani', [['كما', 'as'], ['ترون', 'you see'], ['في', 'in'], ['الرسم', 'the drawing'], ['البياني', 'graphic']]]],
                ['meaning' => ['This line shows the growth.', 'هذا الخط يوضح النمو.'], 'tip' => null, 'msa' => ['هذا الخط يوضح النمو', 'hadha al-khatt yuwaddih an-numuw', [['هذا', 'this'], ['الخط', 'the line'], ['يوضح', 'shows'], ['النمو', 'the growth']]]],
            ]],
            ['focus' => ['Summarising results', 'تلخيص النتائج'], 'goal' => ['Close a presentation with a short summary.', 'اختتام العرض بملخص قصير.'], 'phrases' => [
                ['meaning' => ['In short', 'باختصار'], 'tip' => null, 'msa' => ['باختصار', 'bikhtisar', [['باختصار', 'in short']]]],
                ['meaning' => ['The results are positive.', 'النتائج إيجابية.'], 'tip' => null, 'msa' => ['النتائج إيجابية', "an-nata'ij ijabiyya", [['النتائج', 'the results'], ['إيجابية', 'positive']]]],
            ]],
        ],
        [ // Agreeing, disagreeing & negotiating
            ['focus' => ['Agreeing', 'الموافقة'], 'goal' => ['Show agreement and support an idea.', 'إظهار الموافقة ودعم فكرة.'], 'phrases' => [
                ['meaning' => ['I agree with you.', 'أنا أتفق معك.'], 'tip' => null, 'msa' => ['أنا أتفق معك', "ana attafiqu ma'ak", [['أنا', 'I'], ['أتفق', 'agree'], ['معك', 'with you']]]],
                ['meaning' => ['That is a good idea.', 'هذه فكرة جيدة.'], 'tip' => null, 'msa' => ['هذه فكرة جيدة', 'hadhihi fikra jayyida', [['هذه', 'this'], ['فكرة', 'idea'], ['جيدة', 'good']]]],
            ]],
            ['focus' => ['Disagreeing politely', 'الاعتراض بأدب'], 'goal' => ['Offer a different view without causing offence.', 'طرح رأي مختلف دون إساءة.'], 'phrases' => [
                ['meaning' => ['I see it differently.', 'أرى الأمر بشكل مختلف.'], 'tip' => null, 'msa' => ['أرى الأمر بشكل مختلف', 'ara al-amr bi-shakl mukhtalif', [['أرى', 'I see'], ['الأمر', 'the matter'], ['بشكل', 'in a way'], ['مختلف', 'different']]]],
                ['meaning' => ['With respect, I have a remark.', 'مع احترامي، لدي ملاحظة.'], 'tip' => null, 'msa' => ['مع احترامي، لدي ملاحظة', "ma'a ihtirami, ladayya mulahaza", [['مع', 'with'], ['احترامي', 'my respect'], ['لدي', 'I have'], ['ملاحظة', 'a remark']]]],
            ]],
            ['focus' => ['Negotiating terms', 'التفاوض على الشروط'], 'goal' => ['Open a price discussion and make an offer.', 'فتح نقاش حول السعر وتقديم عرض.'], 'phrases' => [
                ['meaning' => ['Can we discuss the price?', 'هل يمكننا مناقشة السعر؟'], 'tip' => null, 'msa' => ['هل يمكننا مناقشة السعر؟', "hal yumkinuna munaqashat as-si'r?", [['هل', '(question)'], ['يمكننا', 'can we'], ['مناقشة', 'discussing'], ['السعر', 'the price']]]],
                ['meaning' => ['We can offer a discount.', 'يمكننا تقديم خصم.'], 'tip' => null, 'msa' => ['يمكننا تقديم خصم', 'yumkinuna taqdim khasm', [['يمكننا', 'we can'], ['تقديم', 'offering'], ['خصم', 'a discount']]]],
            ]],
        ],
        [ // Formal writing: minutes & reports
            ['focus' => ['Meeting minutes', 'محضر الاجتماع'], 'goal' => ['Record when a meeting was held and who attended.', 'تسجيل موعد الاجتماع والحاضرين.'], 'phrases' => [
                ['meaning' => ['The meeting was held on Monday.', 'عُقد الاجتماع يوم الاثنين.'], 'tip' => null, 'msa' => ['عُقد الاجتماع يوم الاثنين', "'uqida al-ijtima' yawm al-ithnayn", [['عُقد', 'was held'], ['الاجتماع', 'the meeting'], ['يوم', 'day'], ['الاثنين', 'Monday']]]],
                ['meaning' => ['Attendees', 'الحاضرون'], 'tip' => null, 'msa' => ['الحاضرون', 'al-hadirun', [['الحاضرون', 'the attendees']]]],
            ]],
            ['focus' => ['Writing a report', 'كتابة التقرير'], 'goal' => ['State the purpose of a report and its recommendations.', 'بيان هدف التقرير وتوصياته.'], 'phrases' => [
                ['meaning' => ['The purpose of this report', 'الهدف من هذا التقرير'], 'tip' => null, 'msa' => ['الهدف من هذا التقرير', 'al-hadaf min hadha at-taqrir', [['الهدف', 'the purpose'], ['من', 'of'], ['هذا', 'this'], ['التقرير', 'the report']]]],
                ['meaning' => ['We recommend the following', 'نوصي بما يلي'], 'tip' => null, 'msa' => ['نوصي بما يلي', 'nusi bima yali', [['نوصي', 'we recommend'], ['بما', 'what'], ['يلي', 'follows']]]],
            ]],
            ['focus' => ['Action points', 'نقاط العمل'], 'goal' => ['List next steps and agree on a deadline.', 'تحديد الخطوات التالية والاتفاق على موعد نهائي.'], 'phrases' => [
                ['meaning' => ['Next steps', 'الخطوات التالية'], 'tip' => null, 'msa' => ['الخطوات التالية', 'al-khutuwat at-taliya', [['الخطوات', 'the steps'], ['التالية', 'next']]]],
                ['meaning' => ['The deadline is Thursday.', 'الموعد النهائي يوم الخميس.'], 'tip' => null, 'msa' => ['الموعد النهائي يوم الخميس', "al-maw'id an-niha'i yawm al-khamis", [['الموعد', 'the date'], ['النهائي', 'final'], ['يوم', 'day'], ['الخميس', 'Thursday']]]],
            ]],
        ],
    ],

    'gulf-workplace-communication' => [
        [ // Gulf dialect essentials
            ['focus' => ['Everyday greetings', 'التحيات اليومية'], 'goal' => ['Greet colleagues in Gulf Arabic and compare with Modern Standard Arabic.', 'تحية الزملاء باللهجة الخليجية ومقارنتها بالفصحى.'], 'phrases' => [
                ['meaning' => ['How are you?', 'كيف حالك؟'], 'tip' => null, 'msa' => ['كيف حالك؟', 'kayfa haluk?', [['كيف', 'how'], ['حالك', 'your state']]], 'gulf' => ['شلونك؟', 'shlonak?']],
                ['meaning' => ['I am fine, thanks.', 'أنا بخير، شكرًا.'], 'tip' => null, 'msa' => ['أنا بخير، شكرًا', 'ana bikhayr, shukran', [['أنا', 'I'], ['بخير', 'well'], ['شكرًا', 'thanks']]], 'gulf' => ['زين، مشكور', 'zen, mashkur']],
            ]],
            ['focus' => ['Common words', 'كلمات شائعة'], 'goal' => ['Recognise everyday Gulf words you will hear at work.', 'التعرف على كلمات خليجية يومية ستسمعها في العمل.'], 'phrases' => [
                ['meaning' => ['What do you want?', 'ماذا تريد؟'], 'tip' => null, 'msa' => ['ماذا تريد؟', 'madha turid?', [['ماذا', 'what'], ['تريد', 'you want']]], 'gulf' => ['شنو تبي؟', 'shinu tabi?']],
                ['meaning' => ['Now', 'الآن'], 'tip' => null, 'msa' => ['الآن', 'al-an', [['الآن', 'now']]], 'gulf' => ['الحين', 'al-heen']],
            ]],
            ['focus' => ['Asking for things', 'طلب الأشياء'], 'goal' => ['Make polite requests in Gulf Arabic.', 'تقديم طلبات مهذبة باللهجة الخليجية.'], 'phrases' => [
                ['meaning' => ['I would like coffee, please.', 'أريد قهوة من فضلك.'], 'tip' => null, 'msa' => ['أريد قهوة من فضلك', 'urid qahwa min fadlik', [['أريد', 'I want'], ['قهوة', 'coffee'], ['من', 'from'], ['فضلك', 'your kindness']]], 'gulf' => ['أبي قهوة لو سمحت', 'abi gahwa law samaht']],
                ['meaning' => ['Do you have time?', 'هل لديك وقت؟'], 'tip' => null, 'msa' => ['هل لديك وقت؟', 'hal ladayka waqt?', [['هل', '(question)'], ['لديك', 'you have'], ['وقت', 'time']]], 'gulf' => ['عندك وقت؟', "'indak wagt?"]],
            ]],
        ],
        [ // Client relationships & hospitality
            ['focus' => ['Welcoming a client', 'استقبال العميل'], 'goal' => ['Welcome a visitor and offer them a seat.', 'الترحيب بالزائر ودعوته إلى الجلوس.'], 'phrases' => [
                ['meaning' => ['Welcome!', 'أهلًا وسهلًا!'], 'tip' => null, 'msa' => ['أهلًا وسهلًا', 'ahlan wa sahlan', [['أهلًا', 'welcome'], ['وسهلًا', 'and easy (ease)']]], 'gulf' => ['يا هلا', 'ya hala']],
                ['meaning' => ['Please, have a seat.', 'تفضل بالجلوس.'], 'tip' => null, 'msa' => ['تفضل بالجلوس', 'tafaddal bil-julus', [['تفضل', 'please'], ['بالجلوس', 'to sit']]], 'gulf' => ['تفضل استريح', 'tfaddal istarih']],
            ]],
            ['focus' => ['Offering coffee', 'تقديم القهوة'], 'goal' => ['Offer a drink and understand the polite way to decline more.', 'تقديم المشروب وفهم الطريقة المهذبة للاكتفاء.'], 'phrases' => [
                ['meaning' => ['Would you like coffee or tea?', 'هل تريد قهوة أم شايًا؟'], 'tip' => null, 'msa' => ['هل تريد قهوة أم شايًا؟', 'hal turid qahwa am shayan?', [['هل', '(question)'], ['تريد', 'you want'], ['قهوة', 'coffee'], ['أم', 'or'], ['شايًا', 'tea']]], 'gulf' => ['تبي قهوة ولا شاي؟', 'tabi gahwa walla chai?']],
                ['meaning' => ['That is enough, thank you.', 'يكفي، شكرًا.'], 'tip' => 'With Arabic coffee, gently shaking the small cup also means "enough".', 'msa' => ['يكفي، شكرًا', 'yakfi, shukran', [['يكفي', 'enough'], ['شكرًا', 'thanks']]], 'gulf' => ['بس، مشكور', 'bas, mashkur']],
            ]],
            ['focus' => ['Following up', 'المتابعة'], 'goal' => ['Promise to send details and agree a time.', 'الوعد بإرسال التفاصيل والاتفاق على موعد.'], 'phrases' => [
                ['meaning' => ['I will send you the details.', 'سأرسل لك التفاصيل.'], 'tip' => null, 'msa' => ['سأرسل لك التفاصيل', 'sa-ursilu laka at-tafasil', [['سأرسل', 'I will send'], ['لك', 'to you'], ['التفاصيل', 'the details']]], 'gulf' => ['بطرش لك التفاصيل', 'batarrish lak at-tafasil']],
                ['meaning' => ['When suits you?', 'متى يناسبك؟'], 'tip' => null, 'msa' => ['متى يناسبك؟', 'mata yunasibuk?', [['متى', 'when'], ['يناسبك', 'suits you']]], 'gulf' => ['متى يناسبك؟', 'meta ynasbak?']],
            ]],
        ],
        [ // Cultural nuance in business
            ['focus' => ['Titles and respect', 'الألقاب والاحترام'], 'goal' => ['Address senior people respectfully and thank them.', 'مخاطبة كبار المسؤولين باحترام وشكرهم.'], 'phrases' => [
                ['meaning' => ['Mr. Director (formal)', 'سعادة المدير'], 'tip' => 'سعادة (sa\'adat) is a formal title for senior officials.', 'msa' => ['سعادة المدير', "sa'adat al-mudir", [['سعادة', 'His Excellency'], ['المدير', 'the director']]]],
                ['meaning' => ['Thank you for your time.', 'شكرًا على وقتك.'], 'tip' => null, 'msa' => ['شكرًا على وقتك', "shukran 'ala waqtik", [['شكرًا', 'thanks'], ['على', 'for'], ['وقتك', 'your time']]], 'gulf' => ['مشكور على وقتك', "mashkur 'ala wagtak"]],
            ]],
            ['focus' => ['Small talk', 'الأحاديث الجانبية'], 'goal' => ['Make light conversation before business starts.', 'إجراء حديث خفيف قبل بدء العمل.'], 'phrases' => [
                ['meaning' => ['How was your holiday?', 'كيف كانت إجازتك؟'], 'tip' => null, 'msa' => ['كيف كانت إجازتك؟', 'kayfa kanat ijazatuk?', [['كيف', 'how'], ['كانت', 'was'], ['إجازتك', 'your holiday']]], 'gulf' => ['شلون الإجازة؟', 'shlon al-ijaza?']],
                ['meaning' => ['The weather is hot today.', 'الجو حار اليوم.'], 'tip' => null, 'msa' => ['الجو حار اليوم', 'al-jaw harr al-yawm', [['الجو', 'the weather'], ['حار', 'hot'], ['اليوم', 'today']]], 'gulf' => ['الجو حر اليوم', 'al-jaw harr al-yom']],
            ]],
            ['focus' => ['Saying no politely', 'الرفض بأدب'], 'goal' => ['Decline or delay without a direct "no".', 'الرفض أو التأجيل دون قول "لا" مباشرة.'], 'phrases' => [
                ['meaning' => ['Let me think about it.', 'دعني أفكر في الأمر.'], 'tip' => null, 'msa' => ['دعني أفكر في الأمر', "da'ni ufakkir fi al-amr", [['دعني', 'let me'], ['أفكر', 'think'], ['في', 'about'], ['الأمر', 'the matter']]], 'gulf' => ['خلني أفكر', 'khallni afakkir']],
                ['meaning' => ['Maybe another time.', 'ربما في وقت آخر.'], 'tip' => null, 'msa' => ['ربما في وقت آخر', 'rubbama fi waqt akhar', [['ربما', 'maybe'], ['في', 'at'], ['وقت', 'a time'], ['آخر', 'another']]], 'gulf' => ['يمكن مرة ثانية', 'yimkin marra thanya']],
            ]],
        ],
    ],
];
