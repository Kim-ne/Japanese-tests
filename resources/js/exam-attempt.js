export default function examAttempt(expiresAt, serverNow, graceSeconds, answersUrl, csrfToken) {
    let deadline;
    let interval;
    const queued = new Map();

    return {
        seconds: 0,
        expired: false,
        saving: false,
        failed: false,
        submitting: false,
        saved: false,

        init() {
            deadline = performance.now() + (Date.parse(expiresAt) - Date.parse(serverNow));
            this.$nextTick(() => {
                this.tick();
                interval = window.setInterval(() => this.tick(), 250);
            });
        },

        destroy() {
            window.clearInterval(interval);
        },

        tick() {
            const remaining = deadline - performance.now();
            this.seconds = Math.max(0, Math.ceil(remaining / 1000));
            this.expired = remaining <= 0;

            if (this.expired && (!this.saving || remaining <= -graceSeconds * 1000)) {
                this.finish();
            }
        },

        get clock() {
            const minutes = Math.floor(this.seconds / 60);
            return [minutes, this.seconds % 60].map(value => String(value).padStart(2, '0')).join(':');
        },

        pauseOtherAudio(activeAudio) {
            for (const audio of this.$root.querySelectorAll('audio')) {
                if (audio !== activeAudio && !audio.paused) audio.pause();
            }
        },

        async choose(questionId, optionId) {
            if (this.expired || this.submitting) return;

            queued.set(questionId, optionId);
            await this.save();
        },

        async save() {
            if (this.saving || this.submitting || this.expired) return;

            this.saving = true;
            this.saved = false;
            this.failed = false;

            try {
                while (queued.size && performance.now() <= deadline + graceSeconds * 1000) {
                    const [questionId, optionId] = queued.entries().next().value;
                    queued.delete(questionId);

                    try {
                        const response = await fetch(answersUrl, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ question_id: questionId, option_id: optionId }),
                            signal: AbortSignal.timeout(5000),
                        });

                        if (response.status !== 204) throw new Error('Answer could not be saved.');
                    } catch (error) {
                        if (!queued.has(questionId)) queued.set(questionId, optionId);
                        throw error;
                    }
                }

                this.saved = queued.size === 0;
            } catch {
                this.failed = true;
            } finally {
                this.saving = false;
                this.tick();
            }
        },

        submit() {
            if (!this.saving && !this.failed) this.finish();
        },

        finish() {
            const form = this.$refs.submitForm;
            if (this.submitting || !form) return;

            this.submitting = true;
            form.submit();
        },
    };
}
