import type { Service } from './types';

export const careCategories = [
  'All care',
  'Everyday care',
  'Wellbeing',
  'A safer home',
] as const;
export type CareCategory = (typeof careCategories)[number];
export function categoryFor(service: Service): CareCategory {
  if (/safety|proof|camera/i.test(service.name)) return 'A safer home';
  if (/wellness|nail|brushing/i.test(service.name)) return 'Wellbeing';
  return 'Everyday care';
}
export const careNotes: Record<string, { included: string[]; note?: string }> =
  {
    'Home Safety Audit': {
      included: [
        'Room-by-room hazard walkthrough',
        'A written report of what to improve',
      ],
    },
    'Pet-Proof Installation': {
      included: [
        'Safety gates or cat balcony improvements',
        'Non-slip flooring installation',
      ],
      note: 'Share the changes you need in your booking notes so the team can confirm the scope.',
    },
    'Camera Setup': {
      included: [
        'Installation of a pet-facing camera',
        'Connection to your phone',
      ],
    },
    'In-Home Pet Sitting': {
      included: ['Feeding and fresh water', 'Walks and playtime at home'],
    },
    'Pet Wellness Check': {
      included: ['A daily wellbeing check', 'A same-day update'],
      note: 'This is a wellbeing check, not veterinary diagnosis or treatment. Contact your vet for medical concerns.',
    },
    'Dog Walking': {
      included: [
        'A 30-minute neighbourhood walk',
        'Fresh water and a photo update',
      ],
    },
    'Nail Care': {
      included: ['A gentle at-home nail trim', 'A careful paw clean'],
    },
    'Feeding Visit': {
      included: ['Meals and fresh water', 'A clean feeding area'],
    },
    'Cat Companion Visit': {
      included: ['Feeding and fresh water', 'Gentle play and a litter check'],
    },
    'Puppy Check-In': {
      included: ['A 30-minute visit', 'A meal, toilet break, and gentle play'],
    },
    'Coat Brushing': {
      included: ['A gentle brush-out', 'Removal of loose fur'],
      note: 'Brushing only; this visit does not include clipping or haircutting.',
    },
    'Litter & Bedding Refresh': {
      included: [
        'Litter scoop and refill',
        'Feeding-area tidy and bedding refresh',
      ],
      note: 'Please provide litter, clean bedding, and any preferred cleaning supplies.',
    },
  };
