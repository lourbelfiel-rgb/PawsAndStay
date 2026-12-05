<script lang="ts">
  import type { Address, SavedCard } from '../types';
  import {
    cardBrands,
    detectBrand,
    digits,
    formatExpiry,
    formatNumber,
    numberError,
    expiryError,
    cvcError,
  } from '../card';
  let {
    value = $bindable({} as Record<string, string>),
    ready = $bindable(false),
    address,
    prefix = 'card',
    initial,
  }: {
    value: Record<string, string>;
    ready: boolean;
    address?: Address;
    prefix?: string;
    initial?: SavedCard | null;
  } = $props();
  let holder = $state('');
  let number = $state('');
  let expiry = $state('');
  let cvc = $state('');
  let sameAddress = $state(true);
  let billing = $state({
    line1: '',
    city: '',
    province: '',
    postal: '',
    country: 'Philippines',
  });
  let touched = $state<Record<string, boolean>>({});
  const brand = $derived(detectBrand(number));
  const problems = $derived({
    holder: holder.trim().length < 2 ? 'Enter the name on the card.' : '',
    number: numberError(number),
    expiry: expiryError(expiry),
    cvc: cvcError(cvc, brand),
    line1:
      !sameAddress && !billing.line1.trim() ? 'Enter the street address.' : '',
    city: !sameAddress && !billing.city.trim() ? 'Enter the city.' : '',
    province:
      !sameAddress && !billing.province.trim() ? 'Enter the province.' : '',
  } as Record<string, string>);
  const complete = $derived(
    Object.values(problems).every((message) => !message),
  );
  const shown = (key: string) => (touched[key] ? problems[key] : '');
  const touch = (key: string) => (touched[key] = true);
  $effect(() => {
    const source = sameAddress
      ? {
          line1: [address?.line1, address?.line2].filter(Boolean).join(', '),
          city: address?.city ?? '',
          province: address?.province ?? '',
          postal: address?.postal_code ?? '',
          country: 'Philippines',
        }
      : billing;
    value = {
      card_holder: holder.trim(),
      card_expiry: expiry,
      card_brand: brand ?? '',
      card_last4: digits(number).slice(-4),
      billing_line1: source.line1,
      billing_city: source.city,
      billing_province: source.province,
      billing_postal: source.postal,
      billing_country: source.country,
    };
    ready = complete && (!sameAddress || !!address);
  });
</script>

