<script lang="ts">
  import { router, useForm } from '@inertiajs/svelte';
  import { onMount } from 'svelte';
  import type { Booking, ChatThread, PaymentRow, Service, User } from '../types';
  import { api } from '../api';
  import { norm, openRefund } from '../admin';
  import Overview from '../components/admin/Overview.svelte';
  import BookingsTable from '../components/admin/BookingsTable.svelte';
  import Schedule from '../components/admin/Schedule.svelte';
  import Refunds from '../components/admin/Refunds.svelte';
  import Support from '../components/admin/Support.svelte';
  import Payments from '../components/admin/Payments.svelte';
  import Clients from '../components/admin/Clients.svelte';
  import ServiceTable from '../components/admin/ServiceTable.svelte';
  import Field from '../components/Field.svelte';
  import Errors from '../components/Errors.svelte';

  let {
    bookings,
    services,
    images,
    canUpload,
    users,
    admins,
    logins,
    today,
    chats,
    payments,
    acceptedToday,
  }: {
    bookings: Booking[];
    services: Service[];
    images: string[];
    canUpload: boolean;
    users: User[];
    admins: { id: number; email: string }[];
    logins: { email: string; at: string }[];
    today: string;
    chats: ChatThread[];
    payments: PaymentRow[];
    acceptedToday: number;
  } = $props();

  const views = [
    'overview',
    'bookings',
    'schedule',
    'payments',
    'refunds',
    'support',
    'services',
    'clients',
    'staff',
  ] as const;
  type View = (typeof views)[number];
  const titles: Record<View, string> = {
    overview: 'Overview',
    bookings: 'Bookings',
    schedule: 'Schedule',
    payments: 'Payments',
    refunds: 'Refunds',
    support: 'Support',
    services: 'Services',
    clients: 'Clients',
    staff: 'Staff',
  };
  const icons: Record<View, string> = {
    overview: 'M3 13h7V4H3zm11 7h7V4h-7zM3 20h7v-4H3z',
    bookings: 'M5 4h14v16H5zM9 9h6M9 13h6M9 17h3',
    schedule: 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
    payments: 'M3 6h18v12H3zM3 10h18M7 15h3',
    refunds: 'M4 12a8 8 0 1 0 3-6.2M4 4v4h4',
    support:
      'M21 11.500a8.400 8.400 0 0 1-12.300 7.400L3 21l1.900-5.700A8.400 8.400 0 1 1 21 11.500zM8 11h8M8 15h5',
    services:
      'M12 21s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.600-7 10-7 10z',
    clients:
      'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21v-1a6 6 0 0 1 12 0v1M16 3.100a4 4 0 0 1 0 7.800M22 21v-1a6 6 0 0 0-4-5.600',
    staff: 'M12 3l8 3v6c0 4.500-3.400 8-8 9-4.600-1-8-4.500-8-9V6z',
  };
  let view = $state<View>('overview');
  const awaiting = $derived(
    bookings.filter((b) => norm(b.status) === 'Pending Confirmation').length,
  );
  const refundsOpen = $derived(bookings.filter(openRefund).length);
  let live = $state<ChatThread[] | null>(null);
  const threads = $derived(live ?? chats);
  const waiting = $derived(threads.filter((t) => t.staff_unread).length);
  const badges = $derived<Partial<Record<View, number>>>({
    bookings: awaiting,
    refunds: refundsOpen,
    support: waiting,
  });
  async function refreshChats() {
    if (document.hidden) return;
    live = (await api<{ threads: ChatThread[] }>('/admin/chats', 'GET'))
      .threads;
  }
  const form = useForm({ email: '', password: '' });

  onMount(() => {
    const read = () => {
      const hash = location.hash.slice(1) as View;
      if (views.includes(hash)) view = hash;
    };
    read();
    addEventListener('hashchange', read);
    const timer = setInterval(() => refreshChats().catch(() => {}), 5000);
    return () => {
      removeEventListener('hashchange', read);
      clearInterval(timer);
    };
  });
  function go(next: string) {
    view = next as View;
    history.replaceState(null, '', `#${next}`);
    document.getElementById('adm-top')?.scrollIntoView({ block: 'start' });
  }
</script>

<svelte:head
  ><title>{titles[view]} | Administration | Paws &amp; Stay</title></svelte:head
>
<div class="adm">
  <aside class="adm-side">
    <nav aria-label="Administration sections">
      {#each views as v}
        <button
          type="button"
          class="adm-link"
          aria-current={view === v ? 'page' : undefined}
          onclick={() => go(v)}
        >
          <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            width="20"
            height="20"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"><path d={icons[v]} /></svg
          >
          <span>{titles[v]}</span>
          {#if badges[v]}<b
              class="badge"
              aria-label={`${badges[v]} need attention`}>{badges[v]}</b
            >{/if}
        </button>
      {/each}
    </nav>
  </aside>
  <section class="adm-main" id="adm-top">
    <header class="adm-head">
      <h1>{titles[view]}</h1>
      {#if view === 'overview'}<p>
          {acceptedToday} confirmed today · {awaiting} awaiting your review
        </p>{/if}
    </header>
    {#if view === 'overview'}
      <Overview {bookings} {today} clients={users.length} {logins} {go} />
    {:else if view === 'bookings'}
      <BookingsTable {bookings} />
    {:else if view === 'schedule'}
      <Schedule {bookings} {today} />
    {:else if view === 'payments'}
      <Payments {payments} />
    {:else if view === 'refunds'}
      <Refunds {bookings} />
    {:else if view === 'support'}
      <Support {threads} refresh={refreshChats} />
    {:else if view === 'services'}
      <ServiceTable {services} {images} {canUpload} />
    {:else if view === 'clients'}
      <Clients {users} {bookings} />
    {:else}
      <div class="adm-grid">
        <section class="panel" aria-labelledby="admins-h">
          <header class="panel-head">
            <h2 id="admins-h">Administrators</h2>
          </header>
          <ul class="agenda">
            {#each admins as admin (admin.id)}<li>
                <div><span>{admin.email}</span></div>
              </li>{/each}
          </ul>
        </section>
        <section class="panel" aria-labelledby="add-h">
          <header class="panel-head">
            <h2 id="add-h">Add administrator</h2>
          </header>
          <form
            class="stack-form"
            onsubmit={(event) => {
              event.preventDefault();
              form.post('/admin/admins', { onSuccess: () => form.reset() });
            }}
          >
            <Errors errors={form.errors} />
            <Field
              name="staff-email"
              label="Email"
              type="email"
              autocomplete="email"
              bind:value={form.email}
            />
            <Field
              name="staff-password"
              label="Password (12+ characters, number and symbol)"
              type="password"
              autocomplete="new-password"
              bind:value={form.password}
            />
            <button class="btn" disabled={form.processing}
              >Add administrator</button
            >
          </form>
        </section>
      </div>
    {/if}
  </section>
</div>
