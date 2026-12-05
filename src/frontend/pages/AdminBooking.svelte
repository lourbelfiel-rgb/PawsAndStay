<script lang="ts">
  import { Link, router } from '@inertiajs/svelte';
  import { money, type Booking, type Refund } from '../types';
  import {
    clientName,
    dayLabel,
    isPaid,
    slotOf,
    timeLabel,
    when,
  } from '../admin';
  import StatusChip from '../components/admin/StatusChip.svelte';
  import RefundStart from '../components/admin/RefundStart.svelte';
  import BookingEditor from '../components/BookingEditor.svelte';
  import RefundEditor from '../components/RefundEditor.svelte';
  import VisitMap from '../components/VisitMap.svelte';

  type Payment = {
    payment_method: string;
    payment_status: string;
    amount: number;
    payment_date: string | null;
    gcash_reference: string | null;
    card_brand: string | null;
    card_last4: string | null;
    billing_address: string | null;
    extra_amount: number;
    extra_paid_at: string | null;
  };
  let {
    booking,
    payment,
    refunds,
    clientVisits,
    clientSpent,
  }: {
    booking: Booking;
    payment: Payment | null;
    refunds: Refund[];
    clientVisits: number;
    clientSpent: number;
  } = $props();

  const hasPin = $derived(
    booking.latitude != null && booking.longitude != null,
  );
  const marks = $derived(
    hasPin
      ? [
          {
            lat: Number(booking.latitude),
            lng: Number(booking.longitude),
            title: clientName(booking),
            detail: booking.visit_address,
          },
        ]
      : [],
  );
  const events = $derived(
    [
      { at: booking.created_at, text: 'Visit requested' },
      {
        at: payment?.payment_date,
        text: `Payment received via ${payment?.payment_method}`,
      },
      { at: booking.confirmed_at, text: 'Confirmed by staff' },
      { at: booking.rescheduled_at, text: 'Rescheduled by client' },
      { at: booking.started_at, text: 'Work started' },
      { at: booking.completed_at, text: 'Visit completed' },
      {
        at: payment?.extra_paid_at,
        text: `Overtime collected: ${money(payment?.extra_amount ?? 0)}`,
      },
      {
        at: booking.cancelled_at,
        text: `Cancelled${booking.cancellation_reason ? `: ${booking.cancellation_reason}` : ''}`,
      },
      ...refunds.flatMap((r) => [
        {
          at: r.requested_at,
          text: `Refund ${r.initiated_by === 'admin' ? 'started by staff' : 'requested by client'}: ${money(r.refund_amount)}`,
        },
        { at: r.processed_at, text: 'Refund processing' },
        { at: r.refunded_at, text: 'Refund sent' },
      ]),
    ]
      .filter((e): e is { at: string; text: string } => !!e.at)
      .sort((a, b) => a.at.localeCompare(b.at)),
  );
  const activeRefund = $derived(
    refunds.find((r) =>
      ['Pending', 'Accepted', 'Processing'].includes(r.status),
    ),
  );
  const total = $derived(
    booking.services.reduce((sum, s) => sum + s.service_price, 0),
  );
</script>

<svelte:head
  ><title>Visit #{booking.id} | Administration | Paws &amp; Stay</title
  ></svelte:head
