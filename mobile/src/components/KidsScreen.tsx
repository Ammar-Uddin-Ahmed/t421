import { useQuery } from '@tanstack/react-query';
import { router } from 'expo-router';

import { Api } from '@/api/endpoints';
import { KidsHome } from '@/components/KidsParts';
import { V2Error, V2Loading } from '@/components/V2Screen';

/**
 * Kids mode home (F-117), wired to the server: today's adventure is the child's next lesson, stars are finished lessons,
 * Match it opens the word game when the lesson has one, Say it opens the lesson's phrases, Letters and Read with me open
 * the alphabet and the kid reader. Team up stays locked (needs a grown-up's consent, which does not exist yet).
 */
export function KidsHomeLive() {
  const home = useQuery({ queryKey: ['kids-home'], queryFn: Api.kidsHome });
  if (home.isLoading) return <V2Loading />;
  if (home.isError || !home.data) return <V2Error error={home.error} onRetry={() => home.refetch()} />;

  const d = home.data;
  const a = d.adventure;
  return (
    <KidsHome
      name={d.name}
      points={d.stars}
      adventure={a ? { title: a.title, stars: a.stars, totalStars: a.total } : undefined}
      onPlay={a ? () => router.push({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: String(a.enrollment_id), lessonId: String(a.lesson_id) } }) : undefined}
      onMatch={a?.has_game ? () => router.push({ pathname: '/game/[lessonId]', params: { lessonId: String(a.lesson_id) } }) : undefined}
      onSay={a?.has_phrases ? () => router.push({ pathname: '/practice/[lessonId]', params: { lessonId: String(a.lesson_id), enrollmentId: String(a.enrollment_id) } }) : undefined}
      onLetters={() => router.push('/alphabet')}
      onRead={d.reader ? () => router.push('/kids/read') : undefined}
      onQaida={d.qaida ? () => router.push('/kids/qaida') : undefined}
      onParent={d.parent_gate ? () => router.push('/kids/grown-ups') : undefined}
      onAddCourse={d.add_course && d.child_id ? () => router.push({ pathname: '/kids/grown-ups', params: { then: 'add-course', childId: String(d.child_id) } }) : undefined}
      footerSlot={null}
    />
  );
}

