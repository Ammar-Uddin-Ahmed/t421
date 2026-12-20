import i18n, { currentLanguage } from '@/i18n';

/** Western digits in both languages (brand rule, ZATCA-friendly). */
const locale = () => ({ ar: 'ar-u-nu-latn', ur: 'ur-u-nu-latn', en: 'en-GB' })[currentLanguage()];

/** "SAR 1,380" / "SAR 1,667.50" (decimals only when needed) or "1,380 ر.س" in Arabic. */
export function money(amount: string | number | null | undefined): string {
  const n = typeof amount === 'number' ? amount : parseFloat(amount ?? '0');
  const value = Number.isFinite(n) ? n : 0;
  const hasCents = Math.round(value * 100) % 100 !== 0;
  const formatted = value.toLocaleString('en-US', {
    minimumFractionDigits: hasCents ? 2 : 0,
    maximumFractionDigits: 2,
  });
  return i18n.t('common.sar', { amount: formatted });
}

/** Strict money with two decimals, for invoices and order summaries. */
export function money2(amount: string | number | null | undefined): string {
  const n = typeof amount === 'number' ? amount : parseFloat(amount ?? '0');
  const formatted = (Number.isFinite(n) ? n : 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  return i18n.t('common.sar', { amount: formatted });
}

function safeFormat(date: Date, opts: Intl.DateTimeFormatOptions): string {
  try {
    return new Intl.DateTimeFormat(locale(), opts).format(date);
  } catch {
    return date.toDateString();
  }
}

export function toDate(value: string | null | undefined): Date | null {
  if (!value) return null;
  // Plain dates ("2026-12-28") are parsed as local midnight, not UTC.
  const d = /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(`${value}T00:00:00`) : new Date(value);
  return Number.isNaN(d.getTime()) ? null : d;
}

/** "Sat 28 Dec" */
export function shortDate(value: string | null | undefined): string {
  const d = toDate(value);
  return d ? safeFormat(d, { weekday: 'short', day: 'numeric', month: 'short' }) : '';
}

/** "28 Dec 2026" */
export function longDate(value: string | null | undefined): string {
  const d = toDate(value);
  return d ? safeFormat(d, { day: 'numeric', month: 'short', year: 'numeric' }) : '';
}

/** "Sun 29 Nov · 20:07" in the device time zone. */
export function dateTime(value: string | null | undefined): string {
  const d = toDate(value);
  if (!d) return '';
  return `${safeFormat(d, { weekday: 'short', day: 'numeric', month: 'short' })} · ${safeFormat(d, { hour: '2-digit', minute: '2-digit', hour12: false })}`;
}

export function timeOnly(value: string | null | undefined): string {
  const d = toDate(value);
  return d ? safeFormat(d, { hour: '2-digit', minute: '2-digit', hour12: false }) : '';
}

/** Chat list timestamp: time today, otherwise a short date. */
export function relativeStamp(value: string | null | undefined): string {
  const d = toDate(value);
  if (!d) return '';
  const now = new Date();
  if (d.toDateString() === now.toDateString()) return timeOnly(value);
  return safeFormat(d, { day: 'numeric', month: 'short' });
}

/** Compact duration until a moment: "2d 4h", "3h 12m", "8m". Arabic uses ي/س/د. */
export function countdown(target: string, now: number = Date.now()): string {
  const ms = new Date(target).getTime() - now;
  if (ms <= 0) return '0m';
  const ar = currentLanguage() === 'ar';
  const mins = Math.floor(ms / 60000);
  const days = Math.floor(mins / 1440);
  const hours = Math.floor((mins % 1440) / 60);
  const m = mins % 60;
  const u = ar ? { d: 'ي', h: 'س', m: 'د' } : { d: 'd', h: 'h', m: 'm' };
  if (days > 0) return `${days}${u.d} ${hours}${u.h}`;
  if (hours > 0) return `${hours}${u.h} ${m}${u.m}`;
  return `${Math.max(m, 1)}${u.m}`;
}

export function initials(name: string | null | undefined): string {
  if (!name) return '·';
  const parts = name.replace(/[·|].*$/, '').trim().split(/\s+/).filter(Boolean);
  return ((parts[0]?.[0] ?? '') + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase() || '·';
}
