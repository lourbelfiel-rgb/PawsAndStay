<script lang="ts">
  import { Link, useForm } from '@inertiajs/svelte';
  import { tick, untrack } from 'svelte';
  import {
    money,
    addressText,
    type Address,
    type SavedCard,
    type Service,
  } from '../types';
  import TimePicker from '../components/TimePicker.svelte';
  import AddressBook from '../components/AddressBook.svelte';
  import PaymentMethods from '../components/PaymentMethods.svelte';

  let {
    services,
    today,
    addresses,
    savedCard = null,
  }: {
    services: Service[];
    today: string;
    addresses: Address[];
    savedCard?: SavedCard | null;
  } = $props();
  let savedAddresses = $state(untrack(() => addresses));
  const query =
    typeof window === 'undefined'
      ? new URLSearchParams()
      : new URLSearchParams(window.location.search);
  const requested = (query.get('services') ?? query.get('service') ?? '')
    .split(',')
    .map(Number);
  const form = useForm(() => ({
    services: services
      .filter((service) => requested.includes(service.id))
      .map((service) => service.id),
    extra: Object.fromEntries(
      (query.get('extra') ?? '')
        .split(',')
        .map((pair) => pair.split(':').map(Number))
        .filter(
          ([id, n]) =>
            requested.includes(id) &&
            services.find((s) => s.id === id)?.time_based &&
            Number.isInteger(n) &&
            n > 0 &&
            n <= 8,
        ),
    ) as Record<number, number>,
    date: '',
    time: '',
    notes: '',
    address_id:
      addresses.find((address) => address.is_default)?.id ??
      addresses[0]?.id ??
      (null as number | null),
    payment_method: savedCard ? 'Saved' : 'Cash',
    card_brand: '',
    card_last4: '',
    billing_line1: '',
    billing_city: '',
    billing_province: '',
    billing_postal: '',
    billing_country: 'Philippines',
  }));
  let card = $state<Record<string, string>>({});
  let cardReady = $state(false);
  let saveCard = $state(false);
  let paying = $state('');
  let step = $state(0);
  let editedAddress = $state<Address | null | undefined>(undefined);
  let heading: HTMLHeadingElement;
  let timeReady = $state(false);
  let requestError = $state('');
  const selectedServices = $derived(
    services.filter((service) => form.services.includes(service.id)),
  );
  const MAX_EXTRA = 8;
  const blocksOf = (service: Service) => form.extra[service.id] ?? 0;
  const linePrice = (service: Service) =>
    service.price + blocksOf(service) * (service.overtime_rate ?? 0);
  const minutesOf = (service: Service) =>
    (service.included_minutes ?? 60) + blocksOf(service) * 30;
  const duration = (minutes: number) =>
    minutes % 60 === 0
      ? `${minutes / 60} hr`
      : `${Math.floor(minutes / 60) ? `${Math.floor(minutes / 60)} hr ` : ''}${minutes % 60} min`;
  function addTime(service: Service, change: number) {
    form.extra = {
      ...form.extra,
      [service.id]: Math.min(MAX_EXTRA, Math.max(0, blocksOf(service) + change)),
    };
  }
  const total = $derived(
    selectedServices.reduce((sum, service) => sum + linePrice(service), 0),
  );
  const chosenAddress = $derived(
    savedAddresses.find((address) => address.id === form.address_id),
  );
  const scheduled = $derived(
    !!form.services.length && !!form.date && !!form.time && timeReady,
  );

  async function go(next: number) {
    step = next;
    await tick();
    heading.focus({ preventScroll: true });
    document
      .querySelector('.checkout-workspace')
      ?.scrollIntoView({ behavior: 'instant', block: 'start' });
  }
  async function submit(event: SubmitEvent) {
    event.preventDefault();
    requestError = '';
    form.clearErrors();
    const online =
      form.payment_method === 'Card' || form.payment_method === 'Saved';
    if (online && !cardReady) return;
    if (form.payment_method !== 'Cash') {
      paying = online
        ? 'Verifying your card'
        : `Connecting to ${form.payment_method}`;
      await new Promise((resolve) => setTimeout(resolve, 1400));
      paying = 'Payment approved';
      await new Promise((resolve) => setTimeout(resolve, 700));
    }
    form
      .transform((data) => ({
        ...data,
        extra: Object.fromEntries(
          data.services.map((id) => [id, data.extra[id] ?? 0]),
        ),
        ...(online ? card : {}),
        payment_method: online ? 'Card' : data.payment_method,
      }))
      .post('/bookings', {
        onFinish: () => (paying = ''),
        onError: (errors) => {
          if (
            errors.services ||
            errors.date ||
            errors.time ||
            errors.notes ||
            Object.keys(errors).some((key) => key.startsWith('services.'))
          )
            void go(0);
          else if (errors.address_id) void go(1);
        },
        onNetworkError: () => {
          requestError = 'Connection lost. Try again.';
          return false;
        },
        onHttpException: (response) => {
          requestError =
            response.status === 419
              ? 'Your session expired. Refresh and try again.'
              : 'Could not request this visit. Try again.';
          return false;
        },
      });
  }
