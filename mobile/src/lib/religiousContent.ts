/**
 * Religious content list (board tooling, both apps): the API call, types and the English, Arabic and Urdu strings, kept
 * in one module so the shared API and i18n files stay untouched. Every item comes from the server, published only after
 * verified scholars approved it; nothing religious is typed here.
 */
import { useQuery } from '@tanstack/react-query';

import { get } from '@/api/client';
import type { ReligiousContent } from '@/api/types';
import i18n from '@/i18n';

export type ContentGroup = 'story' | 'hadith' | 'quran' | 'dua' | 'reminder';
export const CONTENT_GROUPS: readonly ('all' | ContentGroup)[] = ['all', 'story', 'hadith', 'quran', 'dua', 'reminder'];

/** One card in the list (GET content). */
export type ContentCardItem = {
  id: number;
  group: ContentGroup;
  area: string;
  area_label: string;
  title: string;
  text: string;
  arabic: string | null;
  collection: string | null;
  grade: string | null;
  published_at: string | null;
  is_demo: boolean;
};

export type PracticeQuestion = { question: string; options: string[]; answer: number; explanation: string | null };
/** `content_item_id` is null when this app cannot open the approved text. */
export type ContentReference = { title: string; source: string | null; reference: string | null; grade: string | null; content_item_id: number | null };

/** The single item (GET content/{id}) with what HadeethEnc hadith carry: explanation, lessons, references, link. */
export type ReligiousContentDetail = ReligiousContent & {
  explanation?: string | null;
  lessons?: string[];
  reference_detail?: string | null;
  source_url?: string | null;
  credit?: string | null;
  /** AI drafts: the approved texts they are based on, and practice questions. */
  references?: ContentReference[];
  quiz?: PracticeQuestion[];
  /** A story's paragraphs, shown one at a time; empty for anything else. */
  scenes?: string[];
  /** One SVG picture per scene, drawn by AI and approved with the text; empty when there are none. */
  illustrations?: string[];
};

type Env<T> = { data: T };

export const ContentApi = {
  list: () => get<Env<ContentCardItem[]>>('content').then((r) => r.data),
};

export const useContentList = () => useQuery({ queryKey: ['content-list', i18n.language], queryFn: ContentApi.list, staleTime: 60_000 });

/** Cards that match the tab and the search words (title, text, Arabic, collection and category). */
export function filterContent(items: ContentCardItem[], tab: 'all' | ContentGroup, query: string): ContentCardItem[] {
  const words = query.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
  return items.filter((x) => {
    if (tab !== 'all' && x.group !== tab) return false;
    const haystack = [x.title, x.text, x.arabic, x.collection, x.area_label].filter(Boolean).join(' ').toLocaleLowerCase();
    return words.every((w) => haystack.includes(w));
  });
}

const en = {
  title: 'Religious content',
  intro: 'Every item here was approved by verified scholars before it was published.',
  verified: 'Verified Scholars Approved',
  search: 'Search hadith and content',
  tabs: { all: 'All content', story: 'Stories', hadith: 'Hadith', quran: 'Quranic insights', dua: 'Supplications (Dua)', reminder: 'Daily reminders' },
  empty: 'Nothing has been published yet.',
  noMatch: 'No content matches your search.',
  readMore: 'Read full context and commentary',
  loadMore: 'Load more content',
  count: '{{count}} items',
  explanation: 'Explanation',
  lessons: 'Lessons from this hadith',
  references: 'References',
  viewSource: 'View on HadeethEnc.com',
  quiz: 'Test yourself',
  scene: 'Scene {{n}} of {{total}}',
  next: 'Next',
  back: 'Back',
  readAgain: 'Read again',
  quizNote: 'For practice only. Your answers are not saved.',
  quizScore: 'Correct answers: {{right}} / {{total}}',
};

type Shape<T> = { [K in keyof T]: T[K] extends string ? string : Shape<T[K]> };

const ar: Shape<typeof en> = {
  title: 'المحتوى الديني',
  intro: 'كل ما هنا اعتمده علماء موثَّقون قبل نشره.',
  verified: 'معتمد من علماء موثَّقين',
  search: 'ابحث في الأحاديث والمحتوى',
  tabs: { all: 'كل المحتوى', story: 'القصص', hadith: 'الحديث', quran: 'تأملات قرآنية', dua: 'الأدعية', reminder: 'تذكيرات يومية' },
  empty: 'لم يُنشر شيء بعد.',
  noMatch: 'لا يوجد محتوى يطابق بحثك.',
  readMore: 'اقرأ السياق والشرح كاملًا',
  loadMore: 'عرض المزيد',
  count: '{{count}} عنصرًا',
  explanation: 'الشرح',
  lessons: 'من فوائد الحديث',
  references: 'المراجع',
  viewSource: 'عرض في موسوعة الأحاديث HadeethEnc.com',
  quiz: 'اختبر نفسك',
  scene: 'المشهد {{n}} من {{total}}',
  next: 'التالي',
  back: 'رجوع',
  readAgain: 'اقرأ من جديد',
  quizNote: 'للتدريب فقط. لا تُحفظ إجاباتك.',
  quizScore: 'الإجابات الصحيحة: {{right}} / {{total}}',
};

const ur: Shape<typeof en> = {
  title: 'دینی مواد',
  intro: 'یہاں ہر چیز شائع ہونے سے پہلے تصدیق شدہ علماء نے منظور کی ہے۔',
  verified: 'تصدیق شدہ علماء کی منظوری',
  search: 'احادیث اور مواد میں تلاش کریں',
  tabs: { all: 'تمام مواد', story: 'کہانیاں', hadith: 'حدیث', quran: 'قرآنی بصیرت', dua: 'دعائیں', reminder: 'روزانہ یاد دہانیاں' },
  empty: 'ابھی کچھ شائع نہیں ہوا۔',
  noMatch: 'آپ کی تلاش سے کوئی مواد نہیں ملا۔',
  readMore: 'مکمل سیاق اور شرح پڑھیں',
  loadMore: 'مزید مواد',
  count: '{{count}} آئٹمز',
  explanation: 'شرح',
  lessons: 'اس حدیث کے اسباق',
  references: 'حوالہ جات',
  viewSource: 'HadeethEnc.com پر دیکھیں',
  quiz: 'خود کو آزمائیں',
  scene: 'منظر {{n}} از {{total}}',
  next: 'اگلا',
  back: 'واپس',
  readAgain: 'دوبارہ پڑھیں',
  quizNote: 'صرف مشق کے لیے۔ آپ کے جوابات محفوظ نہیں ہوتے۔',
  quizScore: 'درست جوابات: {{right}} / {{total}}',
};

i18n.addResourceBundle('en', 'translation', { religiousContent: en }, true, false);
i18n.addResourceBundle('ar', 'translation', { religiousContent: ar }, true, false);
i18n.addResourceBundle('ur', 'translation', { religiousContent: ur }, true, false);
