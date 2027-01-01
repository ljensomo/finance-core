<template>
    <!-- Page Content -->
    <div class="container-fluid">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h4 class="mb-1 text-primary fw-bold">
                    <i class="fa-solid fa-calculator me-2"></i>
                    <Transition name="fade" mode="out-in">
                        <span v-if="isDetailLoading" key="skeleton" class="placeholder-glow d-inline-block align-middle" style="width: 220px;">
                            <span class="placeholder col-12 rounded bg-dark-subtle opacity-100"></span>
                        </span>
                        <span v-else key="content" class="d-inline-block align-middle">
                            {{ budget.budget_name }}
                        </span>
                    </Transition>
                </h4>
                <nav aria-label="breadcrumb" class="d-flex flex-wrap align-items-center gap-2">
                    <small class="text-muted">Manage your budget allocations and track actual expenses.</small>
                    <span v-if="!isDetailLoading && budget.formatted_start_date" class="badge rounded-pill bg-light text-secondary border small">
                        {{ budget.formatted_start_date }} – {{ budget.formatted_end_date }}
                    </span>
                    <span
                        v-if="!isDetailLoading && budget.status !== undefined"
                        class="badge rounded-pill small"
                        :class="Number(budget.status) === 1 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'"
                    >
                        {{ Number(budget.status) === 1 ? 'Active' : 'Closed' }}
                    </span>
                </nav>
            </div>
            <div>
                <router-link to="/budgets" class="btn btn-sm btn-outline-secondary rounded-pill px-4 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-2"></i>Back
                </router-link>
            </div>
        </div>

        <!-- Comparison Error Banner -->
        <div v-if="comparisonError" class="alert alert-danger border-0 shadow-sm rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                <div>
                    <div class="fw-bold">Unable to load budget performance metrics</div>
                    <div class="small">{{ comparisonError }}</div>
                </div>
            </div>
            <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" @click="fetchBudgetItemComparison">
                <i class="fa-solid fa-rotate-right me-1"></i> Retry
            </button>
        </div>

        <!-- GRAPH & DASHBOARD SECTION -->
        <div class="row mb-4 g-3">
            <!-- Chart Column -->
            <div class="col-12 col-lg-8">
                <div class="card border-1 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="fw-bold text-muted text-uppercase small mb-0">Budget vs. Actual Performance</h6>
                            <small class="text-secondary" v-if="comparisonSummary.prev_budget_name">
                                Compared vs. {{ comparisonSummary.prev_budget_name }}
                            </small>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <!-- View Filter Switch -->
                            <div class="btn-group btn-group-sm rounded-pill border bg-light p-1" role="group" aria-label="Chart Item Filter">
                                <button
                                    type="button"
                                    class="btn btn-sm rounded-pill px-2.5 border-0"
                                    :class="chartFilter === 'all' ? 'btn-dark fw-semibold shadow-sm' : 'text-secondary bg-transparent'"
                                    @click="setChartFilter('all')"
                                >
                                    All
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-sm rounded-pill px-2.5 border-0"
                                    :class="chartFilter === 'over_budget' ? 'btn-danger fw-semibold shadow-sm' : 'text-secondary bg-transparent'"
                                    @click="setChartFilter('over_budget')"
                                >
                                    Over Budget
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-sm rounded-pill px-2.5 border-0"
                                    :class="chartFilter === 'highest_spend' ? 'btn-primary fw-semibold shadow-sm' : 'text-secondary bg-transparent'"
                                    @click="setChartFilter('highest_spend')"
                                >
                                    Highest Spend
                                </button>
                            </div>

                            <!-- Scale Toggle Container -->
                            <div class="bg-primary-subtle rounded-pill p-1 d-inline-flex align-items-center" role="group" aria-label="Chart Scale Selector">
                                <button 
                                    type="button" 
                                    :class="['btn', 'btn-sm', 'rounded-pill', 'px-3', chartScaleType === 'linear' ? 'btn-primary shadow-sm fw-semibold' : 'btn-link text-primary text-decoration-none']"
                                    @click="setChartScale('linear')"
                                >
                                    <i class="fa-solid fa-chart-simple me-1"></i>Linear
                                </button>
                                <button 
                                    type="button" 
                                    :class="['btn', 'btn-sm', 'rounded-pill', 'px-3', chartScaleType === 'logarithmic' ? 'btn-primary shadow-sm fw-semibold' : 'btn-link text-primary text-decoration-none']"
                                    @click="setChartScale('logarithmic')"
                                >
                                    <i class="fa-solid fa-arrow-up-right-dots me-1"></i>Logarithmic
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div style="height: 330px;" class="position-relative">
                            
                            <!-- Skeleton Loader Overlay -->
                            <Transition name="fade">
                                <div 
                                    v-if="isChartLoading" 
                                    class="position-absolute top-0 start-0 w-100 h-100 placeholder-glow d-flex flex-column justify-content-end p-3 bg-white rounded-3 z-3"
                                >
                                    <!-- Simulated Chart Bars -->
                                    <div class="d-flex align-items-end justify-content-between h-100 w-100 gap-3 pb-2 border-bottom">
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50" style="height: 40%;"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50" style="height: 75%;"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50" style="height: 55%;"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50" style="height: 90%;"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50" style="height: 35%;"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50" style="height: 65%;"></span>
                                    </div>
                                    <!-- Simulated X-Axis Labels -->
                                    <div class="d-flex justify-content-between w-100 pt-2 gap-2">
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50 py-1"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50 py-1"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50 py-1"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50 py-1"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50 py-1"></span>
                                        <span class="placeholder col rounded bg-secondary-subtle opacity-50 py-1"></span>
                                    </div>
                                </div>
                            </Transition>

                            <!-- Empty Chart States -->
                            <div
                                v-if="!isChartLoading && tags.length === 0"
                                class="h-100 d-flex flex-column align-items-center justify-content-center text-center text-secondary bg-light-subtle rounded-3 border"
                            >
                                <i class="fa-solid fa-chart-column fs-2 opacity-50 mb-2"></i>
                                <p class="fw-semibold text-dark small mb-1">No budget items to visualize yet</p>
                                <p class="small text-secondary mb-3">Add your first item or import repeating items to start tracking.</p>
                                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" @click="add()">
                                    <i class="fa-solid fa-plus me-1"></i> Add First Item
                                </button>
                            </div>

                            <div
                                v-else-if="!isChartLoading && filteredChartItems.length === 0"
                                class="h-100 d-flex flex-column align-items-center justify-content-center text-center text-secondary bg-light-subtle rounded-3 border"
                            >
                                <i class="fa-solid fa-circle-check fs-2 text-success opacity-75 mb-2"></i>
                                <p class="fw-semibold text-dark small mb-1">No items match "{{ chartFilter === 'over_budget' ? 'Over Budget' : 'this filter' }}"</p>
                                <p class="small text-secondary mb-2">All tracked budget items are currently within limit.</p>
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" @click="setChartFilter('all')">
                                    Show All Items
                                </button>
                            </div>

                            <!-- Canvas stays mounted when items are visible -->
                            <canvas v-show="!isChartLoading && filteredChartItems.length > 0" id="budgetChart"></canvas>

                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Column -->
            <div class="col-12 col-lg-4 d-flex flex-column gap-3">
                
                <!-- Total Budgeted Card -->
                <div class="card border-1 shadow-sm rounded-3">
                    <div class="card-body d-flex align-items-center justify-content-between p-3 p-md-4">
                        <div class="min-w-0">
                            <span class="fw-bold text-uppercase small text-muted d-block mb-1">Total Budgeted</span>
                            <h3 class="fw-bold text-dark mb-1 tabular-nums font-monospace">{{ formatPeso(animatedTotalBudget) }}</h3>

                            <div v-if="isChartLoading" class="placeholder-glow mt-1">
                                <span class="placeholder col-8 rounded-pill bg-secondary bg-opacity-25 py-2"></span>
                            </div>
                            <span v-else-if="budgetTrend" :class="['badge rounded-pill px-2 py-1 tabular-nums', budgetTrend.badgeClass]">
                                <i :class="[budgetTrend.iconClass, 'me-1']"></i>{{ budgetTrend.text }}
                            </span>
                        </div>

                        <div class="bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 56px; height: 56px;">
                            <i class="fa-solid fa-wallet fs-5"></i>
                        </div>
                    </div>
                </div>

                <!-- Total Actual Spent Card -->
                <div class="card border-1 shadow-sm rounded-3">
                    <div class="card-body d-flex align-items-center justify-content-between p-3 p-md-4">
                        <div class="min-w-0">
                            <span class="fw-bold text-uppercase small text-muted d-block mb-1">Total Actual Spent</span>
                            <h3 class="fw-bold text-danger mb-1 tabular-nums font-monospace">{{ formatPeso(animatedTotalExpenses) }}</h3>

                            <div v-if="isChartLoading" class="placeholder-glow mt-1">
                                <span class="placeholder col-8 rounded-pill bg-secondary bg-opacity-25 py-2"></span>
                            </div>
                            <div v-else class="d-flex flex-wrap align-items-center gap-1">
                                <span class="badge rounded-pill bg-light text-dark border tabular-nums">
                                    {{ comparisonSummary.used_pct }}% used
                                </span>
                                <span v-if="expenseTrend" :class="['badge rounded-pill px-2 py-1 tabular-nums', expenseTrend.badgeClass]">
                                    <i :class="[expenseTrend.iconClass, 'me-1']"></i>{{ expenseTrend.text }}
                                </span>
                            </div>
                        </div>

                        <div class="bg-danger-subtle text-danger rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 56px; height: 56px;">
                            <i class="fa-solid fa-credit-card fs-5"></i>
                        </div>
                    </div>
                </div>

                <!-- Remaining / Over Budget Card -->
                <div class="card border-1 shadow-sm rounded-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-uppercase small text-muted">
                                {{ comparisonSummary.remaining >= 0 ? 'Remaining Budget' : 'Over Budget By' }}
                            </span>
                            <span
                                class="badge rounded-pill tabular-nums"
                                :class="comparisonSummary.used_pct > 100
                                    ? 'bg-danger-subtle text-danger'
                                    : comparisonSummary.used_pct >= 85
                                        ? 'bg-warning-subtle text-warning-emphasis'
                                        : 'bg-success-subtle text-success'"
                            >
                                {{ comparisonSummary.used_pct }}% utilized
                            </span>
                        </div>

                        <h4
                            class="fw-bold mb-2 tabular-nums font-monospace"
                            :class="comparisonSummary.remaining >= 0 ? 'text-success' : 'text-danger'"
                        >
                            {{ formatPeso(Math.abs(comparisonSummary.remaining)) }}
                        </h4>

                        <div class="progress bg-light" style="height: 8px;">
                            <div
                                class="progress-bar"
                                :class="utilizationBarClass"
                                role="progressbar"
                                :style="{ width: Math.min(100, Math.max(0, comparisonSummary.used_pct)) + '%' }"
                                :aria-valuenow="comparisonSummary.used_pct"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            ></div>
                        </div>
                    </div>
                </div>

                <!-- Item Health Breakdown Card -->
                <div class="card border-1 shadow-sm rounded-3">
                    <div class="card-body p-3">
                        <span class="fw-bold text-uppercase small text-muted d-block mb-2">Item Health</span>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1.5 tabular-nums">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                {{ comparisonSummary.over_budget_count }} Over Budget
                            </span>
                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 tabular-nums">
                                <i class="fa-solid fa-circle-check me-1"></i>
                                {{ comparisonSummary.on_track_count }} On Track
                            </span>
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1.5 tabular-nums">
                                <i class="fa-regular fa-compass me-1"></i>
                                {{ comparisonSummary.planning_count }} Planning (₱0)
                            </span>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- DATA TABLE SECTION -->
        <div class="card shadow-sm border border-secondary-subtle rounded-4 overflow-hidden">
            <div class="card-body">
                <div class="row g-3 mb-4 align-items-center">
                    <div class="col-md-8 d-flex flex-wrap gap-2">
                        <button class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" @click="add()">
                            <i class="fa-solid fa-plus me-2"></i>Add Item
                        </button>
                        <button class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm" @click="openImportRecurringModal()">
                            <i class="fa-solid fa-repeat me-2"></i>Import Repeating Items
                        </button>
                    </div>
                    <div class="col-md-4 d-flex gap-2 align-items-center">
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
                                class="border-secondary-subtle border-start-0 shadow-none fw-medium text-secondary rounded-end-pill pe-3"
                            />
                        </div>
                    </div>
                </div>
                <!-- Error Banner for Table -->
                <div v-if="tableError" class="alert alert-danger border-0 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 py-2 px-3 small" role="alert">
                    <span><i class="fa-solid fa-circle-exclamation me-1"></i>{{ tableError }}</span>
                    <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" @click="loadBudgets">
                        <i class="fa-solid fa-rotate-right me-1"></i> Retry
                    </button>
                </div>

                <div class="rounded-3 overflow-hidden border border-secondary-subtle">
                    <div class="table-responsive">
                        <!-- Table Skeleton Loader -->
                        <table
                            v-if="isTableLoading"
                            class="table table-sm align-middle mb-0"
                            aria-busy="true"
                            aria-label="Loading budget items"
                        >
                            <thead class="table-light text-uppercase small fw-bold">
                                <tr>
                                    <th scope="col" class="ps-3">Title</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Description</th>
                                    <th scope="col" class="text-end text-nowrap">Budget Amount</th>
                                    <th scope="col" class="text-nowrap">Tag</th>
                                    <th scope="col" class="text-end pe-3 text-nowrap">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="placeholder-glow">
                                <tr v-for="n in 5" :key="'bi-skel-' + n">
                                    <td class="ps-3 py-2">
                                        <span class="placeholder col-8 rounded bg-secondary-subtle"></span>
                                    </td>
                                    <td class="py-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="placeholder rounded-circle bg-secondary-subtle flex-shrink-0" style="width: 30px; height: 30px;"></span>
                                            <span class="placeholder col-6 rounded bg-secondary-subtle"></span>
                                        </div>
                                    </td>
                                    <td class="py-2">
                                        <div class="d-flex align-items-center gap-2 description-cell">
                                            <span class="placeholder col-8 rounded bg-secondary-subtle"></span>
                                            <span class="placeholder col-3 rounded-pill bg-secondary-subtle"></span>
                                        </div>
                                    </td>
                                    <td class="text-end py-2">
                                        <span class="placeholder col-6 rounded-pill bg-secondary-subtle py-2"></span>
                                    </td>
                                    <td class="py-2">
                                        <span class="placeholder col-7 rounded-pill bg-secondary-subtle"></span>
                                    </td>
                                    <td class="text-end pe-3 py-2">
                                        <div class="d-inline-flex gap-1">
                                            <span class="placeholder rounded-circle bg-secondary-subtle" style="width: 28px; height: 28px;"></span>
                                            <span class="placeholder rounded-circle bg-secondary-subtle" style="width: 28px; height: 28px;"></span>
                                            <span class="placeholder rounded-circle bg-secondary-subtle" style="width: 28px; height: 28px;"></span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <BTable
                            v-else
                            :items="budgets"
                            :fields="fields"
                            :filter="filter"
                            show-empty
                            hover
                            small
                            class="align-middle border-top mb-0 budget-items-table"
                            striped
                            thead-class="table-light text-uppercase small fw-bold"
                        >
                            <template #empty>
                                <div class="text-center py-4 text-muted">
                                    <i class="fa-solid fa-folder-open mb-2 fs-4 opacity-50 d-block"></i>
                                    <span class="small fw-medium d-block mb-2">No budget items yet.</span>
                                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" @click="add()">
                                        <i class="fa-solid fa-plus me-1"></i> Add Item
                                    </button>
                                </div>
                            </template>

                            <!-- Custom Cell Template for Item Name + Repeating Badge -->
                            <template #cell(item_name)="{ item }">
                                <div class="d-flex flex-wrap align-items-center gap-2 py-1">
                                    <span class="fw-semibold text-dark">{{ item.item_name }}</span>
                                    <span
                                        v-if="item.is_recurring"
                                        class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill d-inline-flex align-items-center gap-1"
                                        style="font-size: 0.7rem;"
                                        :title="formatRecurrenceLabel(item)"
                                    >
                                        <i class="fa-solid fa-repeat"></i>
                                        <span>{{ formatFrequencyShort(item.recurrence_frequency) }}</span>
                                    </span>
                                </div>
                            </template>

                            <!-- Custom Cell Template for Budget Amount -->
                            <template #cell(amount)="{ item }">
                                <div
                                    class="d-inline-flex align-items-center gap-1 px-3 py-1 rounded-pill fw-semibold text-end font-monospace text-nowrap"
                                    :class="Number(item.amount ?? 0) === 0
                                        ? 'bg-secondary-subtle text-secondary border border-secondary-subtle'
                                        : 'bg-primary bg-opacity-10 text-primary'"
                                >
                                    <span>{{ formatPeso(item.amount ?? 0) }}</span>
                                    <span v-if="Number(item.amount ?? 0) === 0" class="badge bg-white text-secondary border rounded-pill ms-1" style="font-size: 0.65rem;">
                                        Planning
                                    </span>
                                </div>
                            </template>

                            <!-- Category Name -->
                            <template #cell(category.name)="row">
                                <div class="d-flex align-items-center text-nowrap" v-if="row.item.category">
                                    <!-- Dynamic Category Icon Circle -->
                                    <div 
                                        class="category-icon-sm me-2 d-flex align-items-center justify-content-center rounded-circle text-white shadow-sm flex-shrink-0"
                                        :style="{ 
                                            backgroundColor: row.item.category.color || '#6c757d', 
                                            width: '30px', 
                                            height: '30px' 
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

                            <!-- Custom Cell Template for Tag -->
                            <template #cell(tag)="{ value }">
                                <span 
                                    v-if="value" 
                                    class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fw-medium font-monospace px-2.5 py-1"
                                >
                                    <i class="fa-solid fa-hashtag me-1 opacity-75"></i>{{ value }}
                                </span>
                                <span v-else class="text-muted opacity-50 small">&mdash;</span>
                            </template>

                            <!-- Custom Cell Template for Description (Compact Preview + Offcanvas Trigger) -->
                            <template #cell(description)="{ item }">
                                <div v-if="getItemDescriptionPreview(item)" class="d-flex align-items-center gap-2 description-cell">
                                    <span
                                        class="description-preview text-muted small text-truncate"
                                        :title="getItemDescriptionPreview(item)"
                                    >
                                        {{ getItemDescriptionPreview(item) }}
                                    </span>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-light border border-secondary-subtle text-primary rounded-pill px-2 py-0 flex-shrink-0 d-inline-flex align-items-center gap-1 description-view-btn"
                                        @click="openDescriptionCanvas(item)"
                                        title="View full description"
                                        aria-label="View full description"
                                    >
                                        <i class="fa-regular fa-file-lines" style="font-size: 0.72rem;"></i>
                                        <span class="fw-semibold" style="font-size: 0.72rem;">View</span>
                                    </button>
                                </div>
                                <span v-else class="text-muted fst-italic small opacity-75">No description</span>
                            </template>

                            <template #cell(actions)="row">
                                <div class="d-inline-flex gap-1">
                                    <BButton 
                                        size="sm" 
                                        variant="light" 
                                        class="btn-icon rounded-circle shadow-sm px-2 py-1"
                                        :class="row.item.is_recurring
                                            ? 'bg-info-subtle border-info-subtle text-info-emphasis'
                                            : 'bg-light border-secondary-subtle text-secondary'"
                                        @click="toggleItemRecurring(row.item)"
                                        :title="row.item.is_recurring ? 'Stop Repeating' : 'Make Repeating'"
                                    >
                                        <i class="fa-solid fa-repeat small"></i>
                                    </BButton>

                                    <BButton 
                                        size="sm" 
                                        variant="light" 
                                        class="btn-icon rounded-circle bg-warning-subtle border-warning-subtle text-warning-emphasis shadow-sm px-2 py-1" 
                                        @click="edit(row.item.id)"
                                        title="Edit Item"
                                    >
                                        <i class="fa-solid fa-pen-to-square small"></i>
                                    </BButton>

                                    <BButton 
                                        size="sm" 
                                        variant="danger" 
                                        class="btn-icon rounded-circle bg-danger-subtle border-danger-subtle text-danger-emphasis shadow-sm px-2 py-1" 
                                        @click="remove(row.item.id)"
                                        title="Delete Item"
                                    >
                                        <i class="fa-solid fa-trash small"></i>
                                    </BButton>
                                </div>
                            </template>
                        </BTable>
                    </div>
                    <div v-if="!isTableLoading" class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top mb-0 py-3 px-3 bg-light-subtle">
                        <p class="mb-0 text-muted small fw-medium">
                            Showing {{ Number(startRow).toLocaleString() }}–{{ Number(endRow).toLocaleString() }} 
                                of {{ Number(budgets.length).toLocaleString() }} rows
                        </p>
                        <BPagination
                            v-model="currentPage"
                            :total-rows="budgets.length"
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

    <!-- Description View Offcanvas -->
    <div
        class="offcanvas offcanvas-end border-0 shadow-lg"
        tabindex="-1"
        id="budgetDescriptionCanvas"
        aria-labelledby="budgetDescriptionCanvasLabel"
        style="width: 500px; max-width: 100vw;"
    >
        <!-- Drawer Header -->
        <div class="offcanvas-header border-bottom py-3 px-4 bg-body-tertiary">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                    <i class="fa-regular fa-file-lines fs-5"></i>
                </div>
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h5 class="offcanvas-title fw-bold text-dark mb-0 text-truncate" id="budgetDescriptionCanvasLabel">
                            {{ selectedDescriptionItem?.item_name || 'Item Description' }}
                        </h5>
                        <span
                            v-if="selectedDescriptionItem?.is_recurring"
                            class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill d-inline-flex align-items-center gap-1"
                            style="font-size: 0.7rem;"
                        >
                            <i class="fa-solid fa-repeat"></i>
                            <span>{{ formatFrequencyShort(selectedDescriptionItem.recurrence_frequency) }}</span>
                        </span>
                    </div>
                    <p class="text-muted small mb-0">Budget item details and full description.</p>
                </div>
            </div>
            <button type="button" class="btn-close shadow-none flex-shrink-0" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <!-- Drawer Body -->
        <div class="offcanvas-body p-4 flex-grow-1" style="overflow-y: auto; min-height: 0;">
            <template v-if="selectedDescriptionItem">
                <!-- Item Metadata Summary -->
                <div class="p-3 rounded-3 border bg-light-subtle mb-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-12 col-sm-6">
                            <span class="text-uppercase text-secondary fw-bold d-block mb-1" style="font-size: 0.7rem;">Category</span>
                            <div class="d-flex align-items-center" v-if="selectedDescriptionItem.category">
                                <div
                                    class="category-icon-sm me-2 d-flex align-items-center justify-content-center rounded-circle text-white shadow-sm flex-shrink-0"
                                    :style="{
                                        backgroundColor: selectedDescriptionItem.category.color || '#6c757d',
                                        width: '28px',
                                        height: '28px'
                                    }"
                                >
                                    <i :class="selectedDescriptionItem.category.icon || 'fa-solid fa-tag'" style="font-size: 0.72rem;"></i>
                                </div>
                                <span class="fw-semibold text-dark small">{{ selectedDescriptionItem.category.name }}</span>
                            </div>
                            <span v-else class="text-muted fst-italic small">Uncategorized</span>
                        </div>

                        <div class="col-12 col-sm-6 text-sm-end">
                            <span class="text-uppercase text-secondary fw-bold d-block mb-1" style="font-size: 0.7rem;">Budget Amount</span>
                            <div
                                class="d-inline-flex align-items-center gap-1 px-3 py-1 rounded-pill fw-semibold font-monospace small"
                                :class="Number(selectedDescriptionItem.amount ?? 0) === 0
                                    ? 'bg-secondary-subtle text-secondary border border-secondary-subtle'
                                    : 'bg-primary bg-opacity-10 text-primary'"
                            >
                                <span>{{ formatPeso(selectedDescriptionItem.amount ?? 0) }}</span>
                                <span v-if="Number(selectedDescriptionItem.amount ?? 0) === 0" class="badge bg-white text-secondary border rounded-pill ms-1" style="font-size: 0.65rem;">
                                    Planning
                                </span>
                            </div>
                        </div>

                        <div class="col-12 pt-2 border-top" v-if="selectedDescriptionItem.tag">
                            <span class="text-uppercase text-secondary fw-bold d-block mb-1" style="font-size: 0.7rem;">Tag</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fw-medium font-monospace px-3 py-1">
                                <i class="fa-solid fa-hashtag me-1 opacity-75"></i>{{ selectedDescriptionItem.tag }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Full Description -->
                <div>
                    <label class="form-label text-uppercase text-secondary fw-bold mb-2" style="font-size: 0.75rem;">
                        Description
                    </label>
                    <div
                        v-if="getPlainDescription(selectedDescriptionItem.description)"
                        class="p-3 rounded-3 border bg-white description-content text-dark"
                        v-html="selectedDescriptionItem.description"
                    ></div>
                    <div
                        v-else
                        class="p-4 rounded-3 border bg-light-subtle text-center text-muted"
                    >
                        <i class="fa-regular fa-file-lines fs-4 opacity-50 d-block mb-2"></i>
                        <span class="small fst-italic">No description provided for this budget item.</span>
                    </div>
                </div>
            </template>
        </div>

        <!-- Drawer Footer -->
        <div class="offcanvas-footer p-3 border-top bg-body-tertiary d-flex align-items-center justify-content-end gap-2 flex-shrink-0">
            <button
                type="button"
                class="btn btn-outline-secondary rounded-pill px-4 fw-semibold border-0"
                data-bs-dismiss="offcanvas"
            >
                Close
            </button>
            <button
                v-if="selectedDescriptionItem?.id"
                type="button"
                class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm d-flex align-items-center gap-2"
                @click="editFromDescriptionCanvas"
            >
                <i class="fa-solid fa-pen-to-square"></i>
                <span>Edit Item</span>
            </button>
        </div>
    </div>

    <!-- Canvas -->
    <div class="offcanvas offcanvas-end border-0 shadow-lg" tabindex="-1" id="budgetCanvas" style="width: 500px; max-width: 100vw;">
        <!-- Drawer Header -->
        <div class="offcanvas-header border-bottom py-3 px-4 bg-body-tertiary">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-pen-to-square fs-5"></i>
                </div>
                <div>
                    <h5 class="offcanvas-title fw-bold text-dark mb-0" id="budgetCanvasLabel">
                        {{ form.id ? 'Edit' : 'Create' }} Item
                    </h5>
                    <p class="text-muted small mb-0">Fill in the details below to save your budget item.</p>
                </div>
            </div>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <!-- Form & Body Structure -->
        <form @submit.prevent="submitForm" novalidate class="d-flex flex-column h-100 mb-0 overflow-hidden">
            
            <!-- Scrollable Body Container -->
            <div class="offcanvas-body p-4 flex-grow-1" style="overflow-y: auto; min-height: 0;">

                <!-- Validation Summary Banner -->
                <div
                    v-if="formAlertError"
                    class="alert alert-danger d-flex align-items-start gap-2 py-2 px-3 rounded-3 small mb-3"
                    role="alert"
                >
                    <i class="fa-solid fa-circle-exclamation mt-1 flex-shrink-0"></i>
                    <div>{{ formAlertError }}</div>
                </div>
                
                <!-- Section 1: Basic Details -->
                <div class="mb-4">
                    <label class="form-label text-uppercase text-secondary fw-bold fs-7 mb-2">Item Information</label>
                    
                    <!-- Title Field -->
                    <div class="mb-3">
                        <label for="item_title" class="form-label small fw-semibold text-dark mb-1">
                            Title <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span
                                class="input-group-text bg-light text-muted border-end-0"
                                :class="{ 'border-danger text-danger': errors.item_name }"
                            >
                                <i class="fa-solid fa-font small"></i>
                            </span>
                            <input 
                                type="text" 
                                class="form-control border-start-0 shadow-none" 
                                :class="{ 'is-invalid border-danger': errors.item_name }"
                                id="item_title" 
                                placeholder="e.g. Office Supplies, Marketing Campaign" 
                                v-model="form.item_name" 
                                @input="clearFieldError('item_name')"
                                required
                            >
                        </div>
                        <div v-if="errors.item_name" class="text-danger small mt-1">
                            <i class="fa-solid fa-circle-exclamation me-1"></i>{{ errors.item_name }}
                        </div>
                    </div>

                    <!-- Category Field -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1">
                            Category <span class="text-danger">*</span>
                        </label>
                        <div
                            class="d-flex flex-wrap gap-2 p-2 rounded-3"
                            :class="errors.category_id ? 'border border-danger bg-danger-subtle bg-opacity-10' : ''"
                        >
                            <button 
                                type="button"
                                v-for="cat in categories" 
                                :key="cat.id || cat"
                                class="btn btn-sm rounded-pill d-flex align-items-center gap-1.5 transition-all"
                                :class="Number(form.category_id) === Number(cat.id || cat) ? 'btn-primary shadow-sm' : 'btn-outline-secondary border-opacity-50'"
                                @click="selectCategory(cat.id || cat)"
                            >
                                <i v-if="cat.icon" :class="cat.icon" class="small"></i>
                                <span>{{ cat.name || cat }}</span>
                            </button>
                            <span v-if="!categories.length" class="small text-muted">No categories available.</span>
                        </div>
                        <div v-if="errors.category_id" class="text-danger small mt-1">
                            <i class="fa-solid fa-circle-exclamation me-1"></i>{{ errors.category_id }}
                        </div>
                    </div>
                </div>

                <hr class="my-4 text-muted opacity-25" />

                <!-- Section 2: Budget Allocation -->
                <div class="mb-4">
                    <label class="form-label text-uppercase text-secondary fw-bold fs-7 mb-2">Allocation & Metadata</label>

                    <!-- Budget Amount Field with Currency Prefix -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="item_budget_amount" class="form-label small fw-semibold text-dark mb-0">
                                Budget Amount <span class="text-danger">*</span>
                            </label>
                            <button
                                type="button"
                                class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold small"
                                @click="setPlanningZeroAmount"
                            >
                                <i class="fa-regular fa-compass me-1"></i>Set ₱0 (Planning)
                            </button>
                        </div>
                        <div class="input-group">
                            <span
                                class="input-group-text bg-light fw-bold text-dark border-end-0"
                                :class="{ 'border-danger text-danger': errors.amount }"
                            >₱</span>
                            <input 
                                type="number" 
                                step="0.01"
                                min="0"
                                class="form-control border-start-0 font-monospace fs-6 shadow-none" 
                                :class="{ 'is-invalid border-danger': errors.amount }"
                                id="item_budget_amount" 
                                placeholder="0.00" 
                                v-model="form.amount" 
                                @input="clearFieldError('amount')"
                                required
                            >
                        </div>
                        <div v-if="errors.amount" class="text-danger small mt-1">
                            <i class="fa-solid fa-circle-exclamation me-1"></i>{{ errors.amount }}
                        </div>
                        <div v-else class="form-text small text-muted">
                            You can enter <code>0</code> for items that are still in planning.
                        </div>
                    </div>

                    <!-- Tag Field (Readonly - Inline Badge) -->
                    <div class="mb-3">
                        <label for="item_tag" class="form-label small fw-semibold text-dark mb-1">
                            Tag <span class="text-muted fw-normal">(Auto-generated)</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="fa-solid fa-tag small"></i>
                            </span>
                            <input 
                                type="text" 
                                class="form-control border-start-0 border-end-0 shadow-none bg-light text-muted" 
                                id="item_tag" 
                                placeholder="auto_generated_tag" 
                                v-model="form.tag"
                                readonly
                            >
                            <!-- Inline Tag Badge Container -->
                            <span class="input-group-text bg-light border-start-0 ps-0">
                                <span v-if="form.tag" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">
                                    <i class="fa-solid fa-hashtag me-1"></i>{{ form.tag }}
                                </span>
                            </span>
                        </div>
                    </div>

                    <!-- Description Field -->
                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-dark mb-2">
                            Description <span class="text-muted fw-normal">(Optional)</span>
                        </label>
                        
                        <div class="wysiwyg-wrapper border rounded-3 overflow-hidden bg-white">
                            <!-- Toolbar -->
                            <div class="wysiwyg-toolbar bg-light border-bottom p-1.5 d-flex gap-1 flex-wrap align-items-center">
                                <button type="button" class="btn btn-sm btn-light border-0 px-2 py-1 text-secondary" @click="formatText('bold')" title="Bold">
                                    <i class="fa-solid fa-bold"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-light border-0 px-2 py-1 text-secondary" @click="formatText('italic')" title="Italic">
                                    <i class="fa-solid fa-italic"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-light border-0 px-2 py-1 text-secondary" @click="formatText('underline')" title="Underline">
                                    <i class="fa-solid fa-underline"></i>
                                </button>
                                <div class="vr my-1 opacity-25"></div>
                                <button type="button" class="btn btn-sm btn-light border-0 px-2 py-1 text-secondary" @click="formatText('insertUnorderedList')" title="Bullet List">
                                    <i class="fa-solid fa-list-ul"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-light border-0 px-2 py-1 text-secondary" @click="formatText('insertOrderedList')" title="Numbered List">
                                    <i class="fa-solid fa-list-ol"></i>
                                </button>
                            </div>
                            
                            <!-- Editable Content Area -->
                            <div 
                                class="wysiwyg-editor p-3 text-dark fs-7" 
                                contenteditable="true" 
                                style="min-height: 90px; outline: none; overflow-y: auto;"
                                ref="wysiwygEditor"
                                @input="updateDescription"
                            ></div>
                        </div>
                    </div>

                    <!-- Repeating Schedule Options -->
                    <div class="p-3 rounded-3 border bg-light-subtle">
                        <div class="form-check form-switch d-flex align-items-start gap-2 mb-0">
                            <input
                                class="form-check-input ms-0 mt-1 flex-shrink-0"
                                type="checkbox"
                                role="switch"
                                id="item_is_recurring"
                                v-model="form.is_recurring"
                                @change="onRecurringToggle"
                            >
                            <label class="form-check-label ms-1" for="item_is_recurring">
                                <span class="fw-semibold text-dark d-block">Repeat in future budgets</span>
                                <span class="text-muted small d-block">
                                    Automatically include this item when creating new budgets or importing repeating items.
                                </span>
                            </label>
                        </div>

                        <div v-if="form.is_recurring" class="row g-2 mt-2 pt-2 border-top">
                            <div class="col-6">
                                <label for="item_recurrence_frequency" class="form-label small fw-semibold text-dark mb-1">Frequency</label>
                                <select
                                    id="item_recurrence_frequency"
                                    v-model="form.recurrence_frequency"
                                    class="form-select form-select-sm shadow-none"
                                    :class="{ 'is-invalid': errors.recurrence_frequency }"
                                    @change="clearFieldError('recurrence_frequency')"
                                >
                                    <option value="every_budget">Every Budget</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly (Every 3 mos)</option>
                                </select>
                                <div v-if="errors.recurrence_frequency" class="text-danger small mt-1">{{ errors.recurrence_frequency }}</div>
                            </div>
                            <div class="col-6">
                                <label for="item_recurrence_end_date" class="form-label small fw-semibold text-dark mb-1">
                                    End Date <span class="text-muted fw-normal">(Optional)</span>
                                </label>
                                <input
                                    id="item_recurrence_end_date"
                                    type="date"
                                    v-model="form.recurrence_end_date"
                                    class="form-control form-control-sm shadow-none"
                                    :class="{ 'is-invalid': errors.recurrence_end_date }"
                                    @input="clearFieldError('recurrence_end_date')"
                                >
                                <div v-if="errors.recurrence_end_date" class="text-danger small mt-1">{{ errors.recurrence_end_date }}</div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Fixed Footer Actions -->
            <div class="offcanvas-footer p-3 border-top bg-body-tertiary d-flex align-items-center justify-content-end gap-2 flex-shrink-0">
                <button 
                    type="button" 
                    class="btn btn-outline-secondary rounded-pill px-4 fw-semibold border-0" 
                    data-bs-dismiss="offcanvas"
                >
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm d-flex align-items-center gap-2" :disabled="isSubmitting">
                    <span v-if="isSubmitting" class="spinner-border spinner-border-sm" role="status"></span>
                    <i v-else class="fa-solid fa-check"></i>
                    <span>{{ isSubmitting ? 'Saving...' : (form.id ? 'Update Item' : 'Save Item') }}</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Import Repeating Items Modal -->
    <div class="modal fade" id="importRecurringModal" tabindex="-1" aria-labelledby="importRecurringModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom px-4 py-3">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="importRecurringModalLabel">
                            <i class="fa-solid fa-repeat text-primary me-2"></i>Import Repeating Budget Items
                        </h5>
                        <p class="text-muted small mb-0">
                            Select repeating allocations to copy into <strong>{{ budget.budget_name || 'this budget' }}</strong>.
                        </p>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body px-4 py-3">
                    <div v-if="isLoadingRecurring" class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm me-2 text-primary" role="status"></div>
                        <span class="small">Loading repeating items...</span>
                    </div>

                    <div v-else-if="recurringTemplates.length === 0" class="text-center py-4 text-muted">
                        <i class="fa-solid fa-repeat fs-2 opacity-50 mb-2 d-block"></i>
                        <p class="small mb-0">No repeating budget items found yet. Turn on <strong>Repeat in future budgets</strong> when creating or editing an item.</p>
                    </div>

                    <div v-else>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-secondary fw-semibold">
                                {{ selectedTemplateIds.length }} selected
                            </span>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" @click="selectAllEligibleRecurring">
                                    Select all eligible
                                </button>
                                <span class="text-muted">·</span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-secondary" @click="selectedTemplateIds = []">
                                    Clear
                                </button>
                            </div>
                        </div>

                        <div class="list-group rounded-3 border" style="max-height: 360px; overflow-y: auto;">
                            <label
                                v-for="tpl in recurringTemplates"
                                :key="tpl.canonical_source_id"
                                class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3 py-2.5"
                                :class="{ 'bg-light text-muted': tpl.already_in_budget }"
                            >
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <input
                                        class="form-check-input flex-shrink-0 mt-0"
                                        type="checkbox"
                                        :value="tpl.canonical_source_id"
                                        v-model="selectedTemplateIds"
                                        :disabled="tpl.already_in_budget"
                                    >
                                    <div class="min-w-0">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-semibold text-dark small">{{ tpl.item_name }}</span>
                                            <span v-if="tpl.already_in_budget" class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" style="font-size: 0.68rem;">
                                                Already in budget
                                            </span>
                                            <span v-else-if="tpl.past_end_date" class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill" style="font-size: 0.68rem;">
                                                Past end date ({{ tpl.recurrence_end_date }})
                                            </span>
                                        </div>
                                        <div class="text-muted small text-truncate">
                                            {{ tpl.category ? tpl.category.name : 'Uncategorized' }}
                                            · {{ formatFrequencyShort(tpl.recurrence_frequency) }}
                                            <span v-if="tpl.source_budget_name"> · From {{ tpl.source_budget_name }}</span>
                                        </div>
                                    </div>
                                </div>
                                <span class="fw-bold font-monospace small text-dark flex-shrink-0">
                                    {{ formatPeso(tpl.amount) }}
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top bg-light px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
                        Close
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary rounded-pill px-4 fw-bold"
                        :disabled="isImportingRecurring || selectedTemplateIds.length === 0"
                        @click="importSelectedRecurring"
                    >
                        <span v-if="isImportingRecurring" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Import Selected ({{ selectedTemplateIds.length }})
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
    import DataTable from './Shared/DataTable.vue';
    import ModalForm from './Shared/ModalForm.vue';
    import {
            Chart,
            Title,
            Tooltip,
            Legend,
            BarController,
            BarElement,
            CategoryScale,
            LinearScale,
            LogarithmicScale,
        } from "chart.js";
    import { ref } from 'vue';
    import { markRaw } from 'vue';

    Chart.register(
        Title,
        Tooltip,
        Legend,
        BarController,
        BarElement,
        CategoryScale,
        LinearScale,
        LogarithmicScale
    );

    export default {
        components: { DataTable, ModalForm },
        data() {
            return {
                isDetailLoading: true,
                isChartLoading: true,
                isTableLoading: true,
                tableError: '',
                activeAnimations: 0,
                budgetId: this.$route.query.id || null,
                module: 'budget-item',
                utilityUrl: '/api/budget-items',
                selectedItem: null,
                selectedDescriptionItem: null,
                budget: {},
                budgets: [],
                categories: [],
                categoryOptions: [],
                isEdit: false,
                isEditing: false,
                isSubmitting: false,
                errors: {},
                formAlertError: '',
                tags: [],
                comparisonError: '',
                comparisonSummary: {
                    total_budget: 0,
                    total_actual: 0,
                    remaining: 0,
                    used_pct: 0,
                    over_budget_count: 0,
                    on_track_count: 0,
                    planning_count: 0,
                    prev_budget_name: null,
                    prev_total_budget: null,
                    prev_total_actual: null,
                },
                totalBudget: 0,
                animatedTotalBudget: 0,
                totalActual: 0,
                animatedTotalExpenses: 0,
                chartFilter: 'all',
                chartScaleType: 'linear', // Set Linear as default
                chartInstance: null,
                fields: [
                    { key: 'item_name', label: 'Title', sortable: true, thClass: 'ps-3', tdClass: 'ps-3' },
                    { key: 'category.name', label: 'Category', sortable: true },
                    // { key: 'sub_category', label: 'Sub Category', sortable: true },
                    { key: 'description', label: 'Description', sortable: true, tdClass: 'description-col' },
                    { key: 'amount', label: 'Budget Amount', sortable: true, class: 'text-end text-nowrap' },
                    { key: 'tag', label: 'Tag', thClass: 'text-nowrap', tdClass: 'text-nowrap' },
                    { key: 'actions', label: 'Actions', thClass: 'text-end pe-3 text-nowrap', tdClass: 'text-end pe-3 text-nowrap' },
                ],
                formFields: [
                    { key: 'id', label: 'ID', type: 'input', hidden: true, inputType: "text" },
                    { key: 'budget_id', label: 'Budget ID', type: 'defaultInput', hidden: true, required: true, inputType: "text", value: this.$route.query.id },
                    { key: 'item_name', label: 'Item Name', type: 'input', required: true, inputType: "text", placeholder: 'e.g. Groceries, Rent, Utilities' },
                    { key: 'category_id', label: 'Category', type: 'select', required: true, options: [], placeholder: 'Select a category' },
                    // { key: 'sub_category_id', label: 'Sub Category', type: 'select', options: [] },
                    { key: 'amount', label: 'Amount', type: 'input', required: true, inputType:"number", placeholder: 'e.g. 1000, 500, 250' },
                    { key: 'description', label: 'Description', type: 'textarea', required: true, inputType: "text", placeholder: 'e.g. Monthly grocery expenses, Rent for apartment, Utility bills' },
                    { key: 'tag', label: 'Tag', type: 'input', required: false, inputType: "text", placeholder: 'e.g. #groceries, #rent, #utilities' },
                ],
                formatters: {
                    amount: (val) => ({ 
                        value: this.formatPeso(val), 
                        class: 'font-monospace text-secondary' 
                    }),
                    tag: (val) => ({
                        value: val ? '#'+val : '-',
                        class: 'font-monospace text-secondary fst-italic'
                    })
                },
                form:{
                    budget_id:this.$route.query.id,
                    id: null,
                    item_name: null,
                    category_id: null,
                    description: null,
                    amount: null,
                    is_recurring: false,
                    recurrence_frequency: 'every_budget',
                    recurrence_end_date: null,
                },
                recurringTemplates: [],
                selectedTemplateIds: [],
                isLoadingRecurring: false,
                isImportingRecurring: false,
                perPage: ref(10),
                currentPage: ref(1),
                rows: ref(0),
                filter: ref(''),
            }
        },
        watch:{
            totalBudget(newValue, oldValue){
                this.animateCount('animatedTotalBudget', oldValue || 0, newValue, 500);
            },
            totalActual(newValue, oldValue){
                this.animateCount('animatedTotalExpenses', oldValue || 0, newValue, 500);
            },
            'form.item_name': function (newTitle) {
                if (newTitle) {
                    this.form.tag = newTitle
                    .trim()
                    .toLowerCase()
                    .replace(/[\s\W]+/g, '_')
                    .replace(/^_+|_+$/g, '');
                } else {
                    this.form.tag = '';
                }
            },
        },
        computed: {
            descriptionPreviewMap() {
                const map = new Map();
                for (const item of this.budgets) {
                    if (item?.id !== undefined && item?.id !== null) {
                        map.set(item.id, this.getPlainDescription(item.description));
                    }
                }
                return map;
            },
            paginatedItems() {
                const start = (this.currentPage - 1) * this.perPage.value;
                const end = start + this.perPage.value;
                return this.budgets.slice(start, end);
            },
            startRow() {
                return this.budgets.length === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
            },
            endRow() {
                return Math.min(this.currentPage * this.perPage, this.budgets.length)
            },
            filteredChartItems() {
                if (this.chartFilter === 'over_budget') {
                    return this.tags.filter((item) => Number(item.actual) > Number(item.amount));
                }
                if (this.chartFilter === 'highest_spend') {
                    return [...this.tags].sort((a, b) => Number(b.actual) - Number(a.actual));
                }
                return this.tags;
            },
            utilizationBarClass() {
                const used = Number(this.comparisonSummary.used_pct) || 0;
                if (used > 100) return 'bg-danger';
                if (used >= 85) return 'bg-warning';
                return 'bg-success';
            },
            budgetTrend() {
                const current = Number(this.comparisonSummary.total_budget) || 0;
                const previous = this.comparisonSummary.prev_total_budget;

                if (previous === null || previous === undefined) {
                    return {
                        badgeClass: 'bg-light text-secondary border',
                        iconClass: 'fa-solid fa-minus',
                        text: 'No prior budget',
                    };
                }

                if (Number(previous) === 0) {
                    return {
                        badgeClass: 'bg-info-subtle text-info-emphasis',
                        iconClass: 'fa-solid fa-sparkles',
                        text: current > 0 ? 'New budget vs ₱0 prior' : 'Same as prior',
                    };
                }

                const pct = ((current - Number(previous)) / Math.abs(Number(previous))) * 100;
                const isUp = pct >= 0;
                return {
                    badgeClass: isUp ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary',
                    iconClass: isUp ? 'fa-solid fa-arrow-trend-up' : 'fa-solid fa-arrow-trend-down',
                    text: `${isUp ? '+' : ''}${pct.toFixed(1)}% vs prior budget`,
                };
            },
            expenseTrend() {
                const current = Number(this.comparisonSummary.total_actual) || 0;
                const previous = this.comparisonSummary.prev_total_actual;

                if (previous === null || previous === undefined) {
                    return {
                        badgeClass: 'bg-light text-secondary border',
                        iconClass: 'fa-solid fa-minus',
                        text: 'No prior baseline',
                    };
                }

                if (Number(previous) === 0) {
                    return {
                        badgeClass: 'bg-light text-secondary border',
                        iconClass: 'fa-solid fa-minus',
                        text: '₱0 spent in prior',
                    };
                }

                const pct = ((current - Number(previous)) / Math.abs(Number(previous))) * 100;
                const isUp = pct > 0;
                return {
                    badgeClass: isUp ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success',
                    iconClass: isUp ? 'fa-solid fa-arrow-trend-up' : 'fa-solid fa-arrow-trend-down',
                    text: `${pct > 0 ? '+' : ''}${pct.toFixed(1)}% vs prior`,
                };
            },
        },
        methods: {
            async loadBudgets(){
                this.isTableLoading = true;
                this.tableError = '';
                try {
                    const response = await axios.get('/budget-items/' + this.$route.query.id);
                    this.budgets = Array.isArray(response.data) ? response.data : [];
                } catch (error) {
                    this.tableError = error.response?.data?.message || 'Failed to load budget items. Please try again.';
                } finally {
                    this.isTableLoading = false;
                }
            },
            resetSelection(){
                this.selectedItem = {};
            },
            async loadCategories() {
                this.categories = await this.fetchRecords({
                    url: '/api/categories',
                });
            },
            setCategoryOptions(){
                this.categoryOptions = this.buildOptions(this.categories, "name", "id");
            },
            async fetchBudgetItemComparison() {
                this.isChartLoading = true;
                this.comparisonError = '';
                try {
                    const response = await axios.get(`/budgets/comparison/${this.budgetId}`);
                    const payload = response.data || {};
                    this.tags = Array.isArray(payload.items) ? payload.items : [];
                    this.comparisonSummary = payload.summary || this.comparisonSummary;

                    this.totalBudget = Number(this.comparisonSummary.total_budget) || 0;
                    this.totalActual = Number(this.comparisonSummary.total_actual) || 0;

                    this.isChartLoading = false;
                    await this.$nextTick();
                    this.renderChart();
                } catch (error) {
                    this.comparisonError = error.response?.data?.message || 'Failed to load budget comparison data.';
                    this.isChartLoading = false;
                }
            },
            async setChartFilter(filter) {
                if (this.chartFilter === filter) return;
                this.chartFilter = filter;
                await this.$nextTick();
                this.renderChart();
            },
            setChartScale(scaleType) {
                if (this.chartScaleType === scaleType) return;

                this.chartScaleType = scaleType;

                if (this.chartInstance) {
                    this.chartInstance.options.scales.y.type = scaleType;

                    this.chartInstance.options.scales.y.ticks.callback = (value) => {
                        if (scaleType === 'logarithmic') {
                            if (value === 0) return '₱0';
                            if (Math.log10(value) % 1 === 0 || value === 1) {
                                return '₱' + value.toLocaleString();
                            }
                            return null;
                        }
                        return '₱' + value.toLocaleString();
                    };

                    this.chartInstance.update();
                }
            },
            renderChart() {
                const canvas = document.getElementById('budgetChart');
                if (!canvas) return;

                if (this.chartInstance) {
                    this.chartInstance.destroy();
                    this.chartInstance = null;
                }

                const visibleItems = this.filteredChartItems;
                if (!visibleItems.length) return;

                const labels = visibleItems.map((item) => item.item_name);
                const budgetValues = visibleItems.map((item) => Number(item.amount) || 0);
                const actualValues = visibleItems.map((item) => Number(item.actual) || 0);
                const pesoFormatter = this.formatPeso;

                const ctx = canvas.getContext('2d');

                this.chartInstance = markRaw(new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: 'Budgeted',
                                data: budgetValues,
                                backgroundColor: '#e9ecef',
                                borderColor: '#cbd5e1',
                                borderWidth: 1,
                                borderRadius: 6,
                                barPercentage: 0.8,
                                minBarLength: 4,
                            },
                            {
                                label: 'Actual',
                                data: actualValues,
                                backgroundColor: (context) => {
                                    const index = context.dataIndex;
                                    return actualValues[index] > budgetValues[index]
                                        ? 'rgba(220, 53, 69, 0.8)'
                                        : 'rgba(13, 110, 253, 0.78)';
                                },
                                borderColor: (context) => {
                                    const index = context.dataIndex;
                                    return actualValues[index] > budgetValues[index] ? '#dc3545' : '#0d6efd';
                                },
                                borderWidth: 1,
                                borderRadius: 6,
                                barPercentage: 0.8,
                                minBarLength: 4,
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
                        animation: {
                            duration: 500,
                            easing: 'easeOutQuart',
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, padding: 18 },
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                titleColor: '#ffffff',
                                bodyColor: '#f8fafc',
                                padding: 12,
                                cornerRadius: 8,
                                callbacks: {
                                    label: (context) => {
                                        const val = Number(context.parsed.y) || 0;
                                        return ` ${context.dataset.label}: ${pesoFormatter(val)}`;
                                    },
                                    afterBody: (contexts) => {
                                        if (!contexts.length) return '';
                                        const idx = contexts[0].dataIndex;
                                        const item = visibleItems[idx];
                                        if (!item) return '';
                                        const diff = Number(item.remaining) || 0;
                                        const tag = diff >= 0 ? 'under budget' : 'over budget';
                                        return `Variance: ${pesoFormatter(Math.abs(diff))} ${tag}`;
                                    },
                                },
                            },
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: {
                                    maxRotation: 25,
                                    minRotation: 0,
                                    callback: function (val) {
                                        const label = this.getLabelForValue(val);
                                        return label.length > 15 ? label.substring(0, 12) + '...' : label;
                                    },
                                },
                            },
                            y: {
                                type: this.chartScaleType,
                                beginAtZero: this.chartScaleType === 'linear',
                                grid: { color: '#f1f5f9' },
                                ticks: {
                                    color: '#64748b',
                                    callback: (value) => {
                                        if (this.chartScaleType === 'logarithmic') {
                                            if (value === 0) return '₱0';
                                            if (Math.log10(value) % 1 === 0 || value === 1) {
                                                return '₱' + value.toLocaleString();
                                            }
                                            return null;
                                        }
                                        return pesoFormatter(value);
                                    },
                                },
                            },
                        },
                    },
                }));
            },
            animateCount(key, start, end, duration = 1000) {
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
            add(){
                this.isEditing = false;
                this.errors = {};
                this.formAlertError = '';
                this.form = {
                    budget_id: this.$route.query.id,
                    id: null,
                    item_name: '',
                    category_id: null,
                    description: null,
                    amount: '',
                    is_recurring: false,
                    recurrence_frequency: 'every_budget',
                    recurrence_end_date: null,
                };
                if (this.$refs.wysiwygEditor) {
                    this.$refs.wysiwygEditor.innerHTML = '';
                }
                this.openModal('budgetCanvas');
                this.$nextTick(() => {
                    document.getElementById('item_title')?.focus();
                });
            },
            edit(id){
                this.errors = {};
                this.formAlertError = '';
                this.fetchItem({
                    url: `/api/budget-items/${id}`,
                    errorMessage: 'Failed to retrieve item details.',
                    callback: (response) => {
                        this.form = {
                            ...response,
                            category_id: response.category_id ? Number(response.category_id) : null,
                            amount: response.amount !== null && response.amount !== undefined ? Number(response.amount) : 0,
                            is_recurring: Boolean(response.is_recurring),
                            recurrence_frequency: response.recurrence_frequency || 'every_budget',
                            recurrence_end_date: response.recurrence_end_date ? String(response.recurrence_end_date).split('T')[0] : null,
                        };
                        if (this.$refs.wysiwygEditor) {
                            this.$refs.wysiwygEditor.innerHTML = this.form.description || '';
                        }

                        this.isEditing = true;
                        this.openModal('budgetCanvas');
                    }
                });
            },
            onRecurringToggle() {
                if (this.form.is_recurring && !this.form.recurrence_frequency) {
                    this.form.recurrence_frequency = 'every_budget';
                }
                if (!this.form.is_recurring) {
                    this.form.recurrence_end_date = null;
                    this.clearFieldError('recurrence_frequency');
                    this.clearFieldError('recurrence_end_date');
                }
            },
            formatFrequencyShort(freq) {
                const map = {
                    every_budget: 'Repeating',
                    monthly: 'Monthly',
                    quarterly: 'Quarterly',
                };
                return map[freq] || 'Repeating';
            },
            formatRecurrenceLabel(item) {
                const freqLabel = this.formatFrequencyShort(item.recurrence_frequency);
                return item.recurrence_end_date
                    ? `${freqLabel} until ${item.recurrence_end_date}`
                    : `${freqLabel} in future budgets`;
            },
            async toggleItemRecurring(item) {
                try {
                    const nextState = !item.is_recurring;
                    await axios.patch(`/api/budget-items/${item.id}/toggle-recurring`, {
                        is_recurring: nextState,
                    });
                    item.is_recurring = nextState;
                    if (nextState && !item.recurrence_frequency) {
                        item.recurrence_frequency = 'every_budget';
                    }
                    this.$swal({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: nextState ? 'Repeating Enabled' : 'Repeating Stopped',
                        text: nextState
                            ? `"${item.item_name}" will repeat in future budgets.`
                            : `"${item.item_name}" will no longer repeat automatically.`,
                        showConfirmButton: false,
                        timer: 3500,
                        timerProgressBar: true,
                    });
                } catch (error) {
                    this.$swal({
                        icon: 'error',
                        title: 'Action Failed',
                        text: error.response?.data?.message || 'Could not update repeating option.',
                    });
                }
            },
            async openImportRecurringModal() {
                const modalEl = document.getElementById('importRecurringModal');
                if (modalEl && window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }

                this.isLoadingRecurring = true;
                this.recurringTemplates = [];
                this.selectedTemplateIds = [];

                try {
                    const res = await axios.get('/api/budget-items/recurring', {
                        params: { budget_id: this.budgetId },
                    });
                    this.recurringTemplates = Array.isArray(res.data) ? res.data : [];
                    this.selectAllEligibleRecurring();
                } catch (error) {
                    this.$swal({
                        icon: 'error',
                        title: 'Load Failed',
                        text: error.response?.data?.message || 'Could not load repeating budget items.',
                    });
                } finally {
                    this.isLoadingRecurring = false;
                }
            },
            selectAllEligibleRecurring() {
                this.selectedTemplateIds = this.recurringTemplates
                    .filter((tpl) => !tpl.already_in_budget && !tpl.past_end_date)
                    .map((tpl) => tpl.canonical_source_id);
            },
            async importSelectedRecurring() {
                if (this.isImportingRecurring || this.selectedTemplateIds.length === 0) return;

                this.isImportingRecurring = true;
                try {
                    const res = await axios.post(`/api/budgets/${this.budgetId}/import-recurring`, {
                        template_ids: this.selectedTemplateIds,
                    });
                    const added = Number(res.data?.added_count) || 0;

                    const modalEl = document.getElementById('importRecurringModal');
                    if (modalEl && window.bootstrap) {
                        window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    }

                    await this.loadBudgets();
                    this.fetchBudgetItemComparison();

                    this.$swal({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Imported!',
                        text: added > 0
                            ? `${added} repeating budget item${added === 1 ? '' : 's'} imported.`
                            : 'Selected repeating items were already present.',
                        showConfirmButton: false,
                        timer: 4000,
                        timerProgressBar: true,
                    });
                } catch (error) {
                    this.$swal({
                        icon: 'error',
                        title: 'Import Failed',
                        text: error.response?.data?.message || 'Failed to import repeating budget items.',
                    });
                } finally {
                    this.isImportingRecurring = false;
                }
            },
            clearFieldError(field) {
                if (this.errors[field]) {
                    const next = { ...this.errors };
                    delete next[field];
                    this.errors = next;
                }
                if (Object.keys(this.errors).length === 0) {
                    this.formAlertError = '';
                }
            },
            selectCategory(categoryId) {
                this.form.category_id = Number(categoryId);
                this.clearFieldError('category_id');
            },
            setPlanningZeroAmount() {
                this.form.amount = 0;
                this.clearFieldError('amount');
            },
            validateForm() {
                const nextErrors = {};
                const title = String(this.form.item_name ?? '').trim();

                if (!title) {
                    nextErrors.item_name = 'Please enter a title for this budget item.';
                } else if (title.length > 255) {
                    nextErrors.item_name = 'Title cannot exceed 255 characters.';
                }

                if (!this.form.category_id) {
                    nextErrors.category_id = 'Please select a category.';
                }

                const rawAmount = this.form.amount;
                const isBlankAmount = rawAmount === null || rawAmount === undefined || String(rawAmount).trim() === '';
                const numericAmount = Number(rawAmount);

                if (isBlankAmount || Number.isNaN(numericAmount)) {
                    nextErrors.amount = 'Please enter a budget amount (enter 0 for planning).';
                } else if (numericAmount < 0) {
                    nextErrors.amount = 'Budget amount cannot be negative.';
                }

                this.errors = nextErrors;

                if (Object.keys(nextErrors).length > 0) {
                    this.formAlertError = 'Please fix the highlighted fields before saving.';
                    this.$nextTick(() => {
                        if (nextErrors.item_name) {
                            document.getElementById('item_title')?.focus();
                        } else if (nextErrors.amount) {
                            document.getElementById('item_budget_amount')?.focus();
                        }
                    });
                    return false;
                }

                this.formAlertError = '';
                return true;
            },
            async submitForm(e){
                e.preventDefault();
                if (this.isSubmitting) return;
                if (!this.validateForm()) return;

                const isRecurring = Boolean(this.form.is_recurring);
                const payload = {
                    ...this.form,
                    budget_id: this.form.budget_id || this.$route.query.id,
                    item_name: String(this.form.item_name).trim(),
                    category_id: Number(this.form.category_id),
                    amount: Number(this.form.amount),
                    is_recurring: isRecurring,
                    recurrence_frequency: isRecurring ? (this.form.recurrence_frequency || 'every_budget') : null,
                    recurrence_end_date: isRecurring && this.form.recurrence_end_date ? this.form.recurrence_end_date : null,
                };

                const url = this.isEditing ? `/api/budget-items/${this.form.id}` : '/api/budget-items';
                const method = this.isEditing ? 'put' : 'post';

                this.isSubmitting = true;
                try {
                    await axios[method](url, payload);

                    this.$swal({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: this.isEditing ? 'Updated!' : 'Created!',
                        text: this.isEditing ? 'Item updated successfully!' : 'Item saved successfully!',
                        showConfirmButton: false,
                        timer: 4000,
                        timerProgressBar: true,
                        showCloseButton: true,
                    });

                    this.isEditing = false;
                    this.errors = {};
                    this.formAlertError = '';
                    this.loadBudgets();
                    this.closeModal('budgetCanvas');
                    this.fetchBudgetItemComparison();
                } catch (error) {
                    const serverErrors = error.response?.data?.errors;
                    if (error.response?.status === 422 && serverErrors) {
                        const mapped = {};
                        for (const [key, messages] of Object.entries(serverErrors)) {
                            if (Array.isArray(messages) && messages.length > 0) {
                                mapped[key] = messages[0];
                            }
                        }
                        this.errors = mapped;
                        this.formAlertError = mapped.budget_id || error.response?.data?.message || 'Please fix the highlighted validation errors.';
                    } else {
                        const fallbackMsg = error.response?.data?.message || (this.isEditing ? 'Failed to update item.' : 'Failed to save item.');
                        this.formAlertError = fallbackMsg;
                        this.$swal({
                            icon: 'error',
                            title: 'Action Failed',
                            text: fallbackMsg,
                        });
                    }
                } finally {
                    this.isSubmitting = false;
                }
            },
            remove(id){
                this.deleteItem({
                    url: `/api/budget-items/${id}`,
                    successMessage: 'Item deleted successfully.',
                    errorMessage: 'Failed to delete item.',
                    callback: () => {
                        this.loadBudgets();
                        this.fetchBudgetItemComparison();
                    }
                })
            },
            // WYSIWYG & Description helpers
            getItemDescriptionPreview(item) {
                if (!item) return '';
                if (item.id !== undefined && item.id !== null && this.descriptionPreviewMap.has(item.id)) {
                    return this.descriptionPreviewMap.get(item.id);
                }
                return this.getPlainDescription(item.description);
            },
            getPlainDescription(html) {
                if (!html) return '';
                const doc = new DOMParser().parseFromString(String(html), 'text/html');
                return (doc.body.textContent || '')
                    .replace(/\u00a0/g, ' ')
                    .replace(/\s+/g, ' ')
                    .trim();
            },
            openDescriptionCanvas(item) {
                this.selectedDescriptionItem = item ? { ...item } : null;
                this.openModal('budgetDescriptionCanvas');
            },
            editFromDescriptionCanvas() {
                const itemId = this.selectedDescriptionItem?.id;
                if (!itemId) return;

                const drawerEl = document.getElementById('budgetDescriptionCanvas');
                if (drawerEl && drawerEl.classList.contains('show')) {
                    const onHidden = () => {
                        drawerEl.removeEventListener('hidden.bs.offcanvas', onHidden);
                        this.edit(itemId);
                    };
                    drawerEl.addEventListener('hidden.bs.offcanvas', onHidden);
                    this.closeModal('budgetDescriptionCanvas');
                } else {
                    this.closeModal('budgetDescriptionCanvas');
                    this.edit(itemId);
                }
            },
            formatText(command) {
                document.execCommand(command, false, null);
                this.updateDescription();
            },
            updateDescription() {
                this.form.description = this.$refs.wysiwygEditor.innerHTML;
            },
        },
        beforeUnmount() {
            if (this.chartInstance) {
                this.chartInstance.destroy();
                this.chartInstance = null;
            }
        },
        async mounted(){
            this.budget = await this.fetchItem({ url: '/api/budgets/'+this.$route.query.id });
            this.isDetailLoading = false;

            this.fetchBudgetItemComparison();
            this.loadBudgets();
            await this.loadCategories();
            this.setCategoryOptions(); // format options
            this.formFields[3].options = this.categoryOptions; // add options to category select
        }
    }
