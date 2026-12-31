<template>
    <div class="d-inline-block">
        <button
            type="button"
            class="btn btn-light btn-sm border rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1 shadow-xs"
            @click="openModal"
            aria-label="Open Dashboard Guide and metric explanations"
        >
            <i class="fa-regular fa-circle-question text-primary" aria-hidden="true"></i>
            <span>Dashboard Guide</span>
        </button>

        <Teleport to="body">
            <div
                ref="modalEl"
                class="modal fade"
                tabindex="-1"
                :id="modalId"
                :aria-labelledby="modalId + 'Label'"
                aria-hidden="true"
            >
                <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow-lg rounded-4">
                        <div class="modal-header border-bottom px-4 py-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="guide-header-icon bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="fa-solid fa-compass" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <h5 class="modal-title fw-bold text-dark mb-0" :id="modalId + 'Label'">
                                        Dashboard Guide
                                    </h5>
                                    <p class="text-secondary small mb-0">
                                        Compare what each dashboard shows and how key financial metrics are calculated.
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="btn-close shadow-none"
                                @click="closeModal"
                                aria-label="Close dashboard guide"
                            ></button>
                        </div>

                        <div class="modal-body px-4 py-4">
                            <!-- Section 1: Dashboard Views -->
                            <div class="mb-4">
                                <h6 class="text-uppercase text-secondary fw-bold small mb-3 tracking-wide">
                                    <i class="fa-solid fa-layer-group me-1 text-primary" aria-hidden="true"></i>
                                    Choose the Right View
                                </h6>

                                <div class="row g-3">
                                    <div
                                        v-for="view in views"
                                        :key="view.key"
                                        class="col-12 col-lg-4"
                                    >
                                        <div
                                            class="card h-100 rounded-4 transition-all"
                                            :class="currentView === view.key
                                                ? 'border-2 border-primary bg-primary-subtle bg-opacity-10 shadow-sm'
                                                : 'border border-secondary-subtle bg-white'"
                                        >
                                            <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                                                <div>
                                                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span
                                                                class="view-icon rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                                :class="view.iconBgClass"
                                                            >
                                                                <i :class="view.icon" aria-hidden="true"></i>
                                                            </span>
                                                            <div>
                                                                <h6 class="fw-bold text-dark mb-0">{{ view.title }}</h6>
                                                                <span class="text-secondary" style="font-size: 0.75rem;">{{ view.routeLabel }}</span>
                                                            </div>
                                                        </div>
                                                        <span
                                                            v-if="currentView === view.key"
                                                            class="badge rounded-pill bg-primary text-white px-2 py-1"
                                                            style="font-size: 0.7rem;"
                                                        >
                                                            Current Page
                                                        </span>
                                                    </div>

                                                    <p class="text-dark small mb-3">
                                                        {{ view.description }}
                                                    </p>

                                                    <ul class="list-unstyled small text-secondary mb-3 d-flex flex-column gap-1">
                                                        <li v-for="point in view.highlights" :key="point" class="d-flex align-items-start gap-2">
                                                            <i class="fa-solid fa-check text-success mt-1 flex-shrink-0" style="font-size: 0.7rem;" aria-hidden="true"></i>
                                                            <span>{{ point }}</span>
                                                        </li>
                                                    </ul>
                                                </div>

                                                <div>
                                                    <div class="p-2 rounded-3 bg-light border small text-dark mb-3">
                                                        <span class="fw-bold text-primary">Best for:</span>
                                                        {{ view.bestFor }}
                                                    </div>

                                                    <button
                                                        v-if="currentView !== view.key"
                                                        type="button"
                                                        class="btn btn-outline-primary btn-sm rounded-pill w-100 fw-semibold"
                                                        @click="navigateTo(view.path)"
                                                    >
                                                        Open {{ view.title }}
                                                        <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                                                    </button>
                                                    <button
                                                        v-else
                                                        type="button"
                                                        class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold"
                                                        disabled
                                                    >
                                                        <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>
                                                        Viewing Now
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 2: How Key Metrics Are Calculated -->
                            <div class="border-top pt-4">
                                <h6 class="text-uppercase text-secondary fw-bold small mb-3 tracking-wide">
                                    <i class="fa-solid fa-calculator me-1 text-primary" aria-hidden="true"></i>
                                    How Key Metrics Are Calculated
                                </h6>

                                <div class="row g-3">
                                    <div v-for="metric in metrics" :key="metric.title" class="col-12 col-md-6">
                                        <div class="p-3 rounded-3 border bg-light-subtle h-100">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <span class="fw-bold text-dark small">{{ metric.title }}</span>
                                                <code class="small text-primary bg-primary-subtle px-2 py-0.5 rounded">{{ metric.formula }}</code>
                                            </div>
                                            <p class="text-secondary small mb-0">
                                                {{ metric.note }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer border-top bg-light px-4 py-3">
                            <button
                                type="button"
                                class="btn btn-primary rounded-pill px-4 fw-semibold"
                                @click="closeModal"
                            >
                                Got it
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script>
export default {
    name: 'DashboardHelpModal',
    props: {
        currentView: {
            type: String,
            default: 'overall',
            validator: (val) => ['overall', 'monthly', 'year-end'].includes(val),
        },
    },
    data() {
        return {
            modalId: 'dashboardHelpModal-' + Math.random().toString(36).slice(2, 8),
            views: [
                {
                    key: 'overall',
                    title: 'Overall View',
                    path: '/dashboard',
                    routeLabel: '/dashboard',
                    icon: 'fa-solid fa-chart-line',
                    iconBgClass: 'bg-primary-subtle text-primary',
                    description: 'Your lifetime financial snapshot combining cumulative totals, completed-month averages, and recent activity.',
                    highlights: [
                        'All-time Net Cash Flow, Income & Expenses',
                        'Completed-month average In/Out & Net Savings Rate',
                        'Current Year (Jan–Dec) vs. All-Time trend toggle',
                        'Lifetime category doughnut & latest 10 transactions',
                    ],
                    bestFor: 'Checking big-picture financial health at a glance.',
                },
                {
                    key: 'monthly',
                    title: 'Monthly Analytics',
                    path: '/monthly-dashboard',
                    routeLabel: '/monthly-dashboard',
                    icon: 'fa-solid fa-calendar-days',
                    iconBgClass: 'bg-success-subtle text-success',
                    description: 'A focused single-month breakdown tracking budget pacing, Month-over-Month (MoM) shifts, and category spend.',
                    highlights: [
                        'Prev/Next month stepper & quick period selector',
                        'Monthly Income, Expenses, Net & Savings Rate + MoM badges',
                        'Active Budget Remaining progress & over-budget alerts',
                        'Sorted horizontal category bars & Top 5 categories',
                    ],
                    bestFor: 'Mid-month pacing and staying within your budget.',
                },
                {
                    key: 'year-end',
                    title: 'Year-End Review',
                    path: '/year-end-review',
                    routeLabel: '/year-end-review',
                    icon: 'fa-solid fa-calendar-check',
                    iconBgClass: 'bg-info-subtle text-info-emphasis',
                    description: 'A calendar-year summary comparing annual totals against the previous year (YoY) with downloadable reports.',
                    highlights: [
                        'Year selector with vs. prior year (YoY) overlay toggle',
                        'Jan–Dec grouped Income vs. Expenses + Net Cash Flow chart',
                        'Standout months (Peak Spend, Lowest Spend, Top Income, Best Net)',
                        'Annual Budget vs. Actual table, Top 5 expenses & CSV export',
                    ],
                    bestFor: 'Annual wrap-ups, tax/review prep, and year-to-year comparisons.',
                },
            ],
            metrics: [
                {
                    title: 'Net Savings Rate',
                    formula: '(Income − Expenses) ÷ Income × 100',
                    note: 'Measures overall cash retained after all expenses. Shown separately from dedicated "Savings" category transfers.',
                },
                {
                    title: 'Debt-to-Income (DTI) Ratio',
                    formula: 'Debt Payments ÷ Income × 100',
                    note: 'Tracks loan/debt category payments relative to income. Guide: ≤ 20% Low, ≤ 36% Manageable, > 36% Elevated/High.',
                },
                {
                    title: 'MoM & YoY Deltas',
                    formula: '(Current − Prior) ÷ Prior × 100',
                    note: 'Compares against the previous month (MoM) or previous calendar year (YoY). Savings Rate changes appear in percentage points (pp).',
                },
                {
                    title: 'Budget Utilization',
                    formula: 'Actual Expenses ÷ Budgeted Limit × 100',
                    note: 'Shows how much of your active budgets has been spent in the period; values above 85% warn and above 100% flag overspend.',
                },
            ],
        };
    },
    beforeUnmount() {
        const el = this.$refs.modalEl;
        if (el && window.bootstrap) {
            const instance = window.bootstrap.Modal.getInstance(el);
            if (instance) {
                instance.dispose();
            }
        }
    },
    methods: {
        getModalInstance() {
            const el = this.$refs.modalEl;
            if (!el || !window.bootstrap) return null;
            return window.bootstrap.Modal.getOrCreateInstance(el);
        },
        openModal() {
            const modal = this.getModalInstance();
            if (modal) {
                modal.show();
            }
        },
        closeModal() {
            const modal = this.getModalInstance();
            if (modal) {
                modal.hide();
            }
        },
        navigateTo(path) {
            const el = this.$refs.modalEl;
            const modal = this.getModalInstance();
            if (el && modal) {
                el.addEventListener(
                    'hidden.bs.modal',
                    () => {
                        this.$router.push(path);
                    },
                    { once: true }
                );
                modal.hide();
            } else {
                this.$router.push(path);
            }
        },
    },
};
</script>

<style scoped>
.guide-header-icon {
    width: 40px;
    height: 40px;
    font-size: 1.05rem;
}
.view-icon {
    width: 34px;
    height: 34px;
    font-size: 0.95rem;
}
.tracking-wide {
    letter-spacing: 0.04em;
}
</style>
