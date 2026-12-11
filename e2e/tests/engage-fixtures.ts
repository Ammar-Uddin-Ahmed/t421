import { tinker, uniqueEmail } from './support';

/**
 * Wave 2 engagement fixtures (F-080, F-082, F-083, F-086), made in the e2e app, never in dev data.
 * A learner in a cohort of the track, a second class of the same tutor, a running class competition between the two,
 * and (Pro only) three reviewed phrases on the first lesson for the word-match game.
 */
export const GAME_MEANINGS = ['E2E Good morning', 'E2E Thank you', 'E2E See you tomorrow'];

export function engageLearner(track: string): { email: string; enrollment: number; lesson: number; competition: number; title: string } {
  const email = uniqueEmail(`engage-${track}`);
  const title = `E2E cup ${Date.now().toString(36)}`;
  const phrases =
    track === 'pro'
      ? `$d=App\\Models\\Dialect::query()->value('id');$adm=App\\Models\\User::where('role','admin')->first();` +
        `foreach(${JSON.stringify(GAME_MEANINGS).replace(/"/g, "'")} as $i=>$m){$p=App\\Models\\LessonPhrase::create(['lesson_id'=>$l->id,'sort'=>900+$i,'meaning_en'=>$m]);` +
        `App\\Models\\PhraseVariant::create(['lesson_phrase_id'=>$p->id,'dialect_id'=>$d,'text_ar'=>'عبارة '.($i+1),'status'=>'published','reviewed_by'=>$adm->id,'reviewed_at'=>now(),'reviewer_credential_en'=>'native speaker']);}`
      : '';
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'Engage Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `$o=App\\Models\\Cohort::create(['course_id'=>$c->course_id,'tutor_id'=>$c->tutor_id,'name'=>'E2E rival class','starts_on'=>now()->toDateString(),'weekly_day'=>2,'weekly_time'=>'19:00','status'=>'open']);` +
      `$comp=app(App\\Services\\ClassCompetitionService::class)->create($c->tutor,'${title}',now()->subHour(),now()->addWeek(),[$c->id,$o->id]);` +
      `$l=App\\Models\\Lesson::whereHas('module',fn($q)=>$q->where('course_id',$c->course_id))->orderBy('id')->first();` +
      phrases +
      `echo $e->id.' '.$l->id.' '.$comp->id;`,
  );
  const [enrollment, lesson, competition] = out.split(/\s+/).slice(-3).map(Number);
  return { email, enrollment, lesson, competition, title };
}

/** Marks the learner's first lesson as done (as the lesson page would). */
export function completeLesson(enrollment: number, lesson: number): void {
  tinker(`Illuminate\\Support\\Facades\\DB::table('lesson_progress')->insertOrIgnore(['enrollment_id'=>${enrollment},'lesson_id'=>${lesson},'completed_at'=>now()]);`);
}

/** A verified parent with one consented child who read today, so the family challenge has one learning day. */
export function familyParent(): { email: string } {
  const email = uniqueEmail('family');
  tinker(
    `$p=App\\Models\\User::create(['name'=>'Family Parent','email'=>'${email}','password'=>'e2e-pass-123','role'=>'parent','email_verified_at'=>now()]);` +
      `$ch=$p->children()->create(['nickname'=>'Sara','age_band'=>'9-12']);` +
      `App\\Models\\GuardianConsent::create(['child_profile_id'=>$ch->id,'guardian_id'=>$p->id,'policy_version'=>config('lisan.consent.version'),'method'=>'email_verified_parent','declarations'=>['guardian_declaration','special_category_notice'],'guardian_email_verified_at'=>now(),'consented_at'=>now()]);` +
      `App\\Models\\ChildProgressEvent::create(['child_profile_id'=>$ch->id,'type'=>App\\Models\\ChildProgressEvent::TYPE_QURAN_READ,'surah'=>1,'ayah_from'=>1,'ayah_to'=>1,'occurred_at'=>now()]);`,
  );
  return { email };
}

/** Removes the competition, the rival class and the game phrases so other suites see the course as before. */
export function cleanUpEngage(competition: number): void {
  tinker(
    `$comp=App\\Models\\ClassCompetition::find(${competition});if($comp){App\\Models\\Cohort::whereIn('id',$comp->cohorts()->pluck('cohorts.id'))->where('name','E2E rival class')->delete();$comp->delete();}` +
      `App\\Models\\LessonPhrase::where('meaning_en','like','E2E %')->delete();`,
  );
}

/**
 * F-040: a learner with one reviewed phrase already due today (Pro: the phrase exists; Quran: nothing to review).
 * The phrase is made in the e2e app and removed by cleanUpEngage's phrase clean-up.
 */
export function reviewLearner(track: string): { email: string } {
  const email = uniqueEmail(`review-${track}`);
  const phrase =
    track === 'pro'
      ? `$l=App\\Models\\Lesson::whereHas('module',fn($q)=>$q->where('course_id',$c->course_id))->orderBy('id')->first();` +
        `$p=App\\Models\\LessonPhrase::create(['lesson_id'=>$l->id,'sort'=>950,'meaning_en'=>'E2E Review meaning']);` +
        `App\\Models\\PhraseVariant::create(['lesson_phrase_id'=>$p->id,'dialect_id'=>App\\Models\\Dialect::query()->value('id'),'text_ar'=>'مُرَاجَعَة','status'=>'published','reviewed_by'=>App\\Models\\User::where('role','admin')->value('id'),'reviewed_at'=>now(),'reviewer_credential_en'=>'native speaker']);` +
        `Illuminate\\Support\\Facades\\DB::table('review_items')->insert(['user_id'=>$u->id,'item_type'=>'phrase','item_id'=>$p->id,'ease'=>2.5,'interval_days'=>0,'repetitions'=>0,'lapses'=>0,'due_on'=>now()->subDay()->toDateString(),'created_at'=>now(),'updated_at'=>now()]);`
      : '';
  tinker(
    `$u=App\\Models\\User::create(['name'=>'Review Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+','learner_type'=>'general']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      phrase,
  );
  return { email };
}

export function cleanUpReview(): void {
  tinker(`App\\Models\\LessonPhrase::where('meaning_en','E2E Review meaning')->delete();`);
}
