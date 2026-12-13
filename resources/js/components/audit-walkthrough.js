export default function auditWalkthrough(steps = []) {
    return {
        steps,
        activeIndex: 0,
        userInteracted: false,
        isVisible: false,
        isPlaying: false,
        progress: 0,
        reducedMotion: false,
        observer: null,
        fallbackTimer: null,
        touchStartX: null,

        init() {
            this.reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false;

            if ('IntersectionObserver' in window) {
                this.observer = new IntersectionObserver(
                    (entries) => {
                        const entry = entries[0];
                        this.isVisible = Boolean(entry?.isIntersecting);
                        this.syncPlayback();
                    },
                    { threshold: 0.25 }
                );
                this.observer.observe(this.$el);
            } else {
                this.isVisible = true;
                this.syncPlayback();
            }
        },

        destroy() {
            this.observer?.disconnect();
            this.clearFallbackTimer();
        },

        get activeStep() {
            return this.steps[this.activeIndex] ?? null;
        },

        select(index, fromUser = true) {
            if (index < 0 || index >= this.steps.length) {
                return;
            }
            if (fromUser) {
                this.userInteracted = true;
            }

            this.activeIndex = index;
            this.progress = 0;
            this.$nextTick(() => this.syncPlayback(true));
        },

        onKeydown(event, index) {
            const last = this.steps.length - 1;
            let next = null;

            if (event.key === 'ArrowDown' || event.key === 'ArrowRight') {
                next = index === last ? 0 : index + 1;
            } else if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') {
                next = index === 0 ? last : index - 1;
            } else if (event.key === 'Home') {
                next = 0;
            } else if (event.key === 'End') {
                next = last;
            }

            if (next !== null) {
                event.preventDefault();
                this.select(next, true);
                this.$refs[`tab-${next}`]?.focus();
            }
        },

        onPointerDown(event) {
            this.touchStartX = event.clientX;
        },

        onPointerUp(event) {
            if (this.touchStartX === null) {
                return;
            }
            const delta = event.clientX - this.touchStartX;
            this.touchStartX = null;

            if (Math.abs(delta) < 40) {
                return;
            }
            const last = this.steps.length - 1;
            const next = delta < 0
                ? (this.activeIndex === last ? 0 : this.activeIndex + 1)
                : (this.activeIndex === 0 ? last : this.activeIndex - 1);
            this.select(next, true);
        },

        videoFor(index) {
            return this.$refs[`video-${index}`] ?? null;
        },

        syncPlayback(resetActive = false) {
            this.clearFallbackTimer();

            this.steps.forEach((_, idx) => {
                const video = this.videoFor(idx);
                if (!video) {
                    return;
                }

                if (idx !== this.activeIndex) {
                    video.pause();
                    try {
                        video.currentTime = 0;
                    } catch {
                        // Ignore seek errors before metadata loads
                    }
                    return;
                }

                video.preload = 'auto';
                if (resetActive) {
                    try {
                        video.currentTime = 0;
                    } catch {
                        // Ignore seek errors before metadata loads
                    }
                }
            });

            const activeVideo = this.videoFor(this.activeIndex);
            if (!activeVideo) {
                this.isPlaying = false;
                if (this.isVisible && !this.userInteracted && !this.reducedMotion) {
                    this.startFallbackAdvance();
                }
                return;
            }

            if (this.isVisible && !this.reducedMotion) {
                const playPromise = activeVideo.play();
                if (playPromise?.catch) {
                    playPromise.catch(() => {
                        this.isPlaying = false;
                    });
                }
                this.isPlaying = true;
            } else {
                activeVideo.pause();
                this.isPlaying = false;
            }
        },

        playExplicit() {
            this.userInteracted = true;
            const activeVideo = this.videoFor(this.activeIndex);
            if (!activeVideo) {
                return;
            }
            activeVideo.preload = 'auto';
            activeVideo.play().then(() => {
                this.isPlaying = true;
            }).catch(() => {});
        },

        onTimeUpdate(index) {
            if (index !== this.activeIndex) {
                return;
            }
            const video = this.videoFor(index);
            if (!video || !Number.isFinite(video.duration) || video.duration <= 0) {
                return;
            }
            this.progress = Math.min(100, Math.round((video.currentTime / video.duration) * 100));
        },

        onVideoEnded(index) {
            if (index !== this.activeIndex) {
                return;
            }
            if (this.userInteracted) {
                const video = this.videoFor(index);
                if (video) {
                    video.currentTime = 0;
                    video.play().catch(() => {});
                }
                return;
            }
            const next = (this.activeIndex + 1) % this.steps.length;
            this.select(next, false);
        },

        startFallbackAdvance() {
            const duration = (this.activeStep?.duration ?? 8) * 1000;
            const startedAt = Date.now();
            this.fallbackTimer = window.setInterval(() => {
                if (this.userInteracted || !this.isVisible) {
                    this.clearFallbackTimer();
                    return;
                }
                const elapsed = Date.now() - startedAt;
                this.progress = Math.min(100, Math.round((elapsed / duration) * 100));
                if (elapsed >= duration) {
                    this.clearFallbackTimer();
                    const next = (this.activeIndex + 1) % this.steps.length;
                    this.select(next, false);
                }
            }, 200);
        },

        clearFallbackTimer() {
            if (this.fallbackTimer !== null) {
                window.clearInterval(this.fallbackTimer);
                this.fallbackTimer = null;
            }
        },
    };
}
