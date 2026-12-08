import { ref, onUnmounted } from 'vue';

export function useReportSocket() {
    const progress = ref(0);
    const status = ref('');
    const isLoading = ref(false);
    const errorMessage = ref('');

    let activeChannelName = null;

    const leaveChannel = () => {
        if (activeChannelName) {
            window.Echo.leave(activeChannelName);
            activeChannelName = null;
        }
    };

    const setInitialState = (initialStatus = 'pending', initialProgress = 0) => {
        isLoading.value = initialStatus !== 'error';
        errorMessage.value = '';
        status.value = initialStatus;
        progress.value = initialProgress;
    };

    const trackProgress = (reportId, { onCompleted, onError } = {}) => {
        if (!reportId) return;

        leaveChannel();
        activeChannelName = `reports.${reportId}`;

        window.Echo.channel(activeChannelName)
            .listen('.report.status', (data) => {
                progress.value = data.progress;
                status.value = data.status;

                if (data.status === 'completed' && data.progress === 100) {
                    isLoading.value = false;
                    leaveChannel();

                    if (onCompleted) {
                        onCompleted(data);
                    }
                }

                if (data.status === 'error') {
                    isLoading.value = false;
                    errorMessage.value = data.message || 'Сталася помилка при обробці на сервері.';
                    leaveChannel();

                    if (onError) {
                        onError(data);
                    }
                }
            });
    };

    onUnmounted(() => {
        leaveChannel();
    });

    return {
        progress,
        status,
        isLoading,
        errorMessage,
        setInitialState,
        trackProgress,
        leaveChannel,
    };
}
