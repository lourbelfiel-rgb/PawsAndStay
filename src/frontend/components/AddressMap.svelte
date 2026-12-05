<script lang="ts">
  import { onMount } from 'svelte';
  import L from 'leaflet';

  let {
    latitude = $bindable<number | null>(null),
    longitude = $bindable<number | null>(null),
    onplace,
    status = '',
  }: {
    latitude?: number | null;
    longitude?: number | null;
    onplace?: (lat: number, lng: number) => void;
    status?: string;
  } = $props();
  let container: HTMLDivElement;
  let map: L.Map;
  let marker: L.Marker | undefined;
  let locating = $state(false);
  let error = $state('');
  let mapError = $state(false);
  const pin = L.divIcon({
    className: 'address-pin',
    html: '<span></span>',
    iconSize: [30, 40],
    iconAnchor: [15, 40],
  });

  function place(lat: number, lng: number, notify = true) {
    latitude = Number(lat.toFixed(7));
    longitude = Number(lng.toFixed(7));
    if (notify) onplace?.(latitude, longitude);
    if (marker) marker.setLatLng([lat, lng]);
    else {
      marker = L.marker([lat, lng], {
        icon: pin,
        draggable: true,
        title: 'Address pin. Drag to move.',
      }).addTo(map);
      marker.on('dragend', () => {
        const point = marker!.getLatLng();
        place(point.lat, point.lng);
      });
    }
  }

  onMount(() => {
    const hasPin = latitude !== null && longitude !== null;
    map = L.map(container, { scrollWheelZoom: false }).setView(
      hasPin ? [Number(latitude), Number(longitude)] : [10.149, 124.326],
      hasPin ? 17 : 14,
    );
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution:
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    })
      .on('tileerror', () => (mapError = true))
      .on('tileload', () => (mapError = false))
      .addTo(map);
    if (hasPin) place(Number(latitude), Number(longitude), false);
    map.on('click', (event: L.LeafletMouseEvent) =>
      place(event.latlng.lat, event.latlng.lng),
    );
    const observer = new ResizeObserver(() => map.invalidateSize());
    observer.observe(container);
    return () => {
      observer.disconnect();
      map.remove();
    };
  });

  function locate() {
    error = '';
    if (!navigator.geolocation) {
      error =
        'Location is unavailable. You can drop a pin or enter your address.';
      return;
    }
    locating = true;
    navigator.geolocation.getCurrentPosition(
      (position) => {
        locating = false;
        place(position.coords.latitude, position.coords.longitude);
        map.setView([position.coords.latitude, position.coords.longitude], 17);
      },
      () => {
        locating = false;
        error =
          'Location is unavailable. You can drop a pin or enter your address.';
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
    );
  }
</script>

<svelte:head
  ><link rel="stylesheet" href="/vendor/leaflet/leaflet.css" /></svelte:head
>
<div class="address-map-wrap">
  <div
    class="address-map"
    bind:this={container}
    role="region"
    aria-label="Address map. Click to drop a pin, or use the pin-at-center button."
  ></div>
  <div class="map-actions">
    <button
      type="button"
      class="quiet-button"
      onclick={locate}
      disabled={locating}
    >
      <svg
        aria-hidden="true"
        viewBox="0 0 24 24"
        width="18"
        height="18"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        ><circle cx="12" cy="12" r="6" /><circle cx="12" cy="12" r="2" /><path
          d="M12 2v4m0 12v4M2 12h4m12 0h4"
        /></svg
      >
      {locating ? 'Locating…' : 'My location'}
    </button>
    <button
      type="button"
      class="quiet-button"
      onclick={() => {
        const center = map.getCenter();
        place(center.lat, center.lng);
      }}>Pin at center</button
    >
    {#if latitude !== null}<button
        type="button"
        class="icon-button"
        aria-label="Remove pin"
        onclick={() => {
          marker?.remove();
          marker = undefined;
          latitude = null;
          longitude = null;
        }}>×</button
      >{/if}
  </div>
  <p class="map-caption" role="status">
    {status ||
      (latitude !== null
        ? 'Pin selected.'
        : 'Drop a pin or enter your address below.')}
  </p>
  {#if mapError}<p class="field-error" role="status">
      Map unavailable. You can still enter your address below.
    </p>{/if}
  {#if error}<p class="field-error" role="alert">{error}</p>{/if}
</div>
