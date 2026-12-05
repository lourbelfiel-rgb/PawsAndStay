<script lang="ts">
  import { useForm } from '@inertiajs/svelte';
  import type { Booking } from '../types';
  import Errors from './Errors.svelte';
  import ServiceProgressEditor from './ServiceProgressEditor.svelte';
  let { booking }: { booking: Booking } = $props();
  const form = useForm(() => ({
    status:
      booking.status === 'Pending' ? 'Pending Confirmation' : booking.status,
    payment_status: booking.payment_status,
  }));
  const transitions: Record<string, string[]> = {
    'Pending Confirmation': ['Confirmed', 'Cancelled'],
    Confirmed: ['In progress', 'Completed', 'Cancelled'],
    'In progress': ['Completed'],
    Completed: [],
    Cancelled: [],
  };
  const current = $derived(
    booking.status === 'Pending' ? 'Pending Confirmation' : booking.status,
  );
  const paymentOptions = $derived(
    booking.payment_status === 'Refunded'
      ? ['Refunded']
      : ['Paid', 'Confirmed'].includes(booking.payment_status)
        ? ['Paid', 'Confirmed']
        : ['Pending', 'Paid', 'Confirmed', 'Cancelled'],
  );
</script>

<form
  class="inline-editor"
  onsubmit={(event) => {
    event.preventDefault();
    form.patch(`/admin/bookings/${booking.id}`);
  }}
>
  <Errors errors={form.errors} />
  <div class="field">
    <label for={`status-${booking.id}`}>Visit status</label><select
      id={`status-${booking.id}`}
      bind:value={form.status}
      >{#each [current, ...(transitions[current] ?? [])] as status}<option
          >{status}</option
        >{/each}</select
    >
  </div>
  <div class="field">
    <label for={`payment-${booking.id}`}>Payment status</label><select
      id={`payment-${booking.id}`}
      bind:value={form.payment_status}
      >{#each paymentOptions as status}<option>{status}</option>{/each}</select
    >
  </div>
  <button class="btn" disabled={form.processing}>Save booking</button>
</form>
{#if ['Confirmed', 'In progress'].includes(booking.status)}<div
    class="admin-service-progress"
    aria-label={`Visit ${booking.id} service progress`}
  >
    {#each booking.services as service (`${service.id}-${service.status}`)}<ServiceProgressEditor
        booking={booking.id}
        {service}
      />{/each}
  </div>{/if}
