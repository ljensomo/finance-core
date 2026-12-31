<template>
    <button
        ref="hintBtn"
        type="button"
        class="btn btn-link p-0 border-0 lh-1 align-middle ms-1 shadow-none metric-hint-btn"
        :class="light ? 'text-white opacity-75' : 'text-secondary'"
        :title="text"
        :aria-label="label + ': ' + text"
        data-bs-toggle="tooltip"
        data-bs-placement="top"
    >
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
    </button>
</template>

<script>
export default {
    name: 'MetricInfoHint',
    props: {
        text: {
            type: String,
            required: true,
        },
        label: {
            type: String,
            default: 'Metric details',
        },
        light: {
            type: Boolean,
            default: false,
        },
    },
    data() {
        return {
            tooltipInstance: null,
        };
    },
    mounted() {
        this.initTooltip();
    },
    updated() {
        this.disposeTooltip();
        this.initTooltip();
    },
    beforeUnmount() {
        this.disposeTooltip();
    },
    methods: {
        initTooltip() {
            const el = this.$refs.hintBtn;
            if (el && window.bootstrap?.Tooltip) {
                this.tooltipInstance = window.bootstrap.Tooltip.getOrCreateInstance(el);
            }
        },
        disposeTooltip() {
            if (this.tooltipInstance) {
                this.tooltipInstance.dispose();
                this.tooltipInstance = null;
            }
        },
    },
};
</script>

<style scoped>
.metric-hint-btn {
    font-size: 0.8rem;
}
.metric-hint-btn:hover,
.metric-hint-btn:focus-visible {
    opacity: 1 !important;
}
</style>
