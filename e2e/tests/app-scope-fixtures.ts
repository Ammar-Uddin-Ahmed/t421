import { tinker } from './support';

/**
 * F-104 fixtures: three published courses with one unique word in their titles, one per app scope (pro only, quran
 * only, both apps), each with an open cohort. Made in the e2e app, never in dev data. cleanUpScope() removes them.
 */
export function scopedCourses(): { word: string; pro: string; quran: string; both: string } {
  const word = `Scope${Date.now().toString(36)}`;
  const out = tinker(
    `$t=fn($c)=>App\\Models\\Track::where('code',$c)->firstOrFail();` +
      `$mk=function($track,$scope,$title){$c=App\\Models\\Course::create(['track_id'=>$track->id,'app_scope'=>$scope,'slug'=>Illuminate\\Support\\Str::slug($title),'title_en'=>$title,'title_ar'=>$title,'price'=>100,'is_published'=>true,'published_at'=>now()]);` +
      `$c->cohorts()->create(['name'=>'E2E scope cohort','starts_on'=>now()->addWeek()->toDateString(),'weekly_day'=>1,'weekly_time'=>'18:00','status'=>'open']);return $c->slug;};` +
      `echo $mk($t('pro'),'pro','${word} Pro Only').' '.$mk($t('quran'),'quran','${word} Quran Only').' '.$mk($t('pro'),'both','${word} Both Apps');`,
  );
  const [pro, quran, both] = out.split(/\s+/).slice(-3);
  return { word, pro, quran, both };
}

export function cleanUpScope(word: string): void {
  tinker(
    `App\\Models\\Course::where('title_en','like','${word}%')->get()->each(function($c){$c->cohorts()->forceDelete();$c->forceDelete();});`,
  );
}
