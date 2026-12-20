/**
 * Quran app study tools (F-001 to F-023): API calls, hooks, server flags and the English and Arabic strings, kept in one
 * module so the shared API and i18n files stay untouched. Every layer except the Tanzil text comes from a board-approved,
 * licensed source; until one exists the server answers available = false and the screens say so.
 */
import { useQuery } from '@tanstack/react-query';

import { del, get, post, put } from '@/api/client';
import i18n from '@/i18n';
import { features } from '@/lib/features';
import { useServerFlags } from '@/lib/useFeature';

// ---------- Types ----------
export type SourceInfo = { name: string; author: string | null; attribution: string; licence: string | null; checksum: string };
export type Edition = { code: string; name: string; language: string | null; riwaya: string | null; script: string | null; source: SourceInfo };
export type TajweedPiece = { text: string; rule: string | null };
export type TajweedStatus = { status: 'off' | 'pending_review' | 'approved_source' | 'approved_engine' | 'not_for_this_riwaya'; source: unknown };
export type StudyVerse = {
  surah: number;
  ayah: number;
  text: string;
  bismillah: string | null;
  translation: string | null;
  translation_footnotes?: string | null;
  words: { position: number; text_ar: string; transliteration: string | null; meaning: string; root: string | null; lemma: string | null; grammar: string | null }[];
  tajweed: TajweedPiece[] | null;
  bookmarked: boolean;
  has_kids_explanation: boolean;
};
export type VersesData = {
  surah: { surah: number; ayah_count: number; name_ar: string | null; name_en: string | null; name_transliteration: string | null } | null;
  verses: StudyVerse[];
  layers: { riwaya: Edition | null; translation: Edition | null; words: Edition | null; tajweed: TajweedStatus };
  text_source: { name: string; credit: string };
};
export type Riwaya = { code: string; name: string; riwaya: string; script: string; default: boolean };
export type TafsirData = { available: boolean; edition: Edition | null; level: 'short' | 'detailed'; levels: string[]; entries: { ayah_from: number; ayah_to: number; text: string }[]; editions: Edition[] };
export type RecitationData = { available: boolean; reciter: Edition | null; repeat: number; files: { surah: number; ayah: number; url: string; duration_ms: number | null }[]; reciters: Edition[] };
export type PageData = { available: boolean; layout: Edition | null; page: number; pages: number; segments: { surah: number; ayah_from: number; ayah_to: number; verses: { ayah: number; text: string; bismillah: string | null }[] }[] };
export type SourcesData = { text: { name: string; url: string; licence: string; version: string | null; checksum: string | null; credit: string; riwaya: string; script: string }; editions: (Edition & { kind: string })[]; tajweed: TajweedStatus };
export type LegendItem = { rule: string; name: string; colour: string; lesson_key: string };
export type TajweedData = TajweedStatus & {
  legend: LegendItem[];
  course: { available: boolean; title: string | null; modules: { title: string; lessons: { key: string; id: number; title: string; status: 'published' | 'in_review'; body: string | null; reviewers: string[] }[] }[] };
};
export type Bookmark = { surah: number; ayah: number; note: string | null; updated_at: string | null };
export type HifzSurah = { surah: number; name_ar: string | null; name: string | null; ayah_count: number; memorised_to: number; strength: number; due_on: string; is_due: boolean; weak_ayat: number[] };
export type HifzSummary = { surahs: HifzSurah[]; totals: { surahs: number; ayat: number; due: number; average_strength: number | null } };
export type HifzTest = { mode: 'hidden' | 'random_start'; surah: number; ayah: number; prompt: string | null; prompt_ayah: number | null; answer: { ayah: number; text: string }[] };
export type HifzGrade = 'again' | 'hard' | 'good' | 'easy';
export type QaidaLesson = { key: string; title: string; intro: string; items: { text: string; label: string }[] };
export type MakharijData = { outline: Record<'head' | 'nose' | 'tongue' | 'throat', string>; points: { key: string; area: string; area_name: string; name: string; x: number; y: number; letters: string }[]; media_available: boolean };
export type Dhikr = { id: number; title: string; arabic: string; meaning: string; citation: string | null; source: string | null };

