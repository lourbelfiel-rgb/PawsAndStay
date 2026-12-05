<script lang="ts">
  import { router, useForm } from '@inertiajs/svelte';
  import type { Service } from '../../types';
  let {
    service,
    restoreOnly = false,
  }: { service: Service; restoreOnly?: boolean } = $props();
  let confirming = $state(false);
  const form = useForm(() => ({
    name: service.name,
    descr: service.descr,
    price: String(service.price),
    art: service.art,
    included_minutes: String(service.included_minutes ?? 60),
    overtime_rate: String(service.overtime_rate ?? 0),
    time_based: !!service.time_based,
  }));
  const dirty = $derived(
    form.name !== service.name ||
      form.descr !== service.descr ||
      form.price !== String(service.price) ||
      form.art !== service.art ||
      form.included_minutes !== String(service.included_minutes ?? 60) ||
      form.overtime_rate !== String(service.overtime_rate ?? 0) ||
      form.time_based !== !!service.time_based,
  );
  const messages = $derived(
    Object.values(form.errors).filter(Boolean) as string[],
  );
  function save() {
    form.patch(`/admin/services/${service.id}`, { preserveScroll: true });
  }
  function remove() {
    router.delete(`/admin/services/${service.id}`, { preserveScroll: true });
    confirming = false;
  }
  function restore() {
    router.patch(`/admin/services/${service.id}/restore`, {}, { preserveScroll: true });
  }
  function key(event: KeyboardEvent) {
    if (
      event.key === 'Enter' &&
      (event.target as HTMLElement).tagName === 'INPUT'
    ) {
      event.preventDefault();
      save();
    }
  }
</script>

{#if restoreOnly}
  <button class="btn btn-quiet" type="button" onclick={restore}>Restore</button>
{:else}
<tr onkeydown={key}>
  <td class="svc-thumb"
    ><img src={form.art} alt="" width="48" height="48" loading="lazy" /></td
  >
  <td
    ><input
      aria-label={`Name of service ${service.id}`}
      bind:value={form.name}
      maxlength={100}
    /></td
  >
  <td
    ><input
      aria-label={`Description of ${service.name}`}
      bind:value={form.descr}
      maxlength={255}
    /></td
  >
  <td class="svc-price"
    ><input
      aria-label={`Price of ${service.name} in pesos`}
      type="number"
      min="1"
      bind:value={form.price}
    /></td
  >
  <td class="svc-price"
    ><input
      aria-label={`Included minutes for ${service.name}`}
      type="number"
      min="5"
      max="720"
      bind:value={form.included_minutes}
    /></td
  >
  <td class="svc-check"
    ><input
      type="checkbox"
      aria-label={`${service.name} is time-based`}
      bind:checked={form.time_based}
    /></td
  >
  <td class="svc-price"
    ><input
      aria-label={`Overtime price of ${service.name} per extra 30 minutes in pesos`}
      type="number"
      min="0"
      bind:value={form.overtime_rate}
    /></td
  >
  <td
    ><input
      aria-label={`Image path of ${service.name}`}
      bind:value={form.art}
      maxlength={255}
      placeholder="/images/walking.webp"
    /></td
  >
  <td class="row-end">
    <button
      class="btn"
      type="button"
      disabled={form.processing || !dirty}
      onclick={save}>{form.processing ? 'Saving…' : 'Save'}</button
    >
    {#if confirming}
      <span class="svc-confirm" role="group" aria-label={`Remove ${service.name}`}>
        <button class="btn btn-danger" type="button" onclick={remove}>Remove</button>
        <button class="btn btn-quiet" type="button" onclick={() => (confirming = false)}>Keep</button>
      </span>
    {:else}
      <button
        class="btn btn-quiet"
        type="button"
        aria-label={`Remove ${service.name}`}
        onclick={() => (confirming = true)}>Remove</button
      >
    {/if}
  </td>
</tr>
{#if messages.length}<tr class="row-error"
    ><td></td><td colspan="7"
      ><p class="field-error" role="alert">{messages.join(' ')}</p></td
    ></tr
  >{/if}
{/if}
