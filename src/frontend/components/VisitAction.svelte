<script lang="ts">
  import { onMount } from 'svelte';
  import { useForm } from '@inertiajs/svelte';
  import { money, type Booking } from '../types';
  import { visitDate, visitTime, type VisitAction } from '../visits';
  import TimePicker from './TimePicker.svelte';
  let {
    booking,
    mode,
    today,
    onclose,
    onsave,
  }: {
    booking: Booking;
    mode: VisitAction;
    today: string;
    onclose: () => void;
    onsave: () => void;
  } = $props();
  let dialog: HTMLDialogElement;
  let ready = $state(false);
  let error = $state('');
  const form = useForm(() => ({
    reason: '',
    request_refund: mode === 'cancel' && booking.can_refund,
    date: booking.date,
    time: booking.time.slice(0, 5),
  }));
  onMount(() => {
    dialog.showModal();
    return () => dialog.close();
  });
  function submit(event: SubmitEvent) {
    event.preventDefault();
    error = '';
    form.clearErrors();
    const options = {
      preserveScroll: true,
      onSuccess: onsave,
      onNetworkError: () => {
        error = 'Connection lost. Try again.';
        return false;
      },
      onHttpException: (response: { status: number }) => {
        error =
          response.status === 409
            ? 'This visit changed. Close and refresh to see its latest status.'
            : response.status === 419
              ? 'Your session expired. Refresh and try again.'
              : 'Could not save this change. Try again.';
        return false;
      },
    };
    if (mode === 'schedule')
      form.put(`/bookings/${booking.id}/schedule`, options);
    else form.post(`/bookings/${booking.id}/${mode}`, options);
  }
</script>

<dialog
  class="visit-dialog"
  bind:this={dialog}
  aria-labelledby="visit-action-title"
  oncancel={(event) => {
    event.preventDefault();
    if (!form.processing) onclose();
  }}
>
  <div class="section-title">
    <h2 id="visit-action-title">
      {mode === 'schedule'
        ? 'Reschedule'
        : mode === 'refund'
          ? 'Request refund'
          : 'Cancel visit?'}
    </h2>
    <button
      type="button"
      class="icon-button"
      aria-label="Close dialog"
      disabled={form.processing}
      onclick={onclose}>×</button
    >
  </div>
  <p class="action-visit">
    Visit #{booking.id}
    <span>{visitDate(booking.date)} · {visitTime(booking.time)}</span>
  </p>
  <form class="page-form" onsubmit={submit} aria-busy={form.processing}>
    {#if mode === 'schedule'}
      <TimePicker
        {today}
        booking={booking.id}
        bind:date={form.date}
        bind:time={form.time}
        bind:ready
        dateError={form.errors.date}
        timeError={form.errors.time}
      />
      <p class="action-note">
        All {booking.services.length}
        {booking.services.length === 1 ? 'service moves' : 'services move'} together.
        The new time needs confirmation.
      </p>
    {:else}
      {#if mode === 'cancel'}<p class="action-note">
          This cancels all {booking.services.length}
          {booking.services.length === 1 ? 'service' : 'services'} in this visit.
        </p>{/if}
      <div class="field">
        <label for="visit-reason"
          >Reason {#if mode === 'cancel' && !form.request_refund}<span
              class="optional">Optional</span
            >{/if}</label
        ><textarea
          id="visit-reason"
          required={mode === 'refund' || form.request_refund}
          maxlength={1000}
          bind:value={form.reason}></textarea>{#if form.errors.reason}<p
            class="field-error"
            role="alert"
          >
            {form.errors.reason}
          </p>{/if}
      </div>
      {#if mode === 'cancel' && booking.can_refund}<label class="check-label"
          ><input type="checkbox" bind:checked={form.request_refund} /> Request
          refund <strong>{money(booking.paid_amount)}</strong></label
        >{/if}
      {#if mode === 'refund' || form.request_refund}<p class="action-note">
          {mode === 'refund' ? `${money(booking.paid_amount)} · ` : ''}Staff
          review and send refunds manually.
        </p>{/if}
      {#if mode === 'cancel' && !booking.paid_amount}<p class="action-note">
          No payment to refund.
        </p>{/if}
    {/if}
    {#if error}<p class="field-error" role="alert">{error}</p>{/if}
    <div class="form-actions">
      <button
        type="button"
        class="quiet-button"
        disabled={form.processing}
        onclick={onclose}>{mode === 'cancel' ? 'Keep visit' : 'Close'}</button
      ><button
        class:cancel-submit={mode === 'cancel'}
        class="btn"
        disabled={form.processing ||
          (mode === 'schedule' && (!ready || !form.time))}
        >{form.processing
          ? 'Saving…'
          : mode === 'schedule'
            ? 'Save schedule'
            : mode === 'refund'
              ? 'Request refund'
              : form.request_refund
                ? 'Cancel & request refund'
                : 'Cancel visit'}</button
      >
    </div>
  </form>
</dialog>
