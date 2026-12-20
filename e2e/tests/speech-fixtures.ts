import { setFlag, tinker, uniqueEmail } from './support';

/**
 * Speech and voice fixtures (F-016, F-017, F-022, F-036, F-065, F-091). The backend runs the FAKE speech driver in the
 * e2e environment (no network): its transcript is the text written by setTranscript(). Recording uses Chromium's fake
 * microphone (a beep), so what is "heard" is decided here. Every text is fake E2E text: no Quran wording is typed.
 */

export const E2E_RECITE_AYAH = 'E2E RECITE ONE TWO THREE';

export const CHROMIUM_FAKE_MIC = {
  launchOptions: { args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream'] },
  permissions: ['microphone'],
};

/** Voice flags on, a fake ayah 1:1 (only when the e2e database has no Quran import), and a verified adult enrolled in a
 * cohort of the given track (with a tutor) plus one published fake phrase in that course. */
export function speechLearner(track: string): { email: string; phraseText: string } {
  setFlag('voice_scoring', true);
  setFlag('voice_commands', true);
  const email = uniqueEmail(`speech-${track}`);
  const phraseText = 'E2E HELLO FRIEND';
  tinker(
    `Illuminate\\Support\\Facades\\DB::table('quran_ayat')->insertOrIgnore(['surah'=>1,'ayah'=>1,'text'=>'${E2E_RECITE_AYAH}','source'=>'E2E','source_version'=>'0','file_checksum'=>str_repeat('0',64),'imported_at'=>now()]);` +
      `$u=App\\Models\\User::create(['name'=>'Speech Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+','learner_type'=>'general']);` +
      `$c=App\\Models\\Cohort::whereNotNull('tutor_id')->whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `$l=App\\Models\\Lesson::whereHas('module',fn($q)=>$q->where('course_id',$c->course_id))->orderBy('id')->first();` +
      `$p=App\\Models\\LessonPhrase::create(['lesson_id'=>$l->id,'sort'=>99,'meaning_en'=>'E2E greeting','meaning_ar'=>'تحية تجريبية']);` +
      `$v=new App\\Models\\PhraseVariant(['lesson_phrase_id'=>$p->id,'dialect_id'=>App\\Models\\Dialect::query()->value('id'),'text_ar'=>'${phraseText}','status'=>'draft']);$v->save();` +
      `$v->forceFill(['status'=>'published','reviewed_by'=>App\\Models\\User::where('role','admin')->value('id'),'reviewed_at'=>now()])->save();`,
  );
  return { email, phraseText };
}

/** What the fake speech service "hears" next. */
export function setTranscript(text: string): void {
  tinker(`Illuminate\\Support\\Facades\\Storage::disk('local')->put('${'speech-fake/transcript.txt'}', '${text.replace(/'/g, "\\'")}');`);
}

/** The cohort tutor scores tajweed 80 and comments on the learner's waiting recording (the panel is covered by PHPUnit). */
export function teacherReviews(email: string): void {
  tinker(
    `$s=App\\Models\\VoiceSubmission::whereHas('user',fn($q)=>$q->where('email','${email}'))->latest('id')->firstOrFail();` +
      `app(App\\Services\\Speech\\VoiceRecordingService::class)->review($s->tutor,$s,80,'E2E feedback: lengthen the madd');`,
  );
}

export function cleanUpSpeech(): void {
  tinker(
    `foreach(App\\Models\\VoiceRecording::whereHas('user',fn($q)=>$q->where('email','like','speech-%'))->get() as $r){app(App\\Services\\Speech\\VoiceRecordingService::class)->delete($r);}` +
      `App\\Models\\PhraseVariant::where('text_ar','E2E HELLO FRIEND')->delete();App\\Models\\LessonPhrase::where('meaning_en','E2E greeting')->delete();` +
      `Illuminate\\Support\\Facades\\DB::table('quran_ayat')->where('source','E2E')->delete();` +
      `Illuminate\\Support\\Facades\\Storage::disk('local')->delete('speech-fake/transcript.txt');`,
  );
  setFlag('voice_scoring', false);
  setFlag('voice_commands', false);
}
