<script lang="ts">
  import { money, type Booking } from '../../types';
  import {
    addDays,
    clientName,
    dayLabel,
    isLive,
    isPaid,
    norm,
    openRefund,
    salesByDay,
    slotOf,
    STATUSES,
    tally,
    timeLabel,
    when,
  } from '../../admin';
  import StatusChip from './StatusChip.svelte';
  import VisitMap from '../VisitMap.svelte';
  import { Link } from '@inertiajs/svelte';

  let {
    bookings,
    today,
    clients,
    logins,
    go,
  }: {
    bookings: Booking[];
    today: string;
    clients: number;
    logins: { email: string; at: string }[];
    go: (view: string) => void;
  } = $props();

  let range = $state(14);
  let hover = $state<number | null>(null);
  const month = $derived(today.slice(0, 7));
  const net = $derived(
    bookings.reduce((sum, b) => sum + (isPaid(b) ? b.paid_amount : 0), 0),
  );
  const refunded = $derived(
    bookings.reduce(
      (sum, b) =>
        sum + (b.refund?.status === 'Refunded' ? b.refund.refund_amount : 0),
      0,
    ),
  );
  const monthNet = $derived(
    bookings.reduce(
      (sum, b) =>
        sum +
        (isPaid(b) && b.created_at.slice(0, 7) === month ? b.paid_amount : 0),
      0,
    ),
  );
  const expected = $derived(
    bookings
      .filter((b) => isLive(b) && !isPaid(b))
      .reduce((sum, b) => sum + b.total_price, 0),
  );
  const awaiting = $derived(
    bookings.filter((b) => norm(b.status) === 'Pending Confirmation'),
  );
  const refundsOpen = $derived(bookings.filter(openRefund));
  const series = $derived(salesByDay(bookings, today, range));
  const peak = $derived(Math.max(1, ...series.map((d) => d.value)));
  const rangeTotal = $derived(series.reduce((sum, d) => sum + d.value, 0));
  const statusCounts = $derived(tally(bookings, (b) => norm(b.status)));
  const todays = $derived(
    bookings
      .filter((b) => b.date === today && norm(b.status) !== 'Cancelled')
      .sort((a, b) => a.time.localeCompare(b.time)),
  );
  const upcoming = $derived(
    bookings
      .filter((b) => isLive(b) && b.date >= today)
      .sort((a, b) => (a.date + a.time).localeCompare(b.date + b.time)),
  );
  const marks = $derived(
    upcoming
      .filter((b) => b.latitude != null && b.longitude != null)
      .slice(0, 60)
      .map((b) => ({
        lat: Number(b.latitude),
        lng: Number(b.longitude),
        title: `#${b.id} ${clientName(b)}`,
        detail: `${dayLabel(b.date)} ${timeLabel(slotOf(b))}`,
        href: `/admin/bookings/${b.id}`,
      })),
  );
  const topServices = $derived(
    (() => {
      const map = new Map<string, { count: number; revenue: number }>();
      for (const b of bookings)
        if (norm(b.status) !== 'Cancelled')
          for (const s of b.services) {
            const row = map.get(s.name) ?? { count: 0, revenue: 0 };
            row.count++;
            row.revenue += s.service_price;
            map.set(s.name, row);
          }
      return [...map.entries()]
        .sort((a, b) => b[1].count - a[1].count)
        .slice(0, 6);
    })(),
  );
  const methods = $derived(
    tally(
      bookings.filter((b) => norm(b.status) !== 'Cancelled'),
      (b) => b.payment_method,
    ),
  );
  const week = $derived(
    Array.from({ length: 7 }, (_, i) => {
      const date = addDays(today, i);
      return {
        date,
        count: bookings.filter((b) => b.date === date && isLive(b)).length,
      };
    }),
  );
  const weekPeak = $derived(Math.max(1, ...week.map((d) => d.count)));
</script>

<div class="kpis">
  <div class="kpi">
    <span class="kpi-label">Net sales</span>
    <strong class="kpi-value">{money(net)}</strong>
    <span class="kpi-note">{money(monthNet)} this month</span>
  </div>
  <div class="kpi">
    <span class="kpi-label">Still to collect</span>
    <strong class="kpi-value">{money(expected)}</strong>
    <span class="kpi-note">cash on upcoming visits</span>
  </div>
  <button class="kpi kpi-action" type="button" onclick={() => go('bookings')}>
    <span class="kpi-label">Awaiting confirmation</span>
    <strong class="kpi-value">{awaiting.length}</strong>
    <span class="kpi-note"
      >{awaiting.length ? 'Review now' : 'All caught up'}</span
    >
  </button>
  <button class="kpi kpi-action" type="button" onclick={() => go('refunds')}>
    <span class="kpi-label">Open refunds</span>
    <strong class="kpi-value">{refundsOpen.length}</strong>
    <span class="kpi-note"
      >{money(refundsOpen.reduce((sum, b) => sum + b.refund!.refund_amount, 0))} to
      send · {money(refunded)} sent</span
    >
  </button>
  <div class="kpi">
    <span class="kpi-label">Clients</span>
    <strong class="kpi-value">{clients}</strong>
    <span class="kpi-note">{bookings.length} visits booked</span>
  </div>
</div>

