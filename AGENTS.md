# Design rule: say less

This is an explicit user preference for Paws & Stay and applies to future UI changes.

- Default to a heading, useful content, and one primary action. Let photography and spacing carry the mood.
- Delete decorative subtext, slogans on photos, redundant section kickers, repeated location/brand lines, and instructions already obvious from the control.
- Prefer concise labels such as Book, Details, Search, and Services. Use a familiar SVG icon only when its meaning is clear; give icon-only controls an accessible name and keyboard focus.
- Put explanations on the relevant detail page or reveal them when needed. Catalog cards need a photo, service name, price, and actions, not marketing paragraphs.
- Keep information needed for a decision or safe task completion: prices, inclusions, preparation notes, required form labels, validation, and meaningful empty/error states.
- Preserve existing full-screen sections, sticky care tabs, Lenis behavior, responsive layout, and reduced-motion support.
- Before adding copy, ask whether it enables a choice or action. If it only decorates or repeats, omit it.

Design reference: Impeccable Distill — https://github.com/pbakaus/impeccable/blob/main/.agent/skills/impeccable/reference/distill.md

## Signup data

Do not collect a home address during signup. Addresses are managed in Profile and collected during checkout. Preserve existing addresses and snapshot the chosen address on each booking.

## Billing and maps

Use OpenStreetMap with Leaflet for address pins. Payments are simulated for this demo: wallets and cards show a short fake approval and the payment is recorded as Paid. Card numbers are formatted and validated in the browser (Luhn, expiry, CVC) and only the brand and last four digits plus the billing address are sent or stored. Never send or store the full number, expiry or CVC.

## Visit workflow

Progress comes from staff updates per service, never from an elapsed-time animation. A multi-service visit completes only when all services complete. Cancellation and rescheduling affect the whole visit and are available before work starts. Paid cancellation must preserve its payment history and refund eligibility; refund amounts come from payment records. Refunds are staff-reviewed, manually sent, then recorded. Never mark money refunded merely because a request was submitted, and never reset paid records to Pending or Cancelled. Different service schedules use separate bookings.

## Tunnel origin

The tunnel may omit or misreport HTTPS forwarding headers. UsePublicOrigin normalizes scheme/port only for loopback requests matching the configured HTTPS APP_URL. Do not add HTTPS self-redirects based on missing forwarding metadata or trust all proxies. Keep local HTTP working and cover public guest/auth redirects with TunnelOriginTest.
