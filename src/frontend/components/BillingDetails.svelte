<script lang="ts">
  import { router } from '@inertiajs/svelte';
  import type { Address, SavedCard } from '../types';
  import { cardBrands } from '../card';
  import CardForm from './CardForm.svelte';
  let { saved, address }: { saved: SavedCard | null; address?: Address } =
    $props();
  let editing = $state(false);
  let value = $state<Record<string, string>>({});
  let ready = $state(false);
  let busy = $state(false);
  let errors = $state<Record<string, string>>({});
  const logo = (name: string) =>
    cardBrands.find((item) => item.name === name)?.file;
  function save(event: SubmitEvent) {
    event.preventDefault();
    if (!ready) return;
    router.put('/profile/card', value, {
      preserveScroll: true,
      onStart: () => ((busy = true), (errors = {})),
      onError: (found) => (errors = found as Record<string, string>),
      onSuccess: () => (editing = false),
      onFinish: () => (busy = false),
    });
  }
</script>

{#if saved && !editing}
  <div class="saved-card">
    <img src={`/images/payments/cards/${logo(saved.brand)}.svg`} alt="" />
    <div>
      <strong>{saved.brand} ending {saved.last4}</strong>
      <span>{saved.holder}, expires {saved.expiry}</span>
    </div>
  </div>
  <dl class="saved-billing">
    <dt>Billing address</dt>
    <dd>
      {[
        saved.billing_line1,
        saved.billing_city,
        saved.billing_province,
        saved.billing_postal,
        saved.billing_country,
      ]
        .filter(Boolean)
        .join(', ')}
    </dd>
  </dl>
  <div class="form-actions">
    <button type="button" class="quiet-button" onclick={() => (editing = true)}
      >Replace</button
    >
    <button
      type="button"
      class="quiet-button visit-cancel"
      onclick={() => router.delete('/profile/card', { preserveScroll: true })}
      >Remove</button
    >
  </div>
{:else}
  <form class="page-form" onsubmit={save} aria-busy={busy}>
    <CardForm bind:value bind:ready {address} prefix="profile" />
    {#if Object.keys(errors).length}<p class="field-error" role="alert">
        {errors.card_expiry ?? 'Check your card and billing details.'}
      </p>{/if}
    <div class="form-actions">
      {#if saved}<button
          type="button"
          class="quiet-button"
          onclick={() => (editing = false)}>Cancel</button
        >{/if}
      <button class="btn" disabled={busy || !ready}
        >{busy ? 'Saving…' : 'Save billing details'}</button
      >
    </div>
  </form>
{/if}
