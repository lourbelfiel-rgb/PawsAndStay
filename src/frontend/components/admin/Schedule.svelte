<script lang="ts">
  import { Link } from '@inertiajs/svelte';
  import type { Booking } from '../../types';
  import {
    addDays,
    clientName,
    dayLabel,
    isLive,
    norm,
    slotOf,
    SLOTS,
    startOfWeek,
    statusKey,
    timeLabel,
  } from '../../admin';
  import StatusChip from './StatusChip.svelte';

  let { bookings, today }: { bookings: Booking[]; today: string } = $props();
  let picked = $state<string | null>(null);
  let monthPick = $state<string | null>(null);
  const selected = $derived(picked ?? today);
  const cursor = $derived(monthPick ?? selected.slice(0, 7));
  const live = $derived(bookings.filter((b) => norm(b.status) !== 'Cancelled'));
  const byDate = $derived.by(() => {
    const map = new Map<string, Booking[]>();
    for (const b of live) map.set(b.date, [...(map.get(b.date) ?? []), b]);
    for (const list of map.values())
      list.sort((a, b) => a.time.localeCompare(b.time));
    return map;
  });
  const first = $derived(`${cursor}-01`);
  const gridStart = $derived(startOfWeek(first));
  const cells = $derived(
    Array.from({ length: 42 }, (_, i) => addDays(gridStart, i)),
  );
  const rowsNeeded = $derived(
    Math.ceil(
      (((new Date(`${first}T00:00:00Z`).getUTCDay() + 6) % 7) +
        new Date(
          Date.UTC(Number(cursor.slice(0, 4)), Number(cursor.slice(5)), 0),
        ).getUTCDate()) /
        7,
    ),
  );
  const weekStart = $derived(startOfWeek(selected));
  const week = $derived(
    Array.from({ length: 7 }, (_, i) => addDays(weekStart, i)),
  );
  const agenda = $derived(byDate.get(selected) ?? []);
  const nowSlot = $derived(
    new Date().toLocaleTimeString('en-GB', {
      timeZone: 'Asia/Manila',
      hour: '2-digit',
      minute: '2-digit',
    }),
  );

  function shiftMonth(by: number) {
    const [y, m] = cursor.split('-').map(Number);
    const d = new Date(Date.UTC(y, m - 1 + by, 1));
    monthPick = d.toISOString().slice(0, 7);
  }
  function shiftWeek(days: number) {
    picked = addDays(selected, days);
    monthPick = null;
  }
  function pick(date: string) {
    picked = date;
    monthPick = null;
  }
  const monthName = $derived(
    dayLabel(first, { month: 'long', year: 'numeric' }),
  );
</script>

<div class="sched-top">
  <section class="panel cal" aria-labelledby="cal-h">
    <header class="panel-head">
      <h2 id="cal-h">{monthName}</h2>
      <div class="seg" role="group" aria-label="Month navigation">
        <button
          type="button"
          onclick={() => shiftMonth(-1)}
          aria-label="Previous month">‹</button
        >
        <button type="button" onclick={() => pick(today)}>Today</button>
        <button
          type="button"
          onclick={() => shiftMonth(1)}
          aria-label="Next month">›</button
        >
      </div>
    </header>
    <div class="cal-grid" role="grid" aria-labelledby="cal-h">
      {#each ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as d}<span
          class="cal-dow"
          role="columnheader">{d}</span
        >{/each}
      {#each cells.slice(0, rowsNeeded * 7) as date (date)}
        {@const list = byDate.get(date) ?? []}
        <button
          type="button"
          role="gridcell"
          class="cal-day"
          class:other={date.slice(0, 7) !== cursor}
          class:is-today={date === today}
          class:is-selected={date === selected}
          aria-selected={date === selected}
          aria-label={`${dayLabel(date, { weekday: 'long', month: 'long', day: 'numeric' })}, ${list.length} visits`}
          onclick={() => pick(date)}
        >
          <span class="cal-num">{Number(date.slice(8))}</span>
          {#if list.length}
            <span class="cal-dots" aria-hidden="true"
              >{#each list.slice(0, 4) as b (b.id)}<i
                  class={`dot chip-${statusKey(b.status)}`}
                ></i>{/each}{#if list.length > 4}<small
                  >+{list.length - 4}</small
                >{/if}</span
            >
          {/if}
        </button>
      {/each}
    </div>
  </section>

  <section class="panel" aria-labelledby="day-h">
    <header class="panel-head">
      <h2 id="day-h">
        {dayLabel(selected, { weekday: 'long', month: 'long', day: 'numeric' })}
      </h2>
      <span class="muted"
        >{agenda.length} {agenda.length === 1 ? 'visit' : 'visits'}</span
      >
    </header>
    <ul class="agenda">
      {#each agenda as b (b.id)}
        <li>
          <time>{timeLabel(slotOf(b))}</time>
          <div>
            <Link href={`/admin/bookings/${b.id}`}>{clientName(b)}</Link><span
              >{b.services.map((s) => s.name).join(', ')}</span
            >{#if b.visit_address}<span class="muted">{b.visit_address}</span
              >{/if}
          </div>
          <StatusChip status={b.status} />
        </li>
      {:else}<li class="empty">Nothing booked. Every slot is open.</li>{/each}
    </ul>
  </section>
</div>

<section class="panel" aria-labelledby="sheet-h">
  <header class="panel-head">
    <h2 id="sheet-h">Time schedule</h2>
    <div class="seg" role="group" aria-label="Week navigation">
      <button
        type="button"
        onclick={() => shiftWeek(-7)}
        aria-label="Previous week">‹</button
      >
      <button type="button" onclick={() => pick(today)}>This week</button>
      <button type="button" onclick={() => shiftWeek(7)} aria-label="Next week"
        >›</button
      >
    </div>
  </header>
  <p class="muted note">
    {dayLabel(week[0])} to {dayLabel(week[6], {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
    })}. Each visit holds its start time; durations are not tracked.
  </p>
  <div
    class="sheet-scroll"
    role="region"
    aria-label="Weekly time schedule, scrolls sideways"
  >
    <table class="sheet">
      <thead>
        <tr>
          <th scope="col" class="sheet-day">Day</th>
          {#each SLOTS as slot}<th scope="col" class:hour={slot.endsWith(':00')}
              >{slot.endsWith(':00')
                ? timeLabel(slot).replace(':00 ', ' ')
                : ''}<span class="sr-only">{timeLabel(slot)}</span></th
            >{/each}
        </tr>
      </thead>
      <tbody>
        {#each week as date (date)}
          {@const list = byDate.get(date) ?? []}
          <tr
            class:is-today={date === today}
            class:is-selected={date === selected}
          >
            <th scope="row" class="sheet-day"
              ><button type="button" onclick={() => pick(date)}
                >{dayLabel(date, { weekday: 'short', day: 'numeric' })}</button
              ><small
                >{list.length} {list.length === 1 ? 'visit' : 'visits'}</small
              ></th
            >
            {#each SLOTS as slot}
              {@const b = list.find((x) => slotOf(x) === slot)}
              <td
                class:past={date < today || (date === today && slot < nowSlot)}
                class:hour={slot.endsWith(':00')}
              >
                {#if b}<Link
                    href={`/admin/bookings/${b.id}`}
                    class={`slot chip-${statusKey(b.status)}`}
                    title={`${timeLabel(slot)} · ${clientName(b)} · ${b.services.map((s) => s.name).join(', ')}`}
                    ><span>{b.first_name}</span></Link
                  >{/if}
              </td>
            {/each}
          </tr>
        {/each}
      </tbody>
    </table>
  </div>
</section>