>
<div class="adm adm-detail">
  <section class="adm-main">
    <Link class="back-link" href="/admin#bookings">‹ All bookings</Link>
    <header class="adm-head detail-head">
      <div>
        <h1>Visit #{booking.id}</h1>
        <p>
          {clientName(booking)} · {dayLabel(booking.date, {
            weekday: 'long',
            month: 'long',
            day: 'numeric',
            year: 'numeric',
          })} at {timeLabel(slotOf(booking))}
        </p>
      </div>
      <div class="chips">
        <StatusChip status={booking.status} /><span
          class={`chip chip-pay-${booking.payment_status.toLowerCase()}`}
          >{booking.payment_status}</span
        >
      </div>
    </header>

    <div class="detail-grid">
      <div class="detail-col">
        <section class="panel" aria-labelledby="svc-h">
          <header class="panel-head">
            <h2 id="svc-h">Services</h2>
            <strong>{money(booking.total_price)}</strong>
          </header>
          <ul class="svc-list">
            {#each booking.services as s (s.id)}
              <li>
                <img src={s.art} alt="" width="56" height="56" loading="lazy" />
                <div>
                  <strong>{s.name}</strong><span class="muted"
                    >{s.status}{s.completed_at
                      ? ` · done ${when(s.completed_at)}`
                      : s.started_at
                        ? ` · started ${when(s.started_at)}`
                        : ''}{s.included_minutes
                      ? ` · includes ${s.included_minutes} min`
                      : ''}</span
                  >{#if s.overtime_amount}<span class="overtime-note"
                      >{s.overtime_minutes} min over · +{money(
                        s.overtime_amount,
                      )}</span
                    >{/if}
                </div>
                <b>{money(s.service_price)}</b>
              </li>
            {/each}
          </ul>
          {#if total !== booking.total_price}<p class="muted">
              Line items total {money(total)}.
            </p>{/if}
          {#if booking.notes}<div class="notes">
              <h3>Client notes</h3>
              <p>{booking.notes}</p>
            </div>{/if}
        </section>

        <section class="panel" aria-labelledby="loc-h">
          <header class="panel-head">
            <h2 id="loc-h">Location</h2>
            {#if hasPin}<span class="muted"
                >{Number(booking.latitude).toFixed(5)}, {Number(
                  booking.longitude,
                ).toFixed(5)}</span
              >{/if}
          </header>
          <p class="address">{booking.visit_address || 'No address saved.'}</p>
          {#if hasPin}<VisitMap
              {marks}
              height={320}
              label="Visit location map"
            />{:else}<p class="empty">
              This visit has no map pin. The client can add one from their saved
              address.
            </p>{/if}
        </section>

        <section class="panel" aria-labelledby="tl-h">
          <header class="panel-head"><h2 id="tl-h">Timeline</h2></header>
          <ol class="timeline">
            {#each events as e}<li>
                <time>{when(e.at)}</time><span>{e.text}</span>
              </li>{/each}
          </ol>
        </section>
      </div>

      <div class="detail-col">
        <section class="panel" aria-labelledby="client-h">
          <header class="panel-head"><h2 id="client-h">Client</h2></header>
          <p class="who"><strong>{clientName(booking)}</strong></p>
          <dl class="facts">
            <dt>Email</dt>
            <dd><a href={`mailto:${booking.email}`}>{booking.email}</a></dd>
            <dt>Phone</dt>
            <dd>
              {#if booking.phone}<a href={`tel:${booking.phone}`}
                  >{booking.phone}</a
                >{:else}—{/if}
            </dd>
            <dt>Visits</dt>
            <dd>{clientVisits}</dd>
            <dt>Total paid</dt>
            <dd>{money(clientSpent)}</dd>
          </dl>
        </section>

        <section class="panel" aria-labelledby="pay-h">
          <header class="panel-head"><h2 id="pay-h">Payment</h2></header>
          <dl class="facts">
            <dt>Method</dt>
            <dd>
              {booking.payment_method}{booking.card_label
                ? `, ${booking.card_label}`
                : ''}
            </dd>
            <dt>Status</dt>
            <dd>{booking.payment_status}</dd>
            <dt>Amount</dt>
            <dd>{money(payment?.amount ?? booking.total_price)}</dd>
            {#if payment?.extra_amount}<dt>Overtime</dt>
              <dd>
                {money(payment.extra_amount)}{payment.extra_paid_at
                  ? ` · collected ${when(payment.extra_paid_at)}`
                  : ' · due'}
              </dd>
              <dt>Total</dt>
              <dd>{money(payment.amount + payment.extra_amount)}</dd>{/if}
            {#if payment?.payment_date}<dt>Paid on</dt>
              <dd>{when(payment.payment_date)}</dd>{/if}
            {#if payment?.gcash_reference}<dt>Reference</dt>
              <dd>{payment.gcash_reference}</dd>{/if}
            {#if payment?.billing_address}<dt>Billing</dt>
              <dd>{payment.billing_address}</dd>{/if}
          </dl>
          {#if payment?.extra_amount && !payment.extra_paid_at}<button
              class="btn"
              type="button"
              onclick={() =>
                router.post(
                  `/admin/bookings/${booking.id}/overtime`,
                  {},
                  { preserveScroll: true },
                )}>Mark overtime collected</button
            >{/if}
          {#if booking.payment_receipt}<a
              class="quiet-button"
              href={`/bookings/${booking.id}/receipt`}>Download receipt</a
            >{/if}
        </section>

        <section class="panel" aria-labelledby="manage-h">
          <header class="panel-head">
            <h2 id="manage-h">Manage visit</h2>
          </header>
          <BookingEditor {booking} />
          {#if !isPaid(booking) && booking.payment_status !== 'Refunded' && !refunds.length}
            <button
              class="danger-button"
              type="button"
              onclick={() => {
                if (confirm('Permanently delete this unpaid booking?'))
                  router.delete(`/admin/bookings/${booking.id}`);
              }}>Delete unpaid booking</button
            >
          {/if}
        </section>

        <section class="panel" aria-labelledby="ref-h">
          <header class="panel-head"><h2 id="ref-h">Refunds</h2></header>
          {#if activeRefund}
            <RefundEditor refund={activeRefund} />
          {:else if booking.can_admin_refund}
            <RefundStart {booking} />
          {:else if !refunds.length}
            <p class="empty">
              {booking.payment_status === 'Refunded'
                ? 'Already refunded.'
                : 'Nothing has been paid for this visit, so there is nothing to refund.'}
            </p>
          {/if}
          {#if refunds.length}
            <ul class="refund-history">
              {#each refunds as r (r.id)}<li>
                  <span class={`chip chip-r-${r.status.toLowerCase()}`}
                    >{r.status}</span
                  ><strong>{money(r.refund_amount)}</strong><span class="muted"
                    >{r.initiated_by === 'admin' ? 'Staff' : 'Client'} · {when(
                      r.requested_at,
                    )}</span
                  >
                  <p>{r.reason}</p>
                  {#if r.admin_note}<p class="muted">
                      Staff note: {r.admin_note}
                    </p>{/if}
                </li>{/each}
            </ul>
          {/if}
        </section>
      </div>
    </div>
  </section>
</div>
