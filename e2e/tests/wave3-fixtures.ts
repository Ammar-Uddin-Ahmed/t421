import { tinker, uniqueEmail } from './support';

/**
 * Wave 3 fixtures, made in the e2e app and removed afterwards: focus areas (F-064), listen mode (F-041),
 * the placement test (F-034), checked tutor credentials (F-062) and an institution portal (F-072).
 */

/**
 * A learner whose latest quiz attempt on the first lesson is all wrong; in Pro also one phrase forgotten three times
 * in review (which also gives the lesson a phrase for listen mode).
 */
export function studyLearner(track: string): { email: string; enrollment: number; lesson: number } {
  const email = uniqueEmail(`study-${track}`);
  const phrase =
    track === 'pro'
      ? `$p=App\\Models\\LessonPhrase::create(['lesson_id'=>$l->id,'sort'=>960,'meaning_en'=>'E2E Focus phrase']);` +
        `App\\Models\\PhraseVariant::create(['lesson_phrase_id'=>$p->id,'dialect_id'=>App\\Models\\Dialect::query()->value('id'),'text_ar'=>'تَرْكِيز','status'=>'published','reviewed_by'=>App\\Models\\User::where('role','admin')->value('id'),'reviewed_at'=>now(),'reviewer_credential_en'=>'native speaker']);` +
        `Illuminate\\Support\\Facades\\DB::table('review_items')->insert(['user_id'=>$u->id,'item_type'=>'phrase','item_id'=>$p->id,'ease'=>1.7,'interval_days'=>1,'repetitions'=>0,'lapses'=>3,'due_on'=>now()->addDay()->toDateString(),'created_at'=>now(),'updated_at'=>now()]);`
      : '';
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'Study Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+','learner_type'=>'general']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `$l=App\\Models\\Lesson::whereHas('module',fn($q)=>$q->where('course_id',$c->course_id))->orderBy('id')->first();` +
      `$quiz=App\\Models\\Quiz::firstOrCreate(['lesson_id'=>$l->id],['title_en'=>'E2E focus quiz','title_ar'=>'اختبار التركيز','is_published'=>true]);` +
      `if(!$quiz->questions()->exists()){$quiz->questions()->create(['prompt_en'=>'E2E focus question','prompt_ar'=>'سؤال التركيز','options'=>[['en'=>'A','ar'=>'أ'],['en'=>'B','ar'=>'ب']],'correct_index'=>0,'sort'=>1]);}` +
      `$answers=$quiz->questions()->get()->mapWithKeys(fn($qq)=>[$qq->id=>($qq->correct_index+1)%count($qq->options)])->all();` +
      `App\\Models\\QuizAttempt::create(['user_id'=>$u->id,'quiz_id'=>$quiz->id,'score_percent'=>0,'passed'=>false,'answers'=>$answers]);` +
      phrase +
      `echo $e->id.' '.$l->id;`,
  );
  const [enrollment, lesson] = out.split(/\s+/).slice(-2).map(Number);
  return { email, enrollment, lesson };
}

export function cleanUpStudy(): void {
  tinker(`App\\Models\\LessonPhrase::where('meaning_en','E2E Focus phrase')->delete();App\\Models\\Quiz::where('title_en','E2E focus quiz')->delete();`);
}

/** Three published A1 placement questions whose right answer is "E2E right". */
export function placementQuestions(): void {
  tinker(
    `foreach([1,2,3] as $n){App\\Models\\PlacementQuestion::create(['cefr_level'=>'A1','prompt_en'=>"E2E placement $n",'prompt_ar'=>"سؤال تحديد المستوى $n",'options'=>[['en'=>'E2E right','ar'=>'صحيح'],['en'=>'E2E wrong','ar'=>'خطأ']],'correct_index'=>0,'is_published'=>true,'sort'=>900+$n]);}`,
  );
}

export function cleanUpPlacement(): void {
  tinker(`App\\Models\\PlacementQuestion::where('prompt_en','like','E2E placement%')->delete();`);
}

/** Verifies a credential for the tutor of the track's first open cohort; returns the course slug. */
export function verifiedTutor(track: string): { slug: string } {
  const out = tinker(
    `$c=App\\Models\\Cohort::whereHas('course',fn($q)=>$q->where('is_published',true)->whereHas('track',fn($t)=>$t->where('code','${track}')))->where('status','open')->whereNotNull('tutor_id')->orderBy('id')->first();` +
      `foreach($c->course->cohorts()->where('status','open')->whereNotNull('tutor_id')->pluck('tutor_id')->unique() as $tid){` +
      `$cr=new App\\Models\\TutorCredential(['kind'=>'degree','title'=>'E2E credential','issuer'=>'E2E University']);$cr->tutor_id=$tid;$cr->save();` +
      `app(App\\Services\\CredentialService::class)->verify($cr,App\\Models\\User::where('role','admin')->where('id','!=',$tid)->first());}` +
      `echo $c->course->slug;`,
  );
  return { slug: out.trim().split(/\s+/).pop() ?? '' };
}

export function cleanUpCredentials(): void {
  tinker(`App\\Models\\TutorCredential::where('title','E2E credential')->delete();`);
}

/** A staff member of a new institution with one class of the track and one learner in it. */
export function institutionStaff(track: string): { email: string; name: string } {
  const email = uniqueEmail(`inst-${track}`);
  const name = `E2E Academy ${Date.now().toString(36)}`;
  tinker(
    `$s=App\\Models\\User::create(['name'=>'Institution Staff','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$s->studentProfile()->create(['age_band'=>'18+']);` +
      `$i=App\\Models\\Institution::create(['name_en'=>'${name}','name_ar'=>'أكاديمية الاختبار','country'=>'SA','curriculum_board'=>'moe_sa']);$i->staff()->attach($s,['role'=>'admin']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `$k=App\\Models\\Cohort::create(['course_id'=>$c->course_id,'tutor_id'=>$c->tutor_id,'institution_id'=>$i->id,'name'=>'E2E institution class','starts_on'=>now()->toDateString(),'weekly_day'=>3,'weekly_time'=>'17:00','status'=>'running']);` +
      `$u=App\\Models\\User::create(['name'=>'Institution Learner','email'=>'${uniqueEmail(`inst-l-${track}`)}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$k->course_id,'cohort_id'=>$k->id,'status'=>'active','progress_percent'=>50,'enrolled_at'=>now()]);`,
  );
  return { email, name };
}

export function cleanUpInstitutions(): void {
  tinker(
    `$ids=App\\Models\\Cohort::where('name','E2E institution class')->pluck('id');App\\Models\\Enrollment::whereIn('cohort_id',$ids)->delete();App\\Models\\Cohort::whereIn('id',$ids)->delete();` +
      `App\\Models\\Institution::where('name_en','like','E2E Academy%')->delete();`,
  );
}
