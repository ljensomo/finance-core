<template>
    <div class="container-fluid px-2 px-md-3 pb-4">
        <!-- Header Bar -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h3 class="fw-bold mb-0 text-dark">Overall View</h3>
                <p class="text-secondary small mb-0">
                    <i class="fa-solid fa-calendar-day me-1"></i>
                    As of <span class="fw-semibold text-dark">{{ formattedDate }}</span>
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-2">
                    <i class="fa-solid fa-circle fa-2xs me-1"></i> Live Summary
                </span>
                <DashboardHelpModal current-view="overall" />
                <router-link to="/year-end-review" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-chart-column me-1"></i> Year-End Review
                </router-link>
                <button
                    type="button"
                    class="btn btn-light btn-sm border rounded-pill px-3 fw-semibold"
                    @click="loadAll"
                    :disabled="isLoading"
                    aria-label="Refresh dashboard data"
                >
                    <i class="fa-solid fa-rotate-right me-1" :class="{ 'fa-spin': isLoading }"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Error Banner -->
        <div v-if="errorMessage" class="alert alert-danger border-0 shadow-sm rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                <div>
                    <div class="fw-bold">Unable to load financial overview</div>
                    <div class="small">{{ errorMessage }}</div>
                </div>
            </div>
            <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" @click="loadAll">
                <i class="fa-solid fa-rotate-right me-1"></i> Retry
            </button>
        </div>

        <!-- Loading Skeletons -->
        <div v-if="isLoading" aria-busy="true" aria-label="Loading overall dashboard">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4" v-for="n in 3" :key="'hero-skel-' + n">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-5 rounded mb-3 d-block"></span>
                            <span class="placeholder col-8 rounded placeholder-lg d-block"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3" v-for="n in 4" :key="'ratio-skel-' + n">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 placeholder-glow">
                            <span class="placeholder col-6 rounded mb-2 d-block"></span>
                            <span class="placeholder col-7 rounded placeholder-lg d-block"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-12 col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-4 rounded mb-4 d-block"></span>
                            <div class="bg-light rounded-3 placeholder w-100" style="height: 360px;"></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-5 rounded mb-4 d-block"></span>
                            <span class="placeholder col-12 rounded mb-3 d-block" v-for="r in 6" :key="'tx-skel-' + r"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty Account State -->
        <div v-else-if="isCompletelyEmpty && !errorMessage" class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5 px-3">
                <div class="empty-icon bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="fa-solid fa-wallet fs-3"></i>
                </div>
                <h4 class="fw-bold text-dark mb-2">Welcome to Finance Core</h4>
                <p class="text-secondary mb-4 mx-auto" style="max-width: 440px;">
                    Record your first income or expense transaction to unlock your net cash flow, category spending breakdown, and monthly averages.
                </p>
                <router-link to="/transactions" class="btn btn-primary rounded-pill px-4">
                    <i class="fa-solid fa-plus me-1"></i> Add Your First Transaction
                </router-link>
            </div>
        </div>

        <!-- Loaded Content -->
        <template v-else>
            <!-- Hero Financial Summary Cards -->
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="stats-icon bg-primary-subtle text-primary rounded-circle me-3 flex-shrink-0">
                                    <i class="fa-solid fa-scale-balanced"></i>
                                </div>
                                <div>
                                    <span class="text-secondary fw-bold small text-uppercase d-block">Net Cash Flow</span>
                                    <span class="text-secondary extra-small">All-time income minus expenses</span>
                                </div>
                            </div>
                            <h2 class="mb-0 fw-bold tabular-nums font-monospace" :class="financeSummary.net >= 0 ? 'text-dark' : 'text-danger'">
                                {{ formatPeso(financeSummary.net) }}
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="stats-icon bg-success-subtle text-success rounded-circle me-3 flex-shrink-0">
                                    <i class="fa-solid fa-arrow-trend-up"></i>
                                </div>
                                <div>
                                    <span class="text-secondary fw-bold small text-uppercase d-block">Total Income</span>
                                    <span class="text-secondary extra-small">Cumulative inflows</span>
                                </div>
                            </div>
                            <h2 class="mb-0 fw-bold text-success tabular-nums font-monospace">
                                {{ formatPeso(financeSummary.income) }}
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="stats-icon bg-danger-subtle text-danger rounded-circle me-3 flex-shrink-0">
                                    <i class="fa-solid fa-arrow-trend-down"></i>
                                </div>
                                <div>
                                    <span class="text-secondary fw-bold small text-uppercase d-block">Total Expenses</span>
                                    <span class="text-secondary extra-small">Cumulative outflows</span>
                                </div>
                            </div>
                            <h2 class="mb-0 fw-bold text-danger tabular-nums font-monospace">
                                {{ formatPeso(financeSummary.expenses) }}
                            </h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Averages & Ratios Strip -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3">
                            <p class="text-success small fw-bold text-uppercase mb-1">
                                Avg. Monthly In
                                <MetricInfoHint
                                    label="Average Monthly Income"
                                    text="Average monthly income calculated across completed calendar months prior to the current month (falls back to all months if newer)."
                                />
                            </p>
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <h4 class="fw-bold text-success mb-0 tabular-nums font-monospace">{{ formatPeso(monthlyIncome) }}</h4>
                                <i class="fa-solid fa-arrow-trend-up text-success opacity-50"></i>
                            </div>
                            <div class="text-secondary extra-small mt-1">Completed months average</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3">
                            <p class="text-danger small fw-bold text-uppercase mb-1">
                                Avg. Monthly Out
                                <MetricInfoHint
                                    label="Average Monthly Expenses"
                                    text="Average monthly spending across completed calendar months prior to the current month."
                                />
                            </p>
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <h4 class="fw-bold text-danger mb-0 tabular-nums font-monospace">{{ formatPeso(monthlyExpenses) }}</h4>
                                <i class="fa-solid fa-arrow-trend-down text-danger opacity-50"></i>
                            </div>
                            <div class="text-secondary extra-small mt-1">Completed months average</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <p class="text-secondary small fw-bold text-uppercase mb-0">
                                    Net Savings Rate
                                    <MetricInfoHint
                                        label="Net Savings Rate"
                                        text="(Total Income − Total Expenses) ÷ Total Income × 100. Shown separately from dedicated Savings category transfers."
                                    />
                                </p>
                                <span class="badge rounded-pill" :class="savingsRate >= 20 ? 'bg-success-subtle text-success' : savingsRate >= 0 ? 'bg-primary-subtle text-primary' : 'bg-danger-subtle text-danger'">
                                    {{ savingsRateDescription }}
                                </span>
                            </div>
                            <h4 class="fw-bold mb-2 tabular-nums font-monospace" :class="savingsRate >= 0 ? 'text-primary' : 'text-danger'">
                                {{ savingsRate }}%
                            </h4>
                            <div class="progress mb-1" style="height: 5px;">
                                <div
                                    class="progress-bar"
                                    :class="savingsRate >= 20 ? 'bg-success' : savingsRate >= 0 ? 'bg-primary' : 'bg-danger'"
                                    :style="{ width: Math.min(100, Math.max(0, savingsRate)) + '%' }"
                                ></div>
                            </div>
                            <div class="text-secondary extra-small tabular-nums">
                                Dedicated savings: {{ formatPeso(financeSummary.savings) }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <p class="text-secondary small fw-bold text-uppercase mb-0">
                                    DTI Ratio
                                    <MetricInfoHint
                                        label="Debt-to-Income Ratio"
                                        text="Debt/Loan payments ÷ Total Income × 100. ≤ 20% Low, ≤ 36% Manageable, > 36% Elevated/High."
                                    />
                                </p>
                                <span class="badge rounded-pill" :class="debtToIncomeRatio > 36 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success'">
                                    {{ debtToIncomeRatioDescription }}
                                </span>
                            </div>
                            <h4 class="fw-bold mb-2 tabular-nums font-monospace" :class="debtToIncomeRatio > 36 ? 'text-danger' : 'text-warning-emphasis'">
                                {{ debtToIncomeRatio }}%
                            </h4>
                            <div class="progress mb-1" style="height: 5px;">
                                <div
                                    class="progress-bar"
                                    :class="debtToIncomeRatio > 36 ? 'bg-danger' : 'bg-warning'"
                                    :style="{ width: Math.min(100, Math.max(0, debtToIncomeRatio)) + '%' }"
                                ></div>
                            </div>
                            <div class="text-secondary extra-small tabular-nums">
                                Debt payments: {{ formatPeso(financeSummary.debt_payments) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts & Recent Transactions -->
            <div class="row g-4">
                <div class="col-12 col-lg-7 d-flex flex-column gap-4">
                    <!-- Cash Flow Report -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="stats-icon bg-primary-subtle text-primary rounded-3 flex-shrink-0">
                                        <i class="fa-solid fa-chart-area"></i>
                                    </div>
                                    <div>
                                        <h5 class="card-title mb-0 fw-bold">Income &amp; Expenses Trend</h5>
                                        <p class="text-secondary small mb-0">
                                            {{ cashFlowScope === 'current_year' ? currentYear + ' monthly cash flow' : 'All-time annual comparison' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="btn-group btn-group-sm" role="group" aria-label="Cash flow scope">
                                    <button
                                        type="button"
                                        class="btn"
                                        :class="cashFlowScope === 'current_year' ? 'btn-primary' : 'btn-outline-secondary'"
                                        @click="switchCashFlowScope('current_year')"
                                    >
                                        {{ currentYear }} (Jan–Dec)
                                    </button>
                                    <button
                                        type="button"
                                        class="btn"
                                        :class="cashFlowScope === 'all_time' ? 'btn-primary' : 'btn-outline-secondary'"
                                        @click="switchCashFlowScope('all_time')"
                                    >
                                        All-Time by Year
                                    </button>
                                </div>
                            </div>

                            <div v-if="hasCashFlowData" class="position-relative" style="height: 360px;">
                                <canvas ref="incomeVsExpenseCanvas" aria-label="Income and Expenses Trend Chart"></canvas>
                            </div>
                            <div v-else class="text-center py-5 text-secondary">
                                <i class="fa-solid fa-chart-line fs-2 opacity-50 mb-2"></i>
                                <p class="small mb-0">No cash flow transactions recorded for this timeframe yet.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Overall Category Spending -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="stats-icon bg-info-subtle text-info-emphasis rounded-3 flex-shrink-0">
                                        <i class="fa-solid fa-chart-pie"></i>
                                    </div>
                                    <div>
                                        <h5 class="card-title mb-0 fw-bold">Overall Category Spending</h5>
                                        <p class="text-secondary small mb-0">All-time expense distribution</p>
                                    </div>
                                </div>
                            </div>

                            <div v-if="hasSpendingCategories" class="position-relative" style="height: 320px;">
                                <canvas ref="spendingCanvas" aria-label="Overall Category Spending Chart"></canvas>
                            </div>
                            <div v-else class="text-center py-5 text-secondary">
                                <i class="fa-solid fa-chart-pie fs-2 opacity-50 mb-2"></i>
                                <p class="small mb-0">No categorized expenses recorded yet.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="col-12 col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="stats-icon bg-secondary-subtle text-secondary rounded-3 flex-shrink-0">
                                        <i class="fa-solid fa-receipt"></i>
                                    </div>
                                    <div>
                                        <h5 class="card-title mb-0 fw-bold">Recent Activity</h5>
                                        <p class="text-secondary small mb-0">Latest 10 transactions</p>
                                    </div>
                                </div>
                                <router-link to="/transactions" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                    View All
                                </router-link>
                            </div>

                            <div v-if="recentTransactions.length > 0" class="table-responsive flex-grow-1">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light text-secondary small text-uppercase">
                                        <tr>
                                            <th scope="col">Transaction</th>
                                            <th scope="col" class="text-end">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="transaction in recentTransactions" :key="transaction.id">
                                            <td>
                                                <div class="d-flex align-items-center gap-2 min-w-0">
                                                    <span
                                                        class="tx-type-badge flex-shrink-0"
                                                        :class="transaction.type == 1 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                                    >
                                                        <i :class="transaction.type == 1 ? 'fa-solid fa-arrow-down' : 'fa-solid fa-arrow-up'"></i>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <div class="fw-semibold text-dark small text-truncate">
                                                            {{ transaction.description || (transaction.category ? transaction.category.name : 'Uncategorized') }}
                                                        </div>
                                                        <div class="text-secondary extra-small text-truncate">
                                                            {{ transaction.category ? transaction.category.name : 'Uncategorized' }} · {{ transaction.formatted_date || transaction.date }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end tabular-nums font-monospace fw-bold small text-nowrap" :class="transaction.type == 1 ? 'text-success' : 'text-danger'">
                                                {{ transaction.type == 1 ? '+' : '-' }}{{ formatPeso(transaction.amount) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-else class="flex-grow-1 d-flex flex-column align-items-center justify-content-center text-center py-5 text-secondary">
                                <i class="fa-solid fa-receipt fs-2 opacity-50 mb-2"></i>
                                <p class="small mb-3">No recent transactions found.</p>
                                <router-link to="/transactions" class="btn btn-sm btn-primary rounded-pill px-3">
                                    Add Transaction
                                </router-link>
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
    ArcElement,
    DoughnutController,
    LineController,
    LineElement,
    CategoryScale,
    LinearScale,
    PointElement,
    Filler,
} from 'chart.js';
import DashboardHelpModal from './Shared/DashboardHelpModal.vue';
import MetricInfoHint from './Shared/MetricInfoHint.vue';

Chart.register(
    Title,
    Tooltip,
    Legend,
    ArcElement,
    DoughnutController,
    LineController,
    LineElement,
    CategoryScale,
    LinearScale,
    PointElement,
    Filler
);

export default {
    name: 'Dashboard',
    components: {
        DashboardHelpModal,
        MetricInfoHint,
    },
    data() {
        return {
            currentYear: new Date().getFullYear(),
            cashFlowScope: 'current_year',
            isLoading: true,
            errorMessage: null,
            recentTransactions: [],
            financeSummary: {
                income: 0,
                expenses: 0,
                net: 0,
                savings: 0,
                debt_payments: 0,
                savings_rate: 0,
                dti_ratio: 0,
            },
            monthlyIncome: 0,
            monthlyExpenses: 0,
            cashFlowData: {
                labels: [],
                income: [],
                expense: [],
                net: [],
            },
            spendingCategoriesList: [],
            spendingChart: null,
            incomeExpenseChart: null,
        };
    },
    computed: {
        savingsRate() {
            const income = Number(this.financeSummary.income) || 0;
            if (income <= 0) return 0;
            if (this.financeSummary.savings_rate !== undefined && this.financeSummary.savings_rate !== null) {
                return Number(this.financeSummary.savings_rate);
            }
            return Number((((income - (Number(this.financeSummary.expenses) || 0)) / income) * 100).toFixed(1));
        },
        debtToIncomeRatio() {
            const income = Number(this.financeSummary.income) || 0;
            if (income <= 0) return 0;
            if (this.financeSummary.dti_ratio !== undefined && this.financeSummary.dti_ratio !== null) {
                return Number(this.financeSummary.dti_ratio);
            }
            return Number((((Number(this.financeSummary.debt_payments) || 0) / income) * 100).toFixed(1));
        },
        savingsRateDescription() {
            const rate = this.savingsRate;
            if (rate >= 20) return 'Excellent';
            if (rate >= 10) return 'Good';
            if (rate >= 0) return 'Fair';
            return 'Deficit';
        },
        debtToIncomeRatioDescription() {
            const ratio = this.debtToIncomeRatio;
            if (ratio <= 20) return 'Low';
            if (ratio <= 36) return 'Manageable';
            if (ratio <= 49) return 'Elevated';
            return 'High';
        },
        formattedDate() {
            return new Date().toLocaleDateString('en-PH', {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
            });
        },
        isCompletelyEmpty() {
            return (
                Number(this.financeSummary.income) === 0 &&
                Number(this.financeSummary.expenses) === 0 &&
                this.recentTransactions.length === 0
            );
        },
        hasCashFlowData() {
            return (
                this.cashFlowData.income.some((v) => Number(v) > 0) ||
                this.cashFlowData.expense.some((v) => Number(v) > 0)
            );
        },
        hasSpendingCategories() {
            return this.spendingCategoriesList.some((c) => c.value > 0);
        },
    },
    mounted() {
        this.loadAll();
    },
    beforeUnmount() {
        this.destroyCharts();
    },
    methods: {
        destroyCharts() {
            if (this.spendingChart) {
                this.spendingChart.destroy();
                this.spendingChart = null;
            }
            if (this.incomeExpenseChart) {
                this.incomeExpenseChart.destroy();
                this.incomeExpenseChart = null;
            }
        },
        async loadAll() {
            this.isLoading = true;
            this.errorMessage = null;
            this.destroyCharts();

            try {
                const [overviewRes, recentRes, avgIncomeRes, avgExpRes, cashFlowRes, categoriesRes] = await Promise.all([
                    axios.get('/api/dashboard/finance-overview'),
                    axios.get('/api/dashboard/recent-transactions'),
                    axios.get('/api/dashboard/monthly-income'),
                    axios.get('/api/dashboard/monthly-expenses'),
                    axios.get('/api/reports/monthly-income-expenses', { params: { scope: this.cashFlowScope } }),
                    axios.get('/api/dashboard/spending-categories'),
                ]);

                this.financeSummary = overviewRes.data || this.financeSummary;
                this.recentTransactions = Array.isArray(recentRes.data) ? recentRes.data : [];
                this.monthlyIncome = Number(avgIncomeRes.data) || 0;
                this.monthlyExpenses = Number(avgExpRes.data) || 0;

                const cf = cashFlowRes.data || {};
                this.cashFlowData = {
                    labels: cf.labels || [],
                    income: cf.income || [],
                    expense: cf.expense || [],
                    net: cf.net || [],
                };

                const categoriesObj = categoriesRes.data || {};
                this.spendingCategoriesList = Object.entries(categoriesObj)
                    .map(([name, details]) => ({
                        name,
                        value: Number(details.value) || 0,
                        color: details.color || '#6c757d',
                    }))
                    .filter((cat) => cat.value > 0)
                    .sort((a, b) => b.value - a.value);
            } catch (error) {
                this.errorMessage = error.response?.data?.message || 'Could not load dashboard metrics. Please try again.';
            } finally {
                this.isLoading = false;
                if (!this.isCompletelyEmpty && !this.errorMessage) {
                    await this.$nextTick();
                    this.renderIncomeVsExpenseChart();
                    this.renderSpendingChart();
                }
            }
        },
        async switchCashFlowScope(scope) {
            if (this.cashFlowScope === scope) return;
            this.cashFlowScope = scope;
            try {
                const res = await axios.get('/api/reports/monthly-income-expenses', { params: { scope } });
                const cf = res.data || {};
                this.cashFlowData = {
                    labels: cf.labels || [],
                    income: cf.income || [],
                    expense: cf.expense || [],
                    net: cf.net || [],
                };
                await this.$nextTick();
                this.renderIncomeVsExpenseChart();
            } catch (error) {
                this.errorMessage = 'Failed to update cash flow chart timeframe.';
            }
        },
        renderIncomeVsExpenseChart() {
            const canvas = this.$refs.incomeVsExpenseCanvas;
            if (!canvas || !this.hasCashFlowData) return;

            if (this.incomeExpenseChart) {
                this.incomeExpenseChart.destroy();
            }

            const ctx = canvas.getContext('2d');
            const incomeGradient = ctx.createLinearGradient(0, 0, 0, 340);
            incomeGradient.addColorStop(0, 'rgba(25, 135, 84, 0.28)');
            incomeGradient.addColorStop(1, 'rgba(25, 135, 84, 0)');

            const expenseGradient = ctx.createLinearGradient(0, 0, 0, 340);
            expenseGradient.addColorStop(0, 'rgba(220, 53, 69, 0.28)');
            expenseGradient.addColorStop(1, 'rgba(220, 53, 69, 0)');

            const pesoFormatter = this.formatPeso;

            this.incomeExpenseChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: this.cashFlowData.labels,
                    datasets: [
                        {
                            label: 'Income',
                            data: this.cashFlowData.income,
                            borderColor: '#198754',
                            backgroundColor: incomeGradient,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 3,
                            pointHoverRadius: 6,
                            borderWidth: 2.5,
                        },
                        {
                            label: 'Expenses',
                            data: this.cashFlowData.expense,
                            borderColor: '#dc3545',
                            backgroundColor: expenseGradient,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 3,
                            pointHoverRadius: 6,
                            borderWidth: 2.5,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index',
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: 'end',
                            labels: {
                                usePointStyle: true,
                                padding: 16,
                            },
                        },
                        tooltip: {
                            padding: 12,
                            backgroundColor: '#1e293b',
                            callbacks: {
                                label: (context) => ` ${context.dataset.label}: ${pesoFormatter(context.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: {
                                callback: (value) => pesoFormatter(value),
                            },
                        },
                    },
                },
            });
        },
        renderSpendingChart() {
            const canvas = this.$refs.spendingCanvas;
            if (!canvas || !this.hasSpendingCategories) return;

            if (this.spendingChart) {
                this.spendingChart.destroy();
            }

            const labels = this.spendingCategoriesList.map((c) => c.name);
            const values = this.spendingCategoriesList.map((c) => c.value);
            const colors = this.spendingCategoriesList.map((c) => c.color);
            const totalSpending = values.reduce((acc, curr) => acc + curr, 0);
            const pesoFormatter = this.formatPeso;

            this.spendingChart = new Chart(canvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [
                        {
                            data: values,
                            backgroundColor: colors,
                            borderColor: '#ffffff',
                            borderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: {
                        tooltip: {
                            backgroundColor: '#1e293b',
                            padding: 12,
                            callbacks: {
                                label: (context) => {
                                    const val = context.parsed;
                                    const percent = totalSpending > 0 ? ((val / totalSpending) * 100).toFixed(1) : 0;
                                    return ` ${context.label}: ${pesoFormatter(val)} (${percent}%)`;
                                },
                            },
                        },
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 14,
                                usePointStyle: true,
                                generateLabels: (chart) => {
                                    const data = chart.data;
                                    return data.labels.map((label, i) => {
                                        const val = data.datasets[0].data[i];
                                        const percent = totalSpending > 0 ? ((val / totalSpending) * 100).toFixed(0) : 0;
                                        return {
                                            text: `${label} (${percent}%)`,
                                            fillStyle: data.datasets[0].backgroundColor[i],
                                            hidden: false,
                                            index: i,
                                        };
                                    });
                                },
                            },
                        },
                    },
                },
            });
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
.extra-small {
    font-size: 0.75rem;
}
.stats-icon {
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
}
.tx-type-badge {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
}
.empty-icon {
    width: 72px;
    height: 72px;
}
</style>
