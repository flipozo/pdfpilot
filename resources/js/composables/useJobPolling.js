import { onMounted, onUnmounted, ref } from 'vue';

export function useJobPolling(initialJob) {
    const job = ref(initialJob);
    let timer = null;

    const isTerminal = (status) => status === 'done' || status === 'failed';

    const poll = async () => {
        if (isTerminal(job.value.status)) {
            stop();
            return;
        }

        try {
            const response = await fetch(`/jobs/${job.value.id}/status`, {
                headers: { Accept: 'application/json' },
            });
            if (response.ok) {
                job.value = await response.json();
                if (isTerminal(job.value.status)) {
                    stop();
                }
            }
        } catch {
            // Keep polling on transient network errors
        }
    };

    const start = () => {
        if (isTerminal(job.value.status)) return;
        timer = setInterval(poll, 2000);
    };

    const stop = () => {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    };

    onMounted(start);
    onUnmounted(stop);

    return { job };
}
