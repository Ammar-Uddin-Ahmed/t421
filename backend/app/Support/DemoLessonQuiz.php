<?php

namespace App\Support;

/**
 * The short DEMO quiz at the end of a lesson (used by `lisan:seed-lesson-demo`, never in production).
 *
 * Built from the actual lesson phrases and their meanings, not generic lesson-process instructions:
 * - Lisan Pro quizzes ask about the phrase taught in that lesson.
 * - Lisan Quran quizzes ask about the Arabic words taught in that lesson.
 * - Lessons without demo content keep a structure-only quiz until reviewed content is provided.
 *
 * Each quiz has three questions with four options; the right answer's position varies from question to question.
 *
 * @phpstan-type Question array{prompt_en: string, prompt_ar: string, options: list<array{en: string, ar: string}>, correct_index: int, explanation_en: string, explanation_ar: string}
 * @phpstan-type DemoQuiz array{title_en: string, title_ar: string, questions: list<Question>}
 */
class DemoLessonQuiz
{
    public const TITLE_EN = 'DEMO · Lesson quiz';

    public const TITLE_AR = 'تجريبي · اختبار الدرس';

    /**
     * @param  array{focus: array{string, string}, goal: array{string, string}, phrases: list<array{meaning: array{string, string}, msa: array{string, string, list<array{string, string}>}}>}  $lesson
     * @return DemoQuiz
     */
    public static function forLesson(array $lesson, int $seed): array
    {
        $questions = [];
        $phrases = array_slice($lesson['phrases'], 0, 3);

        foreach ($phrases as $position => $phrase) {
            [$text, $transliteration] = $phrase['msa'];
            $wrong = array_values(array_filter(
                $lesson['phrases'],
                fn (array $candidate): bool => $candidate['meaning'] !== $phrase['meaning'],
            ));
            $options = [[$phrase['meaning'][0], $phrase['meaning'][0]]];
            foreach ($wrong as $candidate) {
                $options[] = [$candidate['meaning'][0], $candidate['meaning'][0]];
            }
            while (count($options) < 4) {
                $options[] = ['Not covered in this lesson', 'Not covered in this lesson'];
            }

            $questions[] = self::question(
                ['What does '.$transliteration.' mean?', 'What does '.$transliteration.' mean?'],
                $options,
                [
                    $transliteration.' means '.$phrase['meaning'][0].'.',
                    $transliteration.' means '.$phrase['meaning'][0].'.',
                ],
                $seed + $position,
            );
        }

        while (count($questions) < 3) {
            $questions[] = self::question(
                ['What is the goal of this lesson?', 'What is the goal of this lesson?'],
                [
                    [$lesson['goal'][0], $lesson['goal'][0]],
                    ['Memorize every Quran verse', 'Memorize every Quran verse'],
                    ['Leave the lesson without practising', 'Leave the lesson without practising'],
                    ['Skip the lesson explanation', 'Skip the lesson explanation'],
                ],
                ['The goal is: '.$lesson['goal'][0], 'The goal is: '.$lesson['goal'][0]],
                $seed + count($questions),
            );
        }

        return self::quiz(array_slice($questions, 0, 3));
    }

    /**
     * @param  list<array{focus: array{string, string}, goal: array{string, string}}>  $courseLessons  every lesson of the course, in order
     * @param  int  $index  this lesson's position in $courseLessons
     * @return DemoQuiz
     */
    public static function pro(array $courseLessons, int $index, int $seed): array
    {
        $lesson = $courseLessons[$index];
        $others = self::others($courseLessons, $index);

        return self::quiz([
            self::question(
                ['What is this lesson about?', 'عمَّ يتحدث هذا الدرس؟'],
                [$lesson['focus'], ...array_map(fn (array $other): array => $other['focus'], $others)],
                ['This lesson is about: '.$lesson['focus'][0].'.', 'يتحدث هذا الدرس عن: '.$lesson['focus'][1].'.'],
                $seed,
            ),
            self::question(
                ['What will you be able to do after this lesson?', 'ماذا ستستطيع أن تفعل بعد هذا الدرس؟'],
                [$lesson['goal'], ...array_map(fn (array $other): array => $other['goal'], $others)],
                ['The goal of this lesson: '.$lesson['goal'][0], 'هدف هذا الدرس: '.$lesson['goal'][1]],
                $seed + 1,
            ),
            self::question(
                ['Where do you use what you learned in this lesson?', 'أين تستخدم ما تعلمته في هذا الدرس؟'],
                [
                    ['In your weekly live class with your tutor', 'في الحصة المباشرة الأسبوعية مع مدرّسك'],
                    ['Nowhere, the lesson is only for reading', 'لا مكان، الدرس للقراءة فقط'],
                    ['Only in the final exam', 'في الاختبار النهائي فقط'],
                    ['Only after the whole course is finished', 'بعد انتهاء الدورة كاملة فقط'],
                ],
                ['Bring what you learned to your weekly live class and use it with your tutor.', 'أحضر ما تعلمته إلى الحصة المباشرة الأسبوعية واستخدمه مع مدرّسك.'],
                $seed + 2,
            ),
        ]);
    }

