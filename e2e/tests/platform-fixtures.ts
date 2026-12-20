import { tinker, uniqueEmail } from './support';

/**
 * Fixtures for F-111 ratings, F-112 academic structure, F-113 objectives, F-114 missions, F-115 analytics and F-071.
 * A learner in a cohort of the given track with: a graded assignment (so there is something to rate), a lesson with
 * objectives, a teams mission with two other learners, and an institution year with this cohort as a classroom.
 * Made in the e2e app only, never in dev data.
 */
export type PlatformFixture = { email: string; staff: string; enrollment: number; lesson: number; cohort: number; institution: number; year: number; mission: string; assignment: number };

export function platformLearner(track: string): PlatformFixture {
  const tag = Date.now().toString(36);
  const email = uniqueEmail(`platform-${track}`);
  const staff = uniqueEmail(`inst-${track}`);
  const mission = `E2E mission ${tag}`;
  const out = tinker(
    `$mk=function($n,$e){$u=App\\Models\\User::create(['name'=>$n,'email'=>$e,'password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);$u->studentProfile()->create(['age_band'=>'18+']);return $u;};` +
      `$u=$mk('Platform Learner','${email}');$o1=$mk('Hidden Mate','mate1.${tag}@e2e.test');$o2=$mk('Other Mate','mate2.${tag}@e2e.test');` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->whereNotNull('tutor_id')->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `foreach([$o1,$o2] as $o){App\\Models\\Enrollment::create(['user_id'=>$o->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);}` +
      `$a=$c->assignments()->create(['title'=>'Rate me ${tag}','instructions'=>'x','due_at'=>now()->addDay(),'max_score'=>20,'created_by'=>$c->tutor_id]);` +
      `App\\Models\\AssignmentSubmission::create(['assignment_id'=>$a->id,'user_id'=>$u->id,'body'=>'x','submitted_at'=>now(),'score'=>18,'graded_by'=>$c->tutor_id,'graded_at'=>now()]);` +
      `$l=App\\Models\\Lesson::whereHas('module',fn($q)=>$q->where('course_id',$c->course_id))->orderBy('id')->first();$l->update(['objectives_en'=>['Greet a colleague ${tag}'],'objectives_ar'=>['تحية زميل']]);` +
      `$m=app(App\\Services\\MissionService::class)->createForCohort($c->tutor,$c,['title'=>'${mission}','metric'=>'lessons','goal'=>5,'starts_at'=>now()->subDay()->toDateTimeString(),'ends_at'=>now()->addDays(5)->toDateTimeString()],[['name'=>'Falcons','user_ids'=>[$u->id]],['name'=>'Palms','user_ids'=>[$o1->id,$o2->id]]]);` +
      `$i=App\\Models\\Institution::create(['name_en'=>'E2E School ${tag}','name_ar'=>'مدرسة','country'=>'SA']);` +
      `$s=App\\Models\\User::create(['name'=>'Inst Staff','email'=>'${staff}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);$s->studentProfile()->create(['age_band'=>'18+']);$i->staff()->attach($s->id,['role'=>'admin']);` +
      `$y=App\\Models\\AcademicYear::create(['institution_id'=>$i->id,'name'=>'2026-2027','starts_on'=>'2026-09-01','ends_on'=>'2027-06-30','is_current'=>true]);` +
      `$g=App\\Models\\GradeProgramme::create(['institution_id'=>$i->id,'name_en'=>'Grade 1','name_ar'=>'الصف الأول','sort'=>1]);` +
      `$c->update(['institution_id'=>$i->id,'academic_year_id'=>$y->id,'grade_programme_id'=>$g->id]);` +
      `echo $e->id.' '.$l->id.' '.$c->id.' '.$i->id.' '.$y->id.' '.$a->id;`,
  );
  const [enrollment, lesson, cohort, institution, year, assignment] = out.split(/\s+/).slice(-6).map(Number);
  return { email, staff, enrollment, lesson, cohort, institution, year, mission, assignment };
}

/** Puts the shared cohort and lesson back as other suites expect them. */
export function cleanUpPlatform(f: PlatformFixture): void {
  tinker(
    `App\\Models\\Cohort::whereKey(${f.cohort})->update(['institution_id'=>null,'academic_year_id'=>null,'grade_programme_id'=>null]);` +
      `App\\Models\\Lesson::whereKey(${f.lesson})->update(['objectives_en'=>null,'objectives_ar'=>null]);` +
      `App\\Models\\Mission::where('title','${f.mission}')->delete();App\\Models\\Assignment::whereKey(${f.assignment})->delete();`,
  );
}