type Env<T> = { data: T };
const d = <T>(p: Promise<Env<T>>) => p.then((r) => r.data);
/** Hifz for the signed-in learner, or a child profile run by the guardian. */
const hifzBase = (childId?: number) => (childId ? `children/${childId}/hifz` : 'me/hifz');

// ---------- API ----------
export const QuranApi = {
  sources: () => d(get<Env<SourcesData>>('quran/sources')),
  riwayat: () => d(get<Env<Riwaya[]>>('quran/riwayat')),
  editions: (kind: string) => d(get<Env<Edition[]>>('quran/editions', { kind })),
  verses: (q: { surah: number; from: number; to: number; translation?: string; riwaya?: string; words?: boolean }) =>
    d(get<Env<VersesData>>('quran/verses', { ...q, words: q.words ? 1 : undefined })),
  tafsir: (surah: number, ayah: number, level: string, edition?: string) => d(get<Env<TafsirData>>('quran/tafsir', { surah, ayah, level, edition })),
  recitation: (surah: number, from: number, to: number, repeat: number) => d(get<Env<RecitationData>>('quran/recitation', { surah, from, to, repeat })),
  page: (page: number) => d(get<Env<PageData>>(`quran/pages/${page}`)),
  tajweed: () => d(get<Env<TajweedData>>('quran/tajweed')),
  bookmarks: () => d(get<Env<Bookmark[]>>('me/quran/bookmarks')),
  saveBookmark: (surah: number, ayah: number, note?: string | null) => d(put<Env<Bookmark>>('quran/bookmarks', { surah, ayah, note })),
  deleteBookmark: (surah: number, ayah: number) => del<null>(`quran/bookmarks/${surah}/${ayah}`),
  kidsExplanations: (surah: number, ayah: number) => d(get<Env<{ id: number; title: string; body: string }[]>>('quran/kids-explanations', { surah, ayah })),
  qaida: () => d(get<Env<QaidaLesson[]>>('quran/qaida')),
  makharij: () => d(get<Env<MakharijData>>('quran/makharij')),
  adhkar: () => d(get<Env<Dhikr[]>>('quran/adhkar')),
  hifz: (childId?: number) => d(get<Env<HifzSummary>>(hifzBase(childId))),
  setHifz: (surah: number, memorisedTo: number, childId?: number) => d(put<Env<HifzSummary>>(`${hifzBase(childId)}/surahs/${surah}`, { memorised_to: memorisedTo })),
  hifzTest: (mode: 'hidden' | 'random_start', surah?: number, childId?: number) => d(get<Env<HifzTest>>(`${hifzBase(childId)}/test`, { mode, surah })),
  recordHifz: (body: { mode: 'hidden' | 'random_start' | 'review'; surah: number; ayah?: number | null; grade: HifzGrade }, childId?: number) =>
    d(post<Env<{ surah: number; strength: number; due_on: string; stars: number }>>(`${hifzBase(childId)}/attempts`, body)),
};

// ---------- Hooks ----------
export const useQuranSources = () => useQuery({ queryKey: ['quran-sources'], queryFn: QuranApi.sources });
export const useHifz = (childId?: number) => useQuery({ queryKey: ['hifz', childId ?? 'me'], queryFn: () => QuranApi.hifz(childId) });
export const useBookmarks = () => useQuery({ queryKey: ['quran-bookmarks'], queryFn: QuranApi.bookmarks });

/** Server flags the Quran tools need (all off in every release). Fails closed while loading or on error. */
export type QuranFlag = 'quran_reader' | 'tajweed_colours' | 'hifz_tools' | 'qaida' | 'duas_adhkar' | 'religious_content';
export function useQuranFlag(name: QuranFlag): 'loading' | 'on' | 'off' {
  const server = useServerFlags();
  if (server.isLoading) return 'loading';
  const flags = server.data?.flags as Record<string, boolean> | undefined;
  // The reader also has a build switch (EXPO_PUBLIC_FEATURE_QURAN_READER); the others are server-only.
  const on = features.quran_reader && flags?.quran_reader === true && (name === 'quran_reader' || flags?.[name] === true);
  return on ? 'on' : 'off';
}

