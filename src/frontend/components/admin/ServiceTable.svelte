<script lang="ts">
  import { useForm } from '@inertiajs/svelte';
  import type { Service } from '../../types';
  import ServiceRow from './ServiceRow.svelte';
  import Errors from '../Errors.svelte';
  let {
    services,
    images,
    canUpload,
  }: { services: Service[]; images: string[]; canUpload: boolean } = $props();
  const form = useForm<{
    name: string;
    descr: string;
    price: string;
    included_minutes: string;
    overtime_rate: string;
    time_based: boolean;
    art: string;
    image: File | null;
  }>({
    name: '',
    descr: '',
    price: '',
    included_minutes: '60',
    overtime_rate: '',
    time_based: false,
    art: '',
    image: null,
  });
  const preview = $derived(
    form.image ? URL.createObjectURL(form.image) : form.art,
  );
  const live = $derived(services.filter((s) => s.active !== false));
  const retired = $derived(services.filter((s) => s.active === false));
  let open = $state(false);
  let picker = $state<HTMLInputElement>();
  function add(event: SubmitEvent) {
    event.preventDefault();
    form.post('/admin/services', {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        form.reset();
        if (picker) picker.value = '';
        open = false;
      },
    });
  }
</script>

<section class="panel svc-add" aria-labelledby="svc-add-h">
  <header class="panel-head">
    <h2 id="svc-add-h">Add a service</h2>
    <button
      class="btn btn-quiet"
      type="button"
      aria-expanded={open}
      aria-controls="svc-add-form"
      onclick={() => (open = !open)}>{open ? 'Close' : 'New service'}</button
    >
  </header>
  {#if open}
    <form id="svc-add-form" class="svc-add-form" onsubmit={add}>
      <Errors errors={form.errors} />
      <label>Name<input bind:value={form.name} maxlength={100} required /></label>
      <label class="price"
        >Price (PHP)<input
          type="number"
          min="1"
          bind:value={form.price}
          required
        /></label
      >
      <label class="price"
        >Included minutes<input
          type="number"
          min="5"
          max="720"
          bind:value={form.included_minutes}
          required
        /></label
      >
      <label class="check" title="Clients can add extra time at checkout"
        ><input
          type="checkbox"
          bind:checked={form.time_based}
        />Time-based</label
      >
      <label class="price"
        >Overtime (PHP per extra 30 min)<input
          type="number"
          min="0"
          placeholder={form.price
            ? String(Math.round(Number(form.price) / 20) * 10)
            : ''}
          bind:value={form.overtime_rate}
        /></label
      >
      <label class="wide"
        >Description<input
          bind:value={form.descr}
          maxlength={255}
          required
        /></label
      >
      <label
        >Pick an image<select bind:value={form.art} disabled={!!form.image}>
          <option value="">Choose from library</option>
          {#each images as image}<option value={image}>{image.slice(8)}</option
            >{/each}
        </select></label
      >
      {#if canUpload}<label
        >Or upload one<input
          bind:this={picker}
          type="file"
          accept="image/webp,image/png,image/jpeg"
          onchange={(e) =>
            (form.image = (e.currentTarget as HTMLInputElement).files?.[0] ??
            null)}
        /></label
      >{/if}
      {#if preview}<img class="svc-add-preview" src={preview} alt="" />{/if}
      <button class="btn" disabled={form.processing}
        >{form.processing ? 'Adding…' : 'Add service'}</button
      >
    </form>
  {/if}
</section>

<div class="table-wrap">
  <table class="data services-table">
    <caption class="sr-only">Services</caption>
    <thead
      ><tr
        ><th scope="col"><span class="sr-only">Photo</span></th><th scope="col"
          >Service</th
        ><th scope="col">Description</th><th scope="col">Price (PHP)</th><th scope="col">Included min</th><th scope="col">Time-based</th><th scope="col">Overtime / 30 min</th><th
          scope="col">Image path</th
        ><th scope="col"><span class="sr-only">Actions</span></th></tr
      ></thead
    >
    <tbody
      >{#each live as service (service.id)}<ServiceRow
          {service}
        />{:else}<tr
          ><td colspan="8" class="svc-empty"
            >No services yet. Use New service to add the first one.</td
          ></tr
        >{/each}</tbody
    >
  </table>
</div>

{#if retired.length}
  <section class="panel svc-retired" aria-labelledby="svc-retired-h">
    <header class="panel-head"><h2 id="svc-retired-h">Removed services</h2></header>
    <ul class="svc-list">
      {#each retired as service (service.id)}
        <li>
          <img src={service.art} alt="" />
          <div>
            <strong>{service.name}</strong>
            <span>Hidden from clients. Kept for {service.booked} past bookings.</span>
          </div>
          <ServiceRow {service} restoreOnly />
        </li>
      {/each}
    </ul>
  </section>
{/if}
