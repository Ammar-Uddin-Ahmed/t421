import { tinker, uniqueEmail } from './support';

/**
 * F-105 lesson player fixtures: a learner enrolled in a cohort of the given track whose first lesson gets a self-hosted
 * video, two chapters, an English transcript and an English WebVTT caption file (all DEMO). Made in the e2e app only;
 * restore() puts the lesson back as it was so other suites see it unchanged.
 */
export type PlayerFixture = { email: string; enrollment: number; lesson: number; nextLesson: number; restore: () => void };

export function playerLearner(track: string): PlayerFixture {
  const email = uniqueEmail(`player-${track}`);
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'Player Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `$ls=$c->course->modules()->orderBy('sort')->with(['lessons'=>fn($q)=>$q->orderBy('sort')])->get()->flatMap->lessons->values();` +
      `$l=$ls[0];` +
      // The seeded first lesson has a practice quiz that keeps later lessons locked (LessonGate); this learner has passed it.
      `if($l->quiz){App\\Models\\QuizAttempt::create(['user_id'=>$u->id,'quiz_id'=>$l->quiz->id,'score_percent'=>100,'passed'=>true,'answers'=>[]]);}` +
      `Illuminate\\Support\\Facades\\Storage::disk('public')->put('captions/e2e-player-en.vtt',"WEBVTT\\n\\n00:00.000 --> 00:30.000\\nDEMO caption line\\n");` +
      `$old=base64_encode(json_encode($l->only(['video_url','transcript_en','transcript_ar','chapters','captions_en_path'])));` +
      `$l->forceFill(['video_url'=>'/demo-media/e2e-player.mp4','transcript_en'=>'DEMO transcript for the player test','chapters'=>[['start_seconds'=>0,'title_en'=>'DEMO opening','title_ar'=>'افتتاح تجريبي'],['start_seconds'=>75,'title_en'=>'DEMO practice','title_ar'=>'تدريب تجريبي']],'captions_en_path'=>'captions/e2e-player-en.vtt'])->save();` +
      `echo $e->id.' '.$l->id.' '.$ls[1]->id.' '.$old;`,
  );
  const [enrollment, lesson, nextLesson, old] = out.split(/\s+/).slice(-4);
  return {
    email,
    enrollment: Number(enrollment),
    lesson: Number(lesson),
    nextLesson: Number(nextLesson),
    restore: () => tinker(`App\\Models\\Lesson::whereKey(${lesson})->first()->forceFill(json_decode(base64_decode('${old}'),true))->save();`),
  };
}
