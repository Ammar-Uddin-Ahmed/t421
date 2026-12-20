import { artisan, tinker } from './support';

/**
 * F-030, F-031, F-032 fixtures: the DEMO variety courses (MSA, Gulf, Levantine, Egyptian, Maghrebi; CEFR A1 and A2)
 * made by the same command developers use. Made in the e2e app, never in dev data.
 */
export function seedVarietyCourses(): void {
  artisan('lisan:seed-dialect-demo');
}

/** Removes the DEMO variety courses so other suites see the catalogue as before. */
export function removeVarietyCourses(): void {
  tinker(`App\\Models\\Course::withTrashed()->where('is_demo',true)->where('slug','like','demo-%')->get()->each->forceDelete();`);
}