</script>

<style scoped>
    /* Vue Transition Fade Effect */
    .fade-enter-active,
    .fade-leave-active {
        transition: opacity 0.35s ease-in-out;
    }

    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
    }

    /* Fade and subtle slide up transition */
    .fade-slide-enter-active,
    .fade-slide-leave-active {
        transition: opacity 0.25s ease, transform 0.25s ease;
    }

    .fade-slide-enter-from {
        opacity: 0;
        transform: translateY(4px); /* Slightly slides up into place */
    }

    .fade-slide-leave-to {
        opacity: 0;
        transform: translateY(-4px); /* Gently drifts up when leaving */
    }

    /* Compact table description preview */
    .description-cell {
        max-width: clamp(160px, 24vw, 300px);
    }

    .description-preview {
        min-width: 0;
        flex: 1 1 auto;
    }

    .description-view-btn {
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .description-view-btn:hover {
        background-color: var(--bs-primary-bg-subtle);
        border-color: var(--bs-primary-border-subtle) !important;
    }

    /* Read-only description content in offcanvas */
    .description-content {
        font-size: 0.925rem;
        line-height: 1.6;
        word-break: break-word;
    }

    .description-content :deep(p:last-child),
    .description-content :deep(ul:last-child),
    .description-content :deep(ol:last-child) {
        margin-bottom: 0;
    }

    .description-content :deep(ul),
    .description-content :deep(ol) {
        padding-left: 1.25rem;
        margin-bottom: 0.5rem;
    }
</style>