<div class="card-form">
  <div class="field">
    <label for={`${prefix}-card-holder`}>Name on card</label><input
      id={`${prefix}-card-holder`}
      autocomplete="cc-name"
      maxlength="60"
      bind:value={holder}
      onblur={() => touch('holder')}
      aria-invalid={!!shown('holder')}
      aria-describedby={shown('holder') ? `${prefix}-err-holder` : undefined}
    />{#if shown('holder')}<p class="field-error" id={`${prefix}-err-holder`}>
        {problems.holder}
      </p>{/if}
  </div>
  <div class="field">
    <label for={`${prefix}-card-number`}>Card number</label>
    <div class="card-number-field" class:has-brand={brand}>
      <input
        id={`${prefix}-card-number`}
        inputmode="numeric"
        autocomplete="cc-number"
        placeholder="1234 1234 1234 1234"
        value={number}
        oninput={(event) => {
          number = formatNumber(event.currentTarget.value);
          event.currentTarget.value = number;
        }}
        onblur={() => touch('number')}
        aria-invalid={!!shown('number')}
        aria-describedby={shown('number') ? `${prefix}-err-number` : undefined}
      /><span class="card-icons" aria-hidden="true"
        >{#if brand}<img
            src={`/images/payments/cards/${cardBrands.find((item) => item.name === brand)?.file}.svg`}
            alt=""
          />{:else}{#each cardBrands as item}<img
              src={`/images/payments/cards/${item.file}.svg`}
              alt=""
            />{/each}{/if}</span
      >
    </div>
    {#if shown('number')}<p class="field-error" id={`${prefix}-err-number`}>
        {problems.number}
      </p>{/if}
  </div>
  <div class="field-pair">
    <div class="field">
      <label for={`${prefix}-card-expiry`}>Expiry</label><input
        id={`${prefix}-card-expiry`}
        inputmode="numeric"
        autocomplete="cc-exp"
        placeholder="MM / YY"
        value={expiry}
        oninput={(event) => {
          expiry = formatExpiry(event.currentTarget.value, expiry);
          event.currentTarget.value = expiry;
        }}
        onblur={() => touch('expiry')}
        aria-invalid={!!shown('expiry')}
        aria-describedby={shown('expiry') ? `${prefix}-err-expiry` : undefined}
      />{#if shown('expiry')}<p class="field-error" id={`${prefix}-err-expiry`}>
          {problems.expiry}
        </p>{/if}
    </div>
    <div class="field">
      <label for={`${prefix}-card-cvc`}>Security code</label><input
        id={`${prefix}-card-cvc`}
        inputmode="numeric"
        autocomplete="cc-csc"
        placeholder={brand === 'American Express' ? '1234' : '123'}
        value={cvc}
        oninput={(event) => {
          cvc = digits(event.currentTarget.value).slice(
            0,
            brand === 'American Express' ? 4 : 3,
          );
          event.currentTarget.value = cvc;
        }}
        onblur={() => touch('cvc')}
        aria-invalid={!!shown('cvc')}
        aria-describedby={shown('cvc') ? `${prefix}-err-cvc` : undefined}
      />{#if shown('cvc')}<p class="field-error" id={`${prefix}-err-cvc`}>
          {problems.cvc}
        </p>{/if}
    </div>
  </div>
  <fieldset class="billing-address">
    <legend>Billing address</legend>
    <label class="check-label"
      ><input type="checkbox" bind:checked={sameAddress} /> Same as visit address</label
    >
    {#if sameAddress}<p class="pay-note">
        {address
          ? [
              address.line1,
              address.barangay,
              address.city,
              address.province,
              address.postal_code,
            ]
              .filter(Boolean)
              .join(', ')
          : 'Choose a visit address first.'}
      </p>{:else}
      <div class="field">
        <label for={`${prefix}-bill-line1`}>Street address</label><input
          id={`${prefix}-bill-line1`}
          autocomplete="billing address-line1"
          maxlength="255"
          bind:value={billing.line1}
          onblur={() => touch('line1')}
        />{#if shown('line1')}<p class="field-error">{problems.line1}</p>{/if}
      </div>
      <div class="field-pair">
        <div class="field">
          <label for={`${prefix}-bill-city`}>City / town</label><input
            id={`${prefix}-bill-city`}
            autocomplete="billing address-level2"
            maxlength="100"
            bind:value={billing.city}
            onblur={() => touch('city')}
          />{#if shown('city')}<p class="field-error">{problems.city}</p>{/if}
        </div>
        <div class="field">
          <label for={`${prefix}-bill-province`}>Province</label><input
            id={`${prefix}-bill-province`}
            autocomplete="billing address-level1"
            maxlength="100"
            bind:value={billing.province}
            onblur={() => touch('province')}
          />{#if shown('province')}<p class="field-error">
              {problems.province}
            </p>{/if}
        </div>
      </div>
      <div class="field-pair">
        <div class="field">
          <label for={`${prefix}-bill-postal`}>Postal code</label><input
            id={`${prefix}-bill-postal`}
            autocomplete="billing postal-code"
            inputmode="numeric"
            maxlength="10"
            bind:value={billing.postal}
          />
        </div>
        <div class="field">
          <label for={`${prefix}-bill-country`}>Country</label><input
            id={`${prefix}-bill-country`}
            autocomplete="billing country-name"
            maxlength="60"
            bind:value={billing.country}
          />
        </div>
      </div>
    {/if}
  </fieldset>
</div>
