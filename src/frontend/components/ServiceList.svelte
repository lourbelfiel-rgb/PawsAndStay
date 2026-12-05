<script lang="ts">
  import { Link } from '@inertiajs/svelte';
  import { money, type Service } from '../types';
  import ServiceDetails from './ServiceDetails.svelte';
  let {
    services,
    heading = 'h2',
  }: { services: Service[]; heading?: 'h2' | 'h3' } = $props();
</script>

<div class="service-list">
  {#each services as service (service.id)}
    <Link class="service-row service-link" href={`/services/${service.id}`}>
      <ServiceDetails {service} {heading} />
      <span class="service-price"
        ><small>From</small>{money(service.price)}</span
      >
      <span class="service-book" aria-hidden="true">→</span>
    </Link>
  {:else}<p>Services are unavailable. Please try again later.</p>{/each}
</div>
