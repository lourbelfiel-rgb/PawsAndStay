<script lang="ts">
  import { usePage, useForm, router } from '@inertiajs/svelte';
  import { onDestroy, untrack } from 'svelte';
  import type { Address, SavedCard, SharedProps } from '../types';
  import Field from '../components/Field.svelte';
  import Avatar from '../components/Avatar.svelte';
  import AddressBook from '../components/AddressBook.svelte';
  import BillingDetails from '../components/BillingDetails.svelte';

  let {
    addresses,
    savedCard = null,
  }: { addresses: Address[]; savedCard?: SavedCard | null } = $props();
  let savedAddresses = $state(untrack(() => addresses));
  let active = $state('Profile');
  let picker: HTMLInputElement;
  let preview = $state('');
  let uploading = $state(false);
  let photoError = $state('');
  const page = usePage<SharedProps>();
  const user = $derived(page.props.auth.user!);
  const form = useForm(() => ({
    first_name: user.first_name,
    last_name: user.last_name,
    phone: user.phone,
  }));
  const tabs = ['Profile', 'Addresses', 'Billing'];

  function square(file: File): Promise<Blob> {
    return new Promise((resolve, reject) => {
      const url = URL.createObjectURL(file);
      const image = new Image();
      image.onload = () => {
        const side = Math.min(image.naturalWidth, image.naturalHeight);
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = Math.min(side, 640);
        canvas
          .getContext('2d')!
          .drawImage(
            image,
            (image.naturalWidth - side) / 2,
            (image.naturalHeight - side) / 2,
            side,
            side,
            0,
            0,
            canvas.width,
            canvas.height,
          );
        URL.revokeObjectURL(url);
        canvas.toBlob(
          (blob) => (blob ? resolve(blob) : reject(new Error('crop'))),
          'image/jpeg',
          0.9,
        );
      };
      image.onerror = () => {
        URL.revokeObjectURL(url);
        reject(new Error('read'));
      };
      image.src = url;
    });
  }
  async function choose(event: Event) {
    const input = event.currentTarget as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file) return;
    photoError = '';
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
      photoError = 'Choose a JPG, PNG or WebP image.';
      return;
    }
    try {
      const blob = await square(file);
      if (preview) URL.revokeObjectURL(preview);
      preview = URL.createObjectURL(blob);
      uploading = true;
      router.post(
        '/profile/avatar',
        { avatar: new File([blob], 'avatar.jpg', { type: 'image/jpeg' }) },
        {
          forceFormData: true,
          preserveScroll: true,
          onError: (errors) => {
            photoError =
              errors.avatar ?? 'Could not save your photo. Try again.';
            preview = '';
          },
          onSuccess: () => (preview = ''),
          onFinish: () => (uploading = false),
        },
      );
    } catch {
      photoError = 'This image can’t be read. Try another one.';
    }
  }
  function remove() {
    photoError = '';
    router.delete('/profile/avatar', { preserveScroll: true });
  }
  onDestroy(() => preview && URL.revokeObjectURL(preview));
</script>

<svelte:head><title>Account | Paws &amp; Stay</title></svelte:head>
<div class="account-page">
  <header class="account-head">
    <div class="avatar-arch" class:busy={uploading}>
      <Avatar {user} {preview} />
    </div>
    <div class="account-who">
      <h1>{user.first_name} {user.last_name}</h1>
      <p>{user.email}</p>
      <div class="photo-actions">
        <input
          bind:this={picker}
          type="file"
          accept="image/jpeg,image/png,image/webp"
          class="visually-hidden"
          tabindex="-1"
          aria-label="Profile photo"
          onchange={choose}
        />
        <button
          type="button"
          class="quiet-button"
          disabled={uploading}
          onclick={() => picker.click()}
          >{uploading
            ? 'Uploading…'
            : user.avatar
              ? 'Change photo'
              : 'Add photo'}</button
        >
        {#if user.avatar && !uploading}<button
            type="button"
            class="quiet-button"
            onclick={remove}>Remove</button
          >{/if}
      </div>
      {#if photoError}<p class="field-error" role="alert">{photoError}</p>{/if}
    </div>
  </header>
  <nav class="account-tabs" aria-label="Account sections">
    {#each tabs as tab}<button
        type="button"
        class:active={active === tab}
        aria-current={active === tab ? 'page' : undefined}
        onclick={() => (active = tab)}>{tab}</button
      >{/each}
  </nav>
  <section class="account-section" aria-label={active}>
    <h2>
      {active === 'Profile'
        ? 'Personal details'
        : active === 'Addresses'
          ? 'Saved addresses'
          : 'Billing details'}
    </h2>
    <div class="account-section-body">
      {#if active === 'Profile'}
        <form
          class="page-form"
          aria-busy={form.processing}
          onsubmit={(event) => {
            event.preventDefault();
            form.put('/profile');
          }}
        >
          <div class="field-pair">
            <Field
              name="first_name"
              label="First name"
              autocomplete="given-name"
              maxlength={100}
              bind:value={form.first_name}
              error={form.errors.first_name}
            /><Field
              name="last_name"
              label="Last name"
              autocomplete="family-name"
              maxlength={100}
              bind:value={form.last_name}
              error={form.errors.last_name}
            />
          </div>
          <Field
            name="phone"
            label="Phone"
            type="tel"
            autocomplete="tel"
            pattern={'[0-9]{11}'}
            inputmode="numeric"
            maxlength={11}
            bind:value={form.phone}
            error={form.errors.phone}
          />
          <div class="field">
            <label for="profile-email">Email</label><input
              id="profile-email"
              type="email"
              value={user.email}
              readonly
            />
          </div>
          <div class="form-actions">
            <button class="btn" disabled={form.processing || !form.isDirty}
              >{form.processing ? 'Saving…' : 'Save changes'}</button
            >
          </div>
        </form>
      {:else if active === 'Addresses'}
        <AddressBook bind:addresses={savedAddresses} />
      {:else}<BillingDetails
          saved={savedCard}
          address={savedAddresses.find((item) => item.is_default) ??
            savedAddresses[0]}
        />{/if}
    </div>
  </section>
</div>
