export interface Service {
  id: number;
  name: string;
  price: number;
  descr: string;
  art: string;
  active?: boolean;
  booked?: number;
  included_minutes?: number;
  overtime_rate?: number;
  time_based?: boolean;
}
export interface User {
  id: number;
  first_name: string;
  last_name: string;
  email: string;
  phone: string;
  address: string;
  avatar?: string | null;
}
export interface Address {
  id: number;
  label: string;
  line1: string;
  line2: string;
  barangay: string;
  city: string;
  province: string;
  postal_code: string;
  latitude: number | null;
  longitude: number | null;
  is_default: boolean | number;
}
export const addressText = (address: Address) =>
  [
    address.line1,
    address.line2,
    address.barangay,
    address.city,
    address.province,
    address.postal_code,
  ]
    .filter(Boolean)
    .join(', ');
export interface Refund {
  id: number;
  status: string;
  reason: string;
  admin_note: string;
  refund_amount: number;
  client_message: string;
  initiated_by?: string;
  client_seen_status: string | null;
  requested_at: string;
  approved_at: string | null;
  processed_at: string | null;
  refunded_at: string | null;
}
export interface BookingService {
  id: number;
  service_id: number;
  name: string;
  art: string;
  service_price: number;
  status: string;
  started_at: string | null;
  completed_at: string | null;
  included_minutes?: number | null;
  overtime_rate?: number | null;
  extra_blocks?: number;
  overtime_minutes?: number;
  overtime_amount?: number;
}
export interface Booking {
  id: number;
  date: string;
  time: string;
  total_price: number;
  status: string;
  payment_status: string;
  payment_method: string;
  card_label?: string | null;
  payment_receipt: string | null;
  notes: string;
  visit_address?: string;
  latitude?: number | null;
  longitude?: number | null;
  client_notified: number;
  first_name?: string;
  last_name?: string;
  email?: string;
  phone?: string;
  client_since?: string;
  user_id?: number;
  can_admin_refund?: boolean;
  services: BookingService[];
  refund: Refund | null;
  created_at: string;
  confirmed_at: string | null;
  started_at: string | null;
  completed_at: string | null;
  rescheduled_at: string | null;
  cancelled_at: string | null;
  cancellation_reason: string | null;
  can_cancel: boolean;
  can_reschedule: boolean;
  can_refund: boolean;
  paid_amount: number;
  overtime_amount?: number;
  overtime_paid?: boolean;
}
export interface SharedProps {
  auth: { user: User | null; admin: boolean };
  flash: string | null;
  services: Service[];
  [key: string]: unknown;
}
export const money = (value: number) =>
  new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 0,
  }).format(value);

export interface SavedCard {
  holder: string;
  brand: string;
  last4: string;
  expiry: string;
  billing_line1: string;
  billing_city: string;
  billing_province: string;
  billing_postal: string;
  billing_country: string;
}

export interface MapMark {
  lat: number;
  lng: number;
  title: string;
  detail?: string;
  href?: string;
}

export interface ChatMessage {
  id: number;
  sender: 'user' | 'bot' | 'staff';
  body: string;
  created_at: string;
  attachment?: { url: string; name: string; image: boolean } | null;
}
export interface ChatThread {
  id: number;
  user_id: number;
  mode: 'bot' | 'human';
  staff_unread: number | boolean;
  last_message_at: string;
  first_name: string;
  last_name: string;
  email: string;
  phone: string;
  preview: string;
}

export interface PaymentRow {
  id: number;
  booking_id: number;
  payment_method: string;
  payment_status: string;
  amount: number;
  extra_amount: number;
  extra_paid_at: string | null;
  payment_date: string | null;
  gcash_reference: string | null;
  card_brand: string | null;
  card_last4: string | null;
  created_at: string;
  visit_status: string;
  date: string;
  payment_receipt: boolean;
  first_name: string;
  last_name: string;
  email: string;
}
