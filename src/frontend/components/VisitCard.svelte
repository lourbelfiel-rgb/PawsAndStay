<script lang="ts">
  import { Link } from '@inertiajs/svelte';
  import { money, type Booking } from '../types';
  import {
    visitDate,
    visitTime,
    visitStamp,
    visitLabel,
    type VisitAction,
  } from '../visits';
  let {
    booking,
    today,
    onmanage,
  }: {
    booking: Booking;
    today: string;
    onmanage: (booking: Booking, action: VisitAction) => void;
  } = $props();
  const stages = ['Requested', 'Confirmed', 'In progress', 'Completed'];
  const refundLabels: Record<string, string> = {
    Pending: 'Requested',
    Accepted: 'Approved',
    Processing: 'Processing',
    Refunded: 'Sent',
    Rejected: 'Declined',
    Cancelled: 'Cancelled',
  };
  const stage = $derived(
    booking.status === 'Completed'
      ? 3
      : booking.status === 'In progress'
        ? 2
        : booking.status === 'Confirmed'
          ? 1
          : 0,
  );
  const done = $derived(
    booking.services.filter((service) => service.status === 'Completed').length,
  );
  const timeline = $derived(
    [
      { label: 'Requested', time: booking.created_at },
      { label: 'Confirmed', time: booking.confirmed_at },
      { label: 'Rescheduled', time: booking.rescheduled_at },
      { label: 'Started', time: booking.started_at },
      { label: 'Completed', time: booking.completed_at },
      { label: 'Cancelled', time: booking.cancelled_at },
    ]
      .filter((item) => item.time)
      .sort((a, b) => a.time!.localeCompare(b.time!)),
  );
</script>

<article
  class="visit-card"
  id={`visit-${booking.id}`}
  tabindex="-1"
  aria-label={`Visit ${booking.id}`}
