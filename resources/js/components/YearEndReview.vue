<template>
    <div class="container-fluid px-2 px-md-3 pb-4 year-end-page">
        <!-- Header & Controls -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-3 p-md-4">
                <div class="row g-3 align-items-center justify-content-between">
                    <div class="col-12 col-lg-5">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small">
                                <i class="fa-solid fa-calendar-check me-1"></i> Annual Analytics
                            </span>
                            <span v-if="!isLoading && hasData" class="badge rounded-pill bg-light text-secondary border px-2 py-1 small">
                                {{ summary.transaction_count }} transactions
                            </span>
                        </div>
                        <h3 class="fw-bold mb-0 text-dark">Year-End Review</h3>
                        <p class="text-secondary small mb-0">
                            Income, expenses, cash flow &amp; category insights for
                            <span class="fw-bold text-primary">{{ selectedYear }}</span>
                        </p>
                    </div>

                    <div class="col-12 col-lg-7">
                        <div class="d-flex flex-wrap align-items-center justify-content-lg-end gap-2 gap-md-3">
                            <!-- Year Selector -->
                            <div class="d-flex align-items-center gap-2">
                                <label for="yearEndSelect" class="form-label mb-0 small fw-semibold text-secondary text-nowrap">
                                    Year
                                </label>
                                <select
                                    id="yearEndSelect"
                                    v-model.number="selectedYear"
                                    @change="onYearChange"
                                    class="form-select form-select-sm fw-semibold text-dark rounded-pill px-3"
                                    style="min-width: 110px;"
                                    :disabled="isLoading"
                                    aria-label="Select year for review"
                                >
                                    <option v-for="yr in availableYears" :key="yr" :value="yr">
                                        {{ yr }}
                                    </option>
                                </select>
                            </div>

                            <!-- Compare Previous Year Toggle -->
                            <div class="form-check form-switch mb-0 d-flex align-items-center gap-2 bg-light rounded-pill px-3 py-1 border">
                                <input
                                    id="comparePrevToggle"
                                    v-model="comparePrevYear"
                                    @change="renderCharts"
                                    class="form-check-input ms-0 mt-0"
                                    type="checkbox"
                                    role="switch"
                                    :disabled="isLoading || !prevYear.has_data"
                                />
                                <label
                                    for="comparePrevToggle"
                                    class="form-check-label small fw-medium text-dark text-nowrap"
                                    :class="{ 'text-muted': !prevYear.has_data }"
                                >
                                    vs. {{ prevYear.year }}
                                    <span v-if="!isLoading && !prevYear.has_data" class="text-muted">(no data)</span>
                                </label>
                            </div>

                            <!-- Export CSV -->
                            <button
                                type="button"
                                class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold"
                                @click="exportCsv"
                                :disabled="isLoading || !hasData || isExporting"
                            >
                                <span v-if="isExporting">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                    Exporting...
                                </span>
                                <span v-else>
                                    <i class="fa-solid fa-file-csv me-1"></i> Export CSV
                                </span>
                            </button>

                            <DashboardHelpModal current-view="year-end" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Error State -->
        <div v-if="errorMessage" class="alert alert-danger border-0 shadow-sm rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                <div>
                    <div class="fw-bold">Unable to load {{ selectedYear }} analytics</div>
                    <div class="small">{{ errorMessage }}</div>
                </div>
            </div>
            <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" @click="fetchYearEndReview">
                <i class="fa-solid fa-rotate-right me-1"></i> Retry
            </button>
        </div>

        <!-- Skeleton Loading State -->
        <div v-if="isLoading" aria-busy="true" aria-label="Loading year-end review">
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3" v-for="n in 4" :key="'kpi-skel-' + n">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 placeholder-glow">
                            <span class="placeholder col-5 rounded mb-3 d-block"></span>
                            <span class="placeholder col-8 rounded placeholder-lg mb-2 d-block"></span>
                            <span class="placeholder col-6 rounded d-block"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-12 col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-4 rounded mb-4 d-block"></span>
                            <div class="bg-light rounded-3 placeholder w-100" style="height: 320px;"></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-6 rounded mb-4 d-block"></span>
                            <div class="bg-light rounded-circle mx-auto placeholder" style="width: 220px; height: 220px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-4 rounded mb-3 d-block"></span>
                            <span class="placeholder col-12 rounded mb-2 d-block" v-for="r in 5" :key="'row-skel-' + r"></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 placeholder-glow">
                            <span class="placeholder col-5 rounded mb-3 d-block"></span>
                            <span class="placeholder col-12 rounded mb-2 d-block" v-for="h in 5" :key="'hl-skel-' + h"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div v-else-if="!hasData && !errorMessage" class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5 px-3">
                <div class="empty-state-icon bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="fa-solid fa-chart-area fs-3"></i>
                </div>
                <h4 class="fw-bold text-dark mb-2">No transactions recorded in {{ selectedYear }}</h4>
                <p class="text-secondary mb-4 mx-auto" style="max-width: 460px;">
                    Once you record income or expense transactions in {{ selectedYear }}, your monthly cash flow, category breakdown, and year-end highlights will appear here.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <router-link to="/transactions" class="btn btn-primary rounded-pill px-4">
                        <i class="fa-solid fa-plus me-1"></i> Go to Transactions
                    </router-link>
                    <button
                        v-if="fallbackYearWithPrev !== null"
                        type="button"
                        class="btn btn-outline-secondary rounded-pill px-4"
                        @click="switchToYear(fallbackYearWithPrev)"
                    >
                        View {{ fallbackYearWithPrev }} Instead
                    </button>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <template v-else-if="hasData">
            <!-- KPI Summary Strip -->
            <div class="row g-3 mb-4">
                <!-- Total Income -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="text-secondary small fw-bold text-uppercase">Total Income</span>
                                    <span class="kpi-icon bg-success-subtle text-success rounded-circle">
                                        <i class="fa-solid fa-arrow-trend-up"></i>
                                    </span>
                                </div>
                                <div class="fs-4 fw-bold text-success tabular-nums font-monospace">
                                    {{ formatPeso(summary.income) }}
                                </div>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-1 small">
                                <span class="text-secondary tabular-nums">
                                    Avg {{ formatPeso(summary.monthly_avg_income) }}/mo
                                </span>
                                <span
                                    v-if="comparePrevYear && yoy.income_pct !== null"
                                    class="badge rounded-pill tabular-nums"
                                    :class="yoy.income_pct >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                >
                                    {{ formatSignedPct(yoy.income_pct) }} vs {{ prevYear.year }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Expenses -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="text-secondary small fw-bold text-uppercase">Total Expenses</span>
                                    <span class="kpi-icon bg-danger-subtle text-danger rounded-circle">
                                        <i class="fa-solid fa-receipt"></i>
                                    </span>
                                </div>
                                <div class="fs-4 fw-bold text-danger tabular-nums font-monospace">
                                    {{ formatPeso(summary.expenses) }}
                                </div>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-1 small">
                                <span class="text-secondary tabular-nums">
                                    Avg {{ formatPeso(summary.monthly_avg_expenses) }}/mo
                                </span>
                                <span
                                    v-if="comparePrevYear && yoy.expenses_pct !== null"
                                    class="badge rounded-pill tabular-nums"
                                    :class="yoy.expenses_pct <= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                >
                                    {{ formatSignedPct(yoy.expenses_pct) }} vs {{ prevYear.year }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Net Cash Flow -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="text-secondary small fw-bold text-uppercase">
                                        Net Cash Flow
                                        <MetricInfoHint
                                            label="Annual Net Cash Flow"
                                            text="Annual Total Income minus Total Expenses for the selected year, with YoY % delta."
                                        />
                                    </span>
                                    <span class="kpi-icon bg-primary-subtle text-primary rounded-circle">
                                        <i class="fa-solid fa-scale-balanced"></i>
                                    </span>
                                </div>
                                <div
                                    class="fs-4 fw-bold tabular-nums font-monospace"
                                    :class="summary.net_savings >= 0 ? 'text-dark' : 'text-danger'"
                                >
                                    {{ formatPeso(summary.net_savings) }}
                                </div>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-1 small">
                                <span class="text-secondary">
                                    {{ summary.income_count }} in · {{ summary.expense_count }} out
                                </span>
                                <span
                                    v-if="comparePrevYear && yoy.net_savings_pct !== null"
                                    class="badge rounded-pill tabular-nums"
                                    :class="yoy.net_savings_delta >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                >
                                    {{ formatSignedPct(yoy.net_savings_pct) }} vs {{ prevYear.year }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Savings Rate -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="text-secondary small fw-bold text-uppercase">
                                        Savings Rate
                                        <MetricInfoHint
                                            label="Annual Savings Rate"
                                            text="(Annual Income − Annual Expenses) ÷ Annual Income × 100. YoY change is shown in percentage points (pp)."
                                        />
                                    </span>
                                    <span class="kpi-icon bg-info-subtle text-info-emphasis rounded-circle">
                                        <i class="fa-solid fa-piggy-bank"></i>
                                    </span>
                                </div>
                                <div class="d-flex align-items-baseline justify-content-between gap-2">
                                    <span
                                        class="fs-4 fw-bold tabular-nums font-monospace"
                                        :class="summary.savings_rate >= 0 ? 'text-primary' : 'text-danger'"
                                    >
                                        {{ summary.savings_rate }}%
                                    </span>
                                    <span class="small fw-semibold" :class="savingsHealth.className">
                                        {{ savingsHealth.label }}
                                    </span>
                                </div>
                                <div class="progress mt-2" style="height: 6px;">
                                    <div
                                        class="progress-bar"
                                        :class="summary.savings_rate >= 20 ? 'bg-success' : summary.savings_rate >= 0 ? 'bg-primary' : 'bg-danger'"
                                        role="progressbar"
                                        :style="{ width: Math.min(100, Math.max(0, summary.savings_rate)) + '%' }"
                                        :aria-valuenow="summary.savings_rate"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                    ></div>
                                </div>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-1 small">
                                <span class="text-secondary">Based on {{ summary.months_divisor }} mo avg</span>
                                <span
                                    v-if="comparePrevYear && yoy.savings_rate_diff !== null"
                                    class="badge rounded-pill tabular-nums"
                                    :class="yoy.savings_rate_diff >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                >
                                    {{ yoy.savings_rate_diff >= 0 ? '+' : '' }}{{ yoy.savings_rate_diff }} pp
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-4 mb-4">
                <!-- 12-Month Income vs Expenses + Net Trend -->
                <div class="col-12 col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Monthly Cash Flow ({{ selectedYear }})</h5>
                                    <p class="text-secondary small mb-0">
                                        Grouped income vs. expenses with net cash flow trend across Jan–Dec
                                    </p>
                                </div>
                                <span v-if="comparePrevYear && prevYear.has_data" class="badge rounded-pill bg-light text-secondary border px-3 py-2 small">
                                    Includes {{ prevYear.year }} Net Cash Flow overlay
                                </span>
                            </div>
                            <div class="position-relative" style="height: 340px;">
                                <canvas ref="monthlyTrendCanvas" aria-label="Monthly Income vs Expenses Chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Category Breakdown Doughnut -->
                <div class="col-12 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3 p-md-4 d-flex flex-column">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Category Share</h5>
                                    <p class="text-secondary small mb-0">Proportion of total {{ breakdownTab }}</p>
                                </div>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Toggle category breakdown type">
                                    <button
                                        type="button"
                                        class="btn"
                                        :class="breakdownTab === 'expenses' ? 'btn-primary' : 'btn-outline-secondary'"
                                        @click="setBreakdownTab('expenses')"
                                    >
                                        Expenses
                                    </button>
                                    <button
                                        type="button"
                                        class="btn"
                                        :class="breakdownTab === 'income' ? 'btn-primary' : 'btn-outline-secondary'"
                                        @click="setBreakdownTab('income')"
                                    >
                                        Income
                                    </button>
                                </div>
                            </div>

                            <div v-if="activeDoughnutCategories.length > 0" class="position-relative flex-grow-1" style="min-height: 290px;">
                                <canvas ref="categoryDoughnutCanvas" aria-label="Category Breakdown Chart"></canvas>
                            </div>
                            <div v-else class="flex-grow-1 d-flex flex-column align-items-center justify-content-center text-secondary py-5">
                                <i class="fa-solid fa-chart-pie fs-2 opacity-50 mb-2"></i>
                                <p class="small mb-0">No {{ breakdownTab }} recorded for {{ selectedYear }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Insights & Highlights Row -->
            <div class="row g-4">
                <!-- Left Column: Top Expense Categories + Budget Utilization -->
                <div class="col-12 col-lg-7 d-flex flex-column gap-4">
                    <!-- Top Expense Categories Table -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Expense Breakdown by Category</h5>
                                    <p class="text-secondary small mb-0">Annual spending distribution &amp; year-over-year change</p>
                                </div>
                                <span class="small text-secondary tabular-nums font-monospace fw-semibold">
                                    Total: {{ formatPeso(summary.expenses) }}
                                </span>
                            </div>

                            <div v-if="expenseCategories.length > 0" class="table-responsive" style="max-height: 390px;">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light sticky-top">
                                        <tr class="small text-secondary text-uppercase">
                                            <th scope="col">Category</th>
                                            <th scope="col" class="text-center">Txns</th>
                                            <th scope="col" style="min-width: 130px;">Share</th>
                                            <th scope="col" class="text-end">Amount</th>
                                            <th v-if="comparePrevYear && prevYear.has_data" scope="col" class="text-end">YoY</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="cat in expenseCategories" :key="'exp-cat-' + (cat.category_id || cat.name)">
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span
                                                        class="category-dot flex-shrink-0"
                                                        :style="{ backgroundColor: cat.color }"
                                                    ></span>
                                                    <div>
                                                        <div class="fw-semibold text-dark small">{{ cat.name }}</div>
                                                        <div v-if="cat.sub_categories && cat.sub_categories.length > 0" class="d-flex flex-wrap gap-1 mt-1">
                                                            <span
                                                                v-for="sub in cat.sub_categories.slice(0, 3)"
                                                                :key="sub.name"
                                                                class="badge bg-light text-secondary border fw-normal"
                                                                style="font-size: 0.7rem;"
                                                            >
                                                                {{ sub.name }}: {{ formatPeso(sub.amount) }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center small text-secondary tabular-nums">{{ cat.tx_count }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 6px;">
                                                        <div
                                                            class="progress-bar"
                                                            :style="{ width: cat.share_pct + '%', backgroundColor: cat.color }"
                                                        ></div>
                                                    </div>
                                                    <span class="small text-secondary tabular-nums" style="width: 42px; text-align: right;">
                                                        {{ cat.share_pct }}%
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="text-end fw-semibold text-dark small tabular-nums font-monospace">
                                                {{ formatPeso(cat.amount) }}
                                            </td>
                                            <td v-if="comparePrevYear && prevYear.has_data" class="text-end">
                                                <span
                                                    v-if="cat.yoy_pct !== null"
                                                    class="badge rounded-pill tabular-nums"
                                                    :class="cat.yoy_pct <= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                                >
                                                    {{ formatSignedPct(cat.yoy_pct) }}
                                                </span>
                                                <span v-else class="text-secondary small">—</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div v-else class="text-center py-4 text-secondary small">
                                No expense transactions recorded for {{ selectedYear }}.
                            </div>
                        </div>
                    </div>

                    <!-- Budget Utilization Card -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">
                                        Budget vs. Actual Performance
                                        <MetricInfoHint
                                            label="Budget vs. Actual"
                                            text="Compares planned budget limits overlapping the year against actual expense transactions in each budget's date range."
                                        />
                                    </h5>
                                    <p class="text-secondary small mb-0">Budgets overlapping {{ selectedYear }}</p>
                                </div>
                                <div v-if="budgets.items.length > 0" class="d-flex align-items-center gap-2">
                                    <span
                                        class="badge rounded-pill px-3 py-2 tabular-nums"
                                        :class="budgets.total_remaining >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                                    >
                                        {{ budgets.used_pct }}% used ({{ formatPeso(budgets.total_actual) }} / {{ formatPeso(budgets.total_budgeted) }})
                                    </span>
                                </div>
                            </div>

                            <div v-if="budgets.items.length > 0" class="table-responsive" style="max-height: 290px;">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light sticky-top">
                                        <tr class="small text-secondary text-uppercase">
                                            <th scope="col">Budget</th>
                                            <th scope="col" class="text-end">Budgeted</th>
                                            <th scope="col" class="text-end">Actual</th>
                                            <th scope="col" class="text-end">Variance</th>
                                            <th scope="col" style="min-width: 110px;">Usage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="b in budgets.items" :key="'budget-' + b.id">
                                            <td>
                                                <div class="fw-semibold text-dark small">{{ b.budget_name }}</div>
                                                <div class="text-secondary" style="font-size: 0.75rem;">
                                                    {{ b.formatted_start_date }} – {{ b.formatted_end_date }}
                                                </div>
                                            </td>
                                            <td class="text-end small tabular-nums font-monospace">{{ formatPeso(b.budgeted) }}</td>
                                            <td class="text-end small tabular-nums font-monospace">{{ formatPeso(b.actual) }}</td>
                                            <td
                                                class="text-end small fw-semibold tabular-nums font-monospace"
                                                :class="b.remaining >= 0 ? 'text-success' : 'text-danger'"
                                            >
                                                {{ formatPeso(b.remaining) }}
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 6px;">
                                                        <div
                                                            class="progress-bar"
                                                            :class="b.used_pct > 100 ? 'bg-danger' : b.used_pct >= 85 ? 'bg-warning' : 'bg-success'"
                                                            :style="{ width: Math.min(100, b.used_pct) + '%' }"
                                                        ></div>
                                                    </div>
                                                    <span class="small text-secondary tabular-nums">{{ b.used_pct }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div v-else class="text-center py-4 text-secondary small">
                                No budgets configured for {{ selectedYear }}.
                                <router-link to="/budgets" class="text-decoration-none fw-semibold ms-1">Manage Budgets</router-link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Year-End Highlights, Top 5 Expenses & Income Sources -->
                <div class="col-12 col-lg-5 d-flex flex-column gap-4">
                    <!-- Highlights Grid -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <h5 class="fw-bold mb-1 text-dark">Year-End Highlights</h5>
                            <p class="text-secondary small mb-3">Standout months from {{ selectedYear }}</p>

                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="p-3 rounded-3 bg-light border h-100">
                                        <div class="text-secondary small fw-semibold mb-1">
                                            <i class="fa-solid fa-fire text-danger me-1"></i> Peak Spend
                                        </div>
                                        <div v-if="highlights.highest_spend_month">
                                            <div class="fw-bold text-dark">{{ highlights.highest_spend_month.label }}</div>
                                            <div class="small fw-semibold text-danger tabular-nums font-monospace">
                                                {{ formatPeso(highlights.highest_spend_month.amount) }}
                                            </div>
                                        </div>
                                        <div v-else class="small text-secondary">—</div>
                                    </div>
                                </div>

                                <div class="col-6">
                                    <div class="p-3 rounded-3 bg-light border h-100">
                                        <div class="text-secondary small fw-semibold mb-1">
                                            <i class="fa-solid fa-leaf text-success me-1"></i> Lowest Spend
                                        </div>
                                        <div v-if="highlights.lowest_spend_month">
                                            <div class="fw-bold text-dark">{{ highlights.lowest_spend_month.label }}</div>
                                            <div class="small fw-semibold text-success tabular-nums font-monospace">
                                                {{ formatPeso(highlights.lowest_spend_month.amount) }}
                                            </div>
                                        </div>
                                        <div v-else class="small text-secondary">—</div>
                                    </div>
                                </div>

                                <div class="col-6">
                                    <div class="p-3 rounded-3 bg-light border h-100">
                                        <div class="text-secondary small fw-semibold mb-1">
                                            <i class="fa-solid fa-sack-dollar text-primary me-1"></i> Top Income Month
                                        </div>
                                        <div v-if="highlights.highest_income_month">
                                            <div class="fw-bold text-dark">{{ highlights.highest_income_month.label }}</div>
                                            <div class="small fw-semibold text-success tabular-nums font-monospace">
                                                {{ formatPeso(highlights.highest_income_month.amount) }}
                                            </div>
                                        </div>
                                        <div v-else class="small text-secondary">—</div>
                                    </div>
                                </div>

                                <div class="col-6">
                                    <div class="p-3 rounded-3 bg-light border h-100">
                                        <div class="text-secondary small fw-semibold mb-1">
                                            <i class="fa-solid fa-trophy text-warning me-1"></i> Best Net Month
                                        </div>
                                        <div v-if="highlights.best_savings_month">
                                            <div class="fw-bold text-dark">{{ highlights.best_savings_month.label }}</div>
                                            <div
                                                class="small fw-semibold tabular-nums font-monospace"
                                                :class="highlights.best_savings_month.amount >= 0 ? 'text-primary' : 'text-danger'"
                                            >
                                                {{ formatPeso(highlights.best_savings_month.amount) }}
                                            </div>
                                        </div>
                                        <div v-else class="small text-secondary">—</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Top 5 Largest Expenses -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Top 5 Largest Expenses</h5>
                                    <p class="text-secondary small mb-0">Biggest single outflows in {{ selectedYear }}</p>
                                </div>
                                <router-link to="/transactions" class="small text-decoration-none fw-semibold">
                                    View all
                                </router-link>
                            </div>

                            <div v-if="highlights.top_expenses.length > 0" class="list-group list-group-flush">
                                <div
                                    v-for="(tx, idx) in highlights.top_expenses"
                                    :key="'top-tx-' + tx.id"
                                    class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2"
                                >
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="badge rounded-pill bg-light text-secondary border tabular-nums">
                                            #{{ idx + 1 }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-dark small text-truncate">
                                                {{ tx.description }}
                                            </div>
                                            <div class="text-secondary" style="font-size: 0.75rem;">
                                                <span class="d-inline-block rounded-circle me-1" :style="{ width: '7px', height: '7px', backgroundColor: tx.category_color }"></span>
                                                {{ tx.category_name }} · {{ tx.formatted_date }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="fw-bold text-danger small tabular-nums font-monospace flex-shrink-0">
                                        {{ formatPeso(tx.amount) }}
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-3 text-secondary small">
                                No expense transactions in {{ selectedYear }}.
                            </div>
                        </div>
                    </div>

                    <!-- Income Sources Summary -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Income Sources</h5>
                                    <p class="text-secondary small mb-0">Earnings breakdown by category</p>
                                </div>
                                <span class="small fw-semibold text-success tabular-nums font-monospace">
                                    {{ formatPeso(summary.income) }}
                                </span>
                            </div>

                            <div v-if="incomeCategories.length > 0" class="d-flex flex-column gap-3">
                                <div v-for="cat in incomeCategories" :key="'inc-cat-' + (cat.category_id || cat.name)">
                                    <div class="d-flex align-items-center justify-content-between small mb-1 gap-2">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <span class="category-dot flex-shrink-0" :style="{ backgroundColor: cat.color }"></span>
                                            <span class="fw-semibold text-dark text-truncate">{{ cat.name }}</span>
                                            <span class="text-secondary">({{ cat.tx_count }})</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                            <span class="fw-semibold text-success tabular-nums font-monospace">
                                                {{ formatPeso(cat.amount) }}
                                            </span>
                                            <span class="text-secondary tabular-nums" style="width: 40px; text-align: right;">
                                                {{ cat.share_pct }}%
                                            </span>
                                        </div>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div
                                            class="progress-bar bg-success"
                                            :style="{ width: cat.share_pct + '%', backgroundColor: cat.color }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-3 text-secondary small">
                                No income recorded for {{ selectedYear }}.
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
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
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
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Filler
);

export default {
    name: 'YearEndReview',
    components: {
        DashboardHelpModal,
        MetricInfoHint,
    },
    data() {
        const currentYear = new Date().getFullYear();
        return {
            selectedYear: currentYear,
            availableYears: [currentYear],
            comparePrevYear: true,
            breakdownTab: 'expenses',
            isLoading: true,
            isExporting: false,
            errorMessage: null,
            hasData: false,
            summary: {
                income: 0,
                expenses: 0,
                net_savings: 0,
                savings_rate: 0,
                monthly_avg_income: 0,
                monthly_avg_expenses: 0,
                months_divisor: 12,
                transaction_count: 0,
                income_count: 0,
                expense_count: 0,
            },
            prevYear: {
                year: currentYear - 1,
                has_data: false,
                income: 0,
                expenses: 0,
                net_savings: 0,
                savings_rate: 0,
                transaction_count: 0,
            },
            yoy: {
                income_pct: null,
                expenses_pct: null,
                net_savings_delta: null,
                net_savings_pct: null,
                savings_rate_diff: null,
            },
            monthlySeries: [],
            expenseCategories: [],
            incomeCategories: [],
            budgets: {
                items: [],
                total_budgeted: 0,
                total_actual: 0,
                total_remaining: 0,
                used_pct: 0,
            },
            highlights: {
                highest_spend_month: null,
                lowest_spend_month: null,
                highest_income_month: null,
                best_savings_month: null,
                top_expenses: [],
            },
            monthlyTrendChart: null,
            categoryDoughnutChart: null,
        };
    },
    computed: {
        activeDoughnutCategories() {
            return this.breakdownTab === 'income' ? this.incomeCategories : this.expenseCategories;
        },
        savingsHealth() {
            const rate = Number(this.summary.savings_rate) || 0;
            if (rate >= 20) return { label: 'Excellent', className: 'text-success' };
            if (rate >= 10) return { label: 'Good', className: 'text-primary' };
            if (rate >= 0) return { label: 'Fair', className: 'text-warning' };
            return { label: 'Deficit', className: 'text-danger' };
        },
        fallbackYearWithPrev() {
            const others = this.availableYears.filter((y) => y !== this.selectedYear);
            return others.length > 0 ? others[0] : null;
        },
    },
    mounted() {
        this.fetchYearEndReview();
    },
    beforeUnmount() {
        this.destroyCharts();
    },
    methods: {
        async fetchYearEndReview() {
            this.isLoading = true;
            this.errorMessage = null;
            this.destroyCharts();

            try {
                const response = await axios.get('/api/year-end-review', {
                    params: { year: this.selectedYear },
                });
                const payload = response.data || {};

                this.selectedYear = payload.year || this.selectedYear;
                this.availableYears = Array.isArray(payload.available_years) && payload.available_years.length
                    ? payload.available_years
                    : [this.selectedYear];
                this.hasData = Boolean(payload.has_data);
                this.summary = payload.summary || this.summary;
                this.prevYear = payload.prev_year || this.prevYear;
                this.yoy = payload.yoy || this.yoy;
                this.monthlySeries = payload.monthly_series || [];
                this.expenseCategories = payload.expense_categories || [];
                this.incomeCategories = payload.income_categories || [];
                this.budgets = payload.budgets || this.budgets;
                this.highlights = payload.highlights || this.highlights;

                if (!this.prevYear.has_data) {
                    this.comparePrevYear = false;
                }
            } catch (error) {
                this.errorMessage = error.response?.data?.message || 'Could not reach the server. Please try again.';
                this.hasData = false;
            } finally {
                this.isLoading = false;
                if (this.hasData) {
                    await this.$nextTick();
                    this.renderCharts();
                }
            }
        },
        onYearChange() {
            this.comparePrevYear = true;
            this.fetchYearEndReview();
        },
        switchToYear(year) {
            this.selectedYear = year;
            this.comparePrevYear = true;
            this.fetchYearEndReview();
        },
        async setBreakdownTab(tab) {
            this.breakdownTab = tab;
            await this.$nextTick();
            this.renderDoughnutChart();
        },
        destroyCharts() {
            if (this.monthlyTrendChart) {
                this.monthlyTrendChart.destroy();
                this.monthlyTrendChart = null;
            }
            if (this.categoryDoughnutChart) {
                this.categoryDoughnutChart.destroy();
                this.categoryDoughnutChart = null;
            }
        },
        renderCharts() {
            this.renderMonthlyTrendChart();
            this.renderDoughnutChart();
        },
        renderMonthlyTrendChart() {
            const canvas = this.$refs.monthlyTrendCanvas;
            if (!canvas || !this.monthlySeries.length) return;

            if (this.monthlyTrendChart) {
                this.monthlyTrendChart.destroy();
            }

            const labels = this.monthlySeries.map((m) => m.label);
            const incomeData = this.monthlySeries.map((m) => m.income);
            const expenseData = this.monthlySeries.map((m) => m.expenses);
            const netData = this.monthlySeries.map((m) => m.net);

            const datasets = [
                {
                    type: 'bar',
                    label: 'Income',
                    data: incomeData,
                    backgroundColor: 'rgba(25, 135, 84, 0.85)',
                    borderRadius: 6,
                    maxBarThickness: 22,
                    order: 2,
                },
                {
                    type: 'bar',
                    label: 'Expenses',
                    data: expenseData,
                    backgroundColor: 'rgba(220, 53, 69, 0.85)',
                    borderRadius: 6,
                    maxBarThickness: 22,
                    order: 2,
                },
                {
                    type: 'line',
                    label: 'Net Cash Flow',
                    data: netData,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    borderWidth: 2.5,
                    tension: 0.35,
                    pointRadius: 3.5,
                    pointHoverRadius: 5,
                    fill: false,
                    order: 1,
                },
            ];

            if (this.comparePrevYear && this.prevYear.has_data) {
                datasets.push({
                    type: 'line',
                    label: `${this.prevYear.year} Net`,
                    data: this.monthlySeries.map((m) => m.prev_net),
                    borderColor: '#6c757d',
                    borderDash: [5, 5],
                    borderWidth: 2,
                    tension: 0.35,
                    pointRadius: 2.5,
                    fill: false,
                    order: 0,
                });
            }

            const pesoFormatter = this.formatPeso;

            this.monthlyTrendChart = new Chart(canvas.getContext('2d'), {
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 16,
                            },
                        },
                        tooltip: {
                            backgroundColor: '#1e293b',
                            padding: 12,
                            callbacks: {
                                label: (ctx) => ` ${ctx.dataset.label}: ${pesoFormatter(ctx.parsed.y)}`,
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
                                callback: (val) => pesoFormatter(val),
                            },
                        },
                    },
                },
            });
        },
        renderDoughnutChart() {
            const canvas = this.$refs.categoryDoughnutCanvas;
            if (!canvas) return;

            if (this.categoryDoughnutChart) {
                this.categoryDoughnutChart.destroy();
                this.categoryDoughnutChart = null;
            }

            const items = this.activeDoughnutCategories;
            if (!items.length) return;

            const pesoFormatter = this.formatPeso;

            this.categoryDoughnutChart = new Chart(canvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: items.map((c) => c.name),
                    datasets: [
                        {
                            data: items.map((c) => c.amount),
                            backgroundColor: items.map((c) => c.color),
                            borderWidth: 2,
                            borderColor: '#ffffff',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                padding: 12,
                            },
                        },
                        tooltip: {
                            backgroundColor: '#1e293b',
                            padding: 12,
                            callbacks: {
                                label: (ctx) => {
                                    const item = items[ctx.dataIndex];
                                    return ` ${item.name}: ${pesoFormatter(item.amount)} (${item.share_pct}%)`;
                                },
                            },
                        },
                    },
                },
            });
        },
        async exportCsv() {
            this.isExporting = true;
            try {
                const response = await axios.get('/api/year-end-review/export', {
                    params: { year: this.selectedYear },
                    responseType: 'blob',
                });
                const url = window.URL.createObjectURL(new Blob([response.data]));
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', `year-end-review-${this.selectedYear}.csv`);
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                window.URL.revokeObjectURL(url);
            } catch (error) {
                this.$swal({
                    icon: 'error',
                    title: 'Export Failed',
                    text: 'Could not export the Year-End Review CSV. Please try again.',
                });
            } finally {
                this.isExporting = false;
            }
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
.empty-state-icon {
    width: 72px;
    height: 72px;
}
.category-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
}
</style>
