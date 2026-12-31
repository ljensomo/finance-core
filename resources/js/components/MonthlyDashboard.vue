<template>
    <div class="container-fluid px-2 px-md-3 pb-4">
        <!-- Header & Period Controls -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-3 p-md-4">
                <div class="row g-3 align-items-center justify-content-between">
                    <div class="col-12 col-lg-5">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small">
                                <i class="fa-solid fa-calendar-days me-1"></i> Monthly Analytics
                            </span>
                            <span v-if="!isLoading && hasData" class="badge rounded-pill bg-light text-secondary border px-2 py-1 small">
                                {{ transactionCount }} transactions
                            </span>
                        </div>
                        <h3 class="fw-bold mb-0 text-dark">Monthly Review</h3>
                        <p class="text-secondary small mb-0">
                            Cash flow &amp; category analysis for
                            <span class="text-primary fw-bold">{{ formattedMonth }}</span>
                        </p>
                    </div>

                    <div class="col-12 col-lg-7">
                        <div class="d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Month navigation">
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    @click="stepMonth(-1)"
                                    :disabled="isLoading"
                                    aria-label="Previous month"
                                >
                                    <i class="fa-solid fa-chevron-left"></i>
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    @click="stepMonth(1)"
                                    :disabled="isLoading"
                                    aria-label="Next month"
                                >
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <label for="monthlyPeriodInput" class="form-label mb-0 small fw-semibold text-secondary text-nowrap">
                                    Period
                                </label>
                                <input
                                    id="monthlyPeriodInput"
                                    type="month"
                                    v-model="monthYear"
                                    @change="reloadDashboard"
                                    class="form-control form-control-sm fw-bold text-primary rounded-pill px-3"
                                    style="min-width: 155px;"
                                    :disabled="isLoading"
                                />
                            </div>

                            <button
                                v-if="!isCurrentMonth"
                                type="button"
                                class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold"
                                @click="goToCurrentMonth"
                                :disabled="isLoading"
                            >
                                This Month
                            </button>

                            <DashboardHelpModal current-view="monthly" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Error Banner -->
        <div v-if="errorMessage" class="alert alert-danger border-0 shadow-sm rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                <div>
                    <div class="fw-bold">Unable to load {{ formattedMonth }} analytics</div>
                    <div class="small">{{ errorMessage }}</div>
                </div>
            </div>
            <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" @click="reloadDashboard">
                <i class="fa-solid fa-rotate-right me-1"></i> Retry
            </button>
        </div>

        <!-- Skeleton Loading State -->
        <div v-if="isLoading" aria-busy="true" aria-label="Loading monthly analytics">
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3" v-for="n in 4" :key="'mo-kpi-skel-' + n">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 placeholder-glow">
                            <span class="placeholder col-5 rounded mb-3 d-block"></span>
                            <span class="placeholder col-8 rounded placeholder-lg mb-2 d-block"></span>
                            <span class="placeholder col-6 rounded d-block"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-4 rounded mb-4 d-block"></span>
                            <div class="bg-light rounded-3 placeholder w-100" style="height: 360px;"></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-5 d-flex flex-column gap-3">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-5 rounded mb-3 d-block"></span>
                            <span class="placeholder col-8 rounded placeholder-lg d-block"></span>
                        </div>
                    </div>
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-6 rounded mb-3 d-block"></span>
                            <span class="placeholder col-12 rounded mb-2 d-block" v-for="r in 4" :key="'top-skel-' + r"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div v-else-if="!hasData && !errorMessage" class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5 px-3">
                <div class="empty-icon bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="fa-solid fa-calendar-xmark fs-3"></i>
                </div>
                <h4 class="fw-bold text-dark mb-2">No transactions in {{ formattedMonth }}</h4>
                <p class="text-secondary mb-4 mx-auto" style="max-width: 450px;">
                    There are no recorded income or expense transactions for {{ formattedMonth }}. Record a transaction or jump to another month.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <router-link to="/transactions" class="btn btn-primary rounded-pill px-4">
                        <i class="fa-solid fa-plus me-1"></i> Add Transaction
                    </router-link>
                    <button
                        v-if="!isCurrentMonth"
                        type="button"
                        class="btn btn-outline-secondary rounded-pill px-4"
                        @click="goToCurrentMonth"
                    >
                        Jump to Current Month
                    </button>
                </div>
            </div>
        </div>

        <!-- Main Monthly Content -->
        <template v-else-if="hasData">
            <!-- 4-Card Monthly KPI Strip -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="text-secondary small fw-bold text-uppercase">Monthly Income</span>
                                    <span class="kpi-icon bg-success-subtle text-success rounded-circle">
                                        <i class="fa-solid fa-arrow-trend-up"></i>
                                    </span>
                                </div>
                                <div class="fs-4 fw-bold text-success tabular-nums font-monospace">
                                    {{ formatPeso(monthIncome) }}
                                </div>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-1 small">
                                <span class="text-secondary">
                                    {{ prevMonth.has_data ? prevMonth.label + ': ' + formatPeso(prevMonth.income) : 'No prior month baseline' }}
                                </span>
                                <span
                                    v-if="mom.income_pct !== null"
                                    class="badge rounded-pill tabular-nums"
                                    :class="mom.income_pct >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                >
                                    {{ formatSignedPct(mom.income_pct) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="text-secondary small fw-bold text-uppercase">Monthly Expenses</span>
                                    <span class="kpi-icon bg-danger-subtle text-danger rounded-circle">
                                        <i class="fa-solid fa-receipt"></i>
                                    </span>
                                </div>
                                <div class="fs-4 fw-bold text-danger tabular-nums font-monospace">
                                    {{ formatPeso(monthExpense) }}
                                </div>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-1 small">
                                <span class="text-secondary">
                                    {{ prevMonth.has_data ? prevMonth.label + ': ' + formatPeso(prevMonth.expense) : 'No prior month baseline' }}
                                </span>
                                <span
                                    v-if="mom.expense_pct !== null"
                                    class="badge rounded-pill tabular-nums"
                                    :class="mom.expense_pct <= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                >
                                    {{ formatSignedPct(mom.expense_pct) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="text-secondary small fw-bold text-uppercase">Net Cash Flow</span>
                                    <span class="kpi-icon bg-primary-subtle text-primary rounded-circle">
                                        <i class="fa-solid fa-scale-balanced"></i>
                                    </span>
                                </div>
                                <div
                                    class="fs-4 fw-bold tabular-nums font-monospace"
                                    :class="monthNet >= 0 ? 'text-dark' : 'text-danger'"
                                >
                                    {{ formatPeso(monthNet) }}
                                </div>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-1 small">
                                <span class="text-secondary">Income − Expenses</span>
                                <span
                                    v-if="mom.net_pct !== null"
                                    class="badge rounded-pill tabular-nums"
                                    :class="mom.net_delta >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                >
                                    {{ formatSignedPct(mom.net_pct) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="text-secondary small fw-bold text-uppercase">
                                        Savings Rate
                                        <MetricInfoHint
                                            label="Monthly Savings Rate"
                                            text="(Monthly Income − Monthly Expenses) ÷ Monthly Income × 100. Shown alongside Savings category transfers."
                                        />
                                    </span>
                                    <span class="kpi-icon bg-info-subtle text-info-emphasis rounded-circle">
                                        <i class="fa-solid fa-piggy-bank"></i>
                                    </span>
                                </div>
                                <div class="d-flex align-items-baseline justify-content-between gap-2">
                                    <span
                                        class="fs-4 fw-bold tabular-nums font-monospace"
                                        :class="savingsRate >= 0 ? 'text-primary' : 'text-danger'"
                                    >
                                        {{ savingsRate }}%
                                    </span>
                                    <span class="small fw-semibold" :class="savingsRate >= 20 ? 'text-success' : savingsRate >= 0 ? 'text-primary' : 'text-danger'">
                                        {{ savingsRateLabel }}
                                    </span>
                                </div>
                                <div class="progress mt-2" style="height: 5px;">
                                    <div
                                        class="progress-bar"
                                        :class="savingsRate >= 20 ? 'bg-success' : savingsRate >= 0 ? 'bg-primary' : 'bg-danger'"
                                        :style="{ width: Math.min(100, Math.max(0, savingsRate)) + '%' }"
                                    ></div>
                                </div>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-1 small">
                                <span class="text-secondary tabular-nums">
                                    Transfers: {{ formatPeso(monthSavings) }}
                                </span>
                                <span
                                    v-if="mom.savings_rate_diff !== null"
                                    class="badge rounded-pill tabular-nums"
                                    :class="mom.savings_rate_diff >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                >
                                    {{ mom.savings_rate_diff >= 0 ? '+' : '' }}{{ mom.savings_rate_diff }} pp
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts & Right Column Insights -->
            <div class="row g-4">
                <!-- Left Column: Horizontal Category Spending + Insights -->
                <div class="col-12 col-lg-7 d-flex flex-column gap-4">
                    <div class="card border-0 shadow-sm rounded-4 flex-grow-1">
                        <div class="card-body p-3 p-md-4 d-flex flex-column">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Category Spending Breakdown</h5>
                                    <p class="text-secondary small mb-0">Sorted by highest spend in {{ formattedMonth }}</p>
                                </div>
                                <span v-if="hasExpenseChartData" class="small fw-semibold text-secondary tabular-nums font-monospace">
                                    Total: {{ formatPeso(monthExpense) }}
                                </span>
                            </div>

                            <div v-if="hasExpenseChartData" class="position-relative flex-grow-1" style="min-height: 360px;">
                                <canvas ref="monthlyBarCanvas" aria-label="Monthly Spending by Category Chart"></canvas>
                            </div>
                            <div v-else class="flex-grow-1 d-flex flex-column align-items-center justify-content-center py-5 text-secondary">
                                <i class="fa-solid fa-chart-bar fs-2 opacity-50 mb-2"></i>
                                <p class="small mb-0">No expense categories recorded for {{ formattedMonth }}.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Financial Health & Insights -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2 text-primary">
                                    <i class="fa-solid fa-lightbulb"></i>
                                    <h6 class="fw-bold mb-0 text-uppercase small">Monthly Financial Insights</h6>
                                </div>
                                <span class="badge rounded-pill tabular-nums" :class="debtToIncomeRatio > 36 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success'">
                                    DTI Ratio: {{ debtToIncomeRatio }}% ({{ debtToIncomeRatioDescription }})
                                    <MetricInfoHint
                                        label="Debt-to-Income Ratio"
                                        text="Monthly debt payments ÷ Monthly Income × 100. ≤ 20% Low, ≤ 36% Manageable, > 36% Elevated/High."
                                    />
                                </span>
                            </div>
                            <p class="mb-0 text-dark small">
                                {{ savingsRateDescription }}
                                <span v-if="monthDebtPayments > 0" class="text-secondary">
                                    Debt payments totaled <strong class="tabular-nums font-monospace">{{ formatPeso(monthDebtPayments) }}</strong> this month.
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Budget Status + Top Categories -->
                <div class="col-12 col-lg-5 d-flex flex-column gap-4">
                    <!-- Budget Utilization Card -->
                    <div class="card border-0 shadow-lg rounded-4 bg-dark text-white">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-uppercase fw-bold opacity-75">
                                    {{ budgetRemaining >= 0 ? 'Budget Remaining' : 'Over Budget By' }}
                                    <MetricInfoHint
                                        label="Budget Remaining"
                                        text="Total Budgeted Limit across active budgets covering this month minus actual monthly expenses."
                                        :light="true"
                                    />
                                </span>
                                <i class="fa-solid fa-wallet opacity-50"></i>
                            </div>

                            <div v-if="budgetCount > 0 && totalLimit > 0">
                                <h1
                                    class="fw-bold mb-3 display-6 tabular-nums font-monospace"
                                    :class="budgetRemaining < 0 ? 'text-danger-emphasis' : 'text-white'"
                                >
                                    {{ formatPeso(Math.abs(budgetRemaining)) }}
                                </h1>

                                <div class="progress bg-white bg-opacity-10 mb-2" style="height: 10px;">
                                    <div
                                        class="progress-bar"
                                        :class="budgetBarClass"
                                        role="progressbar"
                                        :style="{ width: Math.min(100, budgetUsedPercent) + '%' }"
                                        :aria-valuenow="budgetUsedPercent"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                    ></div>
                                </div>

                                <div class="d-flex justify-content-between small opacity-75 fw-semibold tabular-nums">
                                    <span>USED: {{ budgetUsedPercent }}%</span>
                                    <span>LIMIT: {{ formatPeso(totalLimit) }}</span>
                                </div>
                            </div>

                            <div v-else class="py-3 text-center">
                                <i class="fa-solid fa-circle-info fs-3 mb-2 opacity-50"></i>
                                <p class="mb-3 small opacity-75">No active budget limit configured for {{ formattedMonth }}.</p>
                                <router-link to="/budgets" class="btn btn-sm btn-outline-light rounded-pill px-3">
                                    Manage Budgets
                                </router-link>
                            </div>
                        </div>
                    </div>

                    <!-- Top Spending Categories -->
                    <div class="card border-0 shadow-sm rounded-4 flex-grow-1">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Top Spending Categories</h5>
                                    <p class="text-secondary small mb-0">Share of {{ formattedMonth }} expenses</p>
                                </div>
                                <router-link to="/transactions" class="small text-decoration-none fw-semibold">
                                    View all
                                </router-link>
                            </div>

                            <div v-if="topSpendingCategories.length > 0" class="d-flex flex-column gap-3">
                                <div v-for="(row, index) in topSpendingCategories" :key="row.category + '-' + index">
                                    <div class="d-flex justify-content-between align-items-center mb-1 gap-2 small">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <span class="cat-dot flex-shrink-0" :style="{ backgroundColor: row.color || '#0d6efd' }"></span>
                                            <span class="fw-semibold text-dark text-truncate">{{ index + 1 }}. {{ row.category }}</span>
                                            <span class="text-secondary">({{ row.tx_count }})</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 flex-shrink-0 tabular-nums">
                                            <span class="fw-bold text-dark font-monospace">{{ formatPeso(row.total_spent) }}</span>
                                            <span class="text-secondary" style="width: 40px; text-align: right;">{{ row.percentage }}%</span>
                                        </div>
                                    </div>
                                    <div class="progress bg-light" style="height: 6px;">
                                        <div
                                            class="progress-bar rounded-pill"
                                            :style="{
                                                width: row.percentage + '%',
                                                backgroundColor: row.percentage > 50 ? '#dc3545' : (row.color || '#0d6efd')
                                            }"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="text-center py-4 text-secondary small">
                                No category spending recorded for {{ formattedMonth }}.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

<script>
import {
    Chart,
    Title,
    Tooltip,
    Legend,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
} from 'chart.js';
import DashboardHelpModal from './Shared/DashboardHelpModal.vue';
import MetricInfoHint from './Shared/MetricInfoHint.vue';

Chart.register(
    Title,
    Tooltip,
    Legend,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale
);

export default {
    name: 'MonthlyDashboard',
    components: {
        DashboardHelpModal,
        MetricInfoHint,
    },
    data() {
        const currentMonth = this.getCurrentMonthYearString();
        return {
            monthYear: currentMonth,
            isLoading: true,
            errorMessage: null,
            monthIncome: 0,
            monthExpense: 0,
            monthNet: 0,
            monthSavings: 0,
            monthDebtPayments: 0,
            savingsRate: 0,
            debtToIncomeRatio: 0,
            transactionCount: 0,
            prevMonth: {
                label: '',
                has_data: false,
                income: 0,
                expense: 0,
                net: 0,
                savings_rate: 0,
            },
            mom: {
                income_pct: null,
                expense_pct: null,
                net_delta: null,
                net_pct: null,
                savings_rate_diff: null,
            },
            chartData: {
                labels: [],
                values: [],
                colors: [],
            },
            chart: null,
            budgetCount: 0,
            totalLimit: 0,
            budgetRemaining: 0,
            budgetUsedPercent: 0,
            topSpendingCategories: [],
        };
    },
    computed: {
        formattedMonth() {
            if (!this.monthYear || !/^\d{4}-\d{2}$/.test(this.monthYear)) {
                return '';
            }
            const [year, month] = this.monthYear.split('-').map(Number);
            const dt = new Date(year, month - 1, 1);
            return dt.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        },
        isCurrentMonth() {
            return this.monthYear === this.getCurrentMonthYearString();
        },
        hasData() {
            return this.transactionCount > 0 || Number(this.monthIncome) > 0 || Number(this.monthExpense) > 0;
        },
        hasExpenseChartData() {
            return Array.isArray(this.chartData.values) && this.chartData.values.some((v) => Number(v) > 0);
        },
        budgetBarClass() {
            if (this.budgetUsedPercent > 100) return 'bg-danger';
            if (this.budgetUsedPercent >= 85) return 'bg-warning';
            return 'bg-primary';
        },
        savingsRateLabel() {
            const rate = Number(this.savingsRate) || 0;
            if (rate >= 20) return 'Excellent';
            if (rate >= 10) return 'Good';
            if (rate >= 0) return 'Fair';
            return 'Deficit';
        },
        savingsRateDescription() {
            const rate = Number(this.savingsRate) || 0;
            if (rate >= 20) return 'Strong month — you retained 20% or more of your income.';
            if (rate >= 10) return 'Solid month with a healthy savings margin.';
            if (rate >= 0) return 'Expenses closely matched income; trimming top categories could boost savings.';
            return 'Expenses exceeded income this month.';
        },
        debtToIncomeRatioDescription() {
            const ratio = Number(this.debtToIncomeRatio) || 0;
            if (ratio <= 20) return 'Low';
            if (ratio <= 36) return 'Manageable';
            if (ratio <= 49) return 'Elevated';
            return 'High';
        },
    },
    mounted() {
        this.reloadDashboard();
    },
    beforeUnmount() {
        this.destroyChart();
    },
    methods: {
        getCurrentMonthYearString() {
            const today = new Date();
            const month = String(today.getMonth() + 1).padStart(2, '0');
            return `${today.getFullYear()}-${month}`;
        },
        stepMonth(delta) {
            if (!this.monthYear || !/^\d{4}-\d{2}$/.test(this.monthYear)) {
                this.monthYear = this.getCurrentMonthYearString();
            }
            const [year, month] = this.monthYear.split('-').map(Number);
            const next = new Date(year, month - 1 + delta, 1);
            const m = String(next.getMonth() + 1).padStart(2, '0');
            this.monthYear = `${next.getFullYear()}-${m}`;
            this.reloadDashboard();
        },
        goToCurrentMonth() {
            this.monthYear = this.getCurrentMonthYearString();
            this.reloadDashboard();
        },
        destroyChart() {
            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }
        },
        async reloadDashboard() {
            this.isLoading = true;
            this.errorMessage = null;
            this.destroyChart();

            try {
                const params = { monthYear: this.monthYear };
                const [chartRes, summaryRes, budgetRes, topCatsRes] = await Promise.all([
                    axios.get('/api/monthly-dashboard/data', { params }),
                    axios.get('/api/monthly-dashboard/summary', { params }),
                    axios.get('/api/monthly-dashboard/budget-status', { params }),
                    axios.get('/api/monthly-dashboard/top-spending-categories', { params }),
                ]);

                this.chartData = chartRes.data || { labels: [], values: [], colors: [] };

                const sum = summaryRes.data || {};
                this.monthIncome = Number(sum.income) || 0;
                this.monthExpense = Number(sum.expense) || 0;
                this.monthNet = sum.net !== undefined ? Number(sum.net) : this.monthIncome - this.monthExpense;
                this.monthSavings = Number(sum.savings) || 0;
                this.monthDebtPayments = Number(sum.debt_payments) || 0;
                this.savingsRate = Number(sum.savings_rate) || 0;
                this.debtToIncomeRatio = Number(sum.dti_ratio) || 0;
                this.transactionCount = Number(sum.transaction_count) || 0;
                this.prevMonth = sum.prev_month || this.prevMonth;
                this.mom = sum.mom || this.mom;

                const budget = budgetRes.data || {};
                this.budgetCount = Number(budget.budget_count) || 0;
                this.totalLimit = Number(budget.total_limit) || 0;
                this.budgetUsedPercent = Number(budget.used_percent) || 0;
                this.budgetRemaining = Number(budget.remaining_budget) || 0;

                this.topSpendingCategories = Array.isArray(topCatsRes.data) ? topCatsRes.data : [];
            } catch (error) {
                this.errorMessage = error.response?.data?.message || 'Could not load monthly analytics. Please try again.';
            } finally {
                this.isLoading = false;
                if (this.hasData && this.hasExpenseChartData && !this.errorMessage) {
                    await this.$nextTick();
                    this.renderChart();
                }
            }
        },
        renderChart() {
            const canvas = this.$refs.monthlyBarCanvas;
            if (!canvas || !this.hasExpenseChartData) return;

            this.destroyChart();
            const pesoFormatter = this.formatPeso;

            this.chart = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: this.chartData.labels,
                    datasets: [
                        {
                            label: 'Expenses',
                            data: this.chartData.values,
                            backgroundColor: this.chartData.colors,
                            borderRadius: 8,
                            borderSkipped: false,
                            maxBarThickness: 28,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#1e293b',
                            padding: 12,
                            callbacks: {
                                label: (context) => ` Total: ${pesoFormatter(context.parsed.x)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: {
                                callback: (value) => pesoFormatter(value),
                            },
                        },
                        y: {
                            grid: { display: false },
                            ticks: {
                                font: { weight: 'bold', size: 12 },
                                color: '#475569',
                            },
                        },
                    },
                },
            });
        },
        formatSignedPct(val) {
            if (val === null || val === undefined || isNaN(val)) return '—';
            const num = Number(val);
            return `${num > 0 ? '+' : ''}${num}%`;
        },
    },
};
</script>

<style scoped>
.rounded-4 {
    border-radius: 1rem !important;
}
.tabular-nums {
    font-variant-numeric: tabular-nums;
}
.kpi-icon {
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
}
.empty-icon {
    width: 72px;
    height: 72px;
}
.cat-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
}
input[type='month']::-webkit-inner-spin-button,
input[type='month']::-webkit-calendar-picker-indicator {
    cursor: pointer;
}
</style>
