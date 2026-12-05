<script lang="ts">
  import { useForm } from '@inertiajs/svelte';
  import { money, type Booking } from '../../types';
  import Errors from '../Errors.svelte';
  let { booking }: { booking: Booking } = $props();
  const form = useForm({ reason: '', client_message: '', cancel_visit: false });
  const upcoming = $derived(booking.can_cancel);
  function submit(event: SubmitEvent) {
    event.preventDefault();
    if (
      !confirm(
        `Start a ${money(booking.paid_amount)} refund for visit #${booking.id}?`,
      )
    )
      return;
    form.post(`/admin/bookings/${booking.id}/refunds`, {
      preserveScroll: true,
      onSuccess: () => form.reset(),
    });
  }
</script>

<form class="refund-start" onsubmit={submit}>
  <h3>Refund {money(booking.paid_amount)} to the client</h3>
  <Errors errors={form.errors} />
  <div class="field">
    <label for="rs-reason">Reason</label>
    <textarea id="rs-reason" maxlength={1000} required bind:value={form.reason}
    ></textarea>
  </div>
  <div class="field">
    <label for="rs-message">Message to client (optional)</label>
    <input id="rs-message" maxlength={1000} bind:value={form.client_message} />
  </div>
  {#if upcoming}<label class="check-label"
      ><input type="checkbox" bind:checked={form.cancel_visit} />Cancel this
      visit and free the time slot</label
    >{/if}
  <button class="btn" disabled={form.processing}
    >{form.processing ? 'Starting…' : 'Start refund'}</button
  >
</form>
