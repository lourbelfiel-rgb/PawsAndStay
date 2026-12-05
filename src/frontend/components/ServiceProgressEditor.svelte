<script lang="ts">
  import { useForm } from '@inertiajs/svelte';
  import type { BookingService } from '../types';
  let { booking, service }: { booking: number; service: BookingService } =
    $props();
  const form = useForm(() => ({
    status: service.status === 'Scheduled' ? 'In progress' : 'Completed',
  }));
</script>

<form
  class="service-progress-editor"
  onsubmit={(event) => {
    event.preventDefault();
    form.patch(`/admin/bookings/${booking}/services/${service.id}`, {
      preserveScroll: true,
    });
  }}
>
  <div><strong>{service.name}</strong><span>{service.status}</span></div>
  {#if ['Scheduled', 'In progress'].includes(service.status)}<button
      class="quiet-button"
      disabled={form.processing}
      aria-label={`${service.status === 'Scheduled' ? 'Start' : 'Complete'} ${service.name}`}
      >{form.processing
        ? 'Saving…'
        : service.status === 'Scheduled'
          ? 'Start'
          : 'Complete'}</button
    >{/if}
  {#if form.errors.status}<p class="field-error" role="alert">
      {form.errors.status}
    </p>{/if}
</form>
