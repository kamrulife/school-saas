import { router } from '@inertiajs/vue3';
import { clearPageCache } from '../Services/pwa';
import { useNetworkStore } from '../Stores/network';
import { useSyncStore } from '../Stores/sync';
import { useToastStore } from '../Stores/toast';

/** Sign out safely: warn about unsynced work, require a connection, wipe cached private pages. */
export function useLogout() {
    const network = useNetworkStore();
    const sync = useSyncStore();
    const toast = useToastStore();

    return function logout() {
        if (
            sync.pendingCount > 0 &&
            !window.confirm(`You have ${sync.pendingCount} unsynced change(s) saved on this device. They stay queued until you sign in again. Sign out anyway?`)
        ) {
            return;
        }

        if (!network.online) {
            toast.warning('You need to be online to sign out.');
            return;
        }

        router.post('/logout', {}, { onSuccess: () => clearPageCache() });
    };
}
