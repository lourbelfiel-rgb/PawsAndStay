<script lang="ts">
  import { money, type Booking, type User } from '../../types';
  import { isPaid, dayLabel } from '../../admin';
  let { users, bookings }: { users: User[]; bookings: Booking[] } = $props();
  let query = $state('');
  const stats = $derived(
    users.map((u) => {
      const own = bookings.filter((b) => b.user_id === u.id);
      return {
        ...u,
        visits: own.length,
        spent: own.reduce((s, b) => s + (isPaid(b) ? b.paid_amount : 0), 0),
        last: own
          .map((b) => b.date)
          .sort()
          .at(-1),
      };
    }),
  );
  const rows = $derived(
    stats.filter((u) =>
      `${u.first_name} ${u.last_name} ${u.email} ${u.phone}`
        .toLowerCase()
        .includes(query.trim().toLowerCase()),
    ),
  );
</script>

<div class="toolbar">
  <div class="field search">
    <label for="client-search">Search clients</label><input
      id="client-search"
      type="search"
      placeholder="Name, email or phone"
      bind:value={query}
    />
  </div>
</div>
<div class="table-wrap">
  <table class="data">
    <caption class="sr-only">Clients</caption>
    <thead
      ><tr
        ><th scope="col">Client</th><th scope="col">Phone</th><th scope="col"
          >Address</th
        ><th scope="col" class="num">Visits</th><th scope="col" class="num"
          >Spent</th
        ><th scope="col">Last visit</th></tr
      ></thead
    >
    <tbody>
      {#each rows as u (u.id)}
        <tr
          ><td
            ><strong>{u.first_name} {u.last_name}</strong><small
              >{u.email}</small
            ></td
          ><td>{u.phone}</td><td class="wrap-cell">{u.address || '—'}</td><td
            class="num">{u.visits}</td
          ><td class="num">{money(u.spent)}</td><td
            >{u.last
              ? dayLabel(u.last, {
                  month: 'short',
                  day: 'numeric',
                  year: 'numeric',
                })
              : '—'}</td
          ></tr
        >
      {:else}<tr><td colspan="6" class="empty">No clients match.</td></tr
        >{/each}
    </tbody>
  </table>
</div>
