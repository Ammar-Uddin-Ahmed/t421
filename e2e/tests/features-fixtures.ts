import { setFlag, tinker, uniqueEmail } from './support';

/**
 * Fixtures for the features that were screens only: verse of the day, expert booking, kids mode and offline packs.
 * Made in the e2e app, never in dev data. Every text is fake E2E text: no Quran wording is typed (ground rule 3).
 */

export const E2E_AYAH = 'E2E TEST AYAH TEXT';

/** One approved and published verse pick (1:1) and, if the e2e database has no Quran import, a fake ayah for it. */
export function approvedVerse(): void {
  setFlag('verse_of_the_day', true);
  tinker(
    `Illuminate\\Support\\Facades\\DB::table('quran_ayat')->insertOrIgnore(['surah'=>1,'ayah'=>1,'text'=>'${E2E_AYAH}','source'=>'E2E','source_version'=>'0','file_checksum'=>str_repeat('0',64),'imported_at'=>now()]);` +
      `App\\Models\\ContentItem::where('area','verse_of_the_day')->delete();` +
      `$i=App\\Models\\ContentItem::create(['area'=>'verse_of_the_day','title_en'=>'E2E VERSE PICK','body'=>['en'=>'','ar'=>''],'source_locator'=>'1:1','audience'=>'all','depicts'=>'none','created_by'=>App\\Models\\User::where('role','admin')->value('id')]);` +
      `$i->forceFill(['status'=>'published','published_at'=>now()])->save();`,
  );
}

export function cleanUpVerse(): void {
  tinker(
    `App\\Models\\ContentItem::where('area','verse_of_the_day')->delete();` +
      `Illuminate\\Support\\Facades\\DB::table('quran_ayat')->where('source','E2E')->delete();`,
  );
  setFlag('verse_of_the_day', false);
}

/** A verified adult learner (password e2e-pass-123) with no enrolments. */
export function verifiedAdult(prefix: string): { email: string } {
  const email = uniqueEmail(prefix);
  tinker(
    `$u=App\\Models\\User::create(['name'=>'E2E Adult','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+','learner_type'=>'general']);`,
  );
  return { email };
}

/** A teacher with one free expert time tomorrow (both apps). Returns the teacher's id and name and the slot id. */
export function expertWithTime(): { expertId: number; name: string; slotId: number } {
  setFlag('expert_booking', true);
  const name = `E2E Expert ${Date.now().toString(36)}`;
  const out = tinker(
    `$t=App\\Models\\User::create(['name'=>'${name}','email'=>'${uniqueEmail('expert')}','password'=>'e2e-pass-123','role'=>'tutor','email_verified_at'=>now()]);` +
      `$s=app(App\\Services\\ExpertBookingService::class)->offer($t,now()->addDay()->setTime(10,0),30,null)[0];` +
      `echo $t->id.' '.$s->id;`,
  );
  const [expertId, slotId] = out.split(/\s+/).slice(-2).map(Number);
  return { expertId, name, slotId };
}

/** The teacher confirms the learner's waiting request (as in the teacher area). */
export function confirmRequest(slotId: number): void {
  tinker(`$b=App\\Models\\ExpertBooking::where('expert_slot_id',${slotId})->where('status','requested')->firstOrFail();app(App\\Services\\ExpertBookingService::class)->confirm($b->slot->expert,$b);`);
}

export function cleanUpExperts(): void {
  tinker(`App\\Models\\User::where('name','like','E2E Expert %')->get()->each->delete();`);
  setFlag('expert_booking', false);
}

/**
 * A child learner (age band 9-12) in a class of the track, with kids mode and the Quran reader on and two fake ayat
 * for the kid reader if the e2e database has no Quran import. Password e2e-pass-123.
 */
export function kidLearner(track: string): { email: string; name: string } {
  setFlag('kids_mode', true);
  setFlag('quran_reader', true);
  const email = uniqueEmail(`kid-${track}`);
  const name = `Kidtest ${Date.now().toString(36)}`;
  tinker(
    `foreach([1,2] as $a){Illuminate\\Support\\Facades\\DB::table('quran_ayat')->insertOrIgnore(['surah'=>1,'ayah'=>$a,'text'=>'E2E KID AYAH '.$a,'source'=>'E2E','source_version'=>'0','file_checksum'=>str_repeat('0',64),'imported_at'=>now()]);}` +
      `$u=App\\Models\\User::create(['name'=>'${name}','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'9-12']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);`,
  );
  return { email, name };
}

