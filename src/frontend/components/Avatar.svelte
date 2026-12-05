<script lang="ts">
  import type { User } from '../types';
  let { user, preview = '' }: { user: User; preview?: string } = $props();
  const src = $derived(
    preview ||
      (user.avatar
        ? `/profile/avatar?v=${encodeURIComponent(user.avatar)}`
        : ''),
  );
</script>

{#if src}<img {src} alt="" />{:else}<span aria-hidden="true"
    >{user.first_name.slice(0, 1)}{user.last_name.slice(0, 1)}</span
  >{/if}