export const surahLabel = (s: { surah: number; name_ar?: string | null; name_transliteration?: string | null; name?: string | null }) =>
  `${s.surah}. ${s.name_transliteration ?? s.name ?? ''}`.trim();

// ---------- Strings (English and Arabic) ----------
const en = {
  title: 'Quran',
  tools: 'Study tools',
  chooseSurah: 'Choose a surah',
  surahN: 'Surah {{n}}',
  ayahN: 'Ayah {{n}}',
  quranText: 'Quran text',
  noSource: 'No approved source yet',
  noSourceBody: '{{what}} appears here only after the scholar board approves a source and its licence is confirmed in writing.',
  translation: 'Translation',
  translations: 'Translations',
  tafsir: 'Tafsir',
  tafsirShort: 'Short',
  tafsirDetailed: 'Detailed',
  by: 'by {{name}}',
  words: 'Word by word',
  recitation: 'Recitation audio',
  repeat: 'Repeat each verse: {{n}}',
  play: 'Play',
  stop: 'Stop',
  mushaf: 'Mushaf page',
  mushafLayouts: 'Mushaf page layouts',
  pageN: 'Page {{n}}',
  riwaya: 'Script and riwaya',
  tajweed: 'Tajweed',
  tajweedPending: 'Tajweed colours are waiting for review by the scholar board.',
  legend: 'Colour key',
  course: 'Tajweed course',
  courseMissing: 'The tajweed course has not been set up yet.',
  inReview: 'Waiting for scholar review',
  reviewedBy: 'Reviewed by {{names}}',
  bookmarks: 'Bookmarks',
  bookmark: 'Bookmark',
  bookmarked: 'Bookmarked',
  removeBookmark: 'Remove bookmark',
  note: 'Note',
  noBookmarks: 'No bookmarks yet. Bookmark an ayah while you read.',
  forChildren: 'For children',
  hifz: 'Memorisation',
  hifzIntro: 'Mark how far you have memorised each surah. Revise when it is due to keep it strong.',
  hifzEmpty: 'No surahs in your tracker yet.',
  memorisedTo: 'Memorised up to ayah',
  strength: '{{n}}% strong',
  due: 'Due for revision',
  dueOn: 'Next revision {{date}}',
  weak: 'Ayat to practise: {{list}}',
  addSurah: 'Add or update a surah',
  save: 'Save',
  testHidden: 'Hidden verse test',
  testRandom: 'Random start test',
  testHiddenIntro: 'Recite the next ayah from memory, then show it and grade yourself.',
  testRandomIntro: 'Carry on reciting from this ayah, then show the next ayat and grade yourself.',
  reveal: 'Show the answer',
  again: 'Forgot',
  hard: 'Hard',
  good: 'Good',
  easy: 'Easy',
  revise: 'I revised it',
  stars: '{{n}} stars',
  ayatTotal: 'Ayat memorised',
  surahsTotal: 'Surahs',
  qaida: 'Qaida',
  makharij: 'Makharij',
  makharijIntro: 'Where each letter is pronounced. A simplified drawing, not to scale.',
  mediaPending: 'Audio and video of each sound come only from a scholar-approved source.',
  duas: 'Duas and adhkar',
  duasEmpty: 'Duas and adhkar appear here after scholars approve them.',
  sources: 'Sources',
  sourcesIntro: 'Where every part of the Quran app comes from.',
  checksum: 'Checksum (SHA-256)',
  licence: 'Licence',
  version: 'Version',
  consentNeeded: 'Give consent on your child’s page to save their memorisation.',
  previous: 'Previous',
  next: 'Next',
  childHifz: 'Memorisation',
};
type Shape<T> = { [K in keyof T]: string };
const ar: Shape<typeof en> = {
  title: 'القرآن',
  tools: 'أدوات الدراسة',
  chooseSurah: 'اختر سورة',
  surahN: 'السورة {{n}}',
  ayahN: 'الآية {{n}}',
  quranText: 'نص القرآن',
  noSource: 'لا يوجد مصدر معتمد بعد',
  noSourceBody: 'يظهر {{what}} هنا فقط بعد أن تعتمد الهيئة العلمية مصدرًا ويُؤكَّد ترخيصه كتابةً.',
  translation: 'الترجمة',
  translations: 'الترجمات',
  tafsir: 'التفسير',
  tafsirShort: 'مختصر',
  tafsirDetailed: 'مفصّل',
  by: 'تأليف {{name}}',
  words: 'كلمة بكلمة',
  recitation: 'التلاوات الصوتية',
  repeat: 'كرّر كل آية: {{n}}',
  play: 'تشغيل',
  stop: 'إيقاف',
  mushaf: 'صفحة المصحف',
  mushafLayouts: 'تخطيطات صفحات المصحف',
  pageN: 'الصفحة {{n}}',
  riwaya: 'الخط والرواية',
  tajweed: 'التجويد',
  tajweedPending: 'ألوان التجويد بانتظار مراجعة الهيئة العلمية.',
  legend: 'دليل الألوان',
  course: 'دورة التجويد',
  courseMissing: 'لم تُجهَّز دورة التجويد بعد.',
  inReview: 'بانتظار مراجعة العلماء',
  reviewedBy: 'راجعه {{names}}',
  bookmarks: 'العلامات',
  bookmark: 'ضع علامة',
  bookmarked: 'عليها علامة',
  removeBookmark: 'أزل العلامة',
  note: 'ملاحظة',
  noBookmarks: 'لا توجد علامات بعد. ضع علامة على آية أثناء القراءة.',
  forChildren: 'للأطفال',
  hifz: 'الحفظ',
  hifzIntro: 'حدّد إلى أين حفظت من كل سورة، وراجعها عند موعدها لتبقى قوية.',
  hifzEmpty: 'لا توجد سور في متابعة الحفظ بعد.',
  memorisedTo: 'محفوظة حتى الآية',
  strength: 'قوية بنسبة {{n}}٪',
  due: 'حان وقت المراجعة',
  dueOn: 'المراجعة القادمة {{date}}',
  weak: 'آيات للتدريب: {{list}}',
  addSurah: 'أضف سورة أو حدّثها',
  save: 'حفظ',
  testHidden: 'اختبار الآية المخفية',
  testRandom: 'اختبار البداية العشوائية',
  testHiddenIntro: 'اقرأ الآية التالية من حفظك، ثم اعرضها وقيّم نفسك.',
  testRandomIntro: 'أكمل القراءة من هذه الآية، ثم اعرض ما بعدها وقيّم نفسك.',
  reveal: 'اعرض الإجابة',
  again: 'نسيت',
  hard: 'صعب',
  good: 'جيد',
  easy: 'سهل',
  revise: 'راجعتها',
  stars: '{{n}} نجوم',
  ayatTotal: 'الآيات المحفوظة',
  surahsTotal: 'السور',
  qaida: 'القاعدة',
  makharij: 'المخارج',
  makharijIntro: 'مكان خروج كل حرف. رسم مبسّط وليس بمقياس دقيق.',
  mediaPending: 'الصوت والفيديو لكل حرف لا يأتيان إلا من مصدر تعتمده الهيئة العلمية.',
  duas: 'الأدعية والأذكار',
  duasEmpty: 'تظهر الأدعية والأذكار هنا بعد اعتماد العلماء لها.',
  sources: 'المصادر',
  sourcesIntro: 'مصدر كل جزء من تطبيق القرآن.',
  checksum: 'بصمة الملف (SHA-256)',
  licence: 'الترخيص',
  version: 'الإصدار',
  consentNeeded: 'امنح الموافقة في صفحة طفلك لحفظ تقدّمه.',
  previous: 'السابق',
  next: 'التالي',
  childHifz: 'الحفظ',
};

i18n.addResourceBundle('en', 'translation', { quranStudy: en }, true, false);
i18n.addResourceBundle('ar', 'translation', { quranStudy: ar }, true, false);
