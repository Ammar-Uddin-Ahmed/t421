import { Directory, File, Paths } from 'expo-file-system';
import * as Sharing from 'expo-sharing';
import { Platform } from 'react-native';

import { authHeaders, buildUrl } from '@/api/client';
import type { Invoice } from '@/api/types';

/**
 * The PDF endpoint needs the bearer token, so we can't just open the URL in a browser.
 * Web: fetch → blob → new tab. Native: download to cache with headers → Quick Look / ACTION_VIEW, else share sheet.
 */
export async function openInvoicePdf(invoice: Invoice): Promise<void> {
  const url = buildUrl(`invoices/${encodeURIComponent(invoice.number)}/pdf`);
  const headers = { ...authHeaders(), Accept: 'application/pdf' };

  if (Platform.OS === 'web') {
    const res = await fetch(url, { headers });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const blob = await res.blob();
    const objectUrl = URL.createObjectURL(blob);
    window.open(objectUrl, '_blank');
    setTimeout(() => URL.revokeObjectURL(objectUrl), 60_000);
    return;
  }

  const dir = new Directory(Paths.cache, 'invoices');
  if (!dir.exists) dir.create({ intermediates: true, idempotent: true });
  const target = new File(dir, `${invoice.number}.pdf`);
  const file = await File.downloadFileAsync(url, target, { headers, idempotent: true });

  try {
    if (await file.canPreview()) {
      await file.preview();
      return;
    }
  } catch {
    // fall back to the share sheet
  }
  if (await Sharing.isAvailableAsync()) {
    await Sharing.shareAsync(file.uri, { mimeType: 'application/pdf', UTI: 'com.adobe.pdf', dialogTitle: invoice.number });
  }
}
