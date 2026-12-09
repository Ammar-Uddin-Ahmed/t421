import { ProHome, QuranHome } from '@/components/HomeViews';
import { useRiwaq } from '@/theme';

/**
 * Home (design v5 "Riwaq"). Lisan Quran gets its calm, centred home; Lisan Pro and the combined app get the corporate home with the
 * deep ink hero band. Both read the same endpoints (enrollments, path, progress, live sessions); see components/HomeViews.
 * The AI tutor and expert-booking rows that used to sit here behind their (off) flags were removed: neither feature exists.
 */
export default function Home() {
  const r = useRiwaq();
  return r.calm ? <QuranHome /> : <ProHome />;
}
