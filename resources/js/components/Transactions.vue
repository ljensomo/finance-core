<template>
    <!-- Page Content -->
    <div class="container-fluid">
        <div class="row g-3 mb-3">
            <!-- Expenses Card (This Month + Overall) -->
            <div class="col-md-6 col-lg-3">
                <div class="card border border-secondary-subtle rounded-4 shadow-sm h-100">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted small fw-medium text-uppercase">Total Expense</span>
                                <div class="icon-box bg-danger-subtle text-danger px-2 py-1 rounded-circle">
                                    <i class="fa-solid fa-arrow-trend-down small"></i>
                                </div>
                            </div>

                            <transition name="fade-metric" mode="out-in">
                                <!-- Main Metric (Current Month) -->
                                <div v-if="isMetricsLoading" class="placeholder-glow my-1">
                                    <span class="placeholder col-8 bg-secondary rounded py-3"></span>
                                </div>
                                <h3 v-else class="fw-bold mb-1 font-monospace text-danger">
                                    {{ formatPeso(animatedCurrentMonthExpense) }}
                                </h3>
                            </transition>

                            <p class="text-muted small mb-0">This month</p>
                        </div>

                        <!-- Secondary Metric (Overall) -->
                        <div class="border-top pt-2 mt-3 d-flex justify-content-between align-items-center">
                            <span class="text-muted extra-small">Overall Expenses:</span>

                            <transition name="fade-metric" mode="out-in">
                                <div v-if="isMetricsLoading" class="placeholder-glow w-25 text-end">
                                    <span class="placeholder col-12 bg-secondary rounded"></span>
                                </div>
                                <span v-else class="fw-semibold font-monospace text-secondary small">
                                    {{ formatPeso(animatedTotalExpense) }}
                                </span>
                            </transition>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Income Card (This Month + Overall) -->
            <div class="col-md-6 col-lg-3">
                <div class="card border border-secondary-subtle rounded-4 shadow-sm h-100">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted small fw-medium text-uppercase">Total Income</span>
                                <div class="icon-box bg-success-subtle text-success px-2 py-1 rounded-circle">
                                    <i class="fa-solid fa-arrow-trend-up small"></i>
                                </div>
                            </div>
                            <!-- Main Metric (Current Month) -->
                            <transition name="fade-metric" mode="out-in">
                                <div v-if="isMetricsLoading" class="placeholder-glow my-1">
                                    <span class="placeholder col-8 bg-secondary rounded py-3"></span>
                                </div>
                                <h3 v-else class="fw-bold mb-1 font-monospace text-success">
                                    {{ formatPeso(animatedCurrentMonthIncome) }}
                                </h3>
                            </transition>
                            <p class="text-muted small mb-0">This month</p>
                        </div>

                        <!-- Secondary Metric (Overall) -->
                        <div class="border-top pt-2 mt-3 d-flex justify-content-between align-items-center">
                            <span class="text-muted extra-small">Overall Income:</span>
                            <transition name="fade-metric" mode="out-in">
                                <div v-if="isMetricsLoading" class="placeholder-glow w-25 text-end">
                                    <span class="placeholder col-12 bg-secondary rounded"></span>
                                </div>
                                <span v-else class="fw-semibold font-monospace text-secondary small">
                                    {{ formatPeso(animatedTotalIncome) }}
                                </span>
                            </transition>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Net Savings / Cash Flow Card -->
            <div class="col-md-6 col-lg-3">
                <div class="card border border-secondary-subtle rounded-4 shadow-sm h-100">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted small fw-medium text-uppercase">Net Balance</span>
                                <div class="icon-box bg-primary-subtle text-primary px-2 py-1 rounded-circle">
                                    <i class="fa-solid fa-wallet small"></i>
                                </div>
                            </div>
                            <!-- Main Metric (Current Month Net) -->
                            <transition name="fade-metric" mode="out-in">
                                <div v-if="isMetricsLoading" class="placeholder-glow my-1">
                                    <span class="placeholder col-8 bg-secondary rounded py-3"></span>
                                </div>
                                <h3 v-else class="fw-bold mb-1 font-monospace" :class="(animatedCurrentMonthIncome - animatedCurrentMonthExpense) >= 0 ? 'text-primary' : 'text-danger'">
                                    {{ formatPeso(animatedCurrentMonthIncome - animatedCurrentMonthExpense) }}
                                </h3>
                            </transition>
                            <p class="text-muted small mb-0">This month net</p>
                        </div>

                        <!-- Secondary Metric (Overall Net) -->
                        <div class="border-top pt-2 mt-3 d-flex justify-content-between align-items-center">
                            <span class="text-muted extra-small">Overall Balance:</span>
                            <transition name="fade-metric" mode="out-in">
                                <div v-if="isMetricsLoading" class="placeholder-glow w-25 text-end">
                                    <span class="placeholder col-12 bg-secondary rounded"></span>
                                </div>
                                <span v-else class="fw-semibold font-monospace text-secondary small">
                                    {{ formatPeso(animatedTotalIncome - animatedTotalExpense) }}
                                </span>
                            </transition>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graph Card -->
            <div class="col-md-6 col-lg-3">
                <div class="card border border-secondary-subtle rounded-4 shadow-sm h-100">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-medium text-uppercase">Expense Trend</span>
                            <div class="icon-box bg-primary-subtle text-primary px-2 py-1 rounded-circle">
                                <i class="fa-solid fa-chart-line small"></i>
                            </div>
                        </div>

                        <!-- Graph Container -->
                        <div class="d-flex align-items-center justify-content-center flex-grow-1 py-1" style="height: 88px; position: relative;">
                            <div v-if="isMetricsLoading" class="placeholder-glow w-100">
                                <span class="placeholder col-12 bg-secondary rounded" style="height: 64px;"></span>
                            </div>
                            <canvas
                                v-else-if="hasExpenseTrendData"
                                ref="expenseTrendCanvas"
                                aria-label="Last 6 months expense trend chart"
                            ></canvas>
                            <div v-else class="text-center text-muted">
                                <i class="fa-solid fa-chart-line fa-lg text-secondary-subtle mb-1"></i>
                                <span class="d-block extra-small text-secondary">No expenses in last 6 months</span>
                            </div>
                        </div>

                        <div class="border-top pt-2 mt-2 d-flex justify-content-between align-items-center">
                            <span class="text-muted extra-small">Last 6 Months</span>
                            <div v-if="isMetricsLoading" class="placeholder-glow w-25 text-end">
                                <span class="placeholder col-12 bg-secondary rounded"></span>
                            </div>
                            <span
                                v-else
                                class="badge rounded-pill extra-small fw-semibold"
                                :class="expenseTrendBadge.class"
                                :title="expenseTrendBadge.title"
                            >
                                {{ expenseTrendBadge.label }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card shadow-sm border border-secondary-subtle rounded-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center rounded-top-4">
                        <div class="d-flex align-items-center">
                            <div class="icon-box bg-primary-subtle text-primary me-3 px-3 py-2 rounded-pill">
                            <i class="fa-solid fa-file-invoice"></i>
                            </div>
                            <h5 class="mb-0 fw-bold">Transactions</h5>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row g-3 mb-4 align-items-center">
                            <div class="col-xl-5 d-flex flex-wrap gap-2">
                                <button class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" @click="add('transactionModal')"><i class="fa-solid fa-plus me-2"></i>Add Transaction</button>
                                <button 
                                    class="btn btn-sm bg-primary-subtle text-primary border border-primary-subtle fw-medium rounded-pill px-3 shadow-sm btn-disabled-soft" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#importModal"
                                    disabled
                                >
                                    <i class="fa-solid fa-file-import me-2"></i>Import Transactions
                                </button>
                                <button 
                                    class="btn btn-sm bg-primary-subtle text-primary border border-primary-subtle fw-medium rounded-pill px-3 shadow-sm" 
                                    @click="syncTransactions"
                                >
                                    <i class="fa-solid fa-arrows-rotate me-2"></i>Sync Google Sheet Transactions
                                </button>
                            </div>
                            <div class="col-xl-7 d-flex flex-wrap flex-md-nowrap gap-2 align-items-center">
                                <!-- Searchable Budget Source Dropdown -->
                                <div class="position-relative filter-dropdown-group" ref="budgetFilterDropdown">
                                    <button
                                        type="button"
                                        class="btn btn-sm bg-white border border-secondary-subtle rounded-pill shadow-sm d-flex align-items-center justify-content-between gap-2 w-100 px-3 text-secondary fw-medium"
                                        style="min-width: 170px; height: 31px;"
                                        @click="toggleBudgetDropdown"
                                        :aria-expanded="budgetDropdownOpen"
                                        aria-label="Filter by budget source"
                                    >
                                        <span class="d-flex align-items-center gap-2 text-truncate">
                                            <i class="fa-solid fa-wallet small text-muted"></i>
                                            <span class="text-truncate">{{ selectedBudgetLabel }}</span>
                                        </span>
                                        <i class="fa-solid fa-chevron-down extra-small text-muted"></i>
                                    </button>

                                    <div
                                        v-if="budgetDropdownOpen"
                                        class="dropdown-menu show shadow border border-secondary-subtle rounded-3 p-2 mt-1 w-100"
                                        style="min-width: 240px; z-index: 1055;"
                                        @keydown.escape="budgetDropdownOpen = false"
                                    >
                                        <div class="input-group input-group-sm mb-2">
                                            <span class="input-group-text bg-light border-secondary-subtle text-muted">
                                                <i class="fa-solid fa-magnifying-glass extra-small"></i>
                                            </span>
                                            <input
                                                ref="budgetSearchInput"
                                                v-model="budgetSearchQuery"
                                                type="text"
                                                class="form-control border-secondary-subtle shadow-none"
                                                placeholder="Search budget or month..."
                                                @click.stop
                                            />
                                            <button
                                                v-if="budgetSearchQuery"
                                                type="button"
                                                class="btn btn-outline-secondary border-secondary-subtle"
                                                @click.stop="budgetSearchQuery = ''"
                                                title="Clear"
                                            >
                                                <i class="fa-solid fa-xmark extra-small"></i>
                                            </button>
                                        </div>

                                        <div style="max-height: 220px; overflow-y: auto;">
                                            <button
                                                v-for="opt in staticBudgetFilterOptions"
                                                :key="opt.value || 'all'"
                                                type="button"
                                                class="dropdown-item rounded-2 d-flex align-items-center justify-content-between small py-1 px-2"
                                                :class="{ 'active': selectedBudget === opt.value }"
                                                @click="selectBudgetFilter(opt.value)"
                                            >
                                                <span>
                                                    <i :class="opt.icon" class="me-2 opacity-75"></i>{{ opt.label }}
                                                </span>
                                                <i v-if="selectedBudget === opt.value" class="fa-solid fa-check extra-small"></i>
                                            </button>

                                            <div v-if="staticBudgetFilterOptions.length && filteredBudgetOptions.length" class="dropdown-divider my-1"></div>

                                            <button
                                                v-for="budget in filteredBudgetOptions"
                                                :key="budget.id"
                                                type="button"
                                                class="dropdown-item rounded-2 d-flex align-items-center justify-content-between small py-1 px-2"
                                                :class="{ 'active': selectedBudget === String(budget.id) }"
                                                @click="selectBudgetFilter(String(budget.id))"
                                            >
                                                <span class="text-truncate me-2">
                                                    <i class="fa-solid fa-calendar-days me-2 opacity-75"></i>{{ budget.budget_name }}
                                                </span>
                                                <i v-if="selectedBudget === String(budget.id)" class="fa-solid fa-check extra-small flex-shrink-0"></i>
                                            </button>

                                            <div
                                                v-if="!staticBudgetFilterOptions.length && !filteredBudgetOptions.length"
                                                class="text-center text-muted small py-2"
                                            >
                                                No matching budget source
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Category Select -->
                                <div class="input-group input-group-sm filter-dropdown-group rounded-pill overflow-hidden shadow-sm">
                                    <!-- Icon Prefix (Rounded Start) -->
                                    <span class="input-group-text bg-light border-secondary-subtle text-muted rounded-start-pill ps-3">
                                        <i class="fa-solid fa-tag small"></i>
                                    </span>
                                    <BFormSelect 
                                        v-model="selectedCategory" 
                                        size="sm" 
                                        class="border-secondary-subtle border-start-0 shadow-none fw-medium text-secondary rounded-end-pill pe-4"
                                        aria-label="Filter by category"
                                    >
                                        <option value="">All Categories</option>
                                        <option value="uncategorized">Uncategorized</option>
                                        <option v-for="category in filterCategories" :key="category.id" :value="String(category.id)">
                                            {{ category.name }}
                                        </option>
                                    </BFormSelect>
                                </div>

                                <!-- Search Input Group -->
                                <div class="input-group input-group-sm rounded-pill overflow-hidden shadow-sm">
                                    <!-- Icon Prefix (Rounded Start) -->
                                    <span class="input-group-text bg-light border-secondary-subtle border-end-0 text-muted rounded-start-pill ps-3">
                                        <i class="fa-solid fa-magnifying-glass small"></i>
                                    </span>

                                    <!-- Search Input (Rounded End) -->
                                    <BFormInput
                                        v-model="filter"
                                        placeholder="Type to Search..."
                                        size="sm"
                                        class="border-secondary-subtle border-start-0 shadow-none fw-medium text-secondary pe-3"
                                        :class="filter ? 'border-end-0' : 'rounded-end-pill'"
                                    />

                                    <button
                                        v-if="filter"
                                        type="button"
                                        class="btn btn-light border border-secondary-subtle border-start-0 rounded-end-pill text-muted px-2"
                                        title="Clear search"
                                        @click="filter = ''"
                                    >
                                        <i class="fa-solid fa-xmark small"></i>
                                    </button>
                                </div>

                                <button
                                    v-if="hasActiveFilters"
                                    type="button"
                                    class="btn btn-sm btn-outline-secondary rounded-pill px-3 flex-shrink-0"
                                    title="Clear all filters"
                                    @click="resetFilters"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                        <div class="rounded-3 overflow-hidden border border-secondary-subtle">
                            <div class="table-responsive">
                                <!-- Table Skeleton Loader -->
                                <table
                                    v-if="isTableLoading"
                                    class="table table-sm align-middle mb-0"
                                    aria-busy="true"
                                    aria-label="Loading transactions"
                                >
                                    <thead class="table-light text-uppercase small fw-bold">
                                        <tr>
                                            <th scope="col">Type</th>
                                            <th scope="col">Date</th>
                                            <th scope="col">Description</th>
                                            <th scope="col" class="text-end">Amount</th>
                                            <th scope="col">Category</th>
                                            <th scope="col">Budget Source</th>
                                            <th scope="col">Tag</th>
                                            <th scope="col">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="placeholder-glow">
                                        <tr v-for="n in 5" :key="'tx-skel-' + n">
                                            <td class="py-2">
                                                <span class="placeholder col-9 rounded-pill bg-secondary-subtle py-1"></span>
                                            </td>
                                            <td class="py-2">
                                                <span class="placeholder col-8 rounded bg-secondary-subtle"></span>
                                            </td>
                                            <td class="py-2">
                                                <span class="placeholder col-10 rounded bg-secondary-subtle"></span>
                                            </td>
                                            <td class="text-end py-2">
                                                <span class="placeholder col-8 rounded bg-secondary-subtle py-2"></span>
                                            </td>
                                            <td class="py-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="placeholder rounded-circle bg-secondary-subtle flex-shrink-0" style="width: 32px; height: 32px;"></span>
                                                    <span class="placeholder col-6 rounded bg-secondary-subtle"></span>
                                                </div>
                                            </td>
                                            <td class="py-2">
                                                <span class="placeholder col-9 rounded-pill bg-secondary-subtle py-1"></span>
                                            </td>
                                            <td class="py-2">
                                                <span class="placeholder col-8 rounded-pill bg-secondary-subtle py-1"></span>
                                            </td>
                                            <td class="py-2">
                                                <div class="d-flex gap-1">
                                                    <span class="placeholder rounded-circle bg-secondary-subtle" style="width: 28px; height: 28px;"></span>
                                                    <span class="placeholder rounded-circle bg-secondary-subtle" style="width: 28px; height: 28px;"></span>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>

                                <BTable
                                    v-else
                                    :items="filteredTransactions"
                                    :fields="fields"
                                    :per-page="perPage"
                                    :current-page="currentPage"
                                    show-empty
                                    empty-text="No transactions match the selected filters."
                                    striped
                                    small
                                    hover
                                    class="align-middle border-top mb-0"
                                    thead-class="table-light text-uppercase small fw-bold"
                                >
                                    <template #cell(type)="row">
                                        <span v-if="row.item.type == 1" class="badge rounded-pill bg-success-subtle text-success px-3">
                                        <i class="fa-solid fa-circle-arrow-down me-1"></i> Income
                                        </span>
                                        <span v-else class="badge rounded-pill bg-danger-subtle text-danger px-3">
                                        <i class="fa-solid fa-circle-arrow-up me-1"></i> Expense
                                        </span>
                                    </template>

                                    <!-- Category Name -->
                                    <template #cell(category.name)="row">
                                        <div class="d-flex align-items-center" v-if="row.item.category">
                                            <!-- Dynamic Category Icon Circle -->
                                            <div 
                                                class="category-icon-sm me-2 d-flex align-items-center justify-content-center rounded-circle text-white shadow-sm flex-shrink-0"
                                                :style="{ 
                                                    backgroundColor: row.item.category.color || '#6c757d', 
                                                    width: '32px', 
                                                    height: '32px' 
                                                }"
                                            >
                                                <i :class="row.item.category.icon || 'fa-solid fa-tag'" class="small"></i>
                                            </div>
                                            
                                            <!-- Category Name -->
                                            <span class="fw-medium text-dark">{{ row.item.category.name }}</span>
                                        </div>

                                        <!-- Fallback if Transaction has no assigned category -->
                                        <span v-else class="text-muted fst-italic">Uncategorized</span>
                                    </template>

                                    <!-- Budget Source -->
                                    <template #cell(budget.budget_name)="row">
                                        <!-- Income Transaction (No budget allocation applies) -->
                                        <template v-if="row.item.type === 1 || row.item.category?.type === 1">
                                            <span class="badge rounded-pill px-3 py-1 fw-medium bg-success-subtle text-success border border-success-subtle">
                                                <i class="fa-solid fa-hand-holding-dollar me-1"></i>
                                                Income Source
                                            </span>
                                        </template>

                                        <!-- Expense Transaction (Budget validation & display) -->
                                        <template v-else>
                                            <span :class="[
                                                'badge rounded-pill px-3 py-1 fw-medium',
                                                row.item.budget 
                                                    ? 'bg-primary-subtle text-primary border border-primary-subtle' 
                                                    : 'bg-light text-muted border'
                                            ]">
                                                <i class="fa-solid" :class="row.item.budget ? 'fa-wallet me-1' : 'fa-circle-question me-1'"></i>
                                                {{ row.item.budget ? row.item.budget.budget_name : 'Unallocated' }}
                                            </span>
                                        </template>
                                    </template>

                                    <template #cell(budget_item.tag)="row">
                                        <span :class="[
                                            'badge rounded-pill px-3 py-1 fw-normal',
                                            row.item.budget_item ? 'bg-secondary-subtle text-secondary border border-secondary-subtle font-monospace fst-italic' : 'text-muted small opacity-50'
                                        ]">
                                            {{ row.item.budget_item ? '#' + row.item.budget_item.tag : '—' }}
                                        </span>
                                    </template>

                                    <template #cell(amount)="row">
                                        <div 
                                            class="px-2 py-1 rounded fw-semibold text-end font-monospace"
                                            :class="row.item.type === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis'"
                                        >
                                            <span :class="row.item.type == 1 ? 'text-success' : 'text-danger'" class="font-monospace fw-semibold">
                                                {{ row.item.type == 1 ? '+' : '-' }}{{ formatPeso(row.item.amount) }}
                                            </span>
                                        </div>
                                    </template>

                                    <template #cell(actions)="row">
                                        <div class="d-flex gap-1">
                                            <BButton 
                                                size="sm" 
                                                variant="light" 
                                                class="btn-icon rounded-circle bg-warning-subtle border-warning-subtle text-warning-emphasis shadow-sm px-2 py-1" 
                                                @click="fetchTransaction(row.item.id)"
                                                title="Edit Transaction"
                                            >
                                                <i class="fa-solid fa-pen-to-square small"></i>
                                            </BButton>

                                            <BButton 
                                                size="sm" 
                                                variant="danger" 
                                                class="btn-icon rounded-circle bg-danger-subtle border-danger-subtle text-danger-emphasis shadow-sm px-2 py-1" 
                                                @click="deleteTransaction(row.item.id)"
                                                title="Delete Transaction"
                                            >
                                                <i class="fa-solid fa-trash small"></i>
                                            </BButton>
                                        </div>
                                    </template>
                                </BTable>
                            </div>

                            <div v-if="!isTableLoading" class="d-flex justify-content-between align-items-center border-top mb-0 py-3 px-3 bg-light-subtle">
                                <p class="mb-0 text-muted small fw-medium">
                                    Showing {{ Number(startRow).toLocaleString() }}–{{ Number(endRow).toLocaleString() }} 
                                        of {{ Number(filteredTransactions.length).toLocaleString() }} rows
                                </p>
                                <BPagination
                                    v-model="currentPage"
                                    :total-rows="filteredTransactions.length"
                                    :per-page="perPage"
                                    align="end"
                                    size="sm"
                                    class="mb-0 custom-rounded-pagination"
                                    first-text="⏮"
                                    prev-text="Prev"
                                    next-text="Next"
                                    last-text="⏭"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction Canvas -->
    <div class="offcanvas offcanvas-end border-0 shadow" tabindex="-1" id="transactionModal" style="width: 500px;">
        
        <!-- Drawer Header -->
        <div class="offcanvas-header border-bottom py-3 px-4 flex-shrink-0">
            <h5 class="offcanvas-title fw-bolder d-flex align-items-center mb-0" id="transactionModalLabel">
                <span
                    class="d-inline-flex align-items-center justify-content-center rounded-circle me-3"
                    :class="Number(form.type) === 1 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                    style="width: 36px; height: 36px;"
                >
                    <i class="fa-solid fa-money-bill-transfer"></i>
                </span>
                <span class="text-dark">{{ form.id ? 'Edit' : 'New' }} Transaction</span>
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <!-- Form & Body Structure -->
        <form @submit.prevent="submitForm" novalidate class="d-flex flex-column h-100 mb-0 overflow-hidden">
            
            <!-- Scrollable Body Container -->
            <div class="offcanvas-body p-4 flex-grow-1" style="overflow-y: auto; min-height: 0;">
                
                <!-- Type Switcher -->
                <div class="mb-3">
                    <div class="btn-group w-100 rounded-pill overflow-hidden border p-1 bg-light" role="group" aria-label="Transaction Type">
                        <input type="radio" class="btn-check" name="type" id="expense" :value="2" v-model="form.type" @change="onTransactionTypeChange(2)">
                        <label 
                            class="btn border-0 py-2 small fw-bold d-flex align-items-center justify-content-center text-danger rounded-pill" 
                            :class="Number(form.type) === 2 ? 'bg-danger-subtle border border-danger-subtle shadow-sm' : 'bg-transparent opacity-50'" 
                            for="expense">
                                <i class="fa-solid fa-circle-arrow-down me-2"></i> Expense
                        </label>

                        <input type="radio" class="btn-check" name="type" id="income" :value="1" v-model="form.type" @change="onTransactionTypeChange(1)">
                        <label 
                            class="btn border-0 py-2 small fw-bold d-flex align-items-center justify-content-center text-success rounded-pill" 
                            :class="Number(form.type) === 1 ? 'bg-success-subtle border border-success-subtle shadow-sm' : 'bg-transparent opacity-50'" 
                            for="income">
                                <i class="fa-solid fa-circle-arrow-up me-2"></i> Income
                        </label>
                    </div>
                </div>

                <!-- Amount Input -->
                <div class="mb-3 p-3 rounded-3 bg-light border border-secondary-subtle">
                    <label for="amount" class="form-label small text-uppercase fw-bold text-muted mb-1 d-block text-center">Amount</label>
                    <div class="input-group justify-content-center align-items-baseline">
                        <span class="input-group-text bg-transparent border-0 fs-2 fw-bold pe-1"
                            :class="Number(form.type) === 1 ? 'text-success' : 'text-danger'">₱</span>
                        <input 
                            type="number" 
                            class="form-control bg-transparent border-0 border-bottom rounded-0 px-1 py-1 fs-2 fw-bold font-monospace shadow-none text-center" 
                            :class="Number(form.type) === 1 ? 'text-success' : 'text-danger'"
                            id="amount" 
                            step="0.01"
                            min="0.01"
                            placeholder="0.00" 
                            v-model="form.amount" 
                            required
                            style="max-width: 220px;"
                        >
                    </div>
                </div>

                <!-- Description & Date Inputs -->
                <div class="row g-3 mb-3">
                    <div class="col-7">
                        <label for="description" class="form-label small fw-semibold text-muted mb-1">Description</label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="description" 
                            placeholder="e.g. Groceries, Salary..." 
                            v-model="form.description"
                        >
                    </div>

                    <div class="col-5">
                        <label for="date" class="form-label small fw-semibold text-muted mb-1">Date</label>
                        <input 
                            type="date" 
                            class="form-control" 
                            id="date" 
                            v-model="form.date" 
                            required
                        >
                    </div>
                </div>

                <!-- Category Chips -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label small fw-semibold text-muted mb-0">Category</label>
                        <span v-if="!categories.length" class="small text-muted">No categories found</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button
                            v-for="category in categories"
                            :key="category.id"
                            type="button"
                            class="btn btn-sm rounded-pill px-3 py-1 d-inline-flex align-items-center gap-2 transition-all option-card border"
                            :class="Number(form.category_id) === Number(category.id)
                                ? (Number(form.type) === 1 ? 'bg-success-subtle text-success border-success shadow-sm fw-semibold' : 'bg-danger-subtle text-danger border-danger shadow-sm fw-semibold')
                                : 'bg-white text-dark border-secondary-subtle'"
                            @click="form.category_id = category.id"
                        >
                            <i
                                :class="category.icon || 'fa-solid fa-tag'"
                                class="small"
                                :style="Number(form.category_id) !== Number(category.id) && category.color ? { color: category.color } : {}"
                            ></i>
                            <span class="small">{{ category.name }}</span>
                        </button>
                    </div>
                </div>

                <!-- Budget Source & Specific Tag (Expense only) -->
                <div v-if="Number(form.type) === 2" class="p-3 rounded-3 bg-light-subtle border border-secondary-subtle">
                    <div class="small fw-semibold text-muted mb-2 d-flex align-items-center gap-1">
                        <i class="fa-solid fa-wallet text-primary small"></i>
                        <span>Budget Allocation <span class="fw-normal">(Optional)</span></span>
                    </div>

                    <div class="row g-2">
                        <div class="col-6">
                            <label for="tx_budget_id" class="form-label extra-small text-muted mb-1">Budget Source</label>
                            <select
                                id="tx_budget_id"
                                class="form-select form-select-sm"
                                v-model="form.budget_id"
                                @change="onBudgetSelectChange"
                            >
                                <option :value="null">Unallocated</option>
                                <option v-for="budget in budgets" :key="budget.id" :value="budget.id">
                                    {{ budget.budget_name }}
                                </option>
                            </select>
                        </div>

                        <div class="col-6">
                            <label for="tx_budget_item_id" class="form-label extra-small text-muted mb-1">Specific Tag</label>
                            <select
                                id="tx_budget_item_id"
                                class="form-select form-select-sm"
                                v-model="form.budget_item_id"
                                :disabled="!form.budget_id || !tags.length"
                            >
                                <option :value="null">{{ !form.budget_id ? 'Select budget first' : (tags.length ? 'No Tag' : 'No tags') }}</option>
                                <option v-for="tag in tags" :key="tag.id" :value="tag.id">
                                    #{{ tag.tag }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Fixed Sticky Footer -->
            <div class="offcanvas-footer p-3 border-top bg-light d-flex align-items-center justify-content-end gap-2 flex-shrink-0 mt-auto">
                <button 
                    type="button" 
                    class="btn btn-outline-secondary rounded-pill px-4 fw-semibold" 
                    data-bs-dismiss="offcanvas"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn rounded-pill px-4 fw-bold"
                    :class="Number(form.type) === 1 ? 'btn-success' : 'btn-primary'"
                    :disabled="isSubmitting"
                >
                    <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1" role="status"></span>
                    <i v-else class="fa-solid fa-check me-1"></i>
                    {{ form.id ? 'Update Transaction' : (Number(form.type) === 1 ? 'Add Income' : 'Add Expense') }}
                </button>
            </div>
        </form>
    </div>

    <!-- Import modal -->
    <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importModalLabel">Import</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form @submit.prevent="submitFile">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">File</label>
                            <div>
                                <div class="form-check form-check-inline">
                                    <input class="form-control" type="file" name="file" id="file" accept=".csv, text/csv" @change="onFileChange" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Import Transaction(s)</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <LoadingModal :visible="isLoading"></LoadingModal>
