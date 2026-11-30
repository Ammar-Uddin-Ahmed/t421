import * as Linking from 'expo-linking';
import * as WebBrowser from 'expo-web-browser';
import { Platform } from 'react-native';

import { Api } from '@/api/endpoints';
import type { Payment, PaymentMethod } from '@/api/types';

/**
 * In-flight checkout state. Shared with `+native-intent.tsx` so that, on Android, the `lisan://payment-result`
 * deep link that also closes the auth session doesn't push a duplicate result screen.
 */
export const paymentFlow = {
  inFlight: false,
  /** order number -> last payment id, so a cold-start deep link can still poll the right payment. */
  paymentsByOrder: {} as Record<string, number>,
};

/** Deep link the hosted checkout returns to (backend redirects to `app_return?order=…&status=…`). */
export function paymentReturnUrl(): string {
  return Linking.createURL('/payment-result');
}

export type CheckoutOutcome =
  | { kind: 'returned'; payment: Payment; params: Record<string, string> }
  | { kind: 'dismissed'; payment: Payment };

/**
 * 1. POST orders/{number}/checkout → payment with checkout_url
 * 2. Open the hosted page in the system browser session (required for Apple Pay)
 * 3. Resolve when the browser redirects to our deep link or the user closes it.
 */
export async function runHostedCheckout(orderNumber: string, method: PaymentMethod): Promise<CheckoutOutcome> {
  const returnUrl = paymentReturnUrl();
  const payment = await Api.checkout(orderNumber, method, returnUrl);
  paymentFlow.paymentsByOrder[orderNumber] = payment.id;
  if (!payment.checkout_url) throw new Error('missing checkout_url');

  paymentFlow.inFlight = true;
  try {
    const result = await WebBrowser.openAuthSessionAsync(payment.checkout_url, returnUrl, {
      // Android: let the Custom Tab close itself when the redirect fires.
      showInRecents: false,
    });
    if (result.type === 'success') {
      const parsed = Linking.parse(result.url);
      const params: Record<string, string> = {};
      Object.entries(parsed.queryParams ?? {}).forEach(([k, v]) => {
        if (typeof v === 'string') params[k] = v;
      });
      return { kind: 'returned', payment, params };
    }
    return { kind: 'dismissed', payment };
  } finally {
    // Give the router a moment to drop a duplicate deep link before re-enabling it.
    setTimeout(() => {
      paymentFlow.inFlight = false;
    }, Platform.OS === 'android' ? 1500 : 0);
  }
}

export const isTerminal = (s: Payment['status']) => s === 'captured' || s === 'failed' || s === 'cancelled' || s === 'refunded';
