<script lang="ts">
  import type { Snippet } from 'svelte';
  let {
    title,
    narrow = false,
    children,
  }: {
    title: string;
    narrow?: boolean;
    children: Snippet;
  } = $props();
</script>

<section class="workspace" class:narrow aria-labelledby="page-title">
  <div class="page-heading">
    <h1 id="page-title">{title}</h1>
  </div>
  {@render children()}
</section>
