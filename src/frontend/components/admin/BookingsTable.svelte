<script lang="ts">
  import { Link, router } from '@inertiajs/svelte';
  import { money, type Booking } from '../../types';
  import {
    clientName,
    dayLabel,
    norm,
    slotOf,
    STATUSES,
    statusLabel,
    timeLabel,
  } from '../../admin';
  import StatusChip from './StatusChip.svelte';

  let { bookings }: { bookings: Booking[] } = $props();
  let query = $state('');
  let filter = $state('all');
  let sort = $state<'date' | 'total' | 'client'>('date');
  let page = $state(0);
  const size = 12;
  const counts = $derived(
    Object.fromEntries(
      STATUSES.map((s) => [
        s,
        bookings.filter((b) => norm(b.status) === s).length,
      ]),
    ),
  );
  const rows = $derived(
    bookings
      .filter((b) => filter === 'all' || norm(b.status) === filter)
      .filter((b) => {
        const q = query.trim().toLowerCase();
        return (
          !q ||
          `${b.id} ${clientName(b)} ${b.email} ${b.services.map((s) => s.name).join(' ')} ${b.visit_address ?? ''}`
            .toLowerCase()
            .includes(q)
        );
      })
      .sort((a, b) =>
        sort === 'total'
          ? b.total_price - a.total_price
          : sort === 'client'
            ? clientName(a).localeCompare(clientName(b))
            : (b.date + b.time).localeCompare(a.date + a.time),
      ),
  );
  const pages = $derived(Math.max(1, Math.ceil(rows.length / size)));
  const shown = $derived(rows.slice(page * size, page * size + size));
  $effect(() => {
    query;
    filter;
    sort;
    page = 0;
  });
  function confirmVisit(b: Booking) {
    router.patch(
      `/admin/bookings/${b.id}`,
      { status: 'Confirmed', payment_status: b.payment_status },
      { preserveScroll: true },
    );
  }
</script>

<div class="toolbar">
  <div class="field search">
    <label for="booking-search">Search</label>
    <input
      id="booking-search"
      type="search"
      placeholder="Name, email, service, address or #"
      bind:value={query}
    />
  </div>
  <div class="field sorter">
    <label for="booking-sort">Sort by</label>
    <select id="booking-sort" bind:value={sort}
      ><option value="date">Visit date</option><option value="total"
        >Total</option
      ><option value="client">Client</option></select
    >
  </div>
</div>
<div class="seg wrap" role="group" aria-label="Filter by status">
  <button
    type="button"
    aria-pressed={filter === 'all'}
    onclick={() => (filter = 'all')}
    >All <small>{bookings.length}</small></button
  >
  {#each STATUSES as status}<button
      type="button"
      aria-pressed={filter === status}
      onclick={() => (filter = status)}
      >{statusLabel(status)} <small>{counts[status]}</small></button
    >{/each}
</div>
<div class="table-wrap">
  <table class="data">
    <caption class="sr-only">Bookings</caption>
    <thead
      ><tr
        ><th scope="col">Visit</th><th scope="col">Client</th><th scope="col"
          >When</th
        ><th scope="col">Services</th><th scope="col" class="num">Total</th><th
          scope="col">Payment</th
        ><th scope="col">Status</th><th scope="col"
          ><span class="sr-only">Actions</span></th
        ></tr
      ></thead
    >
    <tbody>
      {#each shown as b (b.id)}
        <tr>
          <td><Link href={`/admin/bookings/${b.id}`}>#{b.id}</Link></td>
          <td><strong>{clientName(b)}</strong><small>{b.email}</small></td>
          <td
            >{dayLabel(b.date, {
              month: 'short',
              day: 'numeric',
              year: 'numeric',
            })}<small>{timeLabel(slotOf(b))}</small></td
          >
          <td class="wrap-cell">{b.services.map((s) => s.name).join(', ')}</td>
          <td class="num">{money(b.total_price)}</td>
          <td
            >{b.payment_method}<small
              class={`pay pay-${b.payment_status.toLowerCase()}`}
              >{b.payment_status}{b.refund &&
              !['Refunded', 'Rejected', 'Cancelled'].includes(b.refund.status)
                ? ' · refund ' + b.refund.status.toLowerCase()
                : ''}</small
            ></td
          >
          <td><StatusChip status={b.status} /></td>
          <td class="row-end">
            {#if norm(b.status) === 'Pending Confirmation'}<button
                class="quiet-button"
                type="button"
                onclick={() => confirmVisit(b)}
                aria-label={`Confirm visit ${b.id}`}>Confirm</button
              >{/if}
            <Link
              class="quiet-button"
              href={`/admin/bookings/${b.id}`}
              aria-label={`View visit ${b.id}`}>View</Link
            >
          </td>
        </tr>
      {:else}<tr><td colspan="8" class="empty">No bookings match.</td></tr
        >{/each}
    </tbody>
  </table>
</div>
{#if pages > 1}
  <nav class="pager" aria-label="Booking pages">
    <button
      class="quiet-button"
      type="button"
      disabled={page === 0}
      onclick={() => page--}>Previous</button
    >
    <span>Page {page + 1} of {pages}</span>
    <button
      class="quiet-button"
      type="button"
      disabled={page >= pages - 1}
      onclick={() => page++}>Next</button
    >
  </nav>
{/if}
