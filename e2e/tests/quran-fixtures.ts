import { setFlag, tinker, uniqueEmail } from './support';

/**
 * Fixtures for the Quran app study tools (F-001 to F-023). Made in the e2e app, never in dev data. Quran wording is never
 * typed: if the e2e database has no Tanzil import, two clearly fake ayat and one fake surah row are added (source E2E).
 */

export const QURAN_FLAGS = ['quran_reader', 'hifz_tools', 'qaida', 'duas_adhkar'] as const;

/** Turns the reader and the study flags on and makes sure surah 1 has at least two ayat. */
export function quranStudyOn(): void {
  for (const flag of QURAN_FLAGS) setFlag(flag, true);
  tinker(
    `$db=Illuminate\\Support\\Facades\\DB::class;` +
      `if(!$db::table('quran_surahs')->where('surah',1)->exists()){$db::table('quran_surahs')->insert(['surah'=>1,'ayah_count'=>2,'name_ar'=>'E2E','name_en'=>'E2E Surah','name_transliteration'=>'E2E Surah','source'=>'E2E','source_version'=>'0','file_checksum'=>str_repeat('0',64),'imported_at'=>now()]);}` +
      `foreach([1,2] as $a){$db::table('quran_ayat')->insertOrIgnore(['surah'=>1,'ayah'=>$a,'text'=>'E2E QURAN AYAH '.$a,'source'=>'E2E','source_version'=>'0','file_checksum'=>str_repeat('0',64),'imported_at'=>now()]);}`,
  );
}

/** Switches every Quran study flag off again and removes the fake data and test learners' trackers. */
export function cleanUpQuranStudy(): void {
  tinker(
    `$db=Illuminate\\Support\\Facades\\DB::class;` +
      `$db::table('quran_ayat')->where('source','E2E')->delete();$db::table('quran_surahs')->where('source','E2E')->delete();`,
  );
  for (const flag of QURAN_FLAGS) setFlag(flag, false);
}

/** A verified adult learner (password e2e-pass-123). */
export function quranAdult(): { email: string } {
  const email = uniqueEmail('quran');
  tinker(
    `$u=App\\Models\\User::create(['name'=>'E2E Quran Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+','learner_type'=>'general']);`,
  );
  return { email };
}