>
  <div class="visit-date" aria-hidden="true">
    <strong>{Number(booking.date.slice(8))}</strong><span
      >{visitDate(booking.date, { month: 'short' })}</span
    >
  </div>
  <div class="visit-body">
    <header class="visit-card-heading">
      <div>
        <h2>
          {visitDate(booking.date, {
            weekday: 'long',
            month: 'long',
            day: 'numeric',
            ...(booking.date.slice(0, 4) !== today.slice(0, 4)
              ? { year: 'numeric' }
              : {}),
          })}
          <span>{visitTime(booking.time)}</span>
        </h2>
        <span class="visit-reference"
          >Visit #{String(booking.id).padStart(4, '0')}</span
        >
      </div>
      <span
        class="visit-badge"
        class:in-progress={booking.status === 'In progress'}
        class:pending={visitLabel(booking.status) === 'Pending'}
        class:confirmed={booking.status === 'Confirmed'}
        class:finished={booking.status === 'Completed'}
        class:cancelled={booking.status === 'Cancelled'}
        >{visitLabel(booking.status)}</span
      >
    </header>
    {#if booking.can_reschedule && booking.date < today}<p
        class="schedule-passed"
      >
        Schedule passed. Choose a new time.
      </p>{/if}
    {#if booking.status !== 'Cancelled'}<ol
        class="visit-progress"
        aria-label="Visit progress"
      >
        {#each stages as label, index}<li
            class:done={index < stage || stage === 3}
            class:current={index === stage}
            aria-current={index === stage ? 'step' : undefined}
          >
            <span aria-hidden="true"
              >{index < stage || stage === 3 ? '✓' : index + 1}</span
            >{label}
          </li>{/each}
      </ol>{/if}
    <ul class="visit-services" aria-label="Booked services">
      {#each booking.services as service (service.id)}<li>
          <img src={service.art} alt="" loading="lazy" />
          <div>
            <h3>{service.name}</h3>
            <span
              class="service-stage"
              class:service-done={service.status === 'Completed'}
              >{service.status === 'Pending'
                ? 'Awaiting confirmation'
                : service.status}</span
            >
          </div>
          <strong>{money(service.service_price)}</strong>
        </li>{/each}
    </ul>
    {#if booking.status === 'In progress'}<p
        class="service-completion"
        role="status"
      >
        {done} of {booking.services.length} complete
      </p>{/if}
    <details class="visit-details">
      <summary>Details <span aria-hidden="true">＋</span></summary>
      <div>
        {#if booking.visit_address}<div class="visit-detail-row">
            <strong>Address</strong>
            <p>{booking.visit_address}</p>
          </div>{/if}
        {#if booking.notes}<div class="visit-detail-row">
            <strong>Notes</strong>
            <p>{booking.notes}</p>
          </div>{/if}
        {#if booking.cancellation_reason}<div class="visit-detail-row">
            <strong>Cancellation</strong>
            <p>{booking.cancellation_reason}</p>
          </div>{/if}
        <ol class="visit-timeline">
          {#each timeline as item}<li>
              <span>{item.label}</span><time>{visitStamp(item.time!)}</time>
            </li>{/each}
        </ol>
      </div>
    </details>
    {#if booking.refund}<section
        class="visit-refund"
        aria-label="Refund status"
      >
        <div>
          <strong
            >Refund {(
              refundLabels[booking.refund.status] ?? booking.refund.status
            ).toLowerCase()}</strong
          ><strong>{money(booking.refund.refund_amount)}</strong>
        </div>
        <ol class="refund-progress" aria-label="Refund progress">
          {#each ['Pending', 'Accepted', 'Processing', 'Refunded'] as label, index}<li
              class:reached={index <=
                ['Pending', 'Accepted', 'Processing', 'Refunded'].indexOf(
                  booking.refund.status,
                )}
            >
              {refundLabels[label]}
            </li>{/each}
        </ol>
        {#if booking.refund.admin_note}<p>
            {booking.refund.admin_note}
          </p>{/if}{#if booking.refund.refunded_at}<p>
            Sent {visitStamp(booking.refund.refunded_at)}
          </p>{/if}
      </section>{/if}
    <div class="visit-payment">
      <span
        >{booking.card_label ??
          (booking.payment_method === 'Cash'
            ? 'Cash on Delivery'
            : booking.payment_method)}
        <span>{booking.payment_status}</span></span
      ><strong>{money(booking.total_price)}</strong>
    </div>
    {#if booking.overtime_amount}<div class="visit-payment">
        <span
          >Overtime <span>{booking.overtime_paid ? 'Paid' : 'Due'}</span></span
        ><strong>{money(booking.overtime_amount)}</strong>
      </div>{/if}
    <footer class="visit-card-actions">
      {#if booking.can_reschedule}<button
          type="button"
          class="quiet-button"
          onclick={() => onmanage(booking, 'schedule')}>Reschedule</button
        >{/if}
      {#if booking.can_cancel}<button
          type="button"
          class="quiet-button visit-cancel"
          onclick={() => onmanage(booking, 'cancel')}>Cancel</button
        >{/if}
      {#if !booking.can_cancel && booking.can_refund}<button
          type="button"
          class="quiet-button"
          onclick={() => onmanage(booking, 'refund')}>Request refund</button
        >{/if}
      {#if booking.status !== 'Cancelled'}<a
          class="quiet-button"
          href={`/bookings/${booking.id}/calendar`}
          aria-label={`Add visit ${booking.id} to calendar`}
          ><svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            width="18"
            height="18"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            ><rect x="3" y="5" width="18" height="16" rx="2" /><path
              d="M7 2v6m10-6v6M3 11h18m-6 4v4m-2-2h4"
            /></svg
          >Calendar</a
        >{/if}
      {#if booking.payment_receipt}<a
          class="quiet-button"
          href={`/bookings/${booking.id}/receipt`}>Receipt</a
        >{/if}
      {#if ['Completed', 'Cancelled'].includes(booking.status)}<Link
          class="quiet-button"
          href={`/checkout?services=${booking.services.map((service) => service.service_id).join(',')}`}
          >Book again</Link
        >{/if}
    </footer>
  </div>
</article>
