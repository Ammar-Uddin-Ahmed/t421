import { paymentFlow } from '@/lib/payments';

/**
 * Rewrites incoming system deep links before Expo Router handles them.
 * While a hosted checkout is open, the checkout screen itself navigates to the result screen
 * (it knows the payment id), so we drop the duplicate `payment-result` link that Android also delivers.
 */
export function redirectSystemPath({ path, initial }: { path: string; initial: boolean }): string | null {
  try {
    if (!initial && paymentFlow.inFlight && path.includes('payment-result')) {
      return null;
    }
    return path;
  } catch {
    return '/';
  }
}
