// Runs the Maestro flows for both native Android apps on a running emulator, against the e2e backend.
// Before: `npm run prepare-backend` and the backend servers (`node scripts/serve-backend.mjs`) in ../e2e,
// an emulator or device (adb devices), and APKs from `node scripts/build-apks.mjs`.
// iOS: flows are the same YAML; running them needs a macOS runner (reported as a gap until one exists).
import { execFileSync, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { BACKEND, backendEnv } from '../e2e/scripts/env.mjs';

const here = path.dirname(fileURLToPath(import.meta.url));
const maestro = process.env.MAESTRO_BIN ?? path.join(os.homedir(), '.maestro', 'maestro', 'bin', process.platform === 'win32' ? 'maestro.bat' : 'maestro');
const apps = {
  pro: { appId: 'academy.lisan.pro', scheme: 'lisanpro', apk: path.join(here, '.apks', 'lisan-pro.apk') },
  quran: { appId: 'academy.lisan.quran', scheme: 'lisanquran', apk: path.join(here, '.apks', 'lisan-quran.apk') },
};

const artisan = (...args) => execFileSync('php', ['artisan', ...args], { cwd: BACKEND, env: backendEnv(), encoding: 'utf8' });
const tinker = (php) => artisan('tinker', '--execute', php).trim().split(/\s+/).pop();
const flag = (key, on) => artisan('lisan:flag', key, on ? '--on' : '--off', '--reason=Native end-to-end run');
let n = 0;
const email = (p) => `${p}.${Date.now()}.${++n}@e2e.test`;

function learner(band = '18+') {
  const e = email(`native-${band === '18+' ? 'adult' : 'child'}`);
  tinker(`$u=App\\Models\\User::create(['name'=>'Native Learner','email'=>'${e}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);$u->studentProfile()->create(['age_band'=>'${band}']);echo 1;`);
  return e;
}

const cases = [
  { flow: 'g1-live-off.yaml', setup: () => ({ EMAIL: learner() }) },
  { flow: 'g1-live-on.yaml', setup: () => { flag('live_sessions', true); return { EMAIL: learner() }; }, after: () => flag('live_sessions', false) },
  { flow: 'g2-parent-off.yaml', setup: () => ({}) },
  {
    flow: 'g3-reader-off.yaml',
    setup: () => {
      const e = email('native-parent');
      const child = tinker(`$p=App\\Models\\User::create(['name'=>'Native Parent','email'=>'${e}','password'=>'e2e-pass-123','role'=>'parent','email_verified_at'=>now()]);$c=$p->children()->create(['nickname'=>'Kid','age_band'=>'6-8']);App\\Models\\GuardianConsent::factory()->create(['child_profile_id'=>$c->id]);echo $c->id;`);
      return { EMAIL: e, CHILD_ID: child };
    },
  },
  { flow: 'f100-forgot.yaml', setup: () => ({ EMAIL: learner() }) },
  { flow: 'f081-leaderboard.yaml', setup: () => ({ EMAIL: learner() }) },
  { flow: 'f081-child.yaml', setup: () => ({ EMAIL: learner('9-12') }) },
  {
    flow: 'f101-report-block.yaml',
    setup: () => {
      const a = learner();
      const b = learner();
      const id = tinker(`$a=App\\Models\\User::where('email','${a}')->first();$b=App\\Models\\User::where('email','${b}')->first();$c=App\\Models\\Conversation::create(['type'=>'direct']);$s=app(App\\Services\\ChatService::class);$s->addParticipant($c,$a,'student');$s->addParticipant($c,$b,'student');$s->send($c,$b,'meet me after class at the park');echo $c->id;`);
      return { EMAIL: a, CONVERSATION_ID: id };
    },
  },
  { flow: 'f093-ai-child.yaml', setup: () => { flag('ai_tutor', true); return { EMAIL: learner('9-12') }; }, after: () => flag('ai_tutor', false) },
  { flow: 'd5-age.yaml', setup: () => ({ EMAIL: email('native-young') }) },
  { flow: 'f061-ask-scholar.yaml', setup: () => { flag('scholar_questions', true); return { EMAIL: learner() }; }, after: () => flag('scholar_questions', false) },
  {
    flow: 'f066-content-report.yaml',
    setup: () => {
      flag('religious_content', true);
      const id = tinker(`$admin=App\\Models\\User::where('email','admin@lisan.test')->first();$svc=app(App\\Services\\ScholarService::class);$r=app(App\\Services\\ContentReviewService::class);$i=$r->create(['area'=>'akhlaq','title_en'=>'NATIVE TEST ITEM','body'=>['en'=>'TEST BODY, not religious text'],'is_demo'=>true],$admin);$r->submit($i,$admin);foreach([1,2] as $n){$u=App\\Models\\User::create(['name'=>'Native Test Scholar','email'=>'native-scholar-'.uniqid().'@e2e.test','password'=>'x']);$p=$svc->register($u,['display_name'=>'Native Test Scholar '.$n,'specialisations'=>['aqidah'],'qualifications'=>'TEST'],$admin);$svc->verify($p,$admin,'TEST evidence');$r->review($i->fresh(),$u->fresh(),'approve');}$r->publish($i->fresh(),$admin);echo $i->id;`);
      return { EMAIL: learner(), CONTENT_ID: id };
    },
    after: () => flag('religious_content', false),
  },
  {
    flow: 'f062-teacher-rating.yaml',
    setup: (variant) => {
      const e = learner();
      const id = tinker(`$u=App\\Models\\User::where('email','${e}')->first();$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${variant}'))->whereNotNull('tutor_id')->first();echo App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()])->id;`);
      return { EMAIL: e, ENROLLMENT_ID: id };
    },
  },
  {
    flow: 'f098-scholarship.yaml',
    setup: (variant) => {
      flag('scholarships', true);
      const slug = artisan('tinker', '--execute', `echo App\\Models\\Course::where('is_published',true)->where('price','>',0)->whereHas('track',fn($t)=>$t->where('code','${variant}'))->value('slug');`).trim().split(/\s+/).pop();
      return { EMAIL: learner(), COURSE_SLUG: slug };
    },
    after: () => flag('scholarships', false),
  },
  { flow: 'f043-urdu.yaml', setup: () => { flag('urdu', true); return { EMAIL: learner() }; }, after: () => flag('urdu', false) },
  {
    flow: 'f105-lesson-player.yaml',
    setup: (variant) => {
      const e = learner();
      const vtt = 'WEBVTT\\n\\n00:00:01.000 --> 00:00:03.000\\nNATIVE TEST line one.\\n';
      const ids = artisan('tinker', '--execute',
        `$u=App\\Models\\User::where('email','${e}')->first();$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${variant}'))->first();` +
          `$en=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
          `$l=$c->course->lessons()->first();$l->forceFill(['video_url'=>'/demo-media/e2e.mp4','is_demo'=>true])->saveQuietly();` +
          `$l->chapters()->delete();$l->captions()->delete();$l->vocabulary()->delete();` +
          `$l->chapters()->create(['starts_at'=>65,'title_en'=>'NATIVE TEST chapter','sort'=>0]);` +
          `$l->captions()->create(['locale'=>'en','vtt'=>"${vtt}",'is_draft'=>true]);` +
          `$l->vocabulary()->create(['term_ar'=>'مرحبا','transliteration'=>'marhaba','meaning_en'=>'hello','sort'=>0]);echo $en->id.' '.$l->id;`,
      ).trim().split(/\s+/).slice(-2);
      return { EMAIL: e, ENROLLMENT_ID: ids[0], LESSON_ID: ids[1] };
    },
  },
];

const only = process.argv.slice(2);
const results = [];
for (const [variant, app] of Object.entries(apps)) {
  if (only.length && !only.includes(variant)) continue;
  execFileSync('adb', ['install', '-r', app.apk], { stdio: 'inherit' });
  for (const c of cases) {
    const vars = { APP_ID: app.appId, SCHEME: app.scheme, PASSWORD: 'e2e-pass-123', ...c.setup(variant) };
    const args = ['test', ...Object.entries(vars).flatMap(([k, v]) => ['-e', `${k}=${v}`]), path.join(here, 'flows', c.flow)];
    const r = spawnSync(maestro, args, { stdio: 'inherit', shell: process.platform === 'win32' });
    c.after?.();
    results.push({ app: variant, flow: c.flow, ok: r.status === 0 });
  }
}

fs.writeFileSync(path.join(here, 'results.json'), JSON.stringify(results, null, 2));
for (const r of results) console.log(`${r.ok ? 'PASS' : 'FAIL'}  ${r.app}  ${r.flow}`);
const failed = results.filter((r) => !r.ok).length;
console.log(`${results.length - failed} passed, ${failed} failed`);
process.exit(failed ? 1 : 0);