</script>

<svelte:head><title>Checkout | Paws &amp; Stay</title></svelte:head>
<div class="checkout-workspace">
  <div class="checkout-main">
    <nav class="checkout-steps" aria-label="Checkout steps">
      {#each ['Time', 'Address', 'Payment'] as label, index}
        <button
          type="button"
          class:current={step === index}
          class:complete={step > index}
          aria-current={step === index ? 'step' : undefined}
          disabled={index > step}
          onclick={() => go(index)}
          ><span aria-hidden="true">{step > index ? '✓' : index + 1}</span
          >{label}</button
        >
      {/each}
    </nav>
    <h1 bind:this={heading} tabindex="-1">
      {step === 0 ? 'Pick a time.' : step === 1 ? 'Where to?' : 'Payment.'}
    </h1>
    {#if step === 0}
      <form
        class="page-form"
        onsubmit={(event) => {
          event.preventDefault();
          if (scheduled) void go(1);
        }}
      >
        <section class="checkout-picked" aria-label="Selected services">
          <div class="checkout-picked-head">
            <h2>
              {selectedServices.length}
              {selectedServices.length === 1 ? 'service' : 'services'}
            </h2>
            <Link href={`/services?services=${form.services.join(',')}`}
              >Change</Link
            >
          </div>
          <ul>
            {#each selectedServices as service (service.id)}<li>
                <img src={service.art} alt="" /><span class="picked-name"
                  >{service.name}<small>{duration(minutesOf(service))}</small></span
                ><strong>{money(linePrice(service))}</strong>
                {#if service.time_based && service.overtime_rate}<div
                    class="extra-time"
                    role="group"
                    aria-label={`Extra time for ${service.name}`}
                  >
                    <span>Extra time</span>
                    <button
                      type="button"
                      aria-label="Remove 30 minutes"
                      disabled={blocksOf(service) === 0}
                      onclick={() => addTime(service, -1)}>−</button
                    ><output aria-live="polite"
                      >{blocksOf(service) ? `+${blocksOf(service) * 30} min` : 'None'}</output
                    ><button
                      type="button"
                      aria-label="Add 30 minutes"
                      disabled={blocksOf(service) >= MAX_EXTRA}
                      onclick={() => addTime(service, 1)}>+</button
                    ><em>+{money(service.overtime_rate)} / 30 min</em>
                  </div>{/if}
              </li>{/each}
          </ul>
          {#if selectedServices.length > 1}<p class="field-hint">
              All on one date and time.
            </p>{/if}
        </section>
        {#if form.errors.services || form.errors['services.0']}<p
            class="field-error"
            role="alert"
          >
            {form.errors.services || form.errors['services.0']}
          </p>{/if}
        <TimePicker
          {today}
          bind:date={form.date}
          bind:time={form.time}
          bind:ready={timeReady}
          dateError={form.errors.date}
          timeError={form.errors.time}
        />
        <div class="field">
          <label for="notes"
            >Visit notes <span class="optional">Optional</span></label
          ><textarea id="notes" maxlength={500} bind:value={form.notes}
          ></textarea>{#if form.errors.notes}<p class="field-error">
              {form.errors.notes}
            </p>{/if}
        </div>
        <div class="form-actions">
          <button class="btn" disabled={!scheduled}>Continue</button>
        </div>
      </form>
    {:else if step === 1}
      <AddressBook
        bind:addresses={savedAddresses}
        bind:selected={form.address_id}
        bind:editing={editedAddress}
        picker
        onsave={() => go(2)}
      />
      {#if form.errors.address_id}<p role="alert" class="field-error">
          {form.errors.address_id}
        </p>{/if}
      {#if chosenAddress && editedAddress === undefined}<div
          class="form-actions checkout-next"
        >
          <button type="button" class="quiet-button" onclick={() => go(0)}
            >Back</button
          ><button type="button" class="btn" onclick={() => go(2)}
            >Continue</button
          >
        </div>{/if}
    {:else}
      <form
        class="checkout-confirm"
        onsubmit={submit}
        aria-busy={form.processing}
      >
        <PaymentMethods
          bind:method={form.payment_method}
          bind:card
          bind:cardReady
          bind:saveCard
          saved={savedCard}
          address={chosenAddress}
          errors={form.errors}
        />
        {#if requestError || form.errors.payment_method}<p
            class="field-error"
            role="alert"
          >
            {requestError || form.errors.payment_method}
          </p>{/if}
        <div class="form-actions checkout-next">
          <button
            type="button"
            class="quiet-button"
            disabled={form.processing}
            onclick={() => go(1)}>Back</button
          ><button
            class="btn"
            disabled={!!paying ||
              form.processing ||
              !scheduled ||
              !chosenAddress ||
              ((form.payment_method === 'Card' ||
                form.payment_method === 'Saved') &&
                !cardReady)}
            >{paying || form.processing
              ? 'Processing…'
              : form.payment_method === 'Cash'
                ? 'Request visit'
                : `Pay ${money(total)}`}</button
          >
        </div>
      </form>
    {/if}
  </div>
  <aside class="visit-summary" aria-label="Visit summary">
    <div class="summary-heading">
      <h2>Your visit</h2>
      <svg
        aria-hidden="true"
        viewBox="0 0 24 24"
        width="24"
        height="24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.5"
        ><path d="m3 11 9-8 9 8M5 9v12h14V9m-10 12v-7h6v7" /></svg
      >
    </div>
    {#if selectedServices.length}<div class="summary-services">
        {#each selectedServices as service (service.id)}<div>
            <img src={service.art} alt="" /><strong
              >{service.name}{#if blocksOf(service)}<small class="summary-extra"
                  >+{blocksOf(service) * 30} min</small
                >{/if}</strong
            ><span>{money(linePrice(service))}</span>
          </div>{/each}
      </div>{:else}<p class="subtle-label">No services chosen.</p>{/if}
    {#if form.date}<div class="summary-schedule">
        <span
          >{new Date(`${form.date}T12:00:00`).toLocaleDateString('en-PH', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
          })}</span
        ><span>{form.time}</span>
      </div>{/if}
    {#if step === 2}<div class="summary-schedule">
        <span>Payment</span><span
          >{form.payment_method === 'Cash'
            ? 'Cash on Delivery'
            : form.payment_method === 'Saved' || form.payment_method === 'Card'
              ? 'Card'
              : form.payment_method}</span
        >
      </div>{/if}
    {#if chosenAddress}<div class="summary-address">
        <strong>{chosenAddress.label}</strong>
        <p>{addressText(chosenAddress)}</p>
      </div>{/if}
    <div class="summary-total">
      <span>Total</span><strong>{money(total)}</strong>
    </div>
  </aside>
</div>
{#if paying}<div class="pay-overlay" role="status" aria-live="polite">
    <div>
      <span
        class="pay-spinner"
        class:done={paying === 'Payment approved'}
        aria-hidden="true"
      ></span>
      <p>{paying}</p>
      <small>Demo payment. No money is charged.</small>
    </div>
  </div>{/if}
