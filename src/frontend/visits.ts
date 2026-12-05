import type { Booking } from './types';

export const activeVisit = (visit: Booking) =>
  ['Pending', 'Pending Confirmation', 'Confirmed', 'In progress'].includes(
    visit.status,
  );
export const visitLabel = (status: string) =>
  ({ Pending: 'Pending', 'Pending Confirmation': 'Pending' })[status] ?? status;
export const visitDate = (
  date: string,
  options: Intl.DateTimeFormatOptions = {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
  },
) =>
  new Date(`${date}T12:00:00+08:00`).toLocaleDateString('en-PH', {
    ...options,
    timeZone: 'Asia/Manila',
  });
export const visitTime = (time: string) => {
  const [hour, minute] = time.split(':').map(Number);
  return `${hour % 12 || 12}:${String(minute).padStart(2, '0')} ${hour < 12 ? 'AM' : 'PM'}`;
};
export const visitStamp = (stamp: string) =>
  new Date(
    stamp.includes('T') ? stamp : `${stamp.replace(' ', 'T')}Z`,
  ).toLocaleString('en-PH', {
    timeZone: 'Asia/Manila',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  });
export type VisitAction = 'schedule' | 'cancel' | 'refund';
