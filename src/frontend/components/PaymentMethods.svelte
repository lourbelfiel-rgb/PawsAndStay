<script lang="ts">
  import type { Address, SavedCard } from '../types';
  import { cardBrands, cvcError, digits } from '../card';
  import CardForm from './CardForm.svelte';
  let {
    method = $bindable('Cash'),
    card = $bindable({} as Record<string, string>),
    cardReady = $bindable(false),
    saveCard = $bindable(false),
    address,
    saved = null,
    errors = {},
  }: {
    method: string;
    card: Record<string, string>;
    cardReady: boolean;
    saveCard: boolean;
    address?: Address;
    saved?: SavedCard | null;
    errors?: Record<string, string>;
  } = $props();
  const wallets = [
    { value: 'PayPal', logo: 'paypal.svg' },
    { value: 'Google Pay', logo: 'google-pay.svg' },
    { value: 'Apple Pay', logo: 'apple-pay.svg' },
    { value: 'GCash', logo: 'gcash.svg' },
  ];
  let fresh = $state<Record<string, string>>({});
  let freshReady = $state(false);
  let cvc = $state('');
  let cvcTouched = $state(false);
  const logo = (name: string) =>
    cardBrands.find((item) => item.name === name)?.file;
  const savedCvc = $derived(
    saved
      ? cvcError(
          cvc,
          saved.brand === 'American Express' ? 'American Express' : null,
        )
      : '',
  );
  $effect(() => {
    if (method === 'Saved' && saved) {
      card = {
        card_brand: saved.brand,
        card_last4: saved.last4,
        billing_line1: saved.billing_line1,
        billing_city: saved.billing_city,
        billing_province: saved.billing_province,
        billing_postal: saved.billing_postal,
        billing_country: saved.billing_country,
      };
      cardReady = !savedCvc;
    } else {
      card = { ...fresh, save_card: saveCard ? '1' : '' };
      cardReady = freshReady;
    }
  });
</script>

<fieldset class="pay-methods">
  <legend>Pay online</legend>
  <div class="wallet-grid">
    {#each wallets as wallet}
      <label class="wallet" class:picked={method === wallet.value}
        ><input
          type="radio"
          name="payment"
          class="visually-hidden"
          value={wallet.value}
          bind:group={method}
        /><img
          src={`/images/payments/${wallet.logo}`}
          alt={wallet.value}
          class={wallet.logo.replace('.svg', '')}
        /><svg
          class="wallet-check"
          aria-hidden="true"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2.4"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg
        ></label
      >
    {/each}
  </div>
</fieldset>

<div class="payment-divider"><span>or pay by card</span></div>
{#if saved}<div class="pay-row" class:picked={method === 'Saved'}>
    <label class="pay-row-head"
      ><input
        type="radio"
        name="payment"
        value="Saved"
        bind:group={method}
      /><img
        class="pay-row-logo"
        src={`/images/payments/cards/${logo(saved.brand)}.svg`}
        alt=""
      /><span class="pay-row-title"
        ><strong>{saved.brand} ending {saved.last4}</strong><small
          >Expires {saved.expiry}</small
        ></span
      ></label
    >
    {#if method === 'Saved'}<div class="pay-row-body">
        <div class="field">
          <label for="saved-cvc">Security code</label><input
            id="saved-cvc"
            inputmode="numeric"
            autocomplete="cc-csc"
            placeholder={saved.brand === 'American Express' ? '1234' : '123'}
            value={cvc}
            oninput={(event) => {
              cvc = digits(event.currentTarget.value).slice(
                0,
                saved.brand === 'American Express' ? 4 : 3,
              );
              event.currentTarget.value = cvc;
            }}
            onblur={() => (cvcTouched = true)}
            aria-invalid={cvcTouched && !!savedCvc}
          />{#if cvcTouched && savedCvc}<p class="field-error">
              {savedCvc}
            </p>{/if}
        </div>
        <p class="pay-note">
          Billing: {[
            saved.billing_line1,
            saved.billing_city,
            saved.billing_province,
            saved.billing_postal,
          ]
            .filter(Boolean)
            .join(', ')}
        </p>
      </div>{/if}
  </div>{/if}
<div class="pay-row" class:picked={method === 'Card'}>
  <label class="pay-row-head"
    ><input type="radio" name="payment" value="Card" bind:group={method} /><svg
      aria-hidden="true"
      viewBox="0 0 24 24"
      width="24"
      height="24"
      fill="none"
      stroke="currentColor"
      stroke-width="1.5"
      ><rect x="2" y="4" width="20" height="16" rx="3" /><path
        d="M2 9h20m-16 6h4"
      /></svg
    ><span class="pay-row-title"
      ><strong>{saved ? 'Use a different card' : 'Credit or debit card'}</strong
      ></span
    ></label
  >
  {#if method === 'Card'}
    <div class="pay-row-body">
      <CardForm
        bind:value={fresh}
        bind:ready={freshReady}
        {address}
        prefix="pay"
      />
      <label class="check-label"
        ><input type="checkbox" bind:checked={saveCard} /> Save this card and billing
        address for next time</label
      >
      {#if errors.card_brand || errors.card_last4 || errors.billing_line1}<p
          class="field-error"
          role="alert"
        >
          Check your card and billing details.
        </p>{/if}
    </div>
  {/if}
</div>

<div class="payment-divider"><span>or pay in person</span></div>
<label class="cash-option" class:picked={method === 'Cash'}
  ><input type="radio" name="payment" value="Cash" bind:group={method} /><svg
    aria-hidden="true"
    viewBox="0 0 24 24"
    width="24"
    height="24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.5"
    ><rect x="2" y="5" width="20" height="14" rx="2" /><circle
      cx="12"
      cy="12"
      r="3"
    /><path d="M5 8v1m14 6v1" /></svg
  ><span><strong>Cash on Delivery</strong><span>Pay at your visit</span></span
  ></label
>
