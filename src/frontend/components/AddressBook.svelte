<script lang="ts">
  import { addressText, type Address } from '../types';
  import { api } from '../api';
  import AddressForm from './AddressForm.svelte';
  let {
    addresses = $bindable<Address[]>([]),
    selected = $bindable<number | null>(null),
    editing = $bindable<Address | null | undefined>(undefined),
    picker = false,
    onsave,
  }: {
    addresses: Address[];
    selected?: number | null;
    editing?: Address | null;
    picker?: boolean;
    onsave?: (address: Address) => void;
  } = $props();
  let deleting = $state<number | null>(null);
  let busy = $state(false);
  let error = $state('');
  function saved(address: Address) {
    addresses = [
      ...addresses
        .filter((item) => item.id !== address.id)
        .map((item) =>
          address.is_default ? { ...item, is_default: false } : item,
        ),
      address,
    ].sort(
      (a, b) => Number(b.is_default) - Number(a.is_default) || a.id - b.id,
    );
    editing = undefined;
    selected = address.id;
    onsave?.(address);
  }
  async function change(address: Address, remove = false) {
    busy = true;
    error = '';
    try {
      const result = await api<{ addresses: Address[] }>(
        `/addresses/${address.id}${remove ? '' : '/default'}`,
        remove ? 'DELETE' : 'PATCH',
      );
      addresses = result.addresses;
      deleting = null;
      if (!addresses.some((item) => item.id === selected))
        selected = addresses[0]?.id ?? null;
    } catch (exception) {
      error =
        exception instanceof Error
          ? exception.message
          : 'Could not update this address.';
    } finally {
      busy = false;
    }
  }
</script>

{#if editing !== undefined || !addresses.length}
  <div class="section-title">
    <h2>{editing ? 'Edit address' : 'New address'}</h2>
  </div>
  {#key editing?.id}<AddressForm
      address={editing ?? undefined}
      onsave={saved}
      oncancel={addresses.length ? () => (editing = undefined) : undefined}
    />{/key}
{:else}
  <div class="section-title">
    <h2>Addresses</h2>
    <button
      type="button"
      class="quiet-button"
      onclick={() => {
        editing = null;
        error = '';
      }}
      disabled={busy}>＋ Add</button
    >
  </div>
  <div class="address-list">
    {#each addresses as address (address.id)}
      <article
        class="address-card"
        class:selected={picker && selected === address.id}
      >
        {#if picker}
          <label class="address-choice"
            ><input
              type="radio"
              name="visit-address"
              value={address.id}
              bind:group={selected}
            /><span
              ><strong>{address.label}</strong><span
                >{addressText(address)}</span
              ></span
            ></label
          >
        {:else}<div class="address-card-copy">
            <strong>{address.label}</strong>
            <p>{addressText(address)}</p>
          </div>{/if}
        <div class="address-card-meta">
          <span
            >{address.is_default
              ? 'Default'
              : address.latitude !== null
                ? 'Pinned'
                : ''}</span
          >
          <div class="address-tools">
            {#if !picker && !address.is_default}<button
                type="button"
                class="quiet-button"
                disabled={busy}
                onclick={() => change(address)}>Set default</button
              >{/if}
            <button
              type="button"
              class="icon-button"
              aria-label={`Edit ${address.label} address`}
              disabled={busy}
              onclick={() => (editing = address)}
              ><svg
                aria-hidden="true"
                viewBox="0 0 24 24"
                width="18"
                height="18"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                ><path
                  d="m15 4 5 5M4 20l4-1L20 7a2 2 0 0 0-3-3L5 16l-1 4Z"
                /></svg
              ></button
            >
            {#if !picker}<button
                type="button"
                class="icon-button"
                aria-label={`Delete ${address.label} address`}
                disabled={busy}
                onclick={() => (deleting = address.id)}
                ><svg
                  aria-hidden="true"
                  viewBox="0 0 24 24"
                  width="18"
                  height="18"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.7"
                  ><path
                    d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"
                  /></svg
                ></button
              >{/if}
          </div>
        </div>
        {#if deleting === address.id}<div
            class="delete-confirm"
            role="group"
            aria-label="Confirm address deletion"
          >
            <span>Delete this address?</span><button
              type="button"
              class="quiet-button"
              disabled={busy}
              onclick={() => (deleting = null)}>Keep</button
            ><button
              type="button"
              class="danger-button"
              disabled={busy}
              onclick={() => change(address, true)}>Delete</button
            >
          </div>{/if}
      </article>
    {/each}
  </div>
{/if}
{#if error}<p class="field-error" role="alert">{error}</p>{/if}
