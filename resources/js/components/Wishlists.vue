<template>
    <!-- Page Content Start -->
    <div class="container-fluid wishlist-page">
        <div class="card shadow-sm border border-secondary-subtle rounded-4 overflow-hidden">
            <!-- Header with Primary Visual Anchor -->
            <div class="card-header bg-white py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div
                        class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary border border-primary-subtle flex-shrink-0"
                        style="width: 42px; height: 42px;"
                        aria-hidden="true"
                    >
                        <i class="fa-solid fa-heart"></i>
                    </div>
                    <div>
                        <h1 class="h5 mb-0 fw-bold text-dark">Wishlists</h1>
                        <p class="small text-body-secondary mb-0">Plan purchases &amp; trips, track savings, and log completed expenses.</p>
                    </div>
                </div>

                <!-- Primary CTA + Secondary Menu -->
                <div class="d-flex align-items-center gap-2">
                    <button
                        type="button"
                        class="btn btn-primary rounded-pill px-3 px-md-4 fw-semibold shadow-sm d-inline-flex align-items-center gap-2 wishlist-touch-target"
                        @click="add()"
                    >
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Add Wishlist</span>
                    </button>

                    <div class="dropdown">
                        <button
                            type="button"
                            class="btn btn-outline-secondary rounded-pill px-3 d-inline-flex align-items-center gap-2 wishlist-touch-target"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="More wishlist actions"
                        >
                            <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                            <span class="d-none d-sm-inline">Actions</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-secondary-subtle rounded-3 py-1">
                            <li>
                                <router-link class="dropdown-item py-2 d-flex align-items-center gap-2" to="/wishlist-groups">
                                    <i class="fa-solid fa-layer-group text-body-secondary" aria-hidden="true"></i>
                                    <span>Manage Groups</span>
                                </router-link>
                            </li>
                            <template v-if="groupedSections.length">
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2" @click="setAllGroupsExpanded(true)">
                                        <i class="fa-solid fa-angles-down text-body-secondary" aria-hidden="true"></i>
                                        <span>Expand All Groups</span>
                                    </button>
                                </li>
                                <li>
                                    <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2" @click="setAllGroupsExpanded(false)">
                                        <i class="fa-solid fa-angles-up text-body-secondary" aria-hidden="true"></i>
                                        <span>Collapse All Groups</span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="card-body p-3 p-md-4">
                <!-- Mini Wishlist Dashboard -->
                <div class="row g-3 mb-4" aria-label="Wishlist summary metrics">
                    <div class="col-6 col-lg-3">
                        <div
                            class="border rounded-3 p-3 bg-white h-100 wishlist-stat-card wishlist-kpi-box"
                            :class="statusFilter === 'active' ? 'border-primary ring-primary shadow-sm' : 'border-secondary-subtle'"
                            role="button"
                            tabindex="0"
                            :aria-pressed="statusFilter === 'active'"
                            title="Click to filter active goals"
                            @click="toggleStatusCardFilter('active')"
                            @keydown.enter.prevent="toggleStatusCardFilter('active')"
                            @keydown.space.prevent="toggleStatusCardFilter('active')"
                        >
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-body-secondary fw-semibold">Active Goals</span>
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span
                                        v-if="!isTableLoading && dashboardStats.readyCount > 0"
                                        class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle"
                                        style="font-size: 0.7rem;"
                                    >
                                        {{ dashboardStats.readyCount }} ready
                                    </span>
                                    <i class="fa-solid fa-piggy-bank text-primary small" aria-hidden="true"></i>
                                </span>
                            </div>
                            <template v-if="isTableLoading">
                                <div class="placeholder-glow my-1">
                                    <span class="placeholder col-4 bg-secondary-subtle rounded py-2"></span>
                                </div>
                                <div class="placeholder-glow mt-2">
                                    <span class="placeholder col-8 bg-secondary-subtle rounded"></span>
                                </div>
                            </template>
                            <template v-else>
                                <div class="fw-bold fs-5 text-dark tabular-nums">{{ dashboardStats.activeCount }}</div>
                                <div class="small text-body-secondary mt-1">
                                    {{ dashboardStats.activePurchaseCount }} purchase · {{ dashboardStats.activeTravelCount }} travel
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3">
                        <div class="border border-secondary-subtle rounded-3 p-3 bg-white h-100 wishlist-kpi-box">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-body-secondary fw-semibold">Total Saved</span>
                                <i class="fa-solid fa-wallet text-success small" aria-hidden="true"></i>
                            </div>
                            <template v-if="isTableLoading">
                                <div class="placeholder-glow my-1">
                                    <span class="placeholder col-7 bg-secondary-subtle rounded py-2"></span>
                                </div>
                                <div class="placeholder-glow mt-2">
                                    <span class="placeholder col-9 bg-secondary-subtle rounded"></span>
                                </div>
                            </template>
                            <template v-else>
                                <div class="fw-bold fs-5 font-monospace tabular-nums text-success">
                                    {{ formatPeso(dashboardStats.activeSavedTotal) }}
                                </div>
                                <div class="small text-body-secondary mt-1 tabular-nums">
                                    {{ dashboardStats.savedPercent }}% of {{ formatPeso(dashboardStats.activeTargetTotal) }}
                                </div>
                                <div class="progress mt-2" style="height: 4px;" aria-hidden="true">
                                    <div
                                        class="progress-bar bg-success"
                                        role="progressbar"
                                        :style="{ width: dashboardStats.savedPercent + '%' }"
                                    ></div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3">
                        <div class="border border-secondary-subtle rounded-3 p-3 bg-white h-100 wishlist-kpi-box">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-body-secondary fw-semibold">Remaining Needed</span>
                                <i class="fa-solid fa-bullseye text-warning-emphasis small" aria-hidden="true"></i>
                            </div>
                            <template v-if="isTableLoading">
                                <div class="placeholder-glow my-1">
                                    <span class="placeholder col-7 bg-secondary-subtle rounded py-2"></span>
                                </div>
                                <div class="placeholder-glow mt-2">
                                    <span class="placeholder col-8 bg-secondary-subtle rounded"></span>
                                </div>
                            </template>
                            <template v-else>
                                <div class="fw-bold fs-5 font-monospace tabular-nums text-dark">
                                    {{ formatPeso(dashboardStats.remainingNeeded) }}
                                </div>
                                <div class="small text-body-secondary mt-1">
                                    <template v-if="dashboardStats.activeCount === 0">
                                        No active wishlists
                                    </template>
                                    <template v-else-if="dashboardStats.remainingNeeded === 0">
                                        All active goals funded
                                    </template>
                                    <template v-else>
                                        Across {{ dashboardStats.activeCount }} active {{ dashboardStats.activeCount === 1 ? 'goal' : 'goals' }}
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3">
                        <div
                            class="border rounded-3 p-3 bg-white h-100 wishlist-stat-card wishlist-kpi-box"
                            :class="statusFilter === 'done' ? 'border-primary ring-primary shadow-sm' : 'border-secondary-subtle'"
                            role="button"
                            tabindex="0"
                            :aria-pressed="statusFilter === 'done'"
                            title="Click to filter completed goals"
                            @click="toggleStatusCardFilter('done')"
                            @keydown.enter.prevent="toggleStatusCardFilter('done')"
                            @keydown.space.prevent="toggleStatusCardFilter('done')"
                        >
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-body-secondary fw-semibold">Completed</span>
                                <i class="fa-solid fa-circle-check text-success small" aria-hidden="true"></i>
                            </div>
                            <template v-if="isTableLoading">
                                <div class="placeholder-glow my-1">
                                    <span class="placeholder col-4 bg-secondary-subtle rounded py-2"></span>
                                </div>
                                <div class="placeholder-glow mt-2">
                                    <span class="placeholder col-8 bg-secondary-subtle rounded"></span>
                                </div>
                            </template>
                            <template v-else>
                                <div class="fw-bold fs-5 text-dark tabular-nums">
                                    {{ dashboardStats.completedCount }}
                                </div>
                                <div class="small text-body-secondary mt-1 tabular-nums">
                                    Spent {{ formatPeso(dashboardStats.completedSpentTotal) }}
                                </div>
                                <div v-if="dashboardStats.completedCount > 0" class="mt-1">
                                    <span
                                        class="badge rounded-pill px-2 py-1"
                                        style="font-size: 0.7rem;"
                                        :class="dashboardStats.completedVariance.badgeClass"
                                        :title="`Actual ${formatPeso(dashboardStats.completedSpentTotal)} vs Estimated ${formatPeso(dashboardStats.completedEstimatedTotal)}`"
                                    >
                                        <i :class="dashboardStats.completedVariance.icon" class="me-1" aria-hidden="true"></i>
                                        {{ dashboardStats.completedVariance.dashboardLabel }}
                                    </span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Clean Search & Progressive Filter Toolbar -->
                <div class="d-flex flex-column gap-2 mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <!-- Search Input -->
                        <div class="input-group input-group-sm rounded-pill overflow-hidden shadow-sm wishlist-search-box">
                            <span class="input-group-text bg-light border-secondary-subtle border-end-0 text-body-secondary rounded-start-pill ps-3">
                                <i class="fa-solid fa-magnifying-glass small" aria-hidden="true"></i>
                            </span>
                            <BFormInput
                                id="wishlistSearchInput"
                                v-model="filter"
                                placeholder="Search items, groups, categories, or notes..."
                                size="sm"
                                aria-label="Search wishlists"
                                class="border-secondary-subtle border-start-0 shadow-none fw-medium text-dark pe-3"
                                :class="filter ? 'border-end-0' : 'rounded-end-pill'"
                            />
                            <button
                                v-if="filter"
                                type="button"
                                class="btn btn-light border border-secondary-subtle border-start-0 rounded-end-pill text-body-secondary px-3"
                                title="Clear search"
                                aria-label="Clear search"
                                @click="filter = ''"
                            >
                                <i class="fa-solid fa-xmark small" aria-hidden="true"></i>
                            </button>
                        </div>

                        <!-- Filter Disclosure Toggle + Active Reset -->
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-2 wishlist-touch-target"
                                :class="showFilters || activeFilterCount > 0 ? 'bg-primary-subtle text-primary border border-primary-subtle fw-semibold' : 'btn-outline-secondary'"
                                :aria-expanded="showFilters"
                                aria-controls="wishlistFiltersPanel"
                                @click="showFilters = !showFilters"
                            >
                                <i class="fa-solid fa-sliders small" aria-hidden="true"></i>
                                <span>Filters</span>
                                <span
                                    v-if="activeFilterCount > 0"
                                    class="badge rounded-pill bg-primary text-white"
                                    style="font-size: 0.68rem;"
                                >
                                    {{ activeFilterCount }}
                                </span>
                            </button>

                            <button
                                v-if="hasAnyFilterActive"
                                type="button"
                                class="btn btn-sm btn-link text-decoration-none text-body-secondary px-2"
                                @click="resetFilters"
                            >
                                Clear all
                            </button>
                        </div>
                    </div>

                    <!-- Collapsible Secondary Filters -->
                    <div
                        v-show="showFilters"
                        id="wishlistFiltersPanel"
                        class="p-3 rounded-3 bg-light-subtle border border-secondary-subtle d-flex flex-wrap align-items-end gap-3"
                    >
                        <div>
                            <label for="wishlistStatusFilter" class="form-label small fw-semibold text-body-secondary mb-1">Status</label>
                            <select
                                id="wishlistStatusFilter"
                                v-model="statusFilter"
                                class="form-select form-select-sm rounded-pill border-secondary-subtle"
                            >
                                <option value="all">All Status</option>
                                <option value="active">Active (Saving &amp; Ready)</option>
                                <option value="1">Saving</option>
                                <option value="2">Ready</option>
                                <option value="done">Done</option>
                            </select>
                        </div>

                        <div>
                            <label for="wishlistTypeFilter" class="form-label small fw-semibold text-body-secondary mb-1">Type</label>
                            <select
                                id="wishlistTypeFilter"
                                v-model="typeFilter"
                                class="form-select form-select-sm rounded-pill border-secondary-subtle"
                            >
                                <option value="all">All Types</option>
                                <option value="1">Purchase</option>
                                <option value="2">Travel</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Skeleton Loader (Zero Layout Shift) -->
                <div v-if="isTableLoading" class="d-flex flex-column gap-3" aria-busy="true" aria-label="Loading wishlists">
                    <div v-for="n in 2" :key="n" class="border border-secondary-subtle rounded-3 overflow-hidden bg-white">
                        <div class="px-3 py-2 bg-light d-flex justify-content-between align-items-center">
                            <div class="placeholder-glow w-25">
                                <span class="placeholder col-8 bg-secondary-subtle rounded"></span>
                            </div>
                            <div class="placeholder-glow w-25 text-end">
                                <span class="placeholder col-9 bg-secondary-subtle rounded"></span>
                            </div>
                        </div>
                        <div class="p-3 d-flex flex-column gap-2 border-top border-secondary-subtle">
                            <div v-for="r in 3" :key="r" class="placeholder-glow d-flex justify-content-between gap-3 py-2">
                                <span class="placeholder col-3 bg-secondary-subtle rounded"></span>
                                <span class="placeholder col-2 bg-secondary-subtle rounded"></span>
                                <span class="placeholder col-2 bg-secondary-subtle rounded"></span>
                                <span class="placeholder col-2 bg-secondary-subtle rounded"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Explicit Error State with Retry -->
                <div
                    v-else-if="loadError"
                    class="text-center py-5 px-3 border border-danger-subtle rounded-3 bg-danger-subtle bg-opacity-10"
                    role="alert"
                    aria-live="polite"
                >
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger mb-3" style="width: 48px; height: 48px;">
                        <i class="fa-solid fa-triangle-exclamation fs-5" aria-hidden="true"></i>
                    </div>
                    <h2 class="h6 fw-bold text-dark mb-1">Could not load wishlists</h2>
                    <p class="small text-body-secondary mb-3">{{ loadError }}</p>
                    <button
                        type="button"
                        class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold wishlist-touch-target"
                        @click="fetchWishlists"
                    >
                        <i class="fa-solid fa-rotate-right me-1" aria-hidden="true"></i>Retry
                    </button>
                </div>

                <!-- Clean Empty States -->
                <div
                    v-else-if="!groupedSections.length"
                    class="text-center py-5 px-3 border border-secondary-subtle rounded-3 bg-light-subtle"
                    aria-live="polite"
                >
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-secondary-subtle text-body-secondary mb-3" style="width: 48px; height: 48px;">
                        <i class="fa-regular fa-folder-open fs-5" aria-hidden="true"></i>
                    </div>
                    <template v-if="wishlists.length && hasAnyFilterActive">
                        <h2 class="h6 fw-bold text-dark mb-1">No matching wishlist items</h2>
                        <p class="small text-body-secondary mb-3">Try clearing your search or adjusting your status and type filters.</p>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary rounded-pill px-4 fw-semibold wishlist-touch-target"
                            @click="resetFilters"
                        >
                            Reset Filters
                        </button>
                    </template>
                    <template v-else>
                        <h2 class="h6 fw-bold text-dark mb-1">No wishlist goals yet</h2>
                        <p class="small text-body-secondary mb-3">Add a purchase or travel goal to start tracking your savings.</p>
                        <button
                            type="button"
                            class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold shadow-sm wishlist-touch-target"
                            @click="add()"
                        >
                            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Add Your First Wishlist
                        </button>
                    </template>
                </div>

                <!-- Collapsible Grouped Tables -->
                <div v-else class="d-flex flex-column gap-3">
                    <div
                        v-for="section in groupedSections"
                        :key="section.key"
                        class="border rounded-3 overflow-hidden bg-white"
                        :class="section.isCompleted ? 'border-success-subtle shadow-sm' : 'border-secondary-subtle'"
                    >
                        <!-- Accessible Group Header Row -->
                        <div
                            class="px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 user-select-none wishlist-group-header"
                            :class="section.isCompleted ? 'bg-success-subtle wishlist-group-header-completed' : 'bg-light'"
                            role="button"
                            tabindex="0"
                            :aria-expanded="isGroupExpanded(section.key)"
                            :aria-controls="`group-table-${section.key}`"
                            @click="toggleGroup(section.key)"
                            @keydown.enter.prevent="toggleGroup(section.key)"
                            @keydown.space.prevent="toggleGroup(section.key)"
                        >
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <i
                                    class="fa-solid fa-chevron-down small"
                                    :class="section.isCompleted ? 'text-success' : 'text-body-secondary'"
                                    aria-hidden="true"
                                    :style="{
                                        transform: isGroupExpanded(section.key) ? 'rotate(0deg)' : 'rotate(-90deg)',
                                        transition: 'transform 0.15s ease',
                                    }"
                                ></i>
                                <span class="fw-bold" :class="section.isCompleted ? 'text-success-emphasis' : 'text-dark'">{{ section.title }}</span>
                                <span
                                    class="badge rounded-pill tabular-nums"
                                    :class="section.isCompleted
                                        ? 'bg-success text-white'
                                        : 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle'"
                                >
                                    {{ section.items.length }}
                                </span>
                                <span
                                    v-if="section.groupId && section.isActive === false"
                                    class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle"
                                    style="font-size: 0.7rem;"
                                >
                                    Disabled
                                </span>
                                <span
                                    v-if="section.isCompleted"
                                    class="badge rounded-pill bg-success text-white d-inline-flex align-items-center gap-1"
                                    style="font-size: 0.72rem;"
                                >
                                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                    <span>{{ section.allCompleted ? 'Completed' : '100% Funded' }}</span>
                                </span>
                                <button
                                    v-if="section.groupId"
                                    type="button"
                                    class="btn btn-sm rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1"
                                    :class="section.budget
                                        ? 'bg-primary-subtle text-primary border border-primary-subtle fw-semibold'
                                        : 'btn-outline-secondary'"
                                    style="font-size: 0.75rem;"
                                    :title="section.budget ? `Synced to ${section.budget.budget_name} (click to edit)` : 'Tag this group to a Budget Source'"
                                    @click.stop="openGroupBudgetModal(section)"
                                >
                                    <i class="fa-solid" :class="section.budget ? 'fa-wallet' : 'fa-link'" aria-hidden="true"></i>
                                    <span>{{ section.budget ? section.budget.budget_name : 'Tag Budget' }}</span>
                                </button>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-3 small font-monospace tabular-nums" :class="section.isCompleted ? 'text-success-emphasis' : 'text-body-secondary'">
                                <span
                                    v-if="section.completedCount > 0"
                                    class="badge rounded-pill px-2 py-1"
                                    style="font-size: 0.72rem; font-family: var(--bs-body-font-family);"
                                    :class="section.completedVariance.badgeClass"
                                    :title="`Completed actual ${formatPeso(section.completedActualTotal)} vs estimated ${formatPeso(section.completedEstimatedTotal)}`"
                                >
                                    <i :class="section.completedVariance.icon" class="me-1" aria-hidden="true"></i>
                                    {{ section.completedVariance.groupLabel }}
                                </span>
                                <span>
                                    Saved: <strong :class="section.isCompleted ? 'text-success-emphasis' : 'text-dark'">{{ formatPeso(section.savedTotal) }}</strong>
                                    / Target: <strong :class="section.isCompleted ? 'text-success-emphasis' : 'text-dark'">{{ formatPeso(section.targetTotal) }}</strong>
                                    ({{ section.percent }}%)
                                </span>
                                <div class="progress d-none d-sm-flex" style="width: 72px; height: 6px;" aria-hidden="true">
                                    <div
                                        class="progress-bar"
                                        :class="section.isCompleted ? 'bg-success' : 'bg-primary'"
                                        role="progressbar"
                                        :style="{ width: section.percent + '%' }"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <!-- Collapsible Compact Table with Sticky Header -->
                        <div
                            v-show="isGroupExpanded(section.key)"
                            :id="`group-table-${section.key}`"
                            class="table-responsive border-top wishlist-table-scroll"
                            :class="section.isCompleted ? 'border-success-subtle' : 'border-secondary-subtle'"
                        >
                            <table class="table table-hover table-sm align-middle mb-0 wishlist-table">
                                <colgroup>
                                    <col style="width: 24%;">
                                    <col style="width: 15%;">
                                    <col style="width: 9%;">
                                    <col style="width: 17%;">
                                    <col style="width: 11%;">
                                    <col style="width: 9%;">
                                    <col style="width: 15%;">
                                </colgroup>
                                <thead class="table-light text-uppercase small fw-bold wishlist-sticky-thead">
                                    <tr>
                                        <th scope="col">Item / Destination</th>
                                        <th scope="col">Category</th>
                                        <th scope="col">Priority</th>
                                        <th scope="col" class="text-end">Cost / Progress</th>
                                        <th scope="col">Target / Trip Date</th>
                                        <th scope="col">Status</th>
                                        <th scope="col" class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="item in section.items" :key="item.id" :class="getRowClass(item)">
                                        <!-- Item / Destination with Type Icon -->
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span
                                                    class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                                    :class="Number(item.type) === 2 ? 'bg-info-subtle text-info-emphasis' : 'bg-primary-subtle text-primary'"
                                                    style="width: 28px; height: 28px;"
                                                    :title="Number(item.type) === 2 ? 'Travel' : 'Purchase'"
                                                >
                                                    <i :class="Number(item.type) === 2 ? 'fa-solid fa-plane fa-xs' : 'fa-solid fa-bag-shopping fa-xs'" aria-hidden="true"></i>
                                                </span>
                                                <div class="min-w-0 flex-grow-1">
                                                    <div class="fw-semibold text-dark text-truncate" :title="item.item">{{ item.item }}</div>
                                                    <div
                                                        v-if="item.notes"
                                                        class="small text-body-secondary text-truncate"
                                                        :title="item.notes"
                                                    >
                                                        {{ item.notes }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Category -->
                                        <td>
                                            <span class="text-dark d-inline-flex align-items-center gap-1 small">
                                                <i
                                                    v-if="item.category_model?.icon"
                                                    :class="item.category_model.icon"
                                                    class="text-body-secondary small"
                                                    aria-hidden="true"
                                                ></i>
                                                <span>{{ item.category?.name || item.category_label || 'Uncategorized' }}</span>
                                            </span>
                                        </td>

                                        <!-- Priority Badge -->
                                        <td>
                                            <span
                                                class="px-2 py-1 rounded-pill small fw-semibold border d-inline-flex align-items-center gap-1"
                                                :class="getPriorityBadge(item.priority).class"
                                            >
                                                {{ getPriorityBadge(item.priority).label }}
                                            </span>
                                        </td>

                                        <!-- Estimated Cost / Actual Cost & Saved Progress -->
                                        <td>
                                            <div class="text-end ms-auto" style="min-width: 140px;">
                                                <!-- Completed (Done = 3) -->
                                                <template v-if="Number(item.status) === 3">
                                                    <div class="fw-semibold font-monospace tabular-nums text-success">
                                                        {{ formatPeso(item.actual_cost ?? item.estimated_cost ?? 0) }}
                                                    </div>
                                                    <div class="small text-body-secondary font-monospace tabular-nums">
                                                        Est. {{ formatPeso(item.estimated_cost ?? 0) }}
                                                    </div>
                                                    <div class="mt-1">
                                                        <span
                                                            class="badge rounded-pill px-2 py-0"
                                                            style="font-size: 0.68rem;"
                                                            :class="getBudgetVarianceSummary(item.estimated_cost ?? 0, item.actual_cost ?? item.estimated_cost ?? 0).badgeClass"
                                                        >
                                                            {{ getBudgetVarianceSummary(item.estimated_cost ?? 0, item.actual_cost ?? item.estimated_cost ?? 0).itemLabel }}
                                                        </span>
                                                    </div>
                                                </template>

                                                <!-- Active (Saving / Ready) -->
                                                <template v-else>
                                                    <div class="fw-semibold font-monospace tabular-nums text-dark">
                                                        {{ formatPeso(item.estimated_cost ?? 0) }}
                                                    </div>
                                                    <div class="small text-body-secondary font-monospace tabular-nums mt-1">
                                                        Saved {{ formatPeso(item.saved_amount ?? 0) }} ({{ getProgressPercent(item) }}%)
                                                    </div>
                                                    <div class="progress mt-1" style="height: 4px;" aria-hidden="true">
                                                        <div
                                                            class="progress-bar"
                                                            :class="getProgressPercent(item) >= 100 ? 'bg-success' : 'bg-primary'"
                                                            role="progressbar"
                                                            :style="{ width: getProgressPercent(item) + '%' }"
                                                        ></div>
                                                    </div>
                                                    <div v-if="(item.savings || []).length" class="mt-1">
                                                        <button
                                                            type="button"
                                                            class="btn btn-link btn-sm p-0 text-decoration-none small text-primary"
                                                            @click="openSavingsModal(item)"
                                                        >
                                                            <i class="fa-solid fa-clock-rotate-left me-1" aria-hidden="true"></i>
                                                            {{ item.savings.length }} {{ item.savings.length === 1 ? 'entry' : 'entries' }}
                                                        </button>
                                                    </div>
                                                </template>
                                            </div>
                                        </td>

                                        <!-- Single Target Date or Travel Date Range -->
                                        <td class="small text-dark">
                                            <div>{{ item.formatted_date_range || '—' }}</div>
                                            <div v-if="Number(item.status) === 3 && item.completed_at" class="text-body-secondary">
                                                Done {{ formatShortDate(item.completed_at) }}
                                            </div>
                                        </td>

                                        <!-- Status Badge -->
                                        <td>
                                            <span
                                                class="px-2 py-1 rounded-pill small fw-semibold border d-inline-flex align-items-center gap-1"
                                                :class="getStatusBadge(item.status).class"
                                            >
                                                <i :class="getStatusBadge(item.status).icon" style="font-size: 0.72rem;" aria-hidden="true"></i>
                                                <span>{{ getStatusBadge(item.status).label }}</span>
                                            </span>
                                        </td>

                                        <!-- Subtle Row Actions + Accessible Touch Targets -->
                                        <td>
                                            <div class="d-flex align-items-center justify-content-end gap-1">
                                                <BButton
                                                    v-if="Number(item.status) !== 3"
                                                    size="sm"
                                                    variant="light"
                                                    class="btn-icon rounded-circle bg-primary-subtle border-primary-subtle text-primary px-2 py-1 wishlist-row-btn"
                                                    @click="openSavingsModal(item)"
                                                    :title="`Add savings for ${item.item}`"
                                                    :aria-label="`Add savings and view history for ${item.item}`"
                                                >
                                                    <i class="fa-solid fa-coins small" aria-hidden="true"></i>
                                                </BButton>
                                                <BButton
                                                    v-else-if="(item.savings || []).length"
                                                    size="sm"
                                                    variant="light"
                                                    class="btn-icon rounded-circle bg-secondary-subtle border-secondary-subtle text-secondary-emphasis px-2 py-1 wishlist-row-btn"
                                                    @click="openSavingsModal(item)"
                                                    :title="`View savings history for ${item.item}`"
                                                    :aria-label="`View savings history for ${item.item}`"
                                                >
                                                    <i class="fa-solid fa-clock-rotate-left small" aria-hidden="true"></i>
                                                </BButton>
                                                <BButton
                                                    size="sm"
                                                    variant="light"
                                                    class="btn-icon rounded-circle bg-warning-subtle border-warning-subtle text-warning-emphasis px-2 py-1 wishlist-row-btn"
                                                    @click="edit(item.id)"
                                                    :title="`Edit ${item.item}`"
                                                    :aria-label="`Edit ${item.item}`"
                                                >
                                                    <i class="fa-solid fa-pen-to-square small" aria-hidden="true"></i>
                                                </BButton>
                                                <button
                                                    v-if="Number(item.status) !== 3"
                                                    type="button"
                                                    class="btn btn-sm btn-success rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1 wishlist-row-pill"
                                                    @click="markAsCompleted(item)"
                                                    :title="Number(item.type) === 2 ? `Complete trip: ${item.item}` : `Mark as purchased: ${item.item}`"
                                                    :aria-label="`Mark ${item.item} as done`"
                                                >
                                                    <i class="fa-solid fa-check-double fa-xs" aria-hidden="true"></i>
                                                    <span class="small fw-semibold">Done</span>
                                                </button>
                                                <BButton
                                                    size="sm"
                                                    variant="danger"
                                                    class="btn-icon rounded-circle bg-danger-subtle border-danger-subtle text-danger-emphasis px-2 py-1 wishlist-row-btn"
                                                    @click="remove(item)"
                                                    :title="`Delete ${item.item}`"
                                                    :aria-label="`Delete ${item.item}`"
                                                >
                                                    <i class="fa-solid fa-trash small" aria-hidden="true"></i>
                                                </BButton>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Page Content End -->

    <!-- Wishlist Offcanvas -->
    <div class="offcanvas offcanvas-end border-0 shadow" tabindex="-1" id="wishlistCanvas" aria-labelledby="wishlistCanvasLabel" style="width: 550px; max-width: 100vw;">
        <div class="offcanvas-header border-bottom py-3 px-4 flex-shrink-0">
            <h5 class="offcanvas-title fw-bolder d-flex align-items-center mb-0" id="wishlistCanvasLabel">
                <i class="fa-solid fa-heart text-primary me-3 fs-4" aria-hidden="true"></i>
                <span class="text-dark">{{ form.id ? 'Edit' : 'Add New' }} Wishlist Item</span>
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <form @submit.prevent="submitForm" novalidate class="d-flex flex-column h-100 mb-0 overflow-hidden">
            <div class="offcanvas-body p-4 flex-grow-1" style="overflow-y: auto; min-height: 0;">
                <div
                    v-if="formAlertError"
                    class="alert alert-danger d-flex align-items-start gap-2 py-2 px-3 rounded-3 small mb-3"
                    role="alert"
                >
                    <i class="fa-solid fa-circle-exclamation mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <div>{{ formAlertError }}</div>
                </div>

                <!-- Type Switcher (Purchase / Travel) -->
                <div class="mb-4">
                    <span class="form-label small text-uppercase fw-bold text-body-secondary d-block mb-2">Goal Type</span>
                    <div class="btn-group w-100 rounded-pill overflow-hidden border p-1 bg-light" role="group" aria-label="Wishlist Type">
                        <input type="radio" class="btn-check" name="type" id="type_purchase" :value="1" v-model="form.type" @change="onTypeChange(1)" required>
                        <label
                            class="btn border-0 py-2 small fw-semibold d-flex align-items-center justify-content-center rounded-pill"
                            :class="Number(form.type) === 1 ? 'bg-primary-subtle text-primary border border-primary-subtle shadow-sm' : 'bg-transparent text-body-secondary'"
                            for="type_purchase"
                        >
                            <i class="fa-solid fa-bag-shopping me-2" aria-hidden="true"></i>Purchase
                        </label>

                        <input type="radio" class="btn-check" name="type" id="type_travel" :value="2" v-model="form.type" @change="onTypeChange(2)">
                        <label
                            class="btn border-0 py-2 small fw-semibold d-flex align-items-center justify-content-center rounded-pill"
                            :class="Number(form.type) === 2 ? 'bg-info-subtle text-info-emphasis border border-info-subtle shadow-sm' : 'bg-transparent text-body-secondary'"
                            for="type_travel"
                        >
                            <i class="fa-solid fa-plane me-2" aria-hidden="true"></i>Travel
                        </label>
                    </div>
                </div>

                <!-- Item / Destination Input -->
                <div class="mb-4">
                    <label for="item_name" class="form-label small fw-semibold text-dark mb-1">
                        {{ Number(form.type) === 2 ? 'Destination / Trip Name' : 'Item Name' }} <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        class="form-control"
                        :class="{ 'is-invalid': formErrors.item }"
                        id="item_name"
                        :placeholder="Number(form.type) === 2 ? 'e.g. Iloilo & Kalibo Trip' : 'e.g. Noise-Cancelling Headphones'"
                        v-model="form.item"
                        :aria-invalid="Boolean(formErrors.item)"
                        aria-describedby="item_name_error"
                        @input="clearFieldError('item')"
                        required
                    >
                    <div id="item_name_error" v-if="formErrors.item" class="invalid-feedback d-block">
                        {{ formErrors.item }}
                    </div>
                </div>

                <!-- Group Selector (Optional Bundling) -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="wishlist_group_id" class="form-label small fw-semibold text-dark mb-0">
                            Group <span class="text-body-secondary fw-normal">(Optional)</span>
                        </label>
                        <button
                            type="button"
                            class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                            @click="showNewGroupInput = !showNewGroupInput"
                        >
                            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>{{ showNewGroupInput ? 'Cancel New Group' : 'New Group' }}
                        </button>
                    </div>

                    <div v-if="!showNewGroupInput">
                        <select
                            class="form-select"
                            :class="{ 'is-invalid': formErrors.wishlist_group_id }"
                            id="wishlist_group_id"
                            v-model="form.wishlist_group_id"
                            @change="clearFieldError('wishlist_group_id')"
                        >
                            <option :value="null">No Group (Standalone Item)</option>
                            <option v-for="group in selectableWishlistGroups" :key="group.id" :value="group.id">
                                {{ group.name }}{{ group.is_active === false || Number(group.is_active ?? 1) === 0 ? ' (Disabled)' : '' }}
                            </option>
                        </select>
                        <div v-if="formErrors.wishlist_group_id" class="invalid-feedback d-block">
                            {{ formErrors.wishlist_group_id }}
                        </div>
                    </div>

                    <!-- Inline New Group Input -->
                    <div v-else class="d-flex flex-column gap-2 p-3 rounded-3 bg-light-subtle border border-secondary-subtle">
                        <div class="d-flex gap-2 align-items-center">
                            <input
                                type="text"
                                class="form-control form-control-sm"
                                placeholder="e.g. Family Gifts"
                                aria-label="New group name"
                                v-model="newGroupName"
                                @keydown.enter.prevent="createQuickGroup"
                            >
                            <button
                                type="button"
                                class="btn btn-sm btn-primary rounded-pill px-3 flex-shrink-0"
                                @click="createQuickGroup"
                                :disabled="!newGroupName.trim() || isCreatingGroup"
                            >
                                Save
                            </button>
                        </div>
                        <select
                            class="form-select form-select-sm text-dark"
                            v-model="newGroupBudgetId"
                            aria-label="Tag budget source (optional)"
                        >
                            <option :value="null">No Budget Source (Optional)</option>
                            <option v-for="b in availableBudgets" :key="b.id" :value="b.id">
                                Tag to Budget: {{ b.budget_name }}
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Category & Priority Row -->
                <div class="row g-3 mb-4">
                    <div class="col-7">
                        <label for="category_id" class="form-label small fw-semibold text-dark mb-1">
                            Category <span class="text-danger">*</span>
                        </label>
                        <select
                            class="form-select"
                            :class="{ 'is-invalid': formErrors.category }"
                            id="category_id"
                            v-model="form.category"
                            :aria-invalid="Boolean(formErrors.category)"
                            @change="clearFieldError('category')"
                            required
                        >
                            <option value="" disabled>Select Category</option>
                            <option v-for="cat in wishlistCategories" :key="cat.id" :value="cat.id">
                                {{ cat.name }}
                            </option>
                        </select>
                        <div v-if="formErrors.category" class="invalid-feedback d-block">
                            {{ formErrors.category }}
                        </div>
                    </div>

                    <div class="col-5">
                        <label for="priority" class="form-label small fw-semibold text-dark mb-1">
                            Priority <span class="text-danger">*</span>
                        </label>
                        <select
                            class="form-select"
                            id="priority"
                            v-model="form.priority"
                            required
                        >
                            <option :value="1">High</option>
                            <option :value="2">Medium</option>
                            <option :value="3">Low</option>
                        </select>
                    </div>
                </div>

                <!-- Estimated Cost & Initial Saved Amount Row (Saved Amount hidden when editing) -->
                <div class="row g-3 mb-4">
                    <div :class="form.id ? 'col-12' : 'col-6'">
                        <label for="estimated_cost" class="form-label small fw-semibold text-dark mb-1">
                            Estimated Cost (₱) <span class="text-danger">*</span>
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            class="form-control font-monospace tabular-nums"
                            :class="{ 'is-invalid': formErrors.estimated_cost }"
                            id="estimated_cost"
                            placeholder="0.00"
                            v-model="form.estimated_cost"
                            :aria-invalid="Boolean(formErrors.estimated_cost)"
                            @input="clearFieldError('estimated_cost')"
                            required
                        >
                        <div v-if="formErrors.estimated_cost" class="invalid-feedback d-block">
                            {{ formErrors.estimated_cost }}
                        </div>
                    </div>

                    <div class="col-6" v-if="!form.id">
                        <label for="saved_amount" class="form-label small fw-semibold text-dark mb-1">
                            Initial Saved (₱)
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            class="form-control font-monospace tabular-nums"
                            :class="{ 'is-invalid': formErrors.saved_amount }"
                            id="saved_amount"
                            placeholder="0.00"
                            v-model="form.saved_amount"
                            @input="clearFieldError('saved_amount')"
                        >
                        <div v-if="formErrors.saved_amount" class="invalid-feedback d-block">
                            {{ formErrors.saved_amount }}
                        </div>
                    </div>
                </div>

                <!-- Target Date / Trip Date Range -->
                <div class="row g-3 mb-4">
                    <div :class="Number(form.type) === 2 ? 'col-6' : 'col-12'">
                        <label for="target_date" class="form-label small fw-semibold text-dark mb-1">
                            {{ Number(form.type) === 2 ? 'Trip Start Date' : 'Target Date (Optional)' }}
                        </label>
                        <input
                            type="date"
                            class="form-control"
                            id="target_date"
                            v-model="form.target_date"
                            @change="clearFieldError('end_date')"
                        >
                    </div>

                    <div class="col-6" v-if="Number(form.type) === 2">
                        <label for="end_date" class="form-label small fw-semibold text-dark mb-1">Trip End Date</label>
                        <input
                            type="date"
                            class="form-control"
                            :class="{ 'is-invalid': formErrors.end_date }"
                            id="end_date"
                            v-model="form.end_date"
                            @change="clearFieldError('end_date')"
                        >
                        <div v-if="formErrors.end_date" class="invalid-feedback d-block">
                            {{ formErrors.end_date }}
                        </div>
                    </div>
                </div>

                <!-- Status Switcher (Saving / Ready / Completed) -->
                <div class="mb-4">
                    <span class="form-label small fw-semibold text-dark d-block mb-2">Status</span>
                    <div class="btn-group w-100 rounded-pill overflow-hidden border p-1 bg-light" role="group" aria-label="Wishlist Status">
                        <input type="radio" class="btn-check" name="status" id="status_saving" :value="1" v-model="form.status" required>
                        <label
                            class="btn border-0 py-2 small fw-semibold d-flex align-items-center justify-content-center rounded-pill"
                            :class="Number(form.status) === 1 ? 'bg-primary-subtle text-primary border border-primary-subtle shadow-sm' : 'bg-transparent text-body-secondary'"
                            for="status_saving"
                        >
                            <i class="fa-solid fa-piggy-bank me-2" aria-hidden="true"></i>Saving
                        </label>

                        <input type="radio" class="btn-check" name="status" id="status_ready" :value="2" v-model="form.status">
                        <label
                            class="btn border-0 py-2 small fw-semibold d-flex align-items-center justify-content-center rounded-pill"
                            :class="Number(form.status) === 2 ? 'bg-info-subtle text-info-emphasis border border-info-subtle shadow-sm' : 'bg-transparent text-body-secondary'"
                            for="status_ready"
                        >
                            <i class="fa-solid fa-circle-check me-2" aria-hidden="true"></i>Ready
                        </label>

                        <input type="radio" class="btn-check" name="status" id="status_completed" :value="3" v-model="form.status">
                        <label
                            class="btn border-0 py-2 small fw-semibold d-flex align-items-center justify-content-center rounded-pill"
                            :class="Number(form.status) === 3 ? 'bg-success-subtle text-success-emphasis border border-success-subtle shadow-sm' : 'bg-transparent text-body-secondary'"
                            for="status_completed"
                        >
                            <i class="fa-solid fa-check-double me-2" aria-hidden="true"></i>Done
                        </label>
                    </div>
                </div>

                <!-- Actual Cost & Completed Date (Shown only when Status = Done) -->
                <div class="row g-3 mb-4" v-if="Number(form.status) === 3">
                    <div class="col-6">
                        <label for="actual_cost" class="form-label small fw-semibold text-dark mb-1">
                            Actual Cost (₱) <span class="text-danger">*</span>
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            class="form-control font-monospace tabular-nums"
                            :class="{ 'is-invalid': formErrors.actual_cost }"
                            id="actual_cost"
                            placeholder="0.00"
                            v-model="form.actual_cost"
                            @input="clearFieldError('actual_cost')"
                            required
                        >
                        <div v-if="formErrors.actual_cost" class="invalid-feedback d-block">
                            {{ formErrors.actual_cost }}
                        </div>
                    </div>

                    <div class="col-6">
                        <label for="completed_at" class="form-label small fw-semibold text-dark mb-1">Completed Date</label>
                        <input
                            type="date"
                            class="form-control"
                            id="completed_at"
                            v-model="form.completed_at"
                        >
                    </div>
                </div>

                <!-- Notes Input -->
                <div class="mb-3">
                    <label for="notes" class="form-label small fw-semibold text-dark mb-1">
                        Notes / Link / Breakdown <span class="text-body-secondary fw-normal">(Optional)</span>
                    </label>
                    <textarea
                        class="form-control"
                        id="notes"
                        rows="3"
                        placeholder="Optional details, links, or budget breakdown..."
                        v-model="form.notes"
                    ></textarea>
                </div>
            </div>

            <!-- Fixed Sticky Footer with Submit Guard -->
            <div class="offcanvas-footer p-3 border-top bg-light d-flex flex-wrap align-items-center justify-content-between gap-2 flex-shrink-0 mt-auto">
                <span v-if="submitBlockedReason" id="wishlistSubmitHint" class="small text-body-secondary">
                    <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>{{ submitBlockedReason }}
                </span>
                <span v-else></span>

                <div class="d-flex align-items-center gap-2 ms-auto">
                    <button
                        type="button"
                        class="btn btn-outline-secondary rounded-pill px-4 fw-semibold"
                        data-bs-dismiss="offcanvas"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="btn btn-primary rounded-pill px-4 fw-bold"
                        :disabled="isSubmitting || Boolean(submitBlockedReason)"
                        :aria-describedby="submitBlockedReason ? 'wishlistSubmitHint' : null"
                    >
                        <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        <i v-else class="fa-solid fa-check me-1" aria-hidden="true"></i>
                        {{ form.id ? 'Update' : 'Add to' }} Wishlist
                    </button>
                </div>
            </div>
        </form>
    </div>
    <!-- Wishlist Offcanvas End -->

    <!-- Complete Wishlist Modal -->
    <div class="modal fade" id="completeWishlistModal" tabindex="-1" aria-labelledby="completeWishlistModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
                <div class="modal-header border-bottom bg-success-subtle bg-opacity-50 py-3 px-4">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0 text-success-emphasis" id="completeWishlistModalLabel">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span>{{ Number(completeForm.type) === 2 ? 'Complete Trip Goal' : 'Mark as Purchased' }}</span>
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form @submit.prevent="submitComplete" novalidate>
                    <div class="modal-body p-4">
                        <div class="p-3 rounded-3 bg-light border border-secondary-subtle mb-4">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span
                                    class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                    :class="Number(completeForm.type) === 2 ? 'bg-info-subtle text-info-emphasis' : 'bg-primary-subtle text-primary'"
                                    style="width: 28px; height: 28px;"
                                >
                                    <i :class="Number(completeForm.type) === 2 ? 'fa-solid fa-plane fa-xs' : 'fa-solid fa-bag-shopping fa-xs'" aria-hidden="true"></i>
                                </span>
                                <div class="fw-bold text-dark">{{ completeForm.item }}</div>
                            </div>
                            <div class="d-flex justify-content-between small text-body-secondary font-monospace tabular-nums">
                                <span>Estimated: <strong class="text-dark">{{ formatPeso(completeForm.estimated_cost) }}</strong></span>
                                <span>Saved: <strong class="text-success">{{ formatPeso(completeForm.saved_amount) }}</strong></span>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label for="complete_actual_cost" class="form-label small fw-semibold text-dark">Actual Cost (₱) <span class="text-danger">*</span></label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="form-control font-monospace tabular-nums"
                                    :class="{ 'is-invalid': Boolean(completeBlockedReason) }"
                                    id="complete_actual_cost"
                                    v-model="completeForm.actual_cost"
                                    required
                                >
                                <div v-if="completeBlockedReason" class="invalid-feedback d-block">
                                    {{ completeBlockedReason }}
                                </div>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="complete_date" class="form-label small fw-semibold text-dark">Completed Date</label>
                                <input
                                    type="date"
                                    class="form-control"
                                    id="complete_date"
                                    v-model="completeForm.completed_at"
                                    required
                                >
                            </div>
                        </div>

                        <div v-if="completeVariance !== null" class="mt-3 small">
                            <span
                                class="badge rounded-pill px-2 py-1"
                                :class="completeVariance > 0
                                    ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'
                                    : (completeVariance < 0 ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle')"
                            >
                                <template v-if="completeVariance < 0">
                                    {{ formatPeso(Math.abs(completeVariance)) }} under estimated budget
                                </template>
                                <template v-else-if="completeVariance > 0">
                                    {{ formatPeso(completeVariance) }} over estimated budget
                                </template>
                                <template v-else>
                                    Matched estimated budget
                                </template>
                            </span>
                        </div>

                        <div v-if="Number(completeForm.actual_cost) > 0" class="mt-3 p-3 rounded-3 bg-light-subtle border border-secondary-subtle">
                            <div class="small fw-semibold text-dark mb-2 d-flex align-items-center gap-1">
                                <i class="fa-solid fa-receipt text-danger small" aria-hidden="true"></i>
                                <span>Expense Transaction Details</span>
                            </div>
                            <div class="row g-2">
                                <div class="col-12 col-sm-6">
                                    <label for="complete_category_id" class="form-label small text-body-secondary mb-1">Expense Category</label>
                                    <select
                                        id="complete_category_id"
                                        class="form-select form-select-sm"
                                        v-model="completeForm.category_id"
                                    >
                                        <option :value="null">Uncategorized</option>
                                        <option v-for="cat in budgetCategories" :key="cat.id" :value="cat.id">
                                            {{ cat.name }}
                                        </option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label for="complete_budget_id" class="form-label small text-body-secondary mb-1">Budget Source (Optional)</label>
                                    <select
                                        id="complete_budget_id"
                                        class="form-select form-select-sm"
                                        v-model="completeForm.budget_id"
                                    >
                                        <option :value="null">Unallocated</option>
                                        <option v-for="b in availableBudgets" :key="b.id" :value="b.id">
                                            {{ b.budget_name }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-text small text-body-secondary mt-2 mb-0">
                                Automatically records a <strong class="font-monospace">{{ formatPeso(completeForm.actual_cost) }}</strong> expense in Transactions.
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top bg-light px-4 py-3">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="btn btn-success rounded-pill px-4 fw-semibold"
                            :disabled="isCompleting || Boolean(completeBlockedReason)"
                        >
                            <span v-if="isCompleting" class="spinner-border spinner-border-sm me-1" role="status"></span>
                            <i v-else class="fa-solid fa-check-double me-1" aria-hidden="true"></i>
                            {{ Number(completeForm.type) === 2 ? 'Complete Trip' : 'Confirm Purchase' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Complete Wishlist Modal End -->

    <!-- Savings & History Modal -->
    <div class="modal fade" id="savingsHistoryModal" tabindex="-1" aria-labelledby="savingsHistoryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
                <div class="modal-header border-bottom bg-primary-subtle bg-opacity-50 py-3 px-4">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0 text-primary-emphasis" id="savingsHistoryModalLabel">
                        <i class="fa-solid fa-coins" aria-hidden="true"></i>
                        <span>{{ Number(savingsTarget?.status) === 3 ? 'Savings History' : 'Add Savings & History' }}</span>
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4" v-if="savingsTarget">
                    <!-- Goal Summary -->
                    <div class="p-3 rounded-3 bg-light border border-secondary-subtle mb-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="fw-bold text-dark">{{ savingsTarget.item }}</div>
                            <span
                                class="px-2 py-0 rounded-pill small fw-semibold border"
                                :class="getStatusBadge(savingsTarget.status).class"
                            >
                                {{ getStatusBadge(savingsTarget.status).label }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between small text-body-secondary font-monospace tabular-nums mb-2">
                            <span>Saved: <strong class="text-success">{{ formatPeso(savingsTarget.saved_amount || 0) }}</strong></span>
                            <span>Remaining: <strong class="text-dark">{{ formatPeso(savingsTargetRemaining) }}</strong></span>
                        </div>
                        <div class="progress" style="height: 6px;" aria-hidden="true">
                            <div
                                class="progress-bar"
                                :class="getProgressPercent(savingsTarget) >= 100 ? 'bg-success' : 'bg-primary'"
                                role="progressbar"
                                :style="{ width: getProgressPercent(savingsTarget) + '%' }"
                            ></div>
                        </div>
                    </div>

                    <!-- Add Savings Form (Active goals only) -->
                    <form v-if="Number(savingsTarget.status) !== 3" @submit.prevent="submitSavingsDeposit" class="mb-4 pb-3 border-bottom" novalidate>
                        <div class="row g-2">
                            <div class="col-12 col-sm-5">
                                <label for="savings_deposit_amount" class="form-label small fw-semibold text-dark mb-1">Amount (₱) <span class="text-danger">*</span></label>
                                <input
                                    id="savings_deposit_amount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    class="form-control font-monospace tabular-nums"
                                    :class="{ 'is-invalid': savingsForm.amount !== '' && Boolean(savingsBlockedReason) }"
                                    v-model="savingsForm.amount"
                                    placeholder="0.00"
                                    required
                                />
                            </div>
                            <div class="col-12 col-sm-7">
                                <label for="savings_deposit_remarks" class="form-label small fw-semibold text-dark mb-1">Remarks (Optional)</label>
                                <input
                                    id="savings_deposit_remarks"
                                    type="text"
                                    maxlength="500"
                                    class="form-control"
                                    v-model="savingsForm.remarks"
                                    placeholder="e.g. Payday, bonus, allowance..."
                                />
                            </div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <span v-if="savingsBlockedReason" class="small text-body-secondary">
                                <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>{{ savingsBlockedReason }}
                            </span>
                            <span v-else></span>

                            <button
                                type="submit"
                                class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold ms-auto"
                                :disabled="isSavingDeposit || Boolean(savingsBlockedReason)"
                            >
                                <span v-if="isSavingDeposit" class="spinner-border spinner-border-sm me-1" role="status"></span>
                                <i v-else class="fa-solid fa-plus me-1" aria-hidden="true"></i>
                                Add Savings
                            </button>
                        </div>
                    </form>

                    <!-- Savings History Timeline -->
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-uppercase fw-bold text-body-secondary">
                                <i class="fa-solid fa-clock-rotate-left me-1" aria-hidden="true"></i>History
                            </span>
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis tabular-nums">
                                {{ savingsHistoryList.length }} {{ savingsHistoryList.length === 1 ? 'entry' : 'entries' }}
                            </span>
                        </div>

                        <div v-if="isLoadingSavingsHistory" class="placeholder-glow border rounded-3 p-3 d-flex flex-column gap-2" aria-busy="true">
                            <span class="placeholder col-6 bg-secondary-subtle rounded"></span>
                            <span class="placeholder col-8 bg-secondary-subtle rounded"></span>
                        </div>

                        <div v-else-if="!savingsHistoryList.length" class="text-center py-3 border rounded-3 bg-light-subtle text-body-secondary small">
                            No savings history recorded yet.
                        </div>

                        <div v-else class="list-group list-group-flush border rounded-3 overflow-auto" style="max-height: 240px;">
                            <div
                                v-for="entry in savingsHistoryList"
                                :key="entry.id"
                                class="list-group-item px-3 py-2 d-flex justify-content-between align-items-start gap-2"
                            >
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold font-monospace tabular-nums text-success">
                                            +{{ formatPeso(entry.amount) }}
                                        </span>
                                        <span class="small text-body-secondary">
                                            {{ entry.formatted_created_at || formatShortDate(entry.created_at) }}
                                        </span>
                                    </div>
                                    <div class="small mt-1" :class="entry.remarks ? 'text-dark' : 'text-body-secondary fst-italic'">
                                        {{ entry.remarks || 'No remarks' }}
                                    </div>
                                </div>

                                <button
                                    v-if="Number(savingsTarget.status) !== 3"
                                    type="button"
                                    class="btn btn-sm btn-link text-danger p-1 flex-shrink-0"
                                    title="Remove savings entry"
                                    aria-label="Remove savings entry"
                                    :disabled="isSavingDeposit"
                                    @click="deleteSavingEntry(entry)"
                                >
                                    <i class="fa-solid fa-trash-can small" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top bg-light px-4 py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Savings & History Modal End -->

    <!-- Tag Group Budget Source Modal -->
    <div class="modal fade" id="groupBudgetModal" tabindex="-1" aria-labelledby="groupBudgetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
                <div class="modal-header border-bottom bg-primary-subtle bg-opacity-50 py-3 px-4">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0 text-primary-emphasis" id="groupBudgetModalLabel">
                        <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                        <span>Tag Group to Budget Source</span>
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form @submit.prevent="submitGroupBudget">
                    <div class="modal-body p-4" v-if="groupBudgetTarget">
                        <div class="p-3 rounded-3 bg-light border border-secondary-subtle mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark">{{ groupBudgetTarget.title }}</span>
                                <span class="fw-bold font-monospace tabular-nums text-primary">{{ formatPeso(groupBudgetTarget.targetTotal) }}</span>
                            </div>
                            <div class="small text-body-secondary">
                                {{ groupBudgetTarget.items.length }} {{ groupBudgetTarget.items.length === 1 ? 'item' : 'items' }} · Automatically syncs to Budget Items
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="group_budget_select" class="form-label small fw-semibold text-dark mb-1">Budget Source</label>
                            <select
                                id="group_budget_select"
                                class="form-select"
                                v-model="groupBudgetForm.budget_id"
                            >
                                <option :value="null">None (Not tagged to a budget)</option>
                                <option v-for="b in availableBudgets" :key="b.id" :value="b.id">
                                    {{ b.budget_name }}
                                </option>
                            </select>
                            <div v-if="!availableBudgets.length" class="form-text small text-warning-emphasis">
                                No active budgets available. Create or activate a budget in Budgets first.
                            </div>
                        </div>

                        <div class="mb-3" v-if="groupBudgetForm.budget_id">
                            <label for="group_budget_category_select" class="form-label small fw-semibold text-dark mb-1">Budget Item Category</label>
                            <select
                                id="group_budget_category_select"
                                class="form-select"
                                v-model="groupBudgetForm.category_id"
                                required
                            >
                                <option :value="null" disabled>Select category</option>
                                <option v-for="cat in budgetCategories" :key="cat.id" :value="cat.id">
                                    {{ cat.name }}
                                </option>
                            </select>
                            <div class="form-text small text-body-secondary">
                                Used when adding <strong>{{ groupBudgetTarget.title }}</strong> under Budget Items.
                            </div>
                        </div>

                        <!-- Auto-generated Description Preview -->
                        <div v-if="groupBudgetForm.budget_id" class="p-3 rounded-3 border bg-light-subtle small">
                            <div class="fw-semibold text-dark mb-1">
                                <i class="fa-solid fa-list-ul me-1" aria-hidden="true"></i>Budget Item Description Preview:
                            </div>
                            <ul v-if="groupBudgetTarget.items.length" class="mb-0 ps-3 text-dark">
                                <li v-for="item in groupBudgetTarget.items" :key="item.id">
                                    {{ item.item }} (<span class="font-monospace tabular-nums">{{ formatPeso(Number(item.status) === 3 ? (item.actual_cost ?? item.estimated_cost ?? 0) : (item.estimated_cost ?? 0)) }}</span>)
                                </li>
                            </ul>
                            <div v-else class="text-body-secondary fst-italic">No wishlist items in this group yet.</div>
                        </div>

                        <div v-if="groupBudgetTarget.budgetId" class="mt-3 text-end">
                            <button
                                type="button"
                                class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                @click="goToBudgetItems(groupBudgetTarget.budgetId)"
                            >
                                View in Budget Items <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="modal-footer border-top bg-light px-4 py-3 d-flex justify-content-between">
                        <button
                            v-if="groupBudgetTarget?.budgetId"
                            type="button"
                            class="btn btn-outline-danger btn-sm rounded-pill px-3"
                            :disabled="isSavingGroupBudget"
                            @click="removeGroupBudgetTag"
                        >
                            <i class="fa-solid fa-link-slash me-1" aria-hidden="true"></i>Untag
                        </button>
                        <div v-else></div>

                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold"
                                :disabled="isSavingGroupBudget || (Boolean(groupBudgetForm.budget_id) && !groupBudgetForm.category_id)"
                            >
                                <span v-if="isSavingGroupBudget" class="spinner-border spinner-border-sm me-1" role="status"></span>
                                <i v-else class="fa-solid fa-check me-1" aria-hidden="true"></i>
                                Save &amp; Sync
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Tag Group Budget Source Modal End -->
</template>

<script>
export default {
    data() {
        return {
            isTableLoading: true,
            loadError: '',
            isEditing: false,
            isSubmitting: false,
            isCompleting: false,
            isSavingDeposit: false,
            isLoadingSavingsHistory: false,
            isCreatingGroup: false,
            isSavingGroupBudget: false,
            showFilters: false,
            wishlists: [],
            wishlistCategories: [],
            wishlistGroups: [],
            availableBudgets: [],
            budgetCategories: [],
            groupExpandedState: {},
            showNewGroupInput: false,
            newGroupName: '',
            newGroupBudgetId: null,
            groupBudgetTarget: null,
            groupBudgetForm: {
                budget_id: null,
                category_id: null,
            },
            filter: '',
            statusFilter: 'all',
            typeFilter: 'all',
            formErrors: {},
            formAlertError: '',
            savingsTarget: null,
            savingsForm: {
                amount: '',
                remarks: '',
            },
            completeForm: {
                id: null,
                type: 1,
                item: '',
                estimated_cost: 0,
                saved_amount: 0,
                actual_cost: '',
                completed_at: '',
                category_id: null,
                budget_id: null,
            },
            form: {
                id: null,
                type: 1,            // 1 = Purchase, 2 = Travel
                item: '',
                category: '',
                priority: 1,        // 1 = High, 2 = Medium, 3 = Low
                estimated_cost: '',
                saved_amount: 0,
                actual_cost: null,
                target_date: '',
                end_date: '',
                status: 1,          // 1 = Saving, 2 = Ready, 3 = Done
                completed_at: '',
                notes: '',
                wishlist_group_id: null,
            },
        };
    },
    watch: {
        'form.status'(newStatus) {
            if (Number(newStatus) === 3) {
                if (this.form.actual_cost === null || this.form.actual_cost === '') {
                    this.form.actual_cost = this.form.estimated_cost;
                }
                if (!this.form.completed_at) {
                    this.form.completed_at = this.getTodayLocalDate();
                }
            } else {
                this.clearFieldError('actual_cost');
            }
        }
    },
    computed: {
        activeFilterCount() {
            let count = 0;
            if (this.statusFilter !== 'all') count += 1;
            if (this.typeFilter !== 'all') count += 1;
            return count;
        },
        hasAnyFilterActive() {
            return Boolean((this.filter || '').trim() || this.activeFilterCount > 0);
        },
        submitBlockedReason() {
            if (!String(this.form.item || '').trim()) {
                return 'Enter an item or destination name to save.';
            }
            if (!this.form.category) {
                return 'Select a category to save.';
            }
            if (this.form.estimated_cost === '' || this.form.estimated_cost === null || Number(this.form.estimated_cost) < 0) {
                return 'Enter a valid estimated cost.';
            }
            if (Number(this.form.status) === 3 && (this.form.actual_cost === '' || this.form.actual_cost === null || Number(this.form.actual_cost) < 0)) {
                return 'Enter a valid actual cost when marked as Done.';
            }
            if (Number(this.form.type) === 2 && this.form.target_date && this.form.end_date && this.form.end_date < this.form.target_date) {
                return 'End date must be on or after start date.';
            }
            return '';
        },
        completeBlockedReason() {
            if (this.completeForm.actual_cost === '' || this.completeForm.actual_cost === null) {
                return 'Please enter the actual cost.';
            }
            if (Number(this.completeForm.actual_cost) < 0 || Number.isNaN(Number(this.completeForm.actual_cost))) {
                return 'Actual cost cannot be negative.';
            }
            return '';
        },
        savingsBlockedReason() {
            if (this.savingsForm.amount === '' || this.savingsForm.amount === null) {
                return 'Enter an amount greater than 0.';
            }
            if (Number(this.savingsForm.amount) <= 0 || Number.isNaN(Number(this.savingsForm.amount))) {
                return 'Amount must be greater than 0.';
            }
            return '';
        },
        savingsTargetRemaining() {
            if (!this.savingsTarget) return 0;
            return Math.max(0, Number(this.savingsTarget.estimated_cost || 0) - Number(this.savingsTarget.saved_amount || 0));
        },
        savingsHistoryList() {
            return Array.isArray(this.savingsTarget?.savings) ? this.savingsTarget.savings : [];
        },
        completeVariance() {
            if (this.completeForm.actual_cost === '' || this.completeForm.actual_cost === null) {
                return null;
            }
            const actual = Number(this.completeForm.actual_cost);
            const est = Number(this.completeForm.estimated_cost || 0);
            if (Number.isNaN(actual)) return null;
            return actual - est;
        },
        dashboardStats() {
            const items = Array.isArray(this.wishlists) ? this.wishlists : [];

            let activeCount = 0;
            let activePurchaseCount = 0;
            let activeTravelCount = 0;
            let readyCount = 0;
            let activeSavedTotal = 0;
            let activeTargetTotal = 0;
            let remainingNeeded = 0;
            let completedCount = 0;
            let completedSpentTotal = 0;
            let completedEstimatedTotal = 0;

            for (const item of items) {
                const status = Number(item.status || 1);
                const type = Number(item.type || 1);
                const est = Number(item.estimated_cost || 0);
                const saved = Number(item.saved_amount || 0);

                if (status === 3) {
                    completedCount += 1;
                    completedSpentTotal += Number(item.actual_cost ?? est);
                    completedEstimatedTotal += est;
                    continue;
                }

                activeCount += 1;
                if (type === 2) {
                    activeTravelCount += 1;
                } else {
                    activePurchaseCount += 1;
                }
                if (status === 2) {
                    readyCount += 1;
                }

                activeSavedTotal += saved;
                activeTargetTotal += est;
                remainingNeeded += Math.max(0, est - saved);
            }

            const savedPercent = activeTargetTotal > 0
                ? Math.min(100, Math.round((activeSavedTotal / activeTargetTotal) * 100))
                : (activeSavedTotal > 0 ? 100 : 0);

            return {
                activeCount,
                activePurchaseCount,
                activeTravelCount,
                readyCount,
                activeSavedTotal,
                activeTargetTotal,
                savedPercent,
                remainingNeeded,
                completedCount,
                completedSpentTotal,
                completedEstimatedTotal,
                completedVariance: this.getBudgetVarianceSummary(completedEstimatedTotal, completedSpentTotal),
            };
        },
        selectableWishlistGroups() {
            const groups = Array.isArray(this.wishlistGroups) ? this.wishlistGroups : [];
            const currentGroupId = this.form?.wishlist_group_id ? Number(this.form.wishlist_group_id) : null;

            return groups.filter((group) => {
                const isActive = group?.is_active !== false && Number(group?.is_active ?? 1) !== 0;
                if (isActive) return true;
                return this.isEditing && currentGroupId && Number(group.id) === currentGroupId;
            });
        },
        groupedSections() {
            const items = Array.isArray(this.wishlists) ? this.wishlists : [];
            const query = (this.filter || '').trim().toLowerCase();

            const filtered = items.filter((item) => {
                const status = Number(item.status || 1);
                const type = Number(item.type || 1);

                if (this.statusFilter === 'active' && status === 3) return false;
                if (this.statusFilter === 'done' && status !== 3) return false;
                if (['1', '2', '3'].includes(String(this.statusFilter)) && status !== Number(this.statusFilter)) {
                    return false;
                }

                if (this.typeFilter !== 'all' && type !== Number(this.typeFilter)) {
                    return false;
                }

                if (!query) return true;

                const name = String(item.item || '').toLowerCase();
                const notes = String(item.notes || '').toLowerCase();
                const groupName = String(item.group?.name || item.group_name || '').toLowerCase();
                const catName = String(item.category?.name || item.category_label || item.category_name || '').toLowerCase();

                return (
                    name.includes(query) ||
                    notes.includes(query) ||
                    groupName.includes(query) ||
                    catName.includes(query)
                );
            });

            const groupBuckets = new Map();

            for (const group of this.wishlistGroups || []) {
                groupBuckets.set(String(group.id), {
                    key: String(group.id),
                    groupId: group.id,
                    title: group.name,
                    isActive: group.is_active !== false && Number(group.is_active ?? 1) !== 0,
                    budgetId: group.budget_id ?? null,
                    categoryId: group.category_id ?? null,
                    budgetItemId: group.budget_item_id ?? null,
                    budget: group.budget || null,
                    items: [],
                    savedTotal: 0,
                    targetTotal: 0,
                    completedCount: 0,
                    completedEstimatedTotal: 0,
                    completedActualTotal: 0,
                });
            }

            const ungrouped = {
                key: 'ungrouped',
                groupId: null,
                title: 'Ungrouped',
                items: [],
                savedTotal: 0,
                targetTotal: 0,
                completedCount: 0,
                completedEstimatedTotal: 0,
                completedActualTotal: 0,
            };

            for (const item of filtered) {
                const isDone = Number(item.status) === 3;
                const est = Number(item.estimated_cost ?? 0);
                const actual = Number(item.actual_cost ?? est);
                const saved = Number(item.saved_amount ?? 0);
                const target = isDone ? actual : est;

                if (!item.wishlist_group_id) {
                    ungrouped.items.push(item);
                    ungrouped.savedTotal += saved;
                    ungrouped.targetTotal += target;
                    if (isDone) {
                        ungrouped.completedCount += 1;
                        ungrouped.completedEstimatedTotal += est;
                        ungrouped.completedActualTotal += actual;
                    }
                    continue;
                }

                const key = String(item.wishlist_group_id);
                if (!groupBuckets.has(key)) {
                    groupBuckets.set(key, {
                        key,
                        groupId: item.wishlist_group_id,
                        title: item.group?.name || item.group_name || 'Group',
                        isActive: item.group ? (item.group.is_active !== false && Number(item.group.is_active ?? 1) !== 0) : true,
                        budgetId: item.group?.budget_id ?? null,
                        categoryId: item.group?.category_id ?? null,
                        budgetItemId: item.group?.budget_item_id ?? null,
                        budget: item.group?.budget || null,
                        items: [],
                        savedTotal: 0,
                        targetTotal: 0,
                        completedCount: 0,
                        completedEstimatedTotal: 0,
                        completedActualTotal: 0,
                    });
                }

                const bucket = groupBuckets.get(key);
                bucket.items.push(item);
                bucket.savedTotal += saved;
                bucket.targetTotal += target;
                if (isDone) {
                    bucket.completedCount += 1;
                    bucket.completedEstimatedTotal += est;
                    bucket.completedActualTotal += actual;
                }
            }

            const finalizeSection = (sec) => {
                const allCompleted = sec.items.length > 0 && sec.items.every((item) => Number(item.status) === 3);
                const percent = sec.targetTotal > 0
                    ? Math.min(100, Math.round((sec.savedTotal / sec.targetTotal) * 100))
                    : (allCompleted ? 100 : 0);

                return {
                    ...sec,
                    percent,
                    allCompleted,
                    isCompleted: allCompleted || percent >= 100,
                    completedVariance: this.getBudgetVarianceSummary(sec.completedEstimatedTotal, sec.completedActualTotal),
                };
            };

            const sections = Array.from(groupBuckets.values())
                .filter((sec) => sec.items.length > 0)
                .map(finalizeSection);

            if (ungrouped.items.length > 0) {
                sections.push(finalizeSection(ungrouped));
            }

            return sections;
        },
    },
    methods: {
        async fetchWishlists() {
            this.isTableLoading = true;
            this.loadError = '';
            try {
                const response = await axios.get('/api/wishlists');
                this.wishlists = Array.isArray(response.data) ? response.data : [];
            } catch (error) {
                console.error('Failed to fetch wishlists:', error);
                this.loadError = error.response?.data?.message || 'Unable to connect to the server. Please try again.';
            } finally {
                this.isTableLoading = false;
            }
        },
        async fetchWishlistCategories(type = 1) {
            this.wishlistCategories = await this.fetchRecords({
                url: `/wishlist-categories/${type}`
            });
        },
        async fetchWishlistGroups() {
            this.wishlistGroups = await this.fetchRecords({
                url: '/api/wishlist-groups'
            });
        },
        async fetchAvailableBudgets() {
            const budgets = await this.fetchRecords({
                url: '/budgets/active'
            });
            this.availableBudgets = Array.isArray(budgets) ? budgets : [];
        },
        async fetchBudgetCategories() {
            const allCats = await this.fetchRecords({
                url: '/api/categories'
            });
            const list = Array.isArray(allCats) ? allCats : [];
            const expenses = list.filter((c) => Number(c.type) === 2);
            this.budgetCategories = expenses.length ? expenses : list;
        },
        toggleStatusCardFilter(targetFilter) {
            this.statusFilter = this.statusFilter === targetFilter ? 'all' : targetFilter;
        },
        resetFilters() {
            this.filter = '';
            this.statusFilter = 'all';
            this.typeFilter = 'all';
        },
        clearFieldError(field) {
            if (this.formErrors[field]) {
                const next = { ...this.formErrors };
                delete next[field];
                this.formErrors = next;
            }
            if (Object.keys(this.formErrors).length === 0) {
                this.formAlertError = '';
            }
        },
        async add() {
            this.formErrors = {};
            this.formAlertError = '';
            this.form = {
                id: null,
                type: 1,
                item: '',
                category: '',
                priority: 1,
                estimated_cost: '',
                saved_amount: 0,
                actual_cost: null,
                target_date: '',
                end_date: '',
                status: 1,
                completed_at: '',
                notes: '',
                wishlist_group_id: null,
            };
            this.showNewGroupInput = false;
            this.newGroupName = '';
            this.newGroupBudgetId = null;
            this.isEditing = false;
            await this.fetchWishlistCategories(1);
            this.openModal('wishlistCanvas');
            this.$nextTick(() => {
                document.getElementById('item_name')?.focus();
            });
        },
        edit(id) {
            this.formErrors = {};
            this.formAlertError = '';
            this.fetchItem({
                url: `/api/wishlists/${id}`,
                errorMessage: 'Failed to retrieve wishlist item details.',
                callback: async (response) => {
                    const type = Number(response.type || 1);
                    await this.fetchWishlistCategories(type);

                    this.form = {
                        ...response,
                        type,
                        category: response.category || '',
                        priority: Number(response.priority || 1),
                        status: Number(response.status || 1),
                        saved_amount: response.saved_amount ?? 0,
                        target_date: response.target_date ? response.target_date.slice(0, 10) : '',
                        end_date: response.end_date ? response.end_date.slice(0, 10) : '',
                        completed_at: response.completed_at ? response.completed_at.slice(0, 10) : '',
                        wishlist_group_id: response.wishlist_group_id ?? null,
                    };
                    this.showNewGroupInput = false;
                    this.newGroupName = '';
                    this.isEditing = true;
                    this.openModal('wishlistCanvas');
                }
            });
        },
        validateForm() {
            const errors = {};

            if (!String(this.form.item || '').trim()) {
                errors.item = 'Please enter an item or destination name.';
            }
            if (!this.form.category) {
                errors.category = 'Please select a category.';
            }
            if (this.form.estimated_cost === '' || this.form.estimated_cost === null || Number(this.form.estimated_cost) < 0) {
                errors.estimated_cost = 'Please enter a valid estimated cost.';
            }
            if (Number(this.form.status) === 3 && (this.form.actual_cost === '' || this.form.actual_cost === null || Number(this.form.actual_cost) < 0)) {
                errors.actual_cost = 'Please enter a valid actual cost when marked as Done.';
            }
            if (Number(this.form.type) === 2 && this.form.target_date && this.form.end_date && this.form.end_date < this.form.target_date) {
                errors.end_date = 'Trip end date must be on or after the start date.';
            }

            this.formErrors = errors;

            if (Object.keys(errors).length > 0) {
                this.formAlertError = 'Please fix the highlighted fields before saving.';
                this.$nextTick(() => {
                    if (errors.item) {
                        document.getElementById('item_name')?.focus();
                    } else if (errors.category) {
                        document.getElementById('category_id')?.focus();
                    } else if (errors.estimated_cost) {
                        document.getElementById('estimated_cost')?.focus();
                    } else if (errors.actual_cost) {
                        document.getElementById('actual_cost')?.focus();
                    } else if (errors.end_date) {
                        document.getElementById('end_date')?.focus();
                    }
                });
                return false;
            }

            this.formAlertError = '';
            return true;
        },
        async submitForm(e) {
            e.preventDefault();
            if (this.isSubmitting || !this.validateForm()) return;

            const isTravel = Number(this.form.type) === 2;
            const isDone = Number(this.form.status) === 3;
            const payload = {
                ...this.form,
                type: Number(this.form.type),
                category: Number(this.form.category),
                priority: Number(this.form.priority),
                status: Number(this.form.status),
                actual_cost: isDone ? this.form.actual_cost : null,
                completed_at: isDone ? (this.form.completed_at || this.getTodayLocalDate()) : null,
                target_date: this.form.target_date || null,
                end_date: isTravel ? (this.form.end_date || null) : null,
                wishlist_group_id: this.form.wishlist_group_id || null,
            };

            if (this.isEditing) {
                delete payload.saved_amount;
            } else {
                payload.saved_amount = this.form.saved_amount === '' || this.form.saved_amount === null ? 0 : this.form.saved_amount;
            }

            const url = this.isEditing ? `/api/wishlists/${this.form.id}` : '/api/wishlists';
            const method = this.isEditing ? 'put' : 'post';

            this.isSubmitting = true;
            try {
                await axios[method](url, payload);

                this.$swal({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: this.isEditing ? 'Updated!' : 'Saved!',
                    text: this.isEditing ? 'Wishlist updated successfully!' : 'Wishlist added successfully!',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                    showCloseButton: true,
                });

                this.isEditing = false;
                this.formErrors = {};
                this.formAlertError = '';
                await this.fetchWishlists();
                this.closeModal('wishlistCanvas');
            } catch (error) {
                const serverErrors = error.response?.data?.errors;
                if (error.response?.status === 422 && serverErrors) {
                    const mapped = {};
                    for (const [key, messages] of Object.entries(serverErrors)) {
                        if (Array.isArray(messages) && messages.length > 0) {
                            mapped[key] = messages[0];
                        }
                    }
                    this.formErrors = mapped;
                    this.formAlertError = error.response?.data?.message || 'Please fix the highlighted validation errors.';
                } else {
                    this.formAlertError = error.response?.data?.message || (this.isEditing ? 'Failed to update wishlist.' : 'Failed to add wishlist.');
                }
            } finally {
                this.isSubmitting = false;
            }
        },
        syncWishlistItem(updated) {
            if (!updated) return;
            const idx = this.wishlists.findIndex((w) => Number(w.id) === Number(updated.id));
            if (idx !== -1) {
                this.wishlists.splice(idx, 1, updated);
            }
            if (this.savingsTarget && Number(this.savingsTarget.id) === Number(updated.id)) {
                this.savingsTarget = updated;
            }
        },
        async openSavingsModal(item) {
            const remaining = Math.max(0, Number(item.estimated_cost || 0) - Number(item.saved_amount || 0));
            this.savingsTarget = item;
            this.savingsForm = {
                amount: remaining > 0 ? remaining.toFixed(2) : '',
                remarks: '',
            };

            const modalEl = document.getElementById('savingsHistoryModal');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();

            this.isLoadingSavingsHistory = true;
            try {
                const response = await axios.get(`/api/wishlists/${item.id}/savings`);
                if (this.savingsTarget && Number(this.savingsTarget.id) === Number(item.id)) {
                    this.savingsTarget = {
                        ...this.savingsTarget,
                        savings: Array.isArray(response.data) ? response.data : [],
                    };
                }
            } catch (error) {
                console.error('Failed to load savings history:', error);
            } finally {
                this.isLoadingSavingsHistory = false;
                if (Number(item.status) !== 3) {
                    this.$nextTick(() => {
                        document.getElementById('savings_deposit_amount')?.focus();
                    });
                }
            }
        },
        async submitSavingsDeposit() {
            if (this.isSavingDeposit || !this.savingsTarget || this.savingsBlockedReason) return;

            const amount = Number(this.savingsForm.amount);
            this.isSavingDeposit = true;
            const targetId = this.savingsTarget.id;
            const targetName = this.savingsTarget.item;

            try {
                const response = await axios.patch(`/api/wishlists/${targetId}/savings`, {
                    amount,
                    remarks: (this.savingsForm.remarks || '').trim() || null,
                });

                const updated = response.data?.data;
                if (updated) {
                    this.syncWishlistItem(updated);
                    const nextRemaining = Math.max(0, Number(updated.estimated_cost || 0) - Number(updated.saved_amount || 0));
                    this.savingsForm = {
                        amount: nextRemaining > 0 ? nextRemaining.toFixed(2) : '',
                        remarks: '',
                    };
                } else {
                    await this.fetchWishlists();
                }

                this.$swal({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Savings Added!',
                    text: `Added ${this.formatPeso(amount)} to ${targetName}.`,
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                    showCloseButton: true,
                });
            } catch (error) {
                this.$swal({
                    icon: 'error',
                    title: 'Action Failed',
                    text: error.response?.data?.message || 'Failed to update savings.',
                });
            } finally {
                this.isSavingDeposit = false;
            }
        },
        async deleteSavingEntry(entry) {
            if (this.isSavingDeposit || !this.savingsTarget || !entry?.id) return;

            const confirm = await this.$swal({
                title: 'Remove Savings Entry?',
                html: `<div class="small text-muted">Remove <strong>${this.formatPeso(entry.amount)}</strong>${entry.remarks ? ` (${this.escapeHtml(entry.remarks)})` : ''} from savings history?</div>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Yes, remove',
            });

            if (!confirm.isConfirmed) return;

            this.isSavingDeposit = true;
            try {
                const response = await axios.delete(`/api/wishlists/${this.savingsTarget.id}/savings/${entry.id}`);
                const updated = response.data?.data;
                if (updated) {
                    this.syncWishlistItem(updated);
                } else {
                    await this.fetchWishlists();
                }

                this.$swal({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Removed',
                    text: 'Savings entry removed.',
                    showConfirmButton: false,
                    timer: 3000,
                });
            } catch (error) {
                this.$swal({
                    icon: 'error',
                    title: 'Action Failed',
                    text: error.response?.data?.message || 'Failed to remove savings entry.',
                });
            } finally {
                this.isSavingDeposit = false;
            }
        },
        escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },
        remove(item) {
            const itemName = item?.item || 'this wishlist item';
            const typeLabel = Number(item?.type) === 2 ? 'Travel' : 'Purchase';
            const categoryLabel = item?.category?.name || item?.category_label || 'Uncategorized';
            const isDone = Number(item?.status) === 3;
            const amountText = isDone
                ? `Spent ${this.formatPeso(item?.actual_cost ?? item?.estimated_cost ?? 0)}`
                : `Est. ${this.formatPeso(item?.estimated_cost ?? 0)} · Saved ${this.formatPeso(item?.saved_amount ?? 0)}`;

            const confirmHtml = `
                <div class="p-3 rounded-3 bg-light border text-start mb-2">
                    <div class="fw-bold text-dark mb-1">${this.escapeHtml(itemName)}</div>
                    <div class="small text-muted">${this.escapeHtml(typeLabel)} · ${this.escapeHtml(categoryLabel)}</div>
                    <div class="small text-secondary font-monospace mt-1">${this.escapeHtml(amountText)}</div>
                </div>
                <div class="small text-muted">This wishlist item will be permanently deleted.</div>
            `;

            this.deleteItem({
                url: `/api/wishlists/${item.id}`,
                confirmTitle: 'Delete Wishlist Item?',
                confirmHtml,
                successMessage: `"${itemName}" deleted successfully.`,
                errorMessage: `Failed to delete "${itemName}".`,
                callback: () => {
                    this.fetchWishlists();
                }
            });
        },
        async onTypeChange(type) {
            this.form.wishlist_category_id = null;
            this.form.category = '';

            if (Number(type) !== 2) {
                this.form.end_date = '';
                this.clearFieldError('end_date');
            }

            await this.fetchWishlistCategories(Number(type));
        },
        getPriorityBadge(priority) {
            switch (Number(priority)) {
                case 1:
                    return { label: 'High', class: 'bg-danger-subtle text-danger-emphasis border-danger-subtle' };
                case 2:
                    return { label: 'Medium', class: 'bg-warning-subtle text-warning-emphasis border-warning-subtle' };
                default:
                    return { label: 'Low', class: 'bg-secondary-subtle text-secondary-emphasis border-secondary-subtle' };
            }
        },
        getStatusBadge(status) {
            const map = {
                1: {
                    label: 'Saving',
                    class: 'bg-primary-subtle text-primary-emphasis border-primary-subtle',
                    icon: 'fa-solid fa-piggy-bank',
                },
                2: {
                    label: 'Ready',
                    class: 'bg-info-subtle text-info-emphasis border-info-subtle',
                    icon: 'fa-solid fa-circle-check',
                },
                3: {
                    label: 'Done',
                    class: 'bg-success-subtle text-success-emphasis border-success-subtle',
                    icon: 'fa-solid fa-check-double',
                },
            };

            return map[Number(status)] || {
                label: 'Saving',
                class: 'bg-primary-subtle text-primary-emphasis border-primary-subtle',
                icon: 'fa-solid fa-piggy-bank',
            };
        },
        getBudgetVarianceSummary(estimated, actual) {
            const diff = Math.round((Number(actual || 0) - Number(estimated || 0)) * 100) / 100;
            const formatted = this.formatPeso(Math.abs(diff));

            if (diff > 0) {
                return {
                    status: 'over',
                    amount: diff,
                    dashboardLabel: `Over budget by ${formatted}`,
                    groupLabel: `Over by ${formatted}`,
                    itemLabel: `Over ${formatted}`,
                    badgeClass: 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
                    icon: 'fa-solid fa-arrow-trend-up',
                };
            }

            if (diff < 0) {
                return {
                    status: 'saved',
                    amount: Math.abs(diff),
                    dashboardLabel: `Saved ${formatted} vs est.`,
                    groupLabel: `Saved ${formatted}`,
                    itemLabel: `Saved ${formatted}`,
                    badgeClass: 'bg-success-subtle text-success-emphasis border border-success-subtle',
                    icon: 'fa-solid fa-piggy-bank',
                };
            }

            return {
                status: 'exact',
                amount: 0,
                dashboardLabel: 'On budget',
                groupLabel: 'On budget',
                itemLabel: 'On budget',
                badgeClass: 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
                icon: 'fa-solid fa-equals',
            };
        },
        getProgressPercent(item) {
            const est = Number(item.estimated_cost || 0);
            const saved = Number(item.saved_amount || 0);
            if (est <= 0) return saved > 0 ? 100 : 0;
            return Math.min(100, Math.round((saved / est) * 100));
        },
        getTodayLocalDate() {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        },
        formatShortDate(dateValue) {
            if (!dateValue) return '';
            const dateStr = String(dateValue).slice(0, 10);
            const parsed = new Date(`${dateStr}T00:00:00`);
            if (Number.isNaN(parsed.getTime())) return dateStr;
            return parsed.toLocaleDateString('en-US', {
                month: 'short',
                day: '2-digit',
                year: 'numeric',
            });
        },
        getRowClass(item) {
            if (!item) return '';
            if (Number(item.status) === 3) {
                return 'table-light';
            }
            return '';
        },
        markAsCompleted(item) {
            const matchingGroup = (this.wishlistGroups || []).find(
                (g) => Number(g.id) === Number(item.wishlist_group_id)
            );
            const groupBudgetId = item.group?.budget_id ?? matchingGroup?.budget_id ?? null;
            const activeBudgetIds = new Set((this.availableBudgets || []).map((b) => Number(b.id)));
            const preselectedBudgetId = groupBudgetId && activeBudgetIds.has(Number(groupBudgetId))
                ? Number(groupBudgetId)
                : null;
            const groupCategoryId = item.group?.category_id ?? matchingGroup?.category_id ?? null;

            this.completeForm = {
                id: item.id,
                type: Number(item.type || 1),
                item: item.item,
                estimated_cost: Number(item.estimated_cost || 0),
                saved_amount: Number(item.saved_amount || 0),
                actual_cost: item.actual_cost ?? item.estimated_cost ?? 0,
                completed_at: this.getTodayLocalDate(),
                category_id: groupCategoryId || this.budgetCategories[0]?.id || null,
                budget_id: preselectedBudgetId,
            };

            const modalEl = document.getElementById('completeWishlistModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();

            this.$nextTick(() => {
                document.getElementById('complete_actual_cost')?.focus();
            });
        },
        async submitComplete() {
            if (this.isCompleting || !this.completeForm.id || this.completeBlockedReason) return;

            this.isCompleting = true;
            try {
                const actualCost = Number(this.completeForm.actual_cost);
                const response = await axios.patch(`/api/wishlists/${this.completeForm.id}/complete`, {
                    actual_cost: actualCost,
                    completed_at: this.completeForm.completed_at || null,
                    category_id: this.completeForm.category_id || null,
                    budget_id: this.completeForm.budget_id || null,
                });

                const updated = response.data?.data;
                if (updated) {
                    const idx = this.wishlists.findIndex((w) => Number(w.id) === Number(updated.id));
                    if (idx !== -1) {
                        this.wishlists.splice(idx, 1, updated);
                    } else {
                        await this.fetchWishlists();
                    }
                } else {
                    await this.fetchWishlists();
                }

                const modalEl = document.getElementById('completeWishlistModal');
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();

                this.$swal({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Completed!',
                    text: actualCost > 0
                        ? `${this.completeForm.item} marked as done and recorded as an expense.`
                        : `${this.completeForm.item} marked as done.`,
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                    showCloseButton: true,
                });
            } catch (error) {
                this.$swal({
                    icon: 'error',
                    title: 'Action Failed',
                    text: error.response?.data?.message || 'Failed to mark wishlist item as completed.',
                });
            } finally {
                this.isCompleting = false;
            }
        },
        async createQuickGroup() {
            const name = this.newGroupName.trim();
            if (!name || this.isCreatingGroup) return;

            this.isCreatingGroup = true;
            try {
                const response = await axios.post('/api/wishlist-groups', {
                    name,
                    type: this.form.type || null,
                    budget_id: this.newGroupBudgetId || null,
                });

                const created = response.data.data || response.data;
                const exists = this.wishlistGroups.some((g) => Number(g.id) === Number(created.id));

                if (!exists) {
                    this.wishlistGroups.push(created);
                    this.wishlistGroups.sort((a, b) => a.name.localeCompare(b.name));
                }

                this.form.wishlist_group_id = created.id;
                this.newGroupName = '';
                this.newGroupBudgetId = null;
                this.showNewGroupInput = false;
                this.clearFieldError('wishlist_group_id');
            } catch (error) {
                console.error('Failed to create wishlist group:', error);
                this.$swal({
                    icon: 'error',
                    title: 'Group Creation Failed',
                    text: error.response?.data?.message || 'Unable to create wishlist group.',
                });
            } finally {
                this.isCreatingGroup = false;
            }
        },
        openGroupBudgetModal(section) {
            if (!section?.groupId) return;
            this.groupBudgetTarget = section;
            const defaultCatId = section.categoryId || this.budgetCategories[0]?.id || null;
            this.groupBudgetForm = {
                budget_id: section.budgetId || null,
                category_id: defaultCatId,
            };

            const modalEl = document.getElementById('groupBudgetModal');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        },
        async submitGroupBudget() {
            if (this.isSavingGroupBudget || !this.groupBudgetTarget?.groupId) return;

            if (this.groupBudgetForm.budget_id && !this.groupBudgetForm.category_id) {
                this.$swal({
                    icon: 'warning',
                    title: 'Select Category',
                    text: 'Please choose a budget item category before saving.',
                });
                return;
            }

            await this.saveGroupBudgetTag({
                budget_id: this.groupBudgetForm.budget_id || null,
                category_id: this.groupBudgetForm.budget_id ? this.groupBudgetForm.category_id : null,
            });
        },
        async removeGroupBudgetTag() {
            if (this.isSavingGroupBudget || !this.groupBudgetTarget?.groupId) return;
            await this.saveGroupBudgetTag({ budget_id: null, category_id: null });
        },
        async saveGroupBudgetTag(payload) {
            this.isSavingGroupBudget = true;
            try {
                const response = await axios.patch(
                    `/api/wishlist-groups/${this.groupBudgetTarget.groupId}/budget`,
                    payload
                );
                const updatedGroup = response.data?.data;

                if (updatedGroup) {
                    const idx = this.wishlistGroups.findIndex((g) => Number(g.id) === Number(updatedGroup.id));
                    if (idx !== -1) {
                        this.wishlistGroups.splice(idx, 1, updatedGroup);
                    } else {
                        await this.fetchWishlistGroups();
                    }
                } else {
                    await this.fetchWishlistGroups();
                }

                const modalEl = document.getElementById('groupBudgetModal');
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();

                this.$swal({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Updated!',
                    text: response.data?.message || 'Wishlist group budget tag updated.',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                    showCloseButton: true,
                });
            } catch (error) {
                this.$swal({
                    icon: 'error',
                    title: 'Action Failed',
                    text: error.response?.data?.message || 'Failed to update group budget tag.',
                });
            } finally {
                this.isSavingGroupBudget = false;
            }
        },
        goToBudgetItems(budgetId) {
            const modalEl = document.getElementById('groupBudgetModal');
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            this.$router.push({ path: '/budget-items', query: { id: budgetId } });
        },
        isGroupExpanded(key) {
            return this.groupExpandedState[key] !== false;
        },
        toggleGroup(key) {
            this.groupExpandedState = {
                ...this.groupExpandedState,
                [key]: !this.isGroupExpanded(key),
            };
        },
        setAllGroupsExpanded(expanded) {
            const next = {};
            for (const sec of this.groupedSections) {
                next[sec.key] = expanded;
            }
            this.groupExpandedState = next;
        },
    },
    mounted() {
        this.fetchWishlists();
        this.fetchWishlistCategories();
        this.fetchWishlistGroups();
        this.fetchAvailableBudgets();
        this.fetchBudgetCategories();
    }
};
</script>

<style scoped>
.tabular-nums {
    font-variant-numeric: tabular-nums;
}

.wishlist-kpi-box {
    min-height: 108px;
}

.wishlist-stat-card {
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.wishlist-stat-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.06);
}

.wishlist-stat-card:focus-visible,
.wishlist-group-header:focus-visible,
.wishlist-page button:focus-visible,
.wishlist-page a:focus-visible,
.wishlist-page input:focus-visible,
.wishlist-page select:focus-visible,
.wishlist-page textarea:focus-visible {
    outline: 2px solid #0d6efd;
    outline-offset: 2px;
}

.ring-primary {
    box-shadow: 0 0 0 0.15rem rgba(13, 110, 253, 0.18);
}

.wishlist-search-box {
    max-width: 360px;
    width: 100%;
}

.wishlist-group-header:hover {
    background-color: #f1f5f9 !important;
}

.wishlist-group-header-completed:hover {
    background-color: #bfe2cf !important;
}

.wishlist-table-scroll {
    max-height: 460px;
    overflow: auto;
}

.wishlist-table {
    min-width: 960px;
    table-layout: fixed;
}

.wishlist-sticky-thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    background-color: var(--bs-tertiary-bg, #f8f9fa);
    box-shadow: inset 0 -1px 0 var(--bs-border-color, #dee2e6);
    font-size: 0.72rem;
    letter-spacing: 0.03em;
    color: #495057;
}

.wishlist-table th,
.wishlist-table td {
    padding: 0.6rem 0.85rem;
}

@media (max-width: 767.98px) {
    .wishlist-search-box {
        max-width: 100%;
    }

    .wishlist-touch-target {
        min-height: 44px;
    }

    .wishlist-row-btn {
        min-width: 44px;
        min-height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .wishlist-row-pill {
        min-height: 44px;
        padding-left: 0.85rem !important;
        padding-right: 0.85rem !important;
    }
}
</style>
