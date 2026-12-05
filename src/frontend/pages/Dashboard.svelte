<script lang="ts">
  import { Link, router } from '@inertiajs/svelte';
  import { onMount, tick, untrack } from 'svelte';
  import { money, type Booking } from '../types';
  import {
    activeVisit,
    visitDate,
    visitTime,
    visitLabel,
    type VisitAction,
  } from '../visits';
  import VisitCard from '../components/VisitCard.svelte';
  import VisitActionDialog from '../components/VisitAction.svelte';

  let {
    bookings,
    today,
    serverNow,
  }: { bookings: Booking[]; today: string; serverNow: string } = $props();
  let tab = $state('Active');
  let query = $state('');
  let day = $state('');
  let month = $state(untrack(() => today.slice(0, 7)));
  let action = $state<{ booking: Booking; mode: VisitAction } | null>(null);
  let poll = $state<ReturnType<typeof router.poll>>();
  let refreshError = $state('');
  let refreshing = $state(false);
  const active = $derived(
    bookings
      .filter(activeVisit)
      .sort((a, b) =>
        `${a.date} ${a.time}`.localeCompare(`${b.date} ${b.time}`),
      ),
  );
  const history = $derived(bookings.filter((visit) => !activeVisit(visit)));
  const refunds = $derived(bookings.filter((visit) => visit.refund));
  const featured = $derived(
    active.find((visit) => visit.status === 'In progress') ??
      active.find(
        (visit) =>
          new Date(
            `${visit.date}T${visit.time.slice(0, 5)}:00+08:00`,
          ).getTime() >= new Date(serverNow).getTime(),
      ),
  );
  const visible = $derived(
    (tab === 'Active' ? active : tab === 'History' ? history : refunds).filter(
      (visit) =>
        (!day || visit.date === day) &&
        (!query.trim() ||
          `${visit.id} ${visit.services.map((service) => service.name).join(' ')} ${visit.status} ${visit.date} ${visit.visit_address ?? ''}`
            .toLowerCase()
            .includes(query.trim().toLowerCase())),
    ),
  );
  const year = $derived(Number(month.slice(0, 4)));
  const monthNumber = $derived(Number(month.slice(5)));
  const calendarDays = $derived(
    Array.from(
      { length: new Date(Date.UTC(year, monthNumber, 0)).getUTCDate() },
      (_, index) => `${month}-${String(index + 1).padStart(2, '0')}`,
    ),
  );
  const leadingDays = $derived(
    new Date(Date.UTC(year, monthNumber - 1, 1)).getUTCDay(),
  );
  const scheduledDays = $derived(
    bookings
      .filter((visit) => visit.status !== 'Cancelled')
      .map((visit) => visit.date),
  );

  function refresh() {
    refreshing = true;
    router.reload({
      only: ['bookings', 'today', 'serverNow'],
      showProgress: false,
      onSuccess: () => (refreshError = ''),
      onNetworkError: () => {
        refreshError = 'Could not refresh visits. Try again.';
        return false;
      },
      onHttpException: () => {
        refreshError = 'Could not refresh visits. Try again.';
        return false;
      },
      onFinish: () => (refreshing = false),
    });
  }
  onMount(() => {
    poll = router.poll(
      15000,
      {
        only: ['bookings', 'today', 'serverNow'],
        showProgress: false,
        onSuccess: () => (refreshError = ''),
        onNetworkError: () => {
          refreshError = 'Could not update visits. Try Refresh.';
          return false;
        },
        onHttpException: () => {
          refreshError = 'Could not update visits. Try Refresh.';
          return false;
        },
      },
      { autoStart: false, background: 'pause', mode: 'rest' },
    );
    return () => poll?.destroy();
  });
  $effect(() => {
    if (action) poll?.stop();
    else poll?.start();
  });
  function shiftMonth(offset: number) {
    month = new Date(Date.UTC(year, monthNumber - 1 + offset, 1))
      .toISOString()
      .slice(0, 7);
  }
  function chooseDay(date: string) {
    day = day === date ? '' : date;
    if (day)
      tab = active.some((visit) => visit.date === day) ? 'Active' : 'History';
  }
  async function focusVisit(visit: Booking) {
    tab = 'Active';
    day = '';
    query = '';
    await tick();
    const card = document.getElementById(`visit-${visit.id}`);
    card?.scrollIntoView({
      block: 'start',
      behavior: matchMedia('(prefers-reduced-motion: reduce)').matches
        ? 'instant'
        : 'smooth',
    });
    card?.focus({ preventScroll: true });
  }
  async function saved() {
    const mode = action?.mode;
    const id = action?.booking.id;
    action = null;
    await tick();
    day = '';
    query = '';
    if (mode !== 'schedule')
      tab = bookings.find((visit) => visit.id === id)?.refund
        ? 'Refunds'
        : 'History';
  }
</script>

