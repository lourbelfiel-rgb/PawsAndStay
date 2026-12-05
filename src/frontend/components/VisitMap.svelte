<script lang="ts">
  import { onMount } from 'svelte';
  import { router } from '@inertiajs/svelte';
  import L from 'leaflet';
  import type { MapMark } from '../types';

  let {
    marks,
    height = 320,
    label = 'Visit map',
  }: { marks: MapMark[]; height?: number; label?: string } = $props();
  let container: HTMLDivElement;
  let map: L.Map;
  let layer: L.LayerGroup;
  let failed = $state(false);
  const pin = L.divIcon({
    className: 'address-pin',
    html: '<span></span>',
    iconSize: [30, 40],
    iconAnchor: [15, 40],
    popupAnchor: [0, -36],
  });
  const esc = (value: string) =>
    value.replace(
      /[&<>"']/g,
      (c) =>
        ({
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          '"': '&quot;',
          "'": '&#39;',
        })[c]!,
    );

  function draw() {
    layer.clearLayers();
    const points: L.LatLngTuple[] = [];
    for (const mark of marks) {
      points.push([mark.lat, mark.lng]);
      const marker = L.marker([mark.lat, mark.lng], {
        icon: pin,
        title: mark.title,
        keyboard: true,
      }).addTo(layer);
      if (mark.detail || mark.href)
        marker.bindPopup(
          `<strong>${esc(mark.title)}</strong>${mark.detail ? `<br>${esc(mark.detail)}` : ''}${mark.href ? `<br><a href="${esc(mark.href)}" data-visit>Open visit</a>` : ''}`,
        );
    }
    if (points.length === 1) map.setView(points[0], 16);
    else if (points.length)
      map.fitBounds(points, { padding: [40, 40], maxZoom: 16 });
  }

  onMount(() => {
    map = L.map(container, { scrollWheelZoom: false }).setView(
      [10.149, 124.326],
      13,
    );
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution:
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    })
      .on('tileerror', () => (failed = true))
      .on('tileload', () => (failed = false))
      .addTo(map);
    layer = L.layerGroup().addTo(map);
    draw();
    const click = (event: Event) => {
      const link = (event.target as HTMLElement).closest<HTMLAnchorElement>(
        'a[data-visit]',
      );
      if (link) {
        event.preventDefault();
        router.visit(link.getAttribute('href')!);
      }
    };
    container.addEventListener('click', click);
    const observer = new ResizeObserver(() => map.invalidateSize());
    observer.observe(container);
    return () => {
      container.removeEventListener('click', click);
      observer.disconnect();
      map.remove();
    };
  });

  $effect(() => {
    marks;
    if (map && layer) draw();
  });
</script>

<svelte:head
  ><link rel="stylesheet" href="/vendor/leaflet/leaflet.css" /></svelte:head
>
<div class="visit-map">
  <div
    class="visit-map-canvas"
    style:height={`${height}px`}
    bind:this={container}
    role="region"
    aria-label={label}
  ></div>
  {#if failed}<p class="field-error" role="status">
      Map tiles could not load. Addresses are still listed.
    </p>{/if}
</div>