    /** @return DemoQuiz */
    public static function structureOnly(int $seed): array
    {
        return self::quiz([
            self::question(
                ['What is the first step in this lesson?', 'ما الخطوة الأولى في هذا الدرس؟'],
                [
                    ['Watch the lesson video', 'مشاهدة فيديو الدرس'],
                    ['Take the quiz', 'الإجابة عن الاختبار'],
                    ['Join the live class', 'حضور الحصة المباشرة'],
                    ['Skip to the next lesson', 'الانتقال إلى الدرس التالي'],
                ],
                ['Start by watching the lesson video, then read the notes.', 'ابدأ بمشاهدة فيديو الدرس، ثم اقرأ الملاحظات.'],
                $seed,
            ),
            self::question(
                ['Where do you bring your questions about this lesson?', 'أين تطرح أسئلتك عن هذا الدرس؟'],
                [
                    ['To the weekly live class', 'في الحصة المباشرة الأسبوعية'],
                    ['Nowhere, questions are not allowed', 'لا مكان، الأسئلة غير مسموحة'],
                    ['Only after the course ends', 'بعد انتهاء الدورة فقط'],
                    ['To the app store review', 'في تقييم متجر التطبيقات'],
                ],
                ['Bring your questions to the weekly live class with your teacher.', 'أحضر أسئلتك إلى الحصة المباشرة الأسبوعية مع معلمك.'],
                $seed + 1,
            ),
            self::question(
                ['Who writes the teaching content of this lesson?', 'من يكتب محتوى هذا الدرس؟'],
                [
                    ['A qualified teacher, and it is reviewed before it is published', 'معلم مؤهل، وتتم مراجعته قبل نشره'],
                    ['Any learner', 'أي متعلم'],
                    ['A computer, with no review', 'الحاسوب، دون مراجعة'],
                    ['Nobody, the lesson has no content', 'لا أحد، الدرس بلا محتوى'],
                ],
                ['The content is written by a qualified teacher and reviewed before it is published.', 'يكتب المحتوى معلم مؤهل، وتتم مراجعته قبل نشره.'],
                $seed + 2,
            ),
        ]);
    }

    /**
     * Three other lessons of the course, for the wrong options (the ones that follow this lesson, wrapping round).
     *
     * @template T
     *
     * @param  list<T>  $courseLessons
     * @return list<T>
     */
    private static function others(array $courseLessons, int $index): array
    {
        $count = count($courseLessons);
        $others = [];
        for ($step = 1; $step < $count && count($others) < 3; $step++) {
            $others[] = $courseLessons[($index + $step) % $count];
        }

        return $others;
    }

    /**
     * @param  array{string, string}  $prompt
     * @param  list<array{string, string}>  $options  the right answer first
     * @param  array{string, string}  $explanation
     * @return Question
     */
    private static function question(array $prompt, array $options, array $explanation, int $seed): array
    {
        $options = array_map(fn (array $option): array => ['en' => $option[0], 'ar' => $option[1]], $options);
        $correct = $seed % count($options);
        // Move the right answer (first) to position $correct, keeping the others in order.
        $wrong = array_slice($options, 1);
        array_splice($wrong, $correct, 0, [$options[0]]);

        return [
            'prompt_en' => $prompt[0],
            'prompt_ar' => $prompt[1],
            'options' => $wrong,
            'correct_index' => $correct,
            'explanation_en' => $explanation[0],
            'explanation_ar' => $explanation[1],
        ];
    }

    /**
     * @param  list<Question>  $questions
     * @return DemoQuiz
     */
    private static function quiz(array $questions): array
    {
        return ['title_en' => self::TITLE_EN, 'title_ar' => self::TITLE_AR, 'questions' => $questions];
    }
}
