import {
  createInertiaApp,
  router,
  type ResolvedComponent,
} from '@inertiajs/svelte';
import Layout from './components/Layout.svelte';
import Home from './pages/Home.svelte';
import Auth from './pages/Auth.svelte';
import Checkout from './pages/Checkout.svelte';
import Dashboard from './pages/Dashboard.svelte';
import Profile from './pages/Profile.svelte';
import Admin from './pages/Admin.svelte';
import AdminBooking from './pages/AdminBooking.svelte';
import Services from './pages/Services.svelte';
import Service from './pages/Service.svelte';

const pages = {
  Home,
  Auth,
  Checkout,
  Dashboard,
  Profile,
  Admin,
  AdminBooking,
  Services,
  Service,
};

createInertiaApp({
  resolve: (name) => ({
    default: pages[name as keyof typeof pages] as ResolvedComponent['default'],
    layout: name === 'Auth' ? undefined : Layout,
  }),
});

// Revalidate server sessions when cached history or a whole document is restored.
router.on('navigate', (event) => {
  if (event.detail.type === 'history') router.reload({ only: ['auth'] });
});
window.addEventListener('pageshow', (event) => {
  if (event.persisted) window.location.reload();
});