export function cleanUpKids(): void {
  tinker(`Illuminate\\Support\\Facades\\DB::table('quran_ayat')->where('source','E2E')->delete();`);
  setFlag('kids_mode', false);
}

/**
 * An enrolled adult learner for offline packs, with the flag on. Returns the enrolment and the first lesson the pack
 * lets them finish (unlocked, no quiz), worked out by the server's own pack builder.
 */
export function offlineLearner(track: string): { email: string; enrollmentId: number; lessonId: number } {
  setFlag('offline_packs', true);
  const { email } = verifiedAdult(`offline-${track}`);
  const out = tinker(
    `$u=App\\Models\\User::where('email','${email}')->first();` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      // Lessons with a quiz are marked done first (as if taken online), so the next open lesson has none.
      `$s=app(App\\Services\\OfflinePackService::class);$l=null;` +
      `for($i=0;$i<20&&!$l;$i++){$open=collect($s->pack($u,$e)['lessons'])->first(fn($x)=>!$x['locked']&&!$x['completed']);if(!$open){break;}` +
      `if($open['quiz_required']){$e->completedLessons()->syncWithoutDetaching([$open['id']=>['completed_at'=>now()]]);}else{$l=$open;}}` +
      `echo 'OUT:'.$e->id.':'.($l['id']??0);`,
  );
  const m = out.match(/OUT:(\d+):(\d+)/);
  if (!m || m[2] === '0') throw new Error(`offlineLearner: no lesson to finish (${out})`);
  return { email, enrollmentId: Number(m[1]), lessonId: Number(m[2]) };
}

export function cleanUpOffline(): void {
  setFlag('offline_packs', false);
}

/** The result the server recorded for this learner's latest offline event ('' when none). */
export function offlineEventResult(email: string): string {
  const out = tinker(`echo 'OUT:'.App\\Models\\OfflineEvent::whereHas('user',fn($q)=>$q->where('email','${email}'))->latest('id')->value('result');`);
  return out.match(/OUT:(\w*)/)?.[1] ?? '';
}

/**
 * Kids hand-over: a verified parent (password e2e-pass-123) with one child profile and active consent, and the flags on.
 * Returns the parent's email, the child profile id and the child's nickname.
 */
export function parentWithChild(): { email: string; childId: number; nickname: string } {
  setFlag('kids_mode', true);
  setFlag('kids_handover', true);
  const email = uniqueEmail('handover-parent');
  const nickname = `Kiddo${Date.now().toString(36).slice(-4)}`;
  const out = tinker(
    `$p=App\\Models\\User::create(['name'=>'E2E Parent','email'=>'${email}','password'=>'e2e-pass-123','role'=>'parent','email_verified_at'=>now()]);` +
      `$c=new App\\Models\\ChildProfile(['nickname'=>'${nickname}','age_band'=>'9-12','locale'=>'en']);$c->guardian_id=$p->id;$c->save();` +
      `app(App\\Services\\ConsentService::class)->give($c,$p,config('lisan.consent.version'));` +
      `echo 'OUT:'.$c->id;`,
  );
  const m = out.match(/OUT:(\d+)/);
  if (!m) throw new Error(`parentWithChild: ${out}`);
  return { email, childId: Number(m[1]), nickname };
}

export function cleanUpHandover(): void {
  setFlag('kids_handover', false);
  setFlag('kids_mode', false);
}

/**
 * Child course (apps): the app opens payment in a browser pop-up, so the test pays the parent's latest pending order
 * for the child through the sandbox gateway on the server, as the hosted page would. Returns the order status.
 */
export function payChildOrder(childId: number): string {
  const out = tinker(
    `$o=App\\Models\\Order::where('child_profile_id',${childId})->where('status','pending')->latest('id')->firstOrFail();` +
      `$s=app(App\\Services\\Payments\\PaymentService::class);` +
      `$p=$s->startCheckout($o,App\\Enums\\PaymentMethod::Visa,'http://127.0.0.1','http://127.0.0.1');` +
      `$n=app(App\\Services\\Payments\\Gateways\\SandboxGateway::class)->buildNotification($p,true,App\\Enums\\PaymentMethod::Visa);` +
      `$r=Illuminate\\Http\\Request::create('/webhooks/payments/sandbox','POST',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_X_SANDBOX_SIGNATURE'=>$n['signature']],json_encode($n['payload']));` +
      `$s->handleWebhook('sandbox',$r);echo 'OUT:'.$o->fresh()->status->value;`,
  );
  return out.match(/OUT:(\w+)/)?.[1] ?? out;
}
