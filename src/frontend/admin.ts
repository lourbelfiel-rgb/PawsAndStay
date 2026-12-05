import type { Booking } from './types';

export const SLOTS = (() => {
  const out: string[] = [];
  for (let h = 8; h <= 17; h++) {
    const hh = String(h).padStart(2, '0');
    out.push(`${hh}:00`, `${hh}:30`);
  }
  out.push('18:00');
  return out;
})();

export const STATUSES = [
  'Pending Confirmation',
  'Confirmed',
  'In progress',
  'Completed',
  'Cancelled',
];
export const norm = (status: string) =>
  status === 'Pending' ? 'Pending Confirmation' : status;
export const statusLabel = (status: string) =>
  norm(status) === 'Pending Confirmation' ? 'Awaiting confirmation' : status;
export const statusKey = (status: string) =>
  norm(status).toLowerCase().replace(/\s+/g, '-');
export const isLive = (booking: Booking) =>
  ['Pending Confirmation', 'Confirmed', 'In progress'].includes(
    norm(booking.status),
  );
export const isPaid = (booking: Booking) =>
  ['Paid', 'Confirmed'].includes(booking.payment_status);
export const openRefund = (booking: Booking) =>
  !!booking.refund &&
  ['Pending', 'Accepted', 'Processing'].includes(booking.refund.status);

export function addDays(date: string, days: number) {
  const value = new Date(`${date}T00:00:00Z`);
  value.setUTCDate(value.getUTCDate() + days);
  return value.toISOString().slice(0, 10);
}
export function startOfWeek(date: string) {
  const day = new Date(`${date}T00:00:00Z`).getUTCDay();
  return addDays(date, -((day + 6) % 7));
}
export const dayLabel = (
  date: string,
  options: Intl.DateTimeFormatOptions = { month: 'short', day: 'numeric' },
) =>
  new Intl.DateTimeFormat('en-PH', { timeZone: 'UTC', ...options }).format(
    new Date(`${date}T00:00:00Z`),
  );
export const timeLabel = (time: string) => {
  const [h, m] = time.split(':').map(Number);
  return `${h % 12 || 12}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`;
};
const parse = (value: string) =>
  new Date(value.includes('T') ? value : `${value.replace(' ', 'T')}Z`);
export const when = (value: string | null | undefined) =>
  value
    ? new Intl.DateTimeFormat('en-PH', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Manila',
      }).format(parse(value))
    : '';
export const ymd = (value: string) =>
  new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Manila' }).format(
    parse(value),
  );
export const clientName = (booking: Booking) =>
  `${booking.first_name ?? ''} ${booking.last_name ?? ''}`.trim();
export const slotOf = (booking: Booking) => booking.time.slice(0, 5);

export function salesByDay(bookings: Booking[], today: string, days: number) {
  const totals = new Map<string, number>();
  for (const booking of bookings)
    if (isPaid(booking))
      totals.set(
        ymd(booking.created_at),
        (totals.get(ymd(booking.created_at)) ?? 0) + booking.paid_amount,
      );
  return Array.from({ length: days }, (_, i) => {
    const date = addDays(today, i - days + 1);
    return { date, value: totals.get(date) ?? 0 };
  });
}

export function tally<T>(items: T[], key: (item: T) => string) {
  const map = new Map<string, number>();
  for (const item of items) map.set(key(item), (map.get(key(item)) ?? 0) + 1);
  return [...map.entries()].sort((a, b) => b[1] - a[1]);
}
