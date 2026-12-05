<script lang="ts">
  import { untrack } from 'svelte';
  import Field from './Field.svelte';
  let {
    date = $bindable(''),
    time = $bindable(''),
    ready = $bindable(false),
    today,
    booking,
    dateError,
    timeError,
  }: {
    date: string;
    time: string;
    ready?: boolean;
    today: string;
    booking?: number;
    dateError?: string;
    timeError?: string;
  } = $props();
  let previous = untrack(() => date);
  let booked = $state<string[]>([]);
  let clock = $state('');
  let loading = $state(false);
  let error = $state('');
  let attempt = $state(0);
  const times = Array.from(
    { length: 21 },
    (_, index) =>
      `${String(8 + Math.floor(index / 2)).padStart(2, '0')}:${index % 2 ? '30' : '00'}`,
  );
  $effect(() => {
    const selected = date;
    attempt;
    ready = false;
    error = '';
    booked = [];
    if (selected !== previous) time = '';
    previous = selected;
    if (!selected) {
      loading = false;
      return;
    }
    const abort = new AbortController();
    loading = true;
    fetch(
      `/availability?date=${encodeURIComponent(selected)}${booking ? `&booking=${booking}` : ''}`,
      { headers: { Accept: 'application/json' }, signal: abort.signal },
    )
      .then(async (response) => {
        if (!response.ok) throw new Error('Could not load available times.');
        const result: {
          bookedTimes: string[];
          today: string;
          currentTime: string;
        } = await response.json();
        booked = result.bookedTimes;
        clock = selected === result.today ? result.currentTime : '';
        if (booked.includes(time) || (clock && time <= clock)) time = '';
        ready = true;
      })
      .catch((exception: Error) => {
        if (exception.name !== 'AbortError') error = exception.message;
      })
      .finally(() => {
        if (!abort.signal.aborted) loading = false;
      });
    return () => abort.abort();
  });
</script>

<div class="field-pair">
  <Field
    name="date"
    label="Date"
    type="date"
    min={today}
    bind:value={date}
    error={dateError}
  />
  <div class="field">
    <label for="time">Time</label><select
      id="time"
      required
      bind:value={time}
      disabled={!date || loading || !!error}
      ><option value="">{loading ? 'Loading…' : 'Choose a time'}</option
      >{#each times as slot}<option
          value={slot}
          disabled={booked.includes(slot) || (!!clock && slot <= clock)}
          >{slot}{booked.includes(slot) ? ' · booked' : ''}</option
        >{/each}</select
    >{#if timeError}<p class="field-error">{timeError}</p>{/if}
  </div>
</div>
{#if error}<div class="availability-error">
    <p class="field-error" role="alert">{error}</p>
    <button type="button" class="quiet-button" onclick={() => attempt++}
      >Retry</button
    >
  </div>{/if}