</template>

<script>
    import LoadingModal from './Shared/LoadingModal.vue';
    import { ref } from 'vue';
    import {
        Chart,
        Tooltip,
        LineController,
        LineElement,
        CategoryScale,
        LinearScale,
        PointElement,
        Filler,
    } from 'chart.js';

    Chart.register(
        Tooltip,
        LineController,
        LineElement,
        CategoryScale,
        LinearScale,
        PointElement,
        Filler
    );

    export default {
        components: {
            LoadingModal
        },
        mounted() {
            this.fetchTransactions();
            this.loadCategories();
            this.fetchBudgets();
            this.fetchFilterCategories();
            this.fetchFilterBudgets();
            document.addEventListener('click', this.handleOutsideClick);
        },
        beforeUnmount() {
            document.removeEventListener('click', this.handleOutsideClick);
            if (this.expenseTrendChart) {
                this.expenseTrendChart.destroy();
                this.expenseTrendChart = null;
            }
        },
        data() {
            return {
                // isloading vars
                isLoading: false,
                isTableLoading: true,
                isMetricsLoading: true,
                isEditing: false,
                isSubmitting: false,
                fields: [
                    { key: 'type', label: 'Type', sortable: true },
                    { key: 'formatted_date', label: 'Date', sortable: true },
                    { key: 'description', label: 'Description', sortable: true },
                    { key: 'amount', label: 'Amount', sortable: true, class: "text-end" },
                    { key: 'category.name', label: 'Category', sortable: true },
                    { key: 'budget.budget_name', label: 'Budget Source', sortable: true },
                    { key: 'budget_item.tag', label: 'Tag', sortable: true },
                    { key: 'actions', label: 'Actions' }
                ],
                perPage: ref(10),
                currentPage: ref(1),
                rows: ref(0),
                filter: '',
                selectedBudget: '',
                selectedCategory: '',
                budgetDropdownOpen: false,
                budgetSearchQuery: '',
                transactions: [],
                categories: [],
                filterCategories: [],
                budgets: [],
                filterBudgets: [],
                tags: [],
                form: {
                    id: null,
                    type: 2,
                    date: null,
                    description: '',
                    amount: null,
                    category_id: null,
                    budget_id: null,
                    budget_item_id: null,
                },
                file: null,
                // dashboard metrics
                currentMonthIncome: 0,
                currentMonthExpense: 0,
                totalIncome: 0,
                totalExpense: 0,
                expenseTrendChart: null,
                expenseTrendLabels: [],
                expenseTrendFullLabels: [],
                expenseTrendValues: [],
                expenseTrendChangePercent: null,
                // animations
                activeAnimations: 0,
                animatedCurrentMonthIncome: 0,
                animatedCurrentMonthExpense: 0,
                animatedTotalIncome: 0,
                animatedTotalExpense: 0,
            };
        },
        watch:{
            selectedBudget() {
                this.currentPage = 1;
            },
            selectedCategory() {
                this.currentPage = 1;
            },
            filter() {
                this.currentPage = 1;
            },
            currentMonthIncome(newVal, oldVal) {
                this.animateCount('animatedCurrentMonthIncome', oldVal, newVal);
            },
            currentMonthExpense(newVal, oldVal) {
                this.animateCount('animatedCurrentMonthExpense', oldVal, newVal);
            },
            totalIncome(newVal, oldVal) {
                this.animateCount('animatedTotalIncome', oldVal, newVal);
            },
            totalExpense(newVal, oldVal) {
                this.animateCount('animatedTotalExpense', oldVal, newVal);
            },
        },
        computed: {
            hasActiveFilters() {
                return Boolean(this.selectedBudget || this.selectedCategory || (this.filter || '').trim());
            },
            selectedBudgetObject() {
                if (!this.selectedBudget || this.selectedBudget === 'income' || this.selectedBudget === 'unallocated') {
                    return null;
                }
                return (this.filterBudgets || []).find((b) => String(b.id) === String(this.selectedBudget)) || null;
            },
            selectedBudgetLabel() {
                if (!this.selectedBudget) return 'All Budgets';
                if (this.selectedBudget === 'unallocated') return 'Unallocated';
                if (this.selectedBudget === 'income') return 'Income Source';
                return this.selectedBudgetObject?.budget_name || 'All Budgets';
            },
            staticBudgetFilterOptions() {
                const options = [
                    { value: '', label: 'All Budgets', icon: 'fa-solid fa-layer-group' },
                    { value: 'unallocated', label: 'Unallocated', icon: 'fa-solid fa-circle-question' },
                    { value: 'income', label: 'Income Source', icon: 'fa-solid fa-hand-holding-dollar' },
                ];
                const q = (this.budgetSearchQuery || '').trim().toLowerCase();
                if (!q) return options;
                return options.filter((opt) => opt.label.toLowerCase().includes(q));
            },
            filteredBudgetOptions() {
                const q = (this.budgetSearchQuery || '').trim().toLowerCase();
                const list = Array.isArray(this.filterBudgets) ? this.filterBudgets : [];
                if (!q) return list;

                return list.filter((budget) => {
                    const tokens = [
                        budget.budget_name,
                        budget.formatted_start_date,
                        budget.formatted_end_date,
                        ...this.getMonthSearchTokens(budget.start_date),
                        ...this.getMonthSearchTokens(budget.end_date),
                    ]
                        .filter(Boolean)
                        .map((v) => String(v).toLowerCase());

                    return tokens.some((token) => token.includes(q));
                });
            },
            filteredTransactions() {
                const items = Array.isArray(this.transactions) ? this.transactions : [];
                const query = (this.filter || '').trim().toLowerCase();
                const budgetFilter = String(this.selectedBudget || '');
                const selectedBudgetObj = this.selectedBudgetObject;
                const categoryFilter = String(this.selectedCategory || '');

                return items.filter((item) => {
                    const isIncome = Number(item.type) === 1 || Number(item.category?.type) === 1;

                    if (budgetFilter) {
                        if (budgetFilter === 'income') {
                            if (!isIncome) return false;
                        } else if (budgetFilter === 'unallocated') {
                            if (isIncome || item.budget_id) return false;
                        } else {
                            const matchesAssignedBudget = String(item.budget_id || '') === budgetFilter;
                            const matchesBudgetMonthRange =
                                !isIncome &&
                                !item.budget_id &&
                                this.isDateInBudgetRange(item.date, selectedBudgetObj);

                            if (!matchesAssignedBudget && !matchesBudgetMonthRange) {
                                return false;
                            }
                        }
                    }

                    if (categoryFilter) {
                        if (categoryFilter === 'uncategorized') {
                            if (item.category_id) return false;
                        } else if (String(item.category_id || '') !== categoryFilter) {
                            return false;
                        }
                    }

                    if (!query) return true;

                    const typeLabel = Number(item.type) === 1 ? 'income' : 'expense';
                    const budgetSourceLabel = isIncome
                        ? 'Income Source'
                        : (item.budget?.budget_name || 'Unallocated');

                    const searchable = [
                        typeLabel,
                        item.formatted_date,
                        item.date,
                        ...this.getMonthSearchTokens(item.date),
                        item.description,
                        item.amount,
                        item.category?.name || 'Uncategorized',
                        budgetSourceLabel,
                        item.budget?.budget_name,
                        item.budget_item?.tag ? `#${item.budget_item.tag}` : null,
                        item.budget_item?.tag,
                    ]
                        .filter((val) => val !== null && val !== undefined)
                        .map((val) => String(val).toLowerCase());

                    return searchable.some((val) => val.includes(query));
                });
            },
            paginatedItems() {
                const start = (this.currentPage - 1) * this.perPage;
                const end = start + this.perPage;
                return this.filteredTransactions.slice(start, end);
            },
            startRow() {
                return this.filteredTransactions.length === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
            },
            endRow() {
                return Math.min(this.currentPage * this.perPage, this.filteredTransactions.length);
            },
            hasExpenseTrendData() {
                return Array.isArray(this.expenseTrendValues) && this.expenseTrendValues.some((v) => Number(v) > 0);
            },
            expenseTrendBadge() {
                const change = this.expenseTrendChangePercent;
                if (change === null || change === undefined) {
                    const sixMonthTotal = (this.expenseTrendValues || []).reduce((sum, v) => sum + Number(v || 0), 0);
                    return {
                        label: sixMonthTotal > 0 ? this.formatPeso(sixMonthTotal) : 'No data',
                        class: 'bg-light text-secondary border',
                        title: '6-month expense total',
                    };
                }
                if (change > 0) {
                    return {
                        label: `↑ ${change}% vs last mo`,
                        class: 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
                        title: 'Expenses increased compared to last month',
                    };
                }
                if (change < 0) {
                    return {
                        label: `↓ ${Math.abs(change)}% vs last mo`,
                        class: 'bg-success-subtle text-success-emphasis border border-success-subtle',
                        title: 'Expenses decreased compared to last month',
                    };
                }
                return {
                    label: '0% vs last mo',
                    class: 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
                    title: 'Same spending as last month',
                };
            },
        },
        methods: {
            async fetchTransactions() {
                try {
                    const response = await axios.get('/api/transactions');
                    this.transactions = response.data;
                    this.rows = this.transactions.length;
                } catch (error) {
                    console.error('Error fetching transactions:', error);
                } finally {
                    this.isTableLoading = false;

                    await Promise.all([
                        this.getCurrentMonthExpenses(),
                        this.getOverallExpenses(),
                        this.getCurrentMonthIncome(),
                        this.getOverallIncome(),
                        this.getExpenseTrend(),
                    ]);

                    this.isMetricsLoading = false;
                    this.$nextTick(() => {
                        this.renderExpenseTrendChart();
                    });
                }
            },
            add(modalId) {
                this.isEditing = false;
                this.tags = [];
                this.form = {
                    id: null,
                    type: 2,
                    date: new Date().toISOString().split('T')[0],
                    description: '',
                    amount: null,
                    category_id: null,
                    budget_id: null,
                    budget_item_id: null,
                };
                this.loadCategories();
                this.openModal(modalId);
                this.$nextTick(() => {
                    document.getElementById('amount')?.focus();
                });
            },
            validateTransactionForm() {
                if (this.form.amount === null || this.form.amount === '' || Number(this.form.amount) <= 0) {
                    return 'Please enter an amount greater than 0.';
                }
                if (!this.form.date) {
                    return 'Please select a transaction date.';
                }
                if (!this.form.category_id) {
                    return 'Please select a category.';
                }
                return null;
            },
            submitForm(e) {
                e.preventDefault();
                if (this.isSubmitting) return;

                const validationError = this.validateTransactionForm();
                if (validationError) {
                    this.$swal({
                        icon: 'warning',
                        title: 'Check Transaction Fields',
                        text: validationError,
                    });
                    return;
                }

                const isExpense = Number(this.form.type) === 2;
                const payload = {
                    ...this.form,
                    type: Number(this.form.type),
                    budget_id: isExpense ? (this.form.budget_id || null) : null,
                    budget_item_id: isExpense && this.form.budget_id ? (this.form.budget_item_id || null) : null,
                };

                this.isSubmitting = true;
                this.saveItem({
                    url: this.isEditing ? `/api/transactions/${this.form.id}` : '/api/transactions',
                    data: payload,
                    method: this.isEditing ? 'put' : 'post',
                    successMessage: this.isEditing ? 'Transaction updated successfully!' : 'Transaction added successfully!',
                    errorMessage: this.isEditing ? 'Failed to update transaction.' : 'Failed to add transaction.',
                    callback: () => {
                        this.isEditing = false;
                        this.fetchTransactions();
                        this.closeModal('transactionModal');
                    }
                }).finally(() => {
                    this.isSubmitting = false;
                });
            },
            fetchTransaction(id) {
                this.fetchItem({
                    url: `/api/transactions/${id}`,
                    successMessage: 'Transaction fetched successfully!',
                    errorMessage: 'Failed to fetch transaction.',
                    callback: (response) => {
                        this.form = {
                            ...response,
                            type: Number(response.type || 2),
                            date: response.date ? String(response.date).slice(0, 10) : new Date().toISOString().split('T')[0],
                            budget_id: response.budget_id ?? null,
                            budget_item_id: response.budget_item_id ?? null,
                        };
                        this.loadCategories();
                        if (this.form.budget_id) {
                            this.fetchTags();
                        } else {
                            this.tags = [];
                        }
                        this.isEditing = true;
                        this.openModal('transactionModal');
                    }
                });
            },
            deleteTransaction(id) {
                this.deleteItem({
                    url: `/api/transactions/${id}`,
                    successMessage: 'Transaction deleted successfully!',
                    errorMessage: 'Failed to delete transaction.',
                    callback: () => {
                        this.fetchTransactions();
                    }
                });
            },
            onFileChange(e) {
                this.file = e.target.files[0];
            },
            submitFile(){
                const formData = new FormData();
                formData.append('file', this.file);

                axios.post('/api/transactions/import', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data'
                    }
                }).then(response => {
                    this.fetchTransactions();
                    this.closeModal('importModal');
                }).catch(error => {
                    this.$swal('Error!', 'Failed to import transactions.', 'error');
                    console.error('Error importing transactions:', error);
                });
            },
            loadCategories() {
                this.categories = [];
                this.fetchCategories(this.form.type);
            },
            onTransactionTypeChange(type) {
                this.form.type = Number(type);
                this.form.category_id = null;
                if (this.form.type !== 2) {
                    this.form.budget_id = null;
                    this.form.budget_item_id = null;
                    this.tags = [];
                }
                this.loadCategories();
            },
            onBudgetSelectChange() {
                this.form.budget_item_id = null;
                if (this.form.budget_id) {
                    this.fetchTags();
                } else {
                    this.tags = [];
                }
            },
            async syncTransactions() {
                this.isLoading = true;
                try{
                    const response = await axios.get('/google-sheet/sync');
                    this.$swal({
                        title: 'Sync Completed!',
                        html: `
                            Rows Imported: ${response.data.rows_imported}<br/>
                            Rows Failed: ${response.data.rows_failed}<br/>
                            Rows Total: ${response.data.total_rows}<br/>
                        `,
                        icon: 'success',
                    });
                }catch(error){
                    this.$swal('Error!', 'Failed to sync transactions.', 'error');
                    console.error('Error syncing transactions:', error);
                }finally{
                    this.isLoading = false;
                    this.fetchTransactions();
                }
            },
            fetchBudgets(){
                axios.get('/budgets/active').then(response => {
                    this.budgets = response.data;
                }).catch(error => {
                    console.error('Error fetching budgets:', error);
                });
            },
            fetchFilterBudgets() {
                axios.get('/api/budgets').then(response => {
                    this.filterBudgets = Array.isArray(response.data) ? response.data : [];
                }).catch(error => {
                    console.error('Error fetching filter budgets:', error);
                });
            },
            fetchFilterCategories() {
                axios.get('/api/categories').then(response => {
                    this.filterCategories = Array.isArray(response.data) ? response.data : [];
                }).catch(error => {
                    console.error('Error fetching filter categories:', error);
                });
            },
            resetFilters() {
                this.selectedBudget = '';
                this.selectedCategory = '';
                this.filter = '';
                this.budgetSearchQuery = '';
                this.budgetDropdownOpen = false;
                this.currentPage = 1;
            },
            toggleBudgetDropdown() {
                this.budgetDropdownOpen = !this.budgetDropdownOpen;
                if (this.budgetDropdownOpen) {
                    this.$nextTick(() => {
                        this.$refs.budgetSearchInput?.focus();
                    });
                }
            },
            selectBudgetFilter(value) {
                this.selectedBudget = value;
                this.budgetDropdownOpen = false;
                this.budgetSearchQuery = '';
            },
            handleOutsideClick(event) {
                const container = this.$refs.budgetFilterDropdown;
                if (container && !container.contains(event.target)) {
                    this.budgetDropdownOpen = false;
                }
            },
            normalizeDateStr(dateVal) {
                if (!dateVal) return '';
                const str = String(dateVal).trim();
                const match = str.match(/^(\d{4}-\d{2}-\d{2})/);
                if (match) return match[1];
                const parsed = new Date(str);
                if (Number.isNaN(parsed.getTime())) return '';
                return parsed.toISOString().slice(0, 10);
            },
            isDateInBudgetRange(txDateVal, budgetObj) {
                if (!budgetObj) return false;
                const txDate = this.normalizeDateStr(txDateVal);
                const start = this.normalizeDateStr(budgetObj.start_date);
                const end = this.normalizeDateStr(budgetObj.end_date);
                if (!txDate || !start || !end) return false;
                return txDate >= start && txDate <= end;
            },
            getMonthSearchTokens(dateVal) {
                const dateStr = this.normalizeDateStr(dateVal);
                if (!dateStr) return [];
                const [year, month] = dateStr.split('-').map(Number);
                if (!year || !month) return [];
                const d = new Date(Date.UTC(year, month - 1, 1));
                const longMonth = d.toLocaleString('en-US', { month: 'long', timeZone: 'UTC' });
                const shortMonth = d.toLocaleString('en-US', { month: 'short', timeZone: 'UTC' });
                return [
                    `${longMonth} ${year}`,
                    `${shortMonth} ${year}`,
                    longMonth,
                    `${year}-${String(month).padStart(2, '0')}`,
                ];
            },
            fetchTags(){
                const budget_id = this.form.budget_id;
                axios.get(`/budget-items/${budget_id}`).then(response => {
                    this.tags = response.data;
                }).catch(error => {
                    console.error('Error fetching tags:', error);
                });
            },
            selectBudget(budgetId) {
                this.form.budget_id = budgetId;
                this.form.budget_item_id = null; // Reset tag selection when budget changes
                this.fetchTags();
            },
            // get metrics functions
            async getCurrentMonthExpenses() {
                try {
                    const response = await axios.get('/dashboard/current-month-expenses');
                    this.currentMonthExpense = response.data.total_expenses;
                } catch (error) {
                    console.error('Error fetching current month expenses:', error);
                } finally {
                    // this.isMetricsLoading = false;
                }
            },
            async getOverallExpenses() {
                try {
                    const response = await axios.get('/dashboard/overall-expenses');
                    this.totalExpense = response.data.total_overall_expenses;
                } catch (error) {
                    console.error('Error fetching overall expenses:', error);
                } finally {
                    // this.isMetricsLoading = false;
                }
            },
            async getCurrentMonthIncome() {
                try {
                    const response = await axios.get('/dashboard/current-month-income');
                    this.currentMonthIncome = response.data.total_income;
                } catch (error) {
                    console.error('Error fetching current month income:', error);
                } finally {
                    // this.isMetricsLoading = false;
                }
            },
            async getOverallIncome() {
                try {
                    const response = await axios.get('/dashboard/overall-income');
                    this.totalIncome = response.data.total_overall_income;
                } catch (error) {
                    console.error('Error fetching overall income:', error);
                }
            },
            async getExpenseTrend() {
                try {
                    const response = await axios.get('/dashboard/expense-trend');
                    const data = response.data || {};
                    this.expenseTrendLabels = Array.isArray(data.labels) ? data.labels : [];
                    this.expenseTrendFullLabels = Array.isArray(data.fullLabels) ? data.fullLabels : [];
                    this.expenseTrendValues = Array.isArray(data.values) ? data.values : [];
                    this.expenseTrendChangePercent = data.changePercent ?? null;
                } catch (error) {
                    console.error('Error fetching expense trend:', error);
                }
            },
            renderExpenseTrendChart() {
                const canvas = this.$refs.expenseTrendCanvas;
                if (!canvas || !this.hasExpenseTrendData) {
                    if (this.expenseTrendChart) {
                        this.expenseTrendChart.destroy();
                        this.expenseTrendChart = null;
                    }
                    return;
                }

                const ctx = canvas.getContext('2d');
                const gradient = ctx.createLinearGradient(0, 0, 0, canvas.height || 88);
                gradient.addColorStop(0, 'rgba(220, 53, 69, 0.25)');
                gradient.addColorStop(1, 'rgba(220, 53, 69, 0.0)');

                if (this.expenseTrendChart) {
                    this.expenseTrendChart.destroy();
                }

                const fullLabels = this.expenseTrendFullLabels;
                const formatPeso = this.formatPeso;

                this.expenseTrendChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: this.expenseTrendLabels,
                        datasets: [
                            {
                                label: 'Expenses',
                                data: this.expenseTrendValues,
                                borderColor: '#dc3545',
                                backgroundColor: gradient,
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2,
                                pointRadius: 2.5,
                                pointHoverRadius: 5,
                                pointBackgroundColor: '#dc3545',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 1.5,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                displayColors: false,
                                callbacks: {
                                    title(items) {
                                        const idx = items?.[0]?.dataIndex ?? 0;
                                        return fullLabels[idx] || items?.[0]?.label || '';
                                    },
                                    label(item) {
                                        return formatPeso(item.parsed.y || 0);
                                    },
                                },
                            },
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: {
                                    font: { size: 10 },
                                    color: '#6c757d',
                                    maxRotation: 0,
                                },
                            },
                            y: {
                                display: false,
                                beginAtZero: true,
                                grace: '12%',
                            },
                        },
                    },
                });
            },
            // animation functions
            animateCount(key, start, end, duration = 300) {
                this.activeAnimations++;
                const startTime = performance.now();
                
                const step = (currentTime) => {
                    const elapsed = currentTime - startTime;
                    const progress = Math.min(elapsed / duration, 1);
                    
                    // Ease-out cubic formula for smooth deceleration
                    const easeOutProgress = 1 - Math.pow(1 - progress, 3);
                    
                    this[key] = start + (end - start) * easeOutProgress;
                    
                    if (progress < 1) {
                        requestAnimationFrame(step);
                    } else {
                        this[key] = end; // Ensure exact final value
                        this.activeAnimations = Math.max(0, this.activeAnimations - 1);
                    }
                };
                
                requestAnimationFrame(step);
            },
        }
    }
