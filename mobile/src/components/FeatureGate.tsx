import { Redirect, type Href } from 'expo-router';
import type { ReactNode } from 'react';

import { V2Loading, V2Screen } from '@/components/V2Screen';
import { useFeatureState, type ServerGate } from '@/lib/useFeature';
import type { FeatureName } from '@/lib/features';

/**
 * Renders a flagged screen only when its server flag (and build flag) is on for this app; otherwise redirects.
 * The server enforces the same flag (its routes answer 404), so this only avoids showing an empty screen.
 */
export function FeatureGate({ name, fallback, children }: { name: FeatureName | ServerGate; fallback: Href; children: ReactNode }) {
  const state = useFeatureState(name);
  if (state === 'loading') {
    return (
      <V2Screen edges={[]}>
        <V2Loading />
      </V2Screen>
    );
  }
  if (state === 'off') return <Redirect href={fallback} />;
  return <>{children}</>;
}
