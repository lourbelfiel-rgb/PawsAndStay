<script lang="ts">
  import { untrack } from 'svelte';
  import type { Address } from '../types';
  import { api, RequestError } from '../api';
  import Field from './Field.svelte';
  import AddressMap from './AddressMap.svelte';

  let {
    address,
    onsave,
    oncancel,
  }: {
    address?: Address;
    onsave: (address: Address) => void;
    oncancel?: () => void;
  } = $props();
  let draft = $state(
    untrack(() => ({
      label: address?.label ?? 'Home',
      line1: address?.line1 ?? '',
      line2: address?.line2 ?? '',
      barangay: address?.barangay ?? '',
      city: address?.city ?? 'Talibon',
      province: address?.province ?? 'Bohol',
      postal_code: address?.postal_code ?? '6325',
      latitude: address?.latitude == null ? null : Number(address.latitude),
      longitude: address?.longitude == null ? null : Number(address.longitude),
      is_default: !!address?.is_default,
    })),
  );
  let lookup = $state('');
  let lookupTimer: ReturnType<typeof setTimeout> | undefined;
  let lookupAbort: AbortController | undefined;
  function resolve(lat: number, lng: number) {
    clearTimeout(lookupTimer);
    lookupAbort?.abort();
    lookup = 'Finding this address…';
    lookupTimer = setTimeout(async () => {
      lookupAbort = new AbortController();
      try {
        const response = await fetch(
          `https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&zoom=18&accept-language=en&lat=${lat}&lon=${lng}`,
          { signal: lookupAbort.signal },
        );
        if (!response.ok) throw new Error('lookup');
        const found = (await response.json()).address as
          | Record<string, string>
          | undefined;
        if (!found) throw new Error('lookup');
        const street = [
          found.house_number,
          found.road ?? found.pedestrian ?? found.path,
        ]
          .filter(Boolean)
          .join(' ');
        const city =
          found.city ??
          found.town ??
          found.municipality ??
          found.village ??
          found.city_district;
        const barangay =
          found.suburb ??
          found.neighbourhood ??
          found.quarter ??
          found.hamlet ??
          (found.village !== city ? found.village : undefined);
        const province =
          found.province ?? found.state_district ?? found.county ?? found.state;
        if (street) draft.line1 = street;
        if (barangay) draft.barangay = barangay;
        if (city) draft.city = city;
        if (province) draft.province = province;
        if (found.postcode) draft.postal_code = found.postcode;
        lookup =
          street || city
            ? 'Address filled in from the pin. Check it before saving.'
            : 'No street found here. Add it below.';
      } catch (exception) {
        if ((exception as Error).name !== 'AbortError')
          lookup = 'Couldn’t look up this spot. Fill in the address below.';
      }
    }, 450);
  }
  let busy = $state(false);
  let errors = $state<Record<string, string>>({});
  let error = $state('');
  async function save(event: SubmitEvent) {
    event.preventDefault();
    busy = true;
    errors = {};
    error = '';
    try {
      const result = await api<{ address: Address }>(
        address ? `/addresses/${address.id}` : '/addresses',
        address ? 'PUT' : 'POST',
        draft,
      );
      onsave(result.address);
    } catch (exception) {
      if (
        exception instanceof RequestError &&
        Object.keys(exception.fields).length
      )
        errors = exception.fields;
      else
        error =
          exception instanceof Error
            ? exception.message
            : 'Could not save this address.';
    } finally {
      busy = false;
    }
  }
</script>

<form class="address-form page-form" onsubmit={save} aria-busy={busy}>
  <AddressMap
    bind:latitude={draft.latitude}
    bind:longitude={draft.longitude}
    onplace={resolve}
    status={lookup}
  />
  {#if errors.latitude || errors.longitude}<p class="field-error" role="alert">
      {errors.latitude || errors.longitude}
    </p>{/if}
  <Field
    name="address-label"
    label="Label"
    maxlength={40}
    bind:value={draft.label}
    error={errors.label}
  />
  <Field
    name="address-line1"
    label="Street address"
    autocomplete="address-line1"
    maxlength={255}
    bind:value={draft.line1}
    error={errors.line1}
  />
  <Field
    name="address-line2"
    label="Unit / floor"
    required={false}
    autocomplete="address-line2"
    maxlength={255}
    bind:value={draft.line2}
    error={errors.line2}
  />
  <div class="field-pair">
    <Field
      name="address-barangay"
      label="Barangay"
      required={false}
      maxlength={100}
      bind:value={draft.barangay}
      error={errors.barangay}
    />
    <Field
      name="address-city"
      label="City / town"
      autocomplete="address-level2"
      maxlength={100}
      bind:value={draft.city}
      error={errors.city}
    />
  </div>
  <div class="field-pair">
    <Field
      name="address-province"
      label="Province"
      autocomplete="address-level1"
      maxlength={100}
      bind:value={draft.province}
      error={errors.province}
    />
    <Field
      name="address-postal"
      label="Postal code"
      required={false}
      autocomplete="postal-code"
      maxlength={10}
      bind:value={draft.postal_code}
      error={errors.postal_code}
    />
  </div>
  <label class="check-label"
    ><input type="checkbox" bind:checked={draft.is_default} /> Default address</label
  >
  {#if error || errors.address}<p class="field-error" role="alert">
      {error || errors.address}
    </p>{/if}
  <div class="form-actions">
    {#if oncancel}<button
        type="button"
        class="quiet-button"
        disabled={busy}
        onclick={oncancel}>Cancel</button
      >{/if}
    <button class="btn" disabled={busy}
      >{busy ? 'Saving…' : 'Save address'}</button
    >
  </div>
</form>
