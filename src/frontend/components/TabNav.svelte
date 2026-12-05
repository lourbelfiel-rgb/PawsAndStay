<script lang="ts">
  import { Link } from '@inertiajs/svelte';
  import { onMount } from 'svelte';
  import gsap from 'gsap';
  let {
    items,
  }: {
    items: {
      label: string;
      href: string;
      active: boolean;
      section?: boolean;
      separated?: boolean;
    }[];
  } = $props();
  let root: HTMLDivElement | undefined = $state();
  let indicator: HTMLSpanElement | undefined = $state();
  let ready = false;
  function update(animate = true) {
    if (!root || !indicator) return;
    const active = root.querySelector<HTMLElement>('[aria-current]');
    gsap.to(indicator, {
      x: active?.offsetLeft ?? 0,
      width: active?.offsetWidth ?? 0,
      opacity: active ? 1 : 0,
      duration:
        !animate ||
        !ready ||
        matchMedia('(prefers-reduced-motion: reduce)').matches
          ? 0
          : 0.3,
      ease: 'power3.out',
      overwrite: true,
    });
  }
  $effect(() => {
    items;
    update();
    ready = true;
    return () => {
      if (indicator) gsap.killTweensOf(indicator);
    };
  });
  onMount(() => {
    const resize = () => update(false);
    const observer = new ResizeObserver(resize);
    if (root) observer.observe(root);
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    motion.addEventListener('change', resize);
    return () => {
      observer.disconnect();
      motion.removeEventListener('change', resize);
    };
  });
</script>

<div class="navigation-tabs" bind:this={root}>
  <span class="tab-indicator" bind:this={indicator} aria-hidden="true"></span>
  {#each items as item (item.label)}
    {#if item.separated}<span class="tab-sep" aria-hidden="true"></span>{/if}
    {#if item.section}
      <a
        class="nav-tab"
        href={item.href}
        aria-current={item.active ? 'location' : undefined}>{item.label}</a
      >
    {:else}
      <Link
        class="nav-tab"
        href={item.href}
        aria-current={item.active ? 'page' : undefined}>{item.label}</Link
      >
    {/if}
  {/each}
</div>
