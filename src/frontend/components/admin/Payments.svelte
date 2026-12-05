<script lang="ts">
  import { Link } from '@inertiajs/svelte';
  import { money, type PaymentRow } from '../../types';
  import { dayLabel, when } from '../../admin';

  let { payments }: { payments: PaymentRow[] } = $props();
  let filter = $state('all');
  let search = $state('');
  const received = (p: PaymentRow) =>
    ['Paid', 'Confirmed'].includes(p.payment_status);
  const owed = (p: PaymentRow) => (p.extra_paid_at ? 0 : p.extra_amount);
  const rows = $derived(
    payments.filter(
      (p) =>
        (filter === 'all' ||
          (filter === 'overtime' ? owed(p) > 0 : p.payment_status === filter)) &&
        `${p.first_name} ${p.last_name} ${p.email} ${p.booking_id} ${p.gcash_reference ?? ''}`
          .toLowerCase()
          .includes(search.trim().toLowerCase()),
    ),
  );
  const collected = $derived(
    payments
      .filter(received)
      .reduce((sum, p) => sum + p.amount + (p.extra_paid_at ? p.extra_amount : 0), 0),
  );
  const pending = $derived(
    payments
      .filter((p) => p.payment_status === 'Pending')
      .reduce((sum, p) => sum + p.amount, 0),
  );
  const refunded = $derived(
    payments
      .filter((p) => p.payment_status === 'Refunded')
      .reduce((sum, p) => sum + p.amount, 0),
  );
  const overtime = $derived(payments.reduce((sum, p) => sum + owed(p), 0));
  const method = (p: PaymentRow) =>
    p.card_brand ? `${p.card_brand} ending ${p.card_last4}` : p.payment_method;
</script>

<div class="kpis kpis-4">
  <div class="kpi">
    <span class="kpi-label">Collected</span><strong class="kpi-value"
      >{money(collected)}</strong
    >
  </div>
  <div class="kpi">
    <span class="kpi-label">Awaiting payment</span><strong class="kpi-value"
      >{money(pending)}</strong
    >
  </div>
  <div class="kpi">
    <span class="kpi-label">Overtime to collect</span><strong class="kpi-value"
      >{money(overtime)}</strong
    >
  </div>
  <div class="kpi">
    <span class="kpi-label">Refunded</span><strong class="kpi-value"
      >{money(refunded)}</strong
    >
  </div>
</div>
<div class="pay-tools">
  <div class="seg" role="group" aria-label="Filter payments">
    {#each [['all', 'All'], ['Paid', 'Paid'], ['Pending', 'Pending'], ['overtime', 'Overtime due'], ['Refunded', 'Refunded']] as [key, label]}<button
        type="button"
        aria-pressed={filter === key}
        onclick={() => (filter = key)}>{label}</button
      >{/each}
  </div>
  <label class="sr-only" for="pay-search">Search payments</label>
  <input
    id="pay-search"
    type="search"
    placeholder="Search client, visit or reference"
    bind:value={search}
  />
</div>
<div class="table-wrap">
  <table class="data">
    <caption class="sr-only">Payments</caption>
    <thead
      ><tr
        ><th scope="col">Visit</th><th scope="col">Client</th><th scope="col"
          >Method</th
        ><th scope="col">Status</th><th scope="col" class="num">Amount</th><th
          scope="col"
          class="num">Overtime</th
        ><th scope="col">Paid on</th><th scope="col"
          ><span class="sr-only">Receipt</span></th
        ></tr
      ></thead
    >
    <tbody>
      {#each rows as p (p.id)}
        <tr>
          <td
            ><Link href={`/admin/bookings/${p.booking_id}`}
              >#{p.booking_id}</Link
            ><small>{dayLabel(p.date)}</small></td
          >
          <td>{p.first_name} {p.last_name}<small>{p.email}</small></td>
          <td
            >{method(p)}{#if p.gcash_reference}<small
                >Ref {p.gcash_reference}</small
              >{/if}</td
          >
          <td
            ><span class={`chip chip-pay-${p.payment_status.toLowerCase()}`}
              >{p.payment_status}</span
            ></td
          >
          <td class="num">{money(p.amount)}</td>
          <td class="num"
            >{#if p.extra_amount}{money(p.extra_amount)}<small
                >{p.extra_paid_at ? 'Collected' : 'Due'}</small
              >{:else}—{/if}</td
          >
          <td>{p.payment_date ? when(p.payment_date) : '—'}</td>
          <td class="row-end"
            >{#if p.payment_receipt}<a
                class="quiet-button"
                href={`/bookings/${p.booking_id}/receipt`}>Receipt</a
              >{/if}</td
          >
        </tr>
      {:else}
        <tr><td colspan="8" class="empty">No payments match.</td></tr>
      {/each}
    </tbody>
  </table>
</div>
