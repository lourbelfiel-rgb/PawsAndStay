<script lang="ts">
  import { Link } from '@inertiajs/svelte';
  import { money, type Service } from '../types';
  import { categoryFor, careNotes } from '../service-catalog';
  let { service, services }: { service: Service; services: Service[] } =
    $props();
  const MAX_EXTRA = 8;
  let blocks = $state(0);
  const rate = $derived(service.overtime_rate ?? 0);
  const canExtend = $derived(!!service.time_based && rate > 0);
  const total = $derived(service.price + (canExtend ? blocks * rate : 0));
  const minutes = $derived((service.included_minutes ?? 60) + blocks * 30);
  const duration = $derived(
    minutes % 60 === 0
      ? `${minutes / 60} hr`
      : `${Math.floor(minutes / 60) ? `${Math.floor(minutes / 60)} hr ` : ''}${minutes % 60} min`,
  );
  const bookHref = $derived(
    `/checkout?service=${service.id}${canExtend && blocks ? `&extra=${service.id}:${blocks}` : ''}`,
  );
  const notes = $derived(careNotes[service.name]);
  const related = $derived(
    services
      .filter(
        (s) => s.id !== service.id && categoryFor(s) === categoryFor(service),
      )
      .slice(0, 3),
  );
</script>

<svelte:head><title>{service.name} · Paws &amp; Stay</title></svelte:head>
<div class="care-detail">
  <Link class="care-back" href="/services">← All services</Link>
  <section class="care-detail-main" aria-labelledby="service-title">
    <div class="care-detail-photo">
      <img src={service.art} alt="" width="960" height="1080" />
    </div>
    <div class="care-detail-copy">
      <h1 id="service-title">{service.name}</h1>
      {#if !notes}<p class="care-detail-description">{service.descr}</p>{/if}
      <p class="care-detail-price"><small>{blocks ? 'Total' : 'From'}</small>{money(total)}</p>
      {#if service.included_minutes}<p class="care-detail-note">
          Includes {service.included_minutes} minutes. Extra time is {money(
            service.overtime_rate ?? 0,
          )} per 30 minutes.
        </p>{/if}
      {#if canExtend}<div
          class="extra-time detail-extra"
          role="group"
          aria-label="Extra time"
        >
          <span>Extra time</span>
          <button
            type="button"
            aria-label="Remove 30 minutes"
            disabled={blocks === 0}
            onclick={() => (blocks = Math.max(0, blocks - 1))}>−</button
          ><output aria-live="polite"
            >{blocks ? `+${blocks * 30} min` : 'None'}</output
          ><button
            type="button"
            aria-label="Add 30 minutes"
            disabled={blocks >= MAX_EXTRA}
            onclick={() => (blocks = Math.min(MAX_EXTRA, blocks + 1))}>+</button
          >{#if blocks}<em>{duration} total</em>{/if}
        </div>{/if}
      {#if notes}<div class="care-inclusions">
          <h2>What’s included</h2>
          <ul>
            {#each notes.included as item}<li>{item}</li>{/each}
          </ul>
        </div>

        {#if notes.note}<p class="care-detail-note">{notes.note}</p>{/if}{/if}
      <Link
        class="catalog-primary"
        href={bookHref}
        aria-label={`Book ${service.name}`}
        >Book<svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"><path d="M5 19 19 5M5 5h14v14" /></svg
        ></Link
      >
    </div>
  </section>
  {#if related.length}<section
      class="care-related"
      aria-labelledby="related-title"
    >
      <h2 id="related-title">Related services</h2>
      <div>
        {#each related as item}<Link href={`/services/${item.id}`}
            ><img src={item.art} alt="" loading="lazy" /><span
              >{item.name}<small>From {money(item.price)}</small></span
            ></Link
          >{/each}
      </div>
    </section>{/if}
</div>
