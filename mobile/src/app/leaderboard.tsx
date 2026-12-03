import { RanksView } from '@/components/RanksView';

/** Stack route kept for old links; the Ranks tab shows the same view. */
export default function Leaderboard() {
  return <RanksView edges={['bottom']} />;
}
