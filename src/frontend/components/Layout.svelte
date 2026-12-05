<script lang="ts">
  import Avatar from './Avatar.svelte';
  import { Link, router, usePage } from '@inertiajs/svelte';
  import { onMount, type Snippet } from 'svelte';
  import type { SharedProps } from '../types';
  import Chat from './Chat.svelte';
  import TabNav from './TabNav.svelte';

  let { children }: { children?: Snippet } = $props();
  const page = usePage<SharedProps>();
  const shared = $derived(page.props);
  const tabs = $derived([
    {
      label: 'Home',
      href: '/',
      active: page.component === 'Home',
    },
    {
      label: 'Services',
      href: '/services',
      active: page.component === 'Services' || page.component === 'Service',
    },
    ...(shared.auth.admin
      ? [
          {
            label: 'Admin',
            href: '/admin',
            active:
              page.component === 'Admin' || page.component === 'AdminBooking',
            separated: true,
          },
        ]
      : shared.auth.user
        ? [
            {
              label: 'Visits',
              href: '/dashboard',
              active: page.component === 'Dashboard',
              separated: true,
            },
          ]
        : []),
  ]);
  onMount(() => {
    let previousPath = page.url.split('?')[0];
    const unsubscribe = router.on('navigate', (event) => {
      const path = event.detail.page.url.split('?')[0];
      if (path !== previousPath)
        document
          .querySelector<HTMLElement>('main')
          ?.focus({ preventScroll: true });
      previousPath = path;
    });
    return () => {
      unsubscribe();
    };
  });
</script>

<a class="skip-link" href="#main">Skip to content</a>
<header class="top" class:on-hero={page.component === 'Home'}>
  <Link class="brand" href="/"
    ><img src="/Logo.webp" alt="" /><span>Paws &amp; Stay</span></Link
  >
  <nav class="site-navigation" aria-label="Main navigation">
    <TabNav items={tabs} />
    <div class="nav-actions">
      {#if shared.auth.user && !shared.auth.admin}
        <Link
          class="nav-icon"
          href="/profile"
          aria-label="Account"
          title="Account"
          aria-current={page.component === 'Profile' ? 'page' : undefined}
        >
          {#if shared.auth.user.avatar}<Avatar
              user={shared.auth.user}
            />{:else}<svg
              aria-hidden="true"
              viewBox="0 0 24 24"
              width="22"
              height="22"
              fill="none"
              stroke="currentColor"
              stroke-width="1.7"
              stroke-linecap="round"
              ><circle cx="12" cy="8" r="4" /><path
                d="M4 21v-2a8 8 0 0 1 16 0v2"
              /></svg
            >{/if}
        </Link>
      {/if}
      {#if shared.auth.user || shared.auth.admin}
        <Link
          class="nav-icon"
          href="/logout"
          method="post"
          as="button"
          preserveState={false}
          replace
          onsuccess={() => router.flushAll()}
          aria-label="Log out"
          title="Log out"
        >
          <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            width="22"
            height="22"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            ><path d="M9 4H4v16h5m5-13 5 5-5 5m-6-5h11" /></svg
          >
        </Link>
      {:else}<Link class="nav-cta" href="/login">Account</Link>{/if}
    </div>
  </nav>
</header>
<main id="main" tabindex="-1">
  {#if shared.flash}<p class="flash" role="status">{shared.flash}</p>{/if}
  {@render children?.()}
</main>
{#if page.component === 'Home'}
  <footer>
    <Link class="footer-brand" href="/">Paws &amp; Stay</Link>
    <span>Talibon, Bohol</span>
    <span>Mon–Fri 8–6<br />Sat 9–5</span>
  </footer>
{/if}
{#if shared.auth.user && !shared.auth.admin}<Chat />{/if}