<svelte:head><title>Visits | Paws &amp; Stay</title></svelte:head>
<section class="visits-workspace" aria-labelledby="visits-title">
  <div class="visits-heading">
    <h1 id="visits-title">Your visits.</h1>
    <div>
      <button
        type="button"
        class="icon-button"
        aria-label="Refresh visits"
        title="Refresh visits"
        disabled={refreshing || !!action}
        onclick={refresh}
        ><svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          width="20"
          height="20"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"
          ><path d="M20 7v5h-5M4 17v-5h5" /><path
            d="M6 7a7 7 0 0 1 12-1l2 3M4 15l2 3a7 7 0 0 0 12-1"
          /></svg
        ></button
      ><Link class="btn" href="/services">Book a visit</Link>
    </div>
  </div>
  {#if refreshError}<p class="field-error" role="alert">{refreshError}</p>{/if}
  {#if featured}<section
      class="next-visit"
      aria-label={featured.status === 'In progress'
        ? 'Visit in progress'
        : 'Next visit'}
    >
      <div class="next-visit-copy">
        <p class="next-visit-label">
          <span
            >{featured.status === 'In progress'
              ? 'In progress'
              : 'Next visit'}</span
          >{#if featured.status !== 'In progress'}<span
              class="visit-badge pending">{visitLabel(featured.status)}</span
            >{/if}
        </p>
        <h2>{visitDate(featured.date, { month: 'long', day: 'numeric' })}</h2>
        <p class="next-visit-time">
          {visitDate(featured.date, { weekday: 'long' })} at {visitTime(
            featured.time,
          )}
        </p>
        <ul class="next-visit-services">
          {#each featured.services as service}<li>{service.name}</li>{/each}
        </ul>
        <div class="next-visit-bottom">
          <button
            type="button"
            onclick={() => focusVisit(featured)}
            class="next-visit-link">View visit</button
          ><span>{money(featured.total_price)}</span>
        </div>
      </div>
      <div class="next-visit-door">
        <img src={featured.services[0]?.art} alt="" />
      </div>
    </section>{/if}
  <div class="visits-layout">
    <div class="visits-feed">
      <div class="visits-tools">
        <nav class="visits-filters" aria-label="Visit filters">
          {#each [{ label: 'Active', count: active.length }, { label: 'History', count: history.length }, { label: 'Refunds', count: refunds.length }] as filter}<button
              type="button"
              class:active={tab === filter.label}
              aria-pressed={tab === filter.label}
              onclick={() => {
                tab = filter.label;
                day = '';
              }}>{filter.label}<span>{filter.count}</span></button
            >{/each}
        </nav>
        <label class="visit-search"
          ><span class="visually-hidden">Search visits</span><svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            width="18"
            height="18"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            ><circle cx="10" cy="10" r="6" /><path d="m15 15 6 6" /></svg
          ><input
            type="search"
            bind:value={query}
            placeholder="Search"
          /></label
        >
      </div>
      {#if day}<div class="visit-day-filter">
          <span>{visitDate(day)}</span><button
            type="button"
            class="quiet-button"
            onclick={() => (day = '')}>Clear date</button
          >
        </div>{/if}
      <div class="visits-list">
        {#each visible as booking (booking.id)}<VisitCard
            {booking}
            {today}
            onmanage={(visit, mode) => (action = { booking: visit, mode })}
          />{:else}<div class="visits-empty">
            <h2>
              {query || day
                ? 'No matching visits.'
                : tab === 'History'
                  ? 'No past visits.'
                  : tab === 'Refunds'
                    ? 'No refunds.'
                    : 'No visits yet.'}
            </h2>
            {#if query || day}<button
                type="button"
                class="quiet-button"
                onclick={() => {
                  query = '';
                  day = '';
                }}>Clear filters</button
              >{:else if tab === 'Active'}<Link class="btn" href="/services"
                >Choose services</Link
              >{/if}
          </div>{/each}
      </div>
    </div>
    <aside class="visit-schedule" aria-label="Visit schedule">
      <h2>Schedule</h2>
      <div class="schedule-month">
        <strong
          >{visitDate(`${month}-01`, {
            month: 'long',
            year: 'numeric',
          })}</strong
        >
        <div>
          <button
            type="button"
            class="icon-button"
            aria-label="Previous month"
            onclick={() => shiftMonth(-1)}>‹</button
          ><button
            type="button"
            class="icon-button"
            aria-label="Next month"
            onclick={() => shiftMonth(1)}>›</button
          >
        </div>
      </div>
      <div class="schedule-calendar">
        <div class="schedule-weekdays" aria-hidden="true">
          {#each ['S', 'M', 'T', 'W', 'T', 'F', 'S'] as label}<span
              >{label}</span
            >{/each}
        </div>
        <div class="schedule-days">
          {#each Array(leadingDays) as _}<span
            ></span>{/each}{#each calendarDays as date}<button
              type="button"
              class:today={date === today}
              class:chosen={date === day}
              class:has-visit={scheduledDays.includes(date)}
              aria-label={`${visitDate(date)}${date === today ? ', today' : ''}${scheduledDays.includes(date) ? ', visit scheduled' : ''}`}
              aria-pressed={date === day}
              onclick={() => chooseDay(date)}>{Number(date.slice(8))}</button
            >{/each}
        </div>
      </div>
      <div class="schedule-caption">
        <span><i aria-hidden="true"></i> Visit</span><button
          type="button"
          class="quiet-button"
          onclick={() => {
            month = today.slice(0, 7);
            day = '';
          }}>Today</button
        >
      </div>
      <p class="schedule-zone">Philippine time</p>
      <p class="visit-updated">
        Updated {new Date(serverNow).toLocaleTimeString('en-PH', {
          timeZone: 'Asia/Manila',
          hour: 'numeric',
          minute: '2-digit',
        })}
      </p>
    </aside>
  </div>
</section>
{#if action}<VisitActionDialog
    booking={action.booking}
    mode={action.mode}
    {today}
    onclose={() => (action = null)}
    onsave={saved}
  />{/if}
