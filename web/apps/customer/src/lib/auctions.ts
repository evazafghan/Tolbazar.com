import type { AuctionStatus, AuctionTransactionStatus } from '@tolbazar/api-client';

type Tone = 'success' | 'pending' | 'danger' | 'info' | 'neutral';

/** Badge colour for an auction status (always shown with its text label). */
export function auctionTone(status: AuctionStatus): Tone {
  switch (status) {
    case 'live':
      return 'success';
    case 'scheduled':
    case 'pending_review':
      return 'pending';
    case 'won':
      return 'info';
    case 'rejected':
    case 'cancelled':
      return 'danger';
    default:
      return 'neutral';
  }
}

export function transactionTone(status: AuctionTransactionStatus): Tone {
  switch (status) {
    case 'completed':
      return 'success';
    case 'awaiting_fulfillment':
      return 'pending';
    case 'disputed':
      return 'info';
    default:
      return 'danger';
  }
}

export type TimeLeft = { kind: 'days' | 'hours' | 'minutes'; days: number; hours: number; minutes: number; seconds: number } | null;

/** Time until `iso` from `now` (ms), split for display; null once it has passed. */
export function timeLeft(iso: string, now: number): TimeLeft {
  const ms = Date.parse(iso) - now;
  if (!(ms > 0)) return null;
  const s = Math.floor(ms / 1000);
  const days = Math.floor(s / 86400);
  const hours = Math.floor((s % 86400) / 3600);
  const minutes = Math.floor((s % 3600) / 60);
  const seconds = s % 60;
  return { kind: days > 0 ? 'days' : hours > 0 ? 'hours' : 'minutes', days, hours, minutes, seconds };
}

/** The API masks bidders as "Bidder N"; the number is shown in the visitor's language. */
export function bidderNumber(alias: string): number {
  const m = alias.match(/(\d+)$/);
  return m ? Number(m[1]) : 0;
}

/** AFN typed by people (whole afghani, Eastern Arabic or Persian digits allowed) → minor units. */
export function parseAfn(input: string): number | null {
  const western = input
    .trim()
    .replace(/[۰-۹]/g, (d) => String(d.charCodeAt(0) - 0x06f0))
    .replace(/[٠-٩]/g, (d) => String(d.charCodeAt(0) - 0x0660))
    .replace(/[,٬،\s]/g, '');
  if (!/^\d{1,9}$/.test(western)) return null;
  const n = Number(western);
  return n > 0 ? n * 100 : null;
}

/** Duration choices offered to sellers (hours); the API allows 1 h to 14 days. */
export const DURATION_CHOICES = [24, 72, 120, 168, 240, 336] as const;

/** Server-only check is the API; this keeps form inputs sane. */
export const AUCTION_LIMITS = { titleMin: 3, titleMax: 120, descriptionMin: 10, descriptionMax: 5000, maxPhotos: 8 } as const;