</script>

<style scoped>
    .fw-black { 
        font-weight: 700; 
    }

    /* Restricts heights so the modal stays visible without excessive page scrolling */
    .interactive-scroll-container {
        max-height: 120px;
        overflow-y: auto;
    }

    .option-card {
        transition: all 0.15s ease-in-out;
    }

    .option-card:hover {
        transform: translateY(-1px);
    }

    /* Custom scrollbars */
    .interactive-scroll-container::-webkit-scrollbar {
        width: 4px;
    }
    .interactive-scroll-container::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    /* Styling for the consistent scroll containers */
    .interactive-scroll-container {
        height: 120px; /* Fixed height to match category and force scrolling */
        overflow-y: auto;
    }

    /* Custom scrollbar styling (optional but recommended for visual consistency) */
    .interactive-scroll-container::-webkit-scrollbar {
        width: 4px; /* Thin scrollbar */
    }

    .interactive-scroll-container::-webkit-scrollbar-thumb {
        background: #cbd5e1; /* slate-300 */
        border-radius: 4px;
    }

    .custom-floating {
        min-height: 60px;
    }

    .custom-floating .form-control {
        height: 60px;
    }

    /* Enforce cursor and subtle dimming on disabled state hover */
    .btn-disabled-soft:disabled,
    .btn-disabled-soft[disabled] {
        cursor: not-allowed !important;
        pointer-events: auto !important; /* Enables mouse events so cursor: not-allowed shows on hover */
        opacity: 0.65;
        transition: opacity 0.2s ease-in-out;
    }

    .btn-disabled-soft:disabled:hover {
        opacity: 0.5;
        background-color: var(--bs-primary-bg-subtle) !important;
        border-color: var(--bs-primary-border-subtle) !important;
    }

    /* Smooth fade & micro-scale transition for metric loading */
    .fade-metric-enter-active,
    .fade-metric-leave-active {
        transition: opacity 0.2s ease, transform 0.2s ease;
    }

    .fade-metric-enter-from,
    .fade-metric-leave-to {
        opacity: 0;
        transform: scale(0.98);
    }
</style>