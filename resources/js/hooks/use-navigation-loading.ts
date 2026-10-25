import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/**
 * True while an Inertia visit is in flight. Subscribes only in the browser, so
 * server rendering always starts in the idle state.
 */
export function useNavigationLoading(): boolean {
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const removeStart = router.on('start', () => setLoading(true));
        const removeFinish = router.on('finish', () => setLoading(false));

        return () => {
            removeStart();
            removeFinish();
        };
    }, []);

    return loading;
}