<div class="adm-grid">
  <section class="panel span-2" aria-labelledby="sales-h">
    <header class="panel-head">
      <h2 id="sales-h">Sales</h2>
      <div class="seg" role="group" aria-label="Sales range">
        {#each [7, 14, 30] as days}<button
            type="button"
            aria-pressed={range === days}
            onclick={() => (range = days)}>{days} days</button
          >{/each}
      </div>
    </header>
    <p class="readout" aria-live="polite">
      {#if hover !== null}<strong
          >{dayLabel(series[hover].date, {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
          })}</strong
        >
        {money(series[hover].value)}{:else}<strong>{money(rangeTotal)}</strong>
        over {range} days, by booking date{/if}
    </p>
    <div class="bars" style:--n={range}>
      {#each series as day, i (day.date)}
        <button
          type="button"
          class="bar-col"
          class:is-today={day.date === today}
          aria-label={`${dayLabel(day.date)}: ${money(day.value)}`}
          onmouseenter={() => (hover = i)}
          onmouseleave={() => (hover = null)}
          onfocus={() => (hover = i)}
          onblur={() => (hover = null)}
        >
          <span class="bar" style:height={`${(day.value / peak) * 100}%`}
          ></span>
          <span class="bar-x"
            >{range === 30 && i % 3
              ? ''
              : dayLabel(day.date, { day: 'numeric' })}</span
          >
        </button>
      {/each}
      <span class="bars-max">{money(peak)}</span>
    </div>
  </section>

  <section class="panel" aria-labelledby="status-h">
    <header class="panel-head"><h2 id="status-h">Visit status</h2></header>
    <div class="stack" role="img" aria-label="Visits by status">
      {#each STATUSES as status}{@const n =
          statusCounts.find(([s]) => s === status)?.[1] ?? 0}{#if n}<span
            class={`stack-part chip-${status.toLowerCase().replace(/\s+/g, '-')}`}
            style:flex-grow={n}
          ></span>{/if}{/each}
    </div>
    <ul class="legend">
      {#each STATUSES as status}<li>
          <StatusChip {status} /><span
            >{statusCounts.find(([s]) => s === status)?.[1] ?? 0}</span
          >
        </li>{/each}
    </ul>
  </section>

  <section class="panel" aria-labelledby="today-h">
    <header class="panel-head">
      <h2 id="today-h">Today</h2>
      <button class="link-button" type="button" onclick={() => go('schedule')}
        >Full schedule</button
      >
    </header>
    <ul class="agenda">
      {#each todays as b (b.id)}
        <li>
          <time>{timeLabel(slotOf(b))}</time>
          <div>
            <Link href={`/admin/bookings/${b.id}`}>{clientName(b)}</Link><span
              >{b.services.map((s) => s.name).join(', ')}</span
            >
          </div>
          <StatusChip status={b.status} />
        </li>
      {:else}<li class="empty">No visits today.</li>{/each}
    </ul>
  </section>

  <section class="panel span-2" aria-labelledby="map-h">
    <header class="panel-head">
      <h2 id="map-h">Upcoming visit locations</h2>
      <span class="muted">{marks.length} pinned</span>
    </header>
    {#if marks.length}<VisitMap
        {marks}
        height={340}
        label="Map of upcoming visits"
      />{:else}<p class="empty">No upcoming visits have a map pin.</p>{/if}
  </section>

  <section class="panel" aria-labelledby="week-h">
    <header class="panel-head"><h2 id="week-h">Next 7 days</h2></header>
    <ul class="week-list">
      {#each week as d (d.date)}
        <li>
          <span>{dayLabel(d.date, { weekday: 'short', day: 'numeric' })}</span>
          <span class="meter"
            ><span style:width={`${(d.count / weekPeak) * 100}%`}></span></span
          >
          <b>{d.count}</b>
        </li>
      {/each}
    </ul>
  </section>

  <section class="panel" aria-labelledby="svc-h">
    <header class="panel-head"><h2 id="svc-h">Top services</h2></header>
    <ul class="rank">
      {#each topServices as [name, row]}
        <li>
          <span>{name}</span><span class="meter"
            ><span
              style:width={`${(row.count / topServices[0][1].count) * 100}%`}
            ></span></span
          ><b>{row.count}</b><small>{money(row.revenue)}</small>
        </li>
      {:else}<li class="empty">No services booked yet.</li>{/each}
    </ul>
  </section>

  <section class="panel" aria-labelledby="pay-h">
    <header class="panel-head"><h2 id="pay-h">Payment methods</h2></header>
    <ul class="rank">
      {#each methods as [name, count]}
        <li>
          <span>{name}</span><span class="meter"
            ><span style:width={`${(count / methods[0][1]) * 100}%`}
            ></span></span
          ><b>{count}</b>
        </li>
      {:else}<li class="empty">No payments yet.</li>{/each}
    </ul>
  </section>

  <section class="panel" aria-labelledby="login-h">
    <header class="panel-head"><h2 id="login-h">Recent sign-ins</h2></header>
    <ul class="agenda">
      {#each logins.slice(0, 6) as login}<li>
          <div><span>{login.email}</span></div>
          <time class="muted">{when(login.at)}</time>
        </li>{:else}<li class="empty">No recent sign-ins.</li>{/each}
    </ul>
  </section>
</div>
