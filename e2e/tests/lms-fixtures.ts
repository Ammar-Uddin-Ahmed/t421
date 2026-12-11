import { tinker, uniqueEmail } from './support';

/**
 * Wave 2 LMS fixtures (F-070, F-073, F-074, F-076): a learner enrolled in a cohort of the given track, with one
 * assignment and one timed exam (2 questions, option B correct, 2 attempts). Made in the e2e app, never in dev data.
 */
export function lmsLearner(track: string): { email: string; enrollment: number; assignment: number; lesson: number; cohort: number; title: string } {
  const email = uniqueEmail(`lms-${track}`);
  const title = `E2E homework ${Date.now().toString(36)}`;
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'Lms Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `$a=$c->assignments()->create(['title'=>'${title}','instructions'=>'Write two sentences.','due_at'=>now()->addDays(3),'max_score'=>20]);` +
      `$l=App\\Models\\Lesson::whereHas('module',fn($q)=>$q->where('course_id',$c->course_id))->whereDoesntHave('quiz')->orderBy('id')->first();` +
      `$qz=App\\Models\\Quiz::create(['lesson_id'=>$l->id,'title_en'=>'E2E exam','title_ar'=>'اختبار تجريبي','pass_percent'=>50,'kind'=>'exam','time_limit_minutes'=>10,'max_attempts'=>2]);` +
      `foreach([1,2] as $n){$qz->questions()->create(['prompt_en'=>"Exam question $n",'prompt_ar'=>"سؤال $n",'sort'=>$n,'correct_index'=>1,'options'=>[['en'=>'Option A','ar'=>'أ'],['en'=>'Option B','ar'=>'ب']]]);}` +
      `echo $e->id.' '.$a->id.' '.$l->id.' '.$c->id;`,
  );
  const [enrollment, assignment, lesson, cohort] = out.split(/\s+/).slice(-4).map(Number);
  return { email, enrollment, assignment, lesson, cohort, title };
}

/** The cohort's tutor grades the learner's answer (the tutor panel itself is covered by the backend tests). */
export function gradeAnswer(assignment: number, email: string, score: number): void {
  tinker(
    `$s=App\\Models\\AssignmentSubmission::where('assignment_id',${assignment})->whereHas('user',fn($q)=>$q->where('email','${email}'))->firstOrFail();` +
      `app(App\\Services\\AssignmentService::class)->grade($s->assignment->cohort->tutor,$s,${score},'Good work');`,
  );
}

/** Removes the exam so other suites see the lesson as before. */
export function cleanUp(lesson: number): void {
  tinker(`App\\Models\\Quiz::where('lesson_id',${lesson})->where('kind','exam')->delete();`);
}
