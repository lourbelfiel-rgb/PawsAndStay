export type CardBrand =
  | 'Visa'
  | 'Mastercard'
  | 'American Express'
  | 'Discover'
  | 'JCB';
export const cardBrands: { name: CardBrand; file: string }[] = [
  { name: 'Visa', file: 'visa' },
  { name: 'Mastercard', file: 'mastercard' },
  { name: 'American Express', file: 'amex' },
  { name: 'Discover', file: 'discover' },
  { name: 'JCB', file: 'jcb' },
];
export const digits = (value: string) => value.replace(/\D/g, '');
export function detectBrand(number: string): CardBrand | null {
  const n = digits(number);
  if (/^4/.test(n)) return 'Visa';
  if (/^(5[1-5]|2(2[2-9][1-9]|2[3-9]|[3-6]|7[01]|720))/.test(n))
    return 'Mastercard';
  if (/^3[47]/.test(n)) return 'American Express';
  if (/^(6011|65|64[4-9])/.test(n)) return 'Discover';
  if (/^35(2[89]|[3-8])/.test(n)) return 'JCB';
  return null;
}
export const cardLength = (brand: CardBrand | null) =>
  brand === 'American Express' ? 15 : 16;
export function formatNumber(value: string) {
  const brand = detectBrand(value);
  const n = digits(value).slice(0, cardLength(brand));
  if (brand === 'American Express')
    return [n.slice(0, 4), n.slice(4, 10), n.slice(10)]
      .filter(Boolean)
      .join(' ');
  return n.replace(/(.{4})(?=.)/g, '$1 ');
}
export function formatExpiry(value: string, previous = '') {
  let n = digits(value).slice(0, 4);
  if (n.length === 1 && Number(n) > 1) n = `0${n}`;
  if (n.length >= 2 && Number(n.slice(0, 2)) > 12) n = `12${n.slice(2)}`;
  if (n.length === 2 && previous.length > value.length) return n;
  return n.length > 2 ? `${n.slice(0, 2)} / ${n.slice(2)}` : n;
}
export function luhn(number: string) {
  const n = digits(number);
  let sum = 0;
  for (let i = 0; i < n.length; i++) {
    let d = Number(n[n.length - 1 - i]);
    if (i % 2) {
      d *= 2;
      if (d > 9) d -= 9;
    }
    sum += d;
  }
  return n.length > 0 && sum % 10 === 0;
}
export function expiryError(value: string, now = new Date()) {
  const n = digits(value);
  if (n.length < 4) return 'Enter the expiry as MM / YY.';
  const month = Number(n.slice(0, 2));
  const year = 2000 + Number(n.slice(2));
  if (month < 1 || month > 12) return 'Enter a valid month.';
  if (
    year < now.getFullYear() ||
    (year === now.getFullYear() && month < now.getMonth() + 1)
  )
    return 'This card has expired.';
  if (year > now.getFullYear() + 20) return 'Check the expiry year.';
  return '';
}
export function numberError(value: string) {
  const brand = detectBrand(value);
  if (digits(value).length < cardLength(brand))
    return 'Enter the full card number.';
  if (!luhn(value)) return 'This card number isn’t valid. Check for typos.';
  if (!brand)
    return 'We accept Visa, Mastercard, American Express, Discover and JCB.';
  return '';
}
export const cvcError = (value: string, brand: CardBrand | null) =>
  digits(value).length === (brand === 'American Express' ? 4 : 3)
    ? ''
    : `Enter the ${brand === 'American Express' ? 4 : 3}-digit code.`;
