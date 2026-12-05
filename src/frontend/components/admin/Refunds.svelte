<script lang="ts">
  import { Link } from '@inertiajs/svelte';
  import { money, type Booking } from '../../types';
  import { clientName, openRefund, when } from '../../admin';
  import RefundEditor from '../RefundEditor.svelte';

  let { bookings }: { bookings: Booking[] } = $props();
  let filter = $state('open');
  const all = $derived(
    bookings
      .filter((b) => b.refund)
      .sort((a, b) =>
        b.refund!.requested_at.localeCompare(a.refund!.requested_at),
      ),
  );
  const rows = $derived(
    all.filter((b) =>
      filter === 'all'
        ? true
        : filter === 'open'
          ? openRefund(b)
          : !openRefund(b),
    ),
  );
  const open = $derived(all.filter(openRefund));
  const sent = $derived(all.filter((b) => b.refund!.status === 'Refunded'));
</script>

<div class="kpis kpis-3">
  <div class="kpi">
    <span class="kpi-label">Open refunds</span><strong class="kpi-value"
      >{open.length}</strong
    ><span class="kpi-note"
      >{money(open.reduce((s, b) => s + b.refund!.refund_amount, 0))} to send</span
    >
  </div>
  <div class="kpi">
    <span class="kpi-label">Refunded</span><strong class="kpi-value"
      >{money(sent.reduce((s, b) => s + b.refund!.refund_amount, 0))}</strong
    ><span class="kpi-note">{sent.length} sent</span>
  </div>
  <div class="kpi">
    <span class="kpi-label">Start a refund</span><strong
      class="kpi-value kpi-text">Open any paid visit</strong
    ><span class="kpi-note">Refund button is on the visit page</span>
  </div>
</div>
<div class="seg" role="group" aria-label="Filter refunds">
  {#each [['open', 'Open'], ['done', 'Closed'], ['all', 'All']] as [key, label]}<button
      type="button"
      aria-pressed={filter === key}
      onclick={() => (filter = key)}>{label}</button
    >{/each}
</div>
<div class="refund-list">
  {#each rows as b (`${b.id}-${b.refund!.status}`)}
    <details class="refund-item" open={openRefund(b)}>
      <summary>
        <span class={`chip chip-r-${b.refund!.status.toLowerCase()}`}
          >{b.refund!.status}</span
        >
        <strong>{money(b.refund!.refund_amount)}</strong>
        <span>{clientName(b)}</span>
        <span class="muted"
          >Visit #{b.id} · {b.refund!.initiated_by === 'admin'
            ? 'Started by staff'
            : 'Requested by client'} · {when(b.refund!.requested_at)}</span
        >
      </summary>
      <div class="refund-body">
        <RefundEditor refund={b.refund!} />
        <Link class="quiet-button" href={`/admin/bookings/${b.id}`}
          >Open visit</Link
        >
      </div>
    </details>
  {:else}<p class="empty">
      {filter === 'open' ? 'No open refunds.' : 'No refunds here yet.'}
    </p>{/each}
</div>
