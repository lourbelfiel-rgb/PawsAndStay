<script lang="ts">
  import { Link, router } from '@inertiajs/svelte';
  import { onMount } from 'svelte';
  import Lenis from 'lenis';
  import { money, type Service } from '../types';
  import {
    careCategories,
    categoryFor,
    type CareCategory,
  } from '../service-catalog';
  let { services }: { services: Service[] } = $props();
  let catalog: HTMLDivElement;
  let category = $state<CareCategory>('All care');
  let query = $state('');
  let sort = $state('recommended');
  let picked = $state<number[]>(
    typeof window === 'undefined'
      ? []
      : (new URLSearchParams(window.location.search).get('services') ?? '')
          .split(',')
          .map(Number)
          .filter(Boolean),
  );
  const chosen = $derived(services.filter((s) => picked.includes(s.id)));
  const total = $derived(chosen.reduce((sum, s) => sum + s.price, 0));
  function toggle(id: number) {
    picked = picked.includes(id)
      ? picked.filter((item) => item !== id)
      : [...picked, id];
  }
  function proceed() {
    router.visit(`/checkout?services=${picked.join(',')}`);
  }
  const visible = $derived.by(() => {
    const term = query.trim().toLowerCase();
    const result = services.filter(
      (service) =>
        (category === 'All care' || categoryFor(service) === category) &&
        (!term ||
          `${service.name} ${service.descr}`.toLowerCase().includes(term)),
    );
    if (sort === 'lowest') result.sort((a, b) => a.price - b.price);
    if (sort === 'highest') result.sort((a, b) => b.price - a.price);
    return result;
  });
  function reset() {
    query = '';
    category = 'All care';
    sort = 'recommended';
  }
  onMount(() => {
    const header = document.querySelector<HTMLElement>('.top');
    const updateHeader = () =>
      catalog.style.setProperty(
        '--catalog-header-height',
        `${header?.getBoundingClientRect().height ?? 0}px`,
      );
    const observer = new ResizeObserver(updateHeader);
    if (header) observer.observe(header);
    updateHeader();
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let lenis: Lenis | undefined;
    const syncMotion = () => {
      lenis?.destroy();
      lenis = motion.matches
        ? undefined
        : new Lenis({
            autoRaf: true,
            lerp: 0.085,
            smoothWheel: true,
            syncTouch: false,
            anchors: true,
            allowNestedScroll: true,
            virtualScroll: ({ event }) => !event.ctrlKey,
          });
    };
    syncMotion();
    motion.addEventListener('change', syncMotion);
    return () => {
      observer.disconnect();
      motion.removeEventListener('change', syncMotion);
      lenis?.destroy();
    };
  });
</script>

{#snippet arrow()}
  <svg
    aria-hidden="true"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.7"><path d="M5 19 19 5M5 5h14v14" /></svg
  >
{/snippet}
<svelte:head
  ><title>Find their care · Paws &amp; Stay</title><meta
    name="description"
    content="Explore in-home pet sitting, dog walks, cat visits, puppy care, wellness and home safety services in Talibon, Bohol."
  /></svelte:head
>
<div class="care-catalog" bind:this={catalog}>
  <div class="catalog-opening">
    <section class="catalog-intro" aria-labelledby="catalog-title">
      <div class="catalog-intro-copy">
        <h1 id="catalog-title">Good care.<br />For every kind<br />of day.</h1>

        <a class="catalog-primary" href="#find-care"
          >Services <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"><path d="M12 4v16m-6-6 6 6 6-6" /></svg
          ></a
        >
      </div>
      <div class="catalog-intro-image">
        <img
          src="/images/services-cover.jpg"
          alt="Two dogs enjoying a run together outdoors"
          fetchpriority="high"
        />
      </div>
    </section>
  </div>
  <section class="catalog-browser" id="find-care" aria-labelledby="find-title">
    <div class="catalog-heading">
      <div>
        <h2 id="find-title">Services</h2>
      </div>
    </div>
    <div class="catalog-controls">
      <div
        class="catalog-filters"
        role="group"
        aria-label="Filter by care category"
      >
        {#each careCategories as item}<button
            type="button"
            class:selected={category === item}
            aria-pressed={category === item}
            onclick={() => (category = item)}
            >{item}<span
              >{item === 'All care'
                ? services.length
                : services.filter((s) => categoryFor(s) === item).length}</span
            ></button
          >{/each}
      </div>
      <div class="catalog-search">
        <svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"
          ><circle cx="10.5" cy="10.5" r="6.5" /><path d="m16 16 5 5" /></svg
        ><label class="visually-hidden" for="care-search">Search services</label
        ><input
          id="care-search"
          type="search"
          placeholder="Search"
          bind:value={query}
        />
      </div>
    </div>
    <div class="catalog-results">
      <p aria-live="polite">
        {visible.length}
        {visible.length === 1 ? 'service' : 'services'}{query.trim()
          ? ` matching “${query.trim()}”`
          : ''}
      </p>
      <label for="care-sort"
        ><span class="visually-hidden">Sort by</span><select
          id="care-sort"
          bind:value={sort}
          ><option value="recommended">Recommended</option><option
            value="lowest">Price: low to high</option
          ><option value="highest">Price: high to low</option></select
        ></label
      >
    </div>
    <div class="catalog-grid">
      {#each visible as service (service.id)}
        <article class="catalog-card">
          <Link
            class="catalog-card-image"
            href={`/services/${service.id}`}
            aria-label={`View ${service.name}`}
            ><img
              src={service.art}
              alt=""
              loading="lazy"
              width="720"
              height="540"
            /></Link
          >
          <div class="catalog-card-content">
            <div class="catalog-card-heading">
              <h3>
                <Link href={`/services/${service.id}`}>{service.name}</Link>
              </h3>
              <span class="catalog-card-price"
                ><small>From</small>{money(service.price)}</span
              >
            </div>

            <div class="catalog-card-actions">
              <Link href={`/services/${service.id}`}
                >Details {@render arrow()}</Link
              ><button
                type="button"
                class="catalog-pick"
                class:picked={picked.includes(service.id)}
                aria-pressed={picked.includes(service.id)}
                aria-label={`${picked.includes(service.id) ? 'Remove' : 'Add'} ${service.name}`}
                onclick={() => toggle(service.id)}
              >
                <svg
                  aria-hidden="true"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  ><path
                    d={picked.includes(service.id)
                      ? 'm5 12.5 4.5 4.5L19 7.5'
                      : 'M12 5v14M5 12h14'}
                  /></svg
                >{picked.includes(service.id) ? 'Added' : 'Add'}
              </button>
            </div>
          </div>
        </article>
      {:else}<div class="catalog-empty">
          <h3>No matches.</h3>

          <button type="button" onclick={reset}>Clear filters</button>
        </div>{/each}
    </div>
  </section>
  {#if chosen.length}<div
      class="catalog-tray"
      role="region"
      aria-label="Selected services"
    >
      <p aria-live="polite">
        <strong
          >{chosen.length}
          {chosen.length === 1 ? 'service' : 'services'}</strong
        >
        <span>{money(total)}</span>
      </p>
      <button type="button" class="catalog-clear" onclick={() => (picked = [])}
        >Clear</button
      >
      <button type="button" class="catalog-primary" onclick={proceed}
        >Choose a time {@render arrow()}</button
      >
    </div>{/if}
</div>
