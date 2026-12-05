<script lang="ts">
  import type { Service } from '../types';
  let { service, heading = 'h3' }: { service: Service; heading?: 'h2' | 'h3' } =
    $props();
</script>

<div class="service-details">
  <div class="pic">
    <img src={service.art} alt="" loading="lazy" width="160" height="160" />
  </div>
  <div class="service-copy">
    <svelte:element this={heading}>{service.name}</svelte:element>
    <p>{service.descr}</p>
  </div>
</div>
