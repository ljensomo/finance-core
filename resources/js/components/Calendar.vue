<template>
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1 text-primary fw-bold">
                    <i class="fa-solid fa-calendar-days me-2"></i>Calendar &amp; Billing Reminders
                </h4>
                <small class="text-muted">
                    Schedule one-time and recurring billings, track upcoming due dates, and sync with Google Calendar.
                </small>
            </div>

            <!-- Google Calendar Status & Actions -->
            <div class="d-flex flex-wrap align-items-center gap-2">
                <template v-if="!googleStatusLoading">
                    <template v-if="!googleStatus.configured">
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-inline-flex align-items-center gap-2"
                            @click="showGoogleSetupInfo"
                        >
                            <i class="fa-brands fa-google"></i>
                            <span>Google Sync Not Configured</span>
                        </button>
                    </template>
                    <template v-else-if="!googleStatus.connected">
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm d-inline-flex align-items-center gap-2"
                            :disabled="isConnectingGoogle"
                            @click="connectGoogleCalendar"
                        >
                            <span v-if="isConnectingGoogle" class="spinner-border spinner-border-sm" role="status"></span>
                            <i v-else class="fa-brands fa-google"></i>
                            <span>Connect Google Calendar</span>
                        </button>
                    </template>
                    <template v-else>
                        <span
                            class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle calendar-pill d-inline-flex align-items-center"
                            :title="googleStatus.google_email ? `Connected as ${googleStatus.google_email}` : 'Google Calendar Connected'"
                        >
                            <span class="sync-dot flex-shrink-0"></span>
                            <i class="fa-brands fa-google"></i>
                            <span class="text-truncate" style="max-width: 170px;">
                                {{ googleStatus.google_email || 'Google Connected' }}
                            </span>
                        </span>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary rounded-pill px-3 d-inline-flex align-items-center gap-2"
                            :disabled="isSyncingAll"
                            @click="syncAllToGoogle"
                        >
                            <span v-if="isSyncingAll" class="spinner-border spinner-border-sm" role="status"></span>
                            <i v-else class="fa-solid fa-arrows-rotate"></i>
                            <span>{{ isSyncingAll ? 'Syncing...' : 'Sync Now' }}</span>
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm btn-light border border-secondary-subtle rounded-pill px-3 d-inline-flex align-items-center gap-2"
                            @click="openGoogleSettingsModal"
                        >
                            <i class="fa-solid fa-sliders"></i>
                            <span>Settings</span>
                        </button>
                    </template>
                </template>
            </div>
        </div>

        <!-- Summary Strip -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border border-secondary-subtle shadow-sm rounded-4 h-100">
                    <div class="card-body p-3">
                        <span class="text-uppercase small fw-bold text-muted d-block mb-1">Due This Month</span>
                        <div v-if="isLoading" class="placeholder-glow">
                            <span class="placeholder col-5 rounded bg-secondary-subtle py-2"></span>
                        </div>
                        <div v-else class="d-flex align-items-baseline justify-content-between gap-2">
                            <h4 class="mb-0 fw-bold text-dark tabular-nums">{{ summary.due_this_month_count }}</h4>
                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle">
                                {{ summary.pending_count }} pending
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card border border-secondary-subtle shadow-sm rounded-4 h-100">
                    <div class="card-body p-3">
                        <span class="text-uppercase small fw-bold text-muted d-block mb-1">Upcoming Reminders</span>
                        <div v-if="isLoading" class="placeholder-glow">
                            <span class="placeholder col-5 rounded bg-secondary-subtle py-2"></span>
                        </div>
                        <div v-else class="d-flex align-items-baseline justify-content-between gap-2">
                            <h4 class="mb-0 fw-bold text-warning-emphasis tabular-nums">{{ summary.upcoming_reminders_count }}</h4>
                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                Due soon
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card border border-secondary-subtle shadow-sm rounded-4 h-100">
                    <div class="card-body p-3">
                        <span class="text-uppercase small fw-bold text-muted d-block mb-1">Overdue</span>
                        <div v-if="isLoading" class="placeholder-glow">
                            <span class="placeholder col-5 rounded bg-secondary-subtle py-2"></span>
                        </div>
                        <div v-else class="d-flex align-items-baseline justify-content-between gap-2">
                            <h4
                                class="mb-0 fw-bold tabular-nums"
                                :class="summary.overdue_count > 0 ? 'text-danger' : 'text-secondary'"
                            >
                                {{ summary.overdue_count }}
                            </h4>
                            <span
                                class="badge rounded-pill border"
                                :class="summary.overdue_count > 0
                                    ? 'bg-danger-subtle text-danger border-danger-subtle'
                                    : 'bg-light text-muted border-secondary-subtle'"
                            >
                                {{ summary.overdue_count > 0 ? 'Needs attention' : 'All caught up' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card border border-secondary-subtle shadow-sm rounded-4 h-100">
                    <div class="card-body p-3">
                        <span class="text-uppercase small fw-bold text-muted d-block mb-1">Total Due</span>
                        <div v-if="isLoading" class="placeholder-glow">
                            <span class="placeholder col-7 rounded bg-secondary-subtle py-2"></span>
                        </div>
                        <div v-else>
                            <h4 class="mb-0 fw-bold text-primary font-monospace tabular-nums">
                                {{ formatPeso(summary.total_due) }}
                            </h4>
                            <small class="text-muted">
                                Paid: <span class="fw-semibold text-success">{{ formatPeso(summary.total_paid) }}</span>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Calendar Card -->
        <div class="card shadow-sm border border-secondary-subtle rounded-4 overflow-hidden">
            <div class="card-body p-3 p-md-4">
                <!-- Controls Bar -->
                <div class="row g-3 mb-4 align-items-center">
                    <div class="col-12 col-xl-5 d-flex flex-wrap align-items-center gap-2">
                        <div class="btn-group btn-group-sm shadow-sm rounded-pill overflow-hidden border" role="group" aria-label="Month navigation">
                            <button type="button" class="btn btn-light border-0 px-3" @click="prevMonth" title="Previous Month">
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>
                            <button type="button" class="btn btn-light border-start border-end px-3 fw-semibold" @click="goToToday">
                                Today
                            </button>
                            <button type="button" class="btn btn-light border-0 px-3" @click="nextMonth" title="Next Month">
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                        <h5 class="mb-0 fw-bold text-dark ms-1">{{ currentMonthLabel }}</h5>
                    </div>

                    <div class="col-12 col-xl-7 d-flex flex-wrap align-items-center justify-content-xl-end gap-2">
                        <!-- Status Filter Pills -->
                        <div class="btn-group btn-group-sm rounded-pill border bg-light p-1 shadow-sm" role="group" aria-label="Filter billings">
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 fw-semibold border-0"
                                :class="statusFilter === 'all' ? 'btn-primary shadow-sm' : 'text-secondary bg-transparent'"
                                @click="statusFilter = 'all'"
                            >
                                All
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 fw-semibold border-0"
                                :class="statusFilter === 'pending' ? 'btn-dark shadow-sm' : 'text-secondary bg-transparent'"
                                @click="statusFilter = 'pending'"
                            >
                                Pending
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 fw-semibold border-0"
                                :class="statusFilter === 'overdue' ? 'btn-danger shadow-sm' : 'text-secondary bg-transparent'"
                                @click="statusFilter = 'overdue'"
                            >
                                Overdue
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 fw-semibold border-0"
                                :class="statusFilter === 'paid' ? 'btn-success shadow-sm' : 'text-secondary bg-transparent'"
                                @click="statusFilter = 'paid'"
                            >
                                Paid
                            </button>
                        </div>

                        <!-- View Switch -->
                        <div class="btn-group btn-group-sm rounded-pill border bg-light p-1 shadow-sm" role="group" aria-label="Calendar view mode">
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 fw-semibold border-0"
                                :class="viewMode === 'grid' ? 'btn-primary shadow-sm' : 'text-secondary bg-transparent'"
                                @click="viewMode = 'grid'"
                            >
                                <i class="fa-regular fa-calendar me-1"></i>Grid
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 fw-semibold border-0"
                                :class="viewMode === 'list' ? 'btn-primary shadow-sm' : 'text-secondary bg-transparent'"
                                @click="viewMode = 'list'"
                            >
                                <i class="fa-solid fa-list-ul me-1"></i>List
                            </button>
                        </div>

                        <!-- Add Billing Button -->
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm fw-semibold" @click="openAddBilling()">
                            <i class="fa-solid fa-plus me-1"></i>Add Billing
                        </button>
                    </div>
                </div>

                <!-- Error Banner -->
                <div v-if="loadError" class="alert alert-danger border-0 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 py-2 px-3 small" role="alert">
                    <span><i class="fa-solid fa-circle-exclamation me-1"></i>{{ loadError }}</span>
                    <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" @click="fetchOccurrences">
                        <i class="fa-solid fa-rotate-right me-1"></i> Retry
                    </button>
                </div>

                <!-- Calendar Grid View -->
                <div v-if="viewMode === 'grid'">
                    <div class="calendar-grid-wrapper rounded-3 border border-secondary-subtle overflow-hidden">
                        <!-- Weekday Headers -->
                        <div class="calendar-weekdays bg-light border-bottom">
                            <div v-for="day in weekdayHeaders" :key="day" class="calendar-weekday-cell text-uppercase small fw-bold text-muted">
                                {{ day }}
                            </div>
                        </div>

                        <!-- Skeleton Calendar Grid -->
                        <div v-if="isLoading" class="calendar-days-grid placeholder-glow">
                            <div v-for="n in 35" :key="'cal-skel-' + n" class="calendar-day-cell bg-white">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="placeholder col-2 rounded bg-secondary-subtle"></span>
                                </div>
                                <span v-if="n % 3 === 0" class="placeholder col-10 rounded-pill bg-secondary-subtle py-1 mb-1 d-block"></span>
                                <span v-if="n % 5 === 0" class="placeholder col-8 rounded-pill bg-secondary-subtle py-1 d-block"></span>
                            </div>
                        </div>

                        <!-- Live Calendar Days -->
                        <div v-else class="calendar-days-grid">
                            <div
                                v-for="cell in calendarCells"
                                :key="cell.date"
                                class="calendar-day-cell"
                                :class="{
                                    'is-outside-month': !cell.inCurrentMonth,
                                    'is-today': cell.isToday,
                                    'has-items': cell.items.length > 0
                                }"
                                @click="openDayDetail(cell.date)"
                            >
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span
                                        class="day-number small fw-semibold"
                                        :class="{
                                            'badge rounded-circle bg-primary text-white': cell.isToday,
                                            'text-muted opacity-50': !cell.inCurrentMonth && !cell.isToday,
                                            'text-dark': cell.inCurrentMonth && !cell.isToday
                                        }"
                                    >
                                        {{ cell.dayNumber }}
                                    </span>

                                    <button
                                        type="button"
                                        class="btn btn-sm p-0 border-0 text-muted day-quick-add"
                                        title="Add billing on this date"
                                        @click.stop="openAddBilling(cell.date)"
                                    >
                                        <i class="fa-solid fa-plus" style="font-size: 0.65rem;"></i>
                                    </button>
                                </div>

                                <div class="d-flex flex-column gap-1">
                                    <button
                                        v-for="item in cell.items.slice(0, 3)"
                                        :key="item.occurrence_key"
                                        type="button"
                                        class="billing-chip text-start border rounded-2 px-2 py-1 d-flex align-items-center justify-content-between gap-1"
                                        :class="chipClass(item.display_status)"
                                        @click.stop="openDayDetail(cell.date)"
                                        :title="`${item.title} — ${formatPeso(item.amount)} (${formatStatusLabel(item.display_status)})`"
                                    >
                                        <span class="d-flex align-items-center gap-1 min-w-0">
                                            <i
                                                v-if="item.billing_type === 'recurring'"
                                                class="fa-solid fa-repeat flex-shrink-0"
                                                style="font-size: 0.62rem;"
                                            ></i>
                                            <span class="text-truncate fw-medium" style="font-size: 0.72rem;">
                                                {{ item.title }}
                                            </span>
                                        </span>
                                        <span class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <i
                                                v-if="item.sync_to_google && item.google_event_id"
                                                class="fa-brands fa-google"
                                                style="font-size: 0.6rem;"
                                                title="Synced to Google Calendar"
                                            ></i>
                                            <span v-if="item.amount > 0" class="font-monospace fw-semibold" style="font-size: 0.68rem;">
                                                {{ formatCompactPeso(item.amount) }}
                                            </span>
                                        </span>
                                    </button>

                                    <button
                                        v-if="cell.items.length > 3"
                                        type="button"
                                        class="btn btn-link btn-sm p-0 text-start text-decoration-none fw-semibold small text-primary"
                                        style="font-size: 0.7rem;"
                                        @click.stop="openDayDetail(cell.date)"
                                    >
                                        +{{ cell.items.length - 3 }} more
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upcoming List View -->
                <div v-else class="rounded-3 overflow-hidden border border-secondary-subtle">
                    <div class="table-responsive">
                        <table v-if="isLoading" class="table table-sm align-middle mb-0" aria-busy="true" aria-label="Loading billing reminders">
                            <thead class="table-light text-uppercase small fw-bold">
                                <tr>
                                    <th scope="col" class="ps-3">Due Date</th>
                                    <th scope="col">Billing</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Reminder</th>
                                    <th scope="col" class="text-end">Amount</th>
                                    <th scope="col" class="text-center">Status</th>
                                    <th scope="col" class="text-end pe-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="placeholder-glow">
                                <tr v-for="n in 5" :key="'cal-list-skel-' + n">
                                    <td class="ps-3 py-2"><span class="placeholder col-8 rounded bg-secondary-subtle"></span></td>
                                    <td class="py-2"><span class="placeholder col-9 rounded bg-secondary-subtle"></span></td>
                                    <td class="py-2"><span class="placeholder col-7 rounded bg-secondary-subtle"></span></td>
                                    <td class="py-2"><span class="placeholder col-7 rounded bg-secondary-subtle"></span></td>
                                    <td class="text-end py-2"><span class="placeholder col-6 rounded-pill bg-secondary-subtle py-2"></span></td>
                                    <td class="text-center py-2"><span class="placeholder col-7 rounded-pill bg-secondary-subtle py-1"></span></td>
                                    <td class="text-end pe-3 py-2">
                                        <div class="d-inline-flex gap-1">
                                            <span class="placeholder rounded-circle bg-secondary-subtle" style="width: 28px; height: 28px;"></span>
                                            <span class="placeholder rounded-circle bg-secondary-subtle" style="width: 28px; height: 28px;"></span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <table v-else class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light text-uppercase small fw-bold">
                                <tr>
                                    <th scope="col" class="ps-3 text-nowrap">Due Date</th>
                                    <th scope="col">Billing</th>
                                    <th scope="col">Category</th>
                                    <th scope="col" class="text-nowrap">Reminder</th>
                                    <th scope="col" class="text-end text-nowrap">Amount</th>
                                    <th scope="col" class="text-center text-nowrap">Status</th>
                                    <th scope="col" class="text-end pe-3 text-nowrap">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredOccurrences.length === 0">
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="fa-regular fa-calendar-xmark mb-2 fs-4 opacity-50 d-block"></i>
                                        <span class="small fw-medium d-block mb-2">No billing reminders found for this period.</span>
                                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" @click="openAddBilling()">
                                            <i class="fa-solid fa-plus me-1"></i>Add Billing
                                        </button>
                                    </td>
                                </tr>
                                <tr v-for="item in filteredOccurrences" :key="item.occurrence_key">
                                    <td class="ps-3 text-nowrap">
                                        <div class="fw-semibold text-dark small">{{ formatDisplayDate(item.occurrence_date) }}</div>
                                        <small class="text-muted">{{ formatWeekday(item.occurrence_date) }}</small>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-semibold text-dark">{{ item.title }}</span>
                                            <span
                                                v-if="item.billing_type === 'recurring'"
                                                class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill"
                                                style="font-size: 0.7rem;"
                                            >
                                                <i class="fa-solid fa-repeat me-1"></i>{{ formatFrequency(item.recurrence_frequency) }}
                                            </span>
                                            <span
                                                v-if="item.sync_to_google && item.google_event_id"
                                                class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill"
                                                style="font-size: 0.7rem;"
                                                title="Synced to Google Calendar"
                                            >
                                                <i class="fa-brands fa-google me-1"></i>Synced
                                            </span>
                                            <span
                                                v-else-if="item.sync_to_google && item.sync_error"
                                                class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill"
                                                style="font-size: 0.7rem;"
                                                :title="item.sync_error"
                                            >
                                                <i class="fa-solid fa-triangle-exclamation me-1"></i>Sync Error
                                            </span>
                                        </div>
                                        <div v-if="item.notes" class="text-muted small text-truncate" style="max-width: 260px;">
                                            {{ item.notes }}
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <div v-if="item.category" class="d-inline-flex align-items-center gap-2">
                                            <div
                                                class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0"
                                                :style="{ backgroundColor: item.category.color || '#6c757d', width: '26px', height: '26px' }"
                                            >
                                                <i :class="item.category.icon || 'fa-solid fa-tag'" style="font-size: 0.7rem;"></i>
                                            </div>
                                            <span class="small fw-medium text-dark">{{ item.category.name }}</span>
                                        </div>
                                        <span v-else class="text-muted fst-italic small">Uncategorized</span>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="small text-muted">
                                            {{ formatReminderLead(item.reminder_days_before) }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <span class="d-inline-flex align-items-center px-3 py-1 rounded-pill fw-semibold font-monospace bg-primary bg-opacity-10 text-primary">
                                            {{ formatPeso(item.amount) }}
                                        </span>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="status-pill rounded-pill small fw-semibold border d-inline-flex align-items-center" :class="statusBadgeClass(item.display_status)">
                                            {{ formatStatusLabel(item.display_status) }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-3 text-nowrap">
                                        <div class="d-inline-flex gap-1">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-icon rounded-circle shadow-sm px-2 py-1"
                                                :class="item.occurrence_status === 'paid'
                                                    ? 'bg-success-subtle border-success-subtle text-success-emphasis'
                                                    : 'bg-light border-secondary-subtle text-secondary'"
                                                @click="openDayDetail(item.occurrence_date)"
                                                :title="item.occurrence_status === 'paid' ? 'Paid — Open Details' : 'Mark Paid / Manage'"
                                            >
                                                <i class="fa-solid fa-check small"></i>
                                            </button>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-icon rounded-circle bg-warning-subtle border-warning-subtle text-warning-emphasis shadow-sm px-2 py-1"
                                                @click="openEditBilling(item.billing_reminder_id)"
                                                title="Edit Billing"
                                            >
                                                <i class="fa-solid fa-pen-to-square small"></i>
                                            </button>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-icon rounded-circle bg-danger-subtle border-danger-subtle text-danger-emphasis shadow-sm px-2 py-1"
                                                @click="deleteBilling(item.billing_reminder_id, item.title)"
                                                title="Delete Billing"
                                            >
                                                <i class="fa-solid fa-trash small"></i>
                                            </button>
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

    <!-- Add / Edit Billing Offcanvas -->
    <div class="offcanvas offcanvas-end border-0 shadow-lg" tabindex="-1" id="billingCanvas" aria-labelledby="billingCanvasLabel" style="width: 520px; max-width: 100vw;">
        <div class="offcanvas-header border-bottom py-3 px-4 bg-body-tertiary">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-calendar-plus fs-5"></i>
                </div>
                <div>
                    <h5 class="offcanvas-title fw-bold text-dark mb-0" id="billingCanvasLabel">
                        {{ form.id ? 'Edit' : 'New' }} Billing Reminder
                    </h5>
                    <p class="text-muted small mb-0">Configure due schedule, reminders, and Google Calendar sync.</p>
                </div>
            </div>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <form @submit.prevent="submitBilling" novalidate class="d-flex flex-column h-100 mb-0 overflow-hidden">
            <div class="offcanvas-body p-4 flex-grow-1" style="overflow-y: auto; min-height: 0;">
                <div v-if="formAlertError" class="alert alert-danger d-flex align-items-start gap-2 py-2 px-3 rounded-3 small mb-3" role="alert">
                    <i class="fa-solid fa-circle-exclamation mt-1 flex-shrink-0"></i>
                    <div>{{ formAlertError }}</div>
                </div>

                <!-- Title -->
                <div class="mb-3">
                    <label for="billing_title" class="form-label small fw-semibold text-dark mb-1">
                        Title <span class="text-danger">*</span>
                    </label>
                    <input
                        id="billing_title"
                        type="text"
                        class="form-control shadow-none"
                        :class="{ 'is-invalid': formErrors.title }"
                        placeholder="e.g. Electric Bill, Fiber Internet, Car Insurance"
                        v-model="form.title"
                        @input="clearFormError('title')"
                        required
                    >
                    <div v-if="formErrors.title" class="invalid-feedback">{{ formErrors.title }}</div>
                </div>

                <!-- Amount & Reminder Lead -->
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="billing_amount" class="form-label small fw-semibold text-dark mb-1">
                            Amount <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-dark">₱</span>
                            <input
                                id="billing_amount"
                                type="number"
                                step="0.01"
                                min="0"
                                class="form-control font-monospace shadow-none"
                                :class="{ 'is-invalid': formErrors.amount }"
                                placeholder="0.00"
                                v-model="form.amount"
                                @input="clearFormError('amount')"
                                required
                            >
                        </div>
                        <div v-if="formErrors.amount" class="text-danger small mt-1">{{ formErrors.amount }}</div>
                    </div>

                    <div class="col-6">
                        <label for="billing_reminder_days" class="form-label small fw-semibold text-dark mb-1">
                            Remind Me
                        </label>
                        <select id="billing_reminder_days" v-model.number="form.reminder_days_before" class="form-select shadow-none">
                            <option :value="0">On due date</option>
                            <option :value="1">1 day before</option>
                            <option :value="3">3 days before</option>
                            <option :value="7">1 week before</option>
                        </select>
                    </div>
                </div>

                <!-- Category -->
                <div class="mb-3">
                    <label for="billing_category" class="form-label small fw-semibold text-dark mb-1">
                        Category <span class="text-muted fw-normal">(Optional)</span>
                    </label>
                    <select id="billing_category" v-model="form.category_id" class="form-select shadow-none">
                        <option :value="null">No category</option>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                            {{ cat.name }}
                        </option>
                    </select>
                </div>

                <hr class="my-3 text-muted opacity-25" />

                <!-- Billing Type Toggle -->
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark d-block mb-2">Billing Schedule</label>
                    <div class="btn-group w-100 rounded-pill overflow-hidden border p-1 bg-light" role="group">
                        <input type="radio" class="btn-check" id="type_one_time" value="one_time" v-model="form.billing_type">
                        <label
                            class="btn btn-sm border-0 py-2 rounded-pill fw-semibold"
                            :class="form.billing_type === 'one_time' ? 'btn-primary shadow-sm' : 'text-secondary bg-transparent'"
                            for="type_one_time"
                        >
                            <i class="fa-regular fa-calendar-check me-1"></i>One-Time Billing
                        </label>

                        <input type="radio" class="btn-check" id="type_recurring" value="recurring" v-model="form.billing_type">
                        <label
                            class="btn btn-sm border-0 py-2 rounded-pill fw-semibold"
                            :class="form.billing_type === 'recurring' ? 'btn-primary shadow-sm' : 'text-secondary bg-transparent'"
                            for="type_recurring"
                        >
                            <i class="fa-solid fa-repeat me-1"></i>Recurring Billing
                        </label>
                    </div>
                </div>

                <!-- Due Date & Recurrence Options -->
                <div class="row g-3 mb-3">
                    <div :class="form.billing_type === 'recurring' ? 'col-6' : 'col-12'">
                        <label for="billing_due_date" class="form-label small fw-semibold text-dark mb-1">
                            {{ form.billing_type === 'recurring' ? 'First Due Date' : 'Due Date' }} <span class="text-danger">*</span>
                        </label>
                        <input
                            id="billing_due_date"
                            type="date"
                            class="form-control shadow-none"
                            :class="{ 'is-invalid': formErrors.due_date }"
                            v-model="form.due_date"
                            @input="clearFormError('due_date')"
                            required
                        >
                        <div v-if="formErrors.due_date" class="invalid-feedback">{{ formErrors.due_date }}</div>
                    </div>

                    <div v-if="form.billing_type === 'recurring'" class="col-6">
                        <label for="billing_frequency" class="form-label small fw-semibold text-dark mb-1">
                            Frequency <span class="text-danger">*</span>
                        </label>
                        <select
                            id="billing_frequency"
                            v-model="form.recurrence_frequency"
                            class="form-select shadow-none"
                            :class="{ 'is-invalid': formErrors.recurrence_frequency }"
                        >
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                        <div v-if="formErrors.recurrence_frequency" class="invalid-feedback">{{ formErrors.recurrence_frequency }}</div>
                    </div>

                    <div v-if="form.billing_type === 'recurring'" class="col-12">
                        <label for="billing_end_date" class="form-label small fw-semibold text-dark mb-1">
                            End Date <span class="text-muted fw-normal">(Optional)</span>
                        </label>
                        <input
                            id="billing_end_date"
                            type="date"
                            class="form-control shadow-none"
                            :class="{ 'is-invalid': formErrors.recurrence_end_date }"
                            v-model="form.recurrence_end_date"
                            @input="clearFormError('recurrence_end_date')"
                        >
                        <div v-if="formErrors.recurrence_end_date" class="invalid-feedback">{{ formErrors.recurrence_end_date }}</div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="mb-3">
                    <label for="billing_notes" class="form-label small fw-semibold text-dark mb-1">
                        Notes <span class="text-muted fw-normal">(Optional)</span>
                    </label>
                    <textarea
                        id="billing_notes"
                        rows="2"
                        class="form-control shadow-none"
                        placeholder="Account number, payment instructions, etc."
                        v-model="form.notes"
                    ></textarea>
                </div>

                <!-- Active & Google Calendar Sync Toggles -->
                <div class="p-3 rounded-3 border bg-light-subtle d-flex flex-column gap-3">
                    <div class="form-check form-switch d-flex align-items-start gap-2 mb-0">
                        <input class="form-check-input ms-0 mt-1 flex-shrink-0" type="checkbox" role="switch" id="billing_is_active" v-model="form.is_active">
                        <label class="form-check-label ms-1" for="billing_is_active">
                            <span class="fw-semibold text-dark d-block">Active reminder</span>
                            <span class="text-muted small d-block">Include this billing on your calendar and due summaries.</span>
                        </label>
                    </div>

                    <div class="form-check form-switch d-flex align-items-start gap-2 pt-2 border-top mb-0">
                        <input
                            class="form-check-input ms-0 mt-1 flex-shrink-0"
                            type="checkbox"
                            role="switch"
                            id="billing_sync_google"
                            v-model="form.sync_to_google"
                        >
                        <label class="form-check-label ms-1" for="billing_sync_google">
                            <span class="fw-semibold text-dark d-flex align-items-center gap-2">
                                <span>Sync with Google Calendar</span>
                                <i class="fa-brands fa-google text-primary small"></i>
                            </span>
                            <span v-if="googleStatus.connected" class="text-muted small d-block">
                                Creates or updates a Google Calendar event with a {{ formatReminderLead(form.reminder_days_before).toLowerCase() }} popup reminder.
                            </span>
                            <span v-else class="text-warning-emphasis small d-block">
                                Connect your Google Calendar from the page header to sync automatically.
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="offcanvas-footer p-3 border-top bg-body-tertiary d-flex align-items-center justify-content-end gap-2 flex-shrink-0">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold border-0" data-bs-dismiss="offcanvas">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm d-flex align-items-center gap-2" :disabled="isSubmitting">
                    <span v-if="isSubmitting" class="spinner-border spinner-border-sm" role="status"></span>
                    <i v-else class="fa-solid fa-check"></i>
                    <span>{{ isSubmitting ? 'Saving...' : (form.id ? 'Update Billing' : 'Save Billing') }}</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Day / Occurrence Detail Offcanvas -->
    <div class="offcanvas offcanvas-end border-0 shadow-lg" tabindex="-1" id="dayDetailCanvas" aria-labelledby="dayDetailCanvasLabel" style="width: 500px; max-width: 100vw;">
        <div class="offcanvas-header border-bottom py-3 px-4 bg-body-tertiary">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-regular fa-calendar fs-5"></i>
                </div>
                <div>
                    <h5 class="offcanvas-title fw-bold text-dark mb-0" id="dayDetailCanvasLabel">
                        {{ selectedDay ? formatFullDate(selectedDay) : 'Day Details' }}
                    </h5>
                    <p class="text-muted small mb-0">
                        {{ selectedDayItems.length }} billing{{ selectedDayItems.length === 1 ? '' : 's' }} scheduled
                    </p>
                </div>
            </div>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body p-4 flex-grow-1" style="overflow-y: auto; min-height: 0;">
            <div v-if="selectedDayItems.length === 0" class="text-center py-5 text-muted">
                <i class="fa-regular fa-calendar-check fs-2 opacity-50 mb-2 d-block"></i>
                <p class="small fw-medium mb-3">No billing reminders scheduled for this date.</p>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" @click="addBillingFromDayDetail">
                    <i class="fa-solid fa-plus me-1"></i>Add Billing for {{ formatDisplayDate(selectedDay) }}
                </button>
            </div>

            <div v-else class="d-flex flex-column gap-3">
                <div
                    v-for="item in selectedDayItems"
                    :key="item.occurrence_key"
                    class="p-3 rounded-3 border bg-white shadow-sm"
                >
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <h6 class="fw-bold text-dark mb-0">{{ item.title }}</h6>
                                <span
                                    v-if="item.billing_type === 'recurring'"
                                    class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill"
                                    style="font-size: 0.7rem;"
                                >
                                    <i class="fa-solid fa-repeat me-1"></i>{{ formatFrequency(item.recurrence_frequency) }}
                                </span>
                            </div>
                            <div class="small text-muted mt-1">
                                <span v-if="item.category" class="me-2">
                                    <i :class="item.category.icon || 'fa-solid fa-tag'" class="me-1"></i>{{ item.category.name }}
                                </span>
                                <span>
                                    <i class="fa-regular fa-bell me-1"></i>{{ formatReminderLead(item.reminder_days_before) }}
                                </span>
                            </div>
                        </div>
                        <span class="status-pill rounded-pill small fw-semibold border d-inline-flex align-items-center flex-shrink-0" :class="statusBadgeClass(item.display_status)">
                            {{ formatStatusLabel(item.display_status) }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-monospace fw-bold fs-5 text-primary">{{ formatPeso(item.amount) }}</span>
                        <span v-if="item.sync_to_google && item.google_event_id" class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill">
                            <i class="fa-brands fa-google me-1"></i>Synced
                        </span>
                        <span v-else-if="item.sync_to_google && item.sync_error" class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill" :title="item.sync_error">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>Sync Error
                        </span>
                    </div>

                    <p v-if="item.notes" class="small text-muted bg-light rounded-2 p-2 mb-2">{{ item.notes }}</p>
                    <p v-if="item.sync_error" class="small text-danger mb-2">
                        <i class="fa-solid fa-circle-exclamation me-1"></i>{{ item.sync_error }}
                    </p>

                    <!-- Optional Record Transaction Toggle when Pending -->
                    <div v-if="item.occurrence_status !== 'paid' && item.amount > 0" class="p-2 rounded-2 bg-light-subtle border mb-2">
                        <div class="form-check mb-0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                :id="'rec-tx-' + item.occurrence_key"
                                v-model="recordTransactionFlags[item.occurrence_key]"
                            >
                            <label class="form-check-label small fw-medium text-dark" :for="'rec-tx-' + item.occurrence_key">
                                Also record as an expense transaction
                            </label>
                        </div>
                        <div v-if="recordTransactionFlags[item.occurrence_key] && activeBudgets.length > 0" class="row g-2 mt-2">
                            <div class="col-12 col-sm-6">
                                <label class="form-label text-muted mb-1" style="font-size: 0.72rem;">Budget Source</label>
                                <select
                                    v-model="recordBudgetIds[item.occurrence_key]"
                                    class="form-select form-select-sm shadow-none"
                                    @change="onRecordBudgetChange(item)"
                                >
                                    <option :value="null">No linked budget</option>
                                    <option v-for="b in activeBudgets" :key="b.id" :value="b.id">
                                        {{ b.budget_name }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label text-muted mb-1" style="font-size: 0.72rem;">Specific Tag</label>
                                <select
                                    v-model="recordBudgetItemIds[item.occurrence_key]"
                                    class="form-select form-select-sm shadow-none"
                                    :disabled="!recordBudgetIds[item.occurrence_key] || loadingTagsForBudget[recordBudgetIds[item.occurrence_key]] || !getTagsForBudget(recordBudgetIds[item.occurrence_key]).length"
                                >
                                    <option :value="null">
                                        {{
                                            !recordBudgetIds[item.occurrence_key]
                                                ? 'Select budget first'
                                                : (loadingTagsForBudget[recordBudgetIds[item.occurrence_key]]
                                                    ? 'Loading tags...'
                                                    : (getTagsForBudget(recordBudgetIds[item.occurrence_key]).length ? 'No Tag' : 'No tags'))
                                        }}
                                    </option>
                                    <option
                                        v-for="tag in getTagsForBudget(recordBudgetIds[item.occurrence_key])"
                                        :key="tag.id"
                                        :value="tag.id"
                                    >
                                        {{ tag.tag ? `#${tag.tag} (${tag.item_name})` : tag.item_name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div v-if="item.occurrence_status === 'paid' && item.transaction_id" class="small text-success mb-2">
                        <i class="fa-solid fa-receipt me-1"></i>Expense transaction #{{ item.transaction_id }} recorded.
                    </div>

                    <!-- Actions -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                        <div class="d-flex flex-wrap gap-1">
                            <button
                                v-if="item.occurrence_status !== 'paid'"
                                type="button"
                                class="btn btn-sm btn-success rounded-pill px-3 fw-semibold"
                                :disabled="updatingOccurrenceKey === item.occurrence_key"
                                @click="setOccurrenceStatus(item, 'paid')"
                            >
                                <i class="fa-solid fa-check me-1"></i>Mark Paid
                            </button>
                            <button
                                v-else
                                type="button"
                                class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold"
                                :disabled="updatingOccurrenceKey === item.occurrence_key"
                                @click="setOccurrenceStatus(item, 'pending')"
                            >
                                <i class="fa-solid fa-rotate-left me-1"></i>Mark Unpaid
                            </button>

                            <button
                                v-if="item.occurrence_status === 'pending'"
                                type="button"
                                class="btn btn-sm btn-outline-secondary rounded-pill px-3"
                                :disabled="updatingOccurrenceKey === item.occurrence_key"
                                @click="setOccurrenceStatus(item, 'skipped')"
                            >
                                Skip
                            </button>
                        </div>

                        <div class="d-flex gap-1">
                            <button
                                type="button"
                                class="btn btn-sm btn-light border rounded-pill px-3"
                                @click="editFromDayDetail(item.billing_reminder_id)"
                            >
                                <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                @click="deleteBilling(item.billing_reminder_id, item.title)"
                            >
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="offcanvas-footer p-3 border-top bg-body-tertiary d-flex align-items-center justify-content-between gap-2 flex-shrink-0">
            <button type="button" class="btn btn-outline-primary rounded-pill px-3 fw-semibold" @click="addBillingFromDayDetail">
                <i class="fa-solid fa-plus me-1"></i>Add Billing
            </button>
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold border-0" data-bs-dismiss="offcanvas">
                Close
            </button>
        </div>
    </div>

    <!-- Google Calendar Settings Modal -->
    <div class="modal fade" id="googleCalendarModal" tabindex="-1" aria-labelledby="googleCalendarModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0" id="googleCalendarModalLabel">
                        <i class="fa-brands fa-google text-primary me-2"></i>Google Calendar Settings
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <span class="text-uppercase small fw-bold text-muted d-block mb-1">Connected Account</span>
                        <div class="fw-semibold text-dark">{{ googleStatus.google_email || 'Google Account' }}</div>
                        <small v-if="googleStatus.last_synced_at" class="text-muted">
                            Last synced: {{ formatDateTime(googleStatus.last_synced_at) }}
                        </small>
                    </div>

                    <div class="mb-3">
                        <label for="google_target_calendar" class="form-label small fw-semibold text-dark">
                            Target Google Calendar
                        </label>
                        <div v-if="loadingCalendars" class="small text-muted py-2">
                            <span class="spinner-border spinner-border-sm me-2"></span>Loading calendars...
                        </div>
                        <select
                            v-else
                            id="google_target_calendar"
                            v-model="selectedCalendarId"
                            class="form-select shadow-none"
                        >
                            <option value="primary">Primary Calendar</option>
                            <option v-for="cal in googleCalendars" :key="cal.id" :value="cal.id">
                                {{ cal.summary }}{{ cal.primary ? ' (Primary)' : '' }}
                            </option>
                        </select>
                    </div>

                    <div v-if="calendarListError" class="alert alert-warning small py-2 mb-0">
                        {{ calendarListError }}
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-danger rounded-pill px-3" @click="disconnectGoogleCalendar">
                        <i class="fa-solid fa-link-slash me-1"></i>Disconnect
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" :disabled="savingGoogleSettings" @click="saveGoogleSettings">
                            {{ savingGoogleSettings ? 'Saving...' : 'Save Calendar' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    export default {
        data() {
            const now = new Date();
            return {
                currentYear: now.getFullYear(),
                currentMonth: now.getMonth(), // 0-indexed
                viewMode: 'grid',
                statusFilter: 'all',
                isLoading: true,
                loadError: '',
                occurrences: [],
                summary: {
                    due_this_month_count: 0,
                    pending_count: 0,
                    upcoming_reminders_count: 0,
                    overdue_count: 0,
                    paid_count: 0,
                    total_due: 0,
                    total_paid: 0,
                },
                categories: [],
                activeBudgets: [],
                selectedDay: null,
                recordTransactionFlags: {},
                recordBudgetIds: {},
                recordBudgetItemIds: {},
                budgetTagsByBudgetId: {},
                loadingTagsForBudget: {},
                updatingOccurrenceKey: null,
                isSubmitting: false,
                formAlertError: '',
                formErrors: {},
                form: this.defaultForm(),
                // Google Calendar state
                googleStatusLoading: true,
                googleStatus: {
                    configured: false,
                    connected: false,
                    google_email: null,
                    calendar_id: 'primary',
                    calendar_summary: null,
                    last_synced_at: null,
                },
                isConnectingGoogle: false,
                isSyncingAll: false,
                loadingCalendars: false,
                savingGoogleSettings: false,
                googleCalendars: [],
                selectedCalendarId: 'primary',
                calendarListError: '',
                weekdayHeaders: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
            };
        },
        computed: {
            currentMonthParam() {
                const m = String(this.currentMonth + 1).padStart(2, '0');
                return `${this.currentYear}-${m}`;
            },
            currentMonthLabel() {
                return new Date(this.currentYear, this.currentMonth, 1).toLocaleDateString('en-US', {
                    month: 'long',
                    year: 'numeric',
                });
            },
            todayIso() {
                return this.toIsoDate(new Date());
            },
            filteredOccurrences() {
                if (this.statusFilter === 'all') {
                    return this.occurrences;
                }
                if (this.statusFilter === 'pending') {
                    return this.occurrences.filter((o) => o.occurrence_status === 'pending');
                }
                if (this.statusFilter === 'overdue') {
                    return this.occurrences.filter((o) => o.display_status === 'overdue');
                }
                if (this.statusFilter === 'paid') {
                    return this.occurrences.filter((o) => o.occurrence_status === 'paid');
                }
                return this.occurrences;
            },
            occurrencesByDate() {
                const map = new Map();
                for (const item of this.filteredOccurrences) {
                    const key = item.occurrence_date;
                    if (!map.has(key)) {
                        map.set(key, []);
                    }
                    map.get(key).push(item);
                }
                return map;
            },
            calendarCells() {
                const firstOfMonth = new Date(this.currentYear, this.currentMonth, 1);
                const startOffset = firstOfMonth.getDay();
                const gridStart = new Date(this.currentYear, this.currentMonth, 1 - startOffset);

                const daysInMonth = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
                const totalCells = startOffset + daysInMonth > 35 ? 42 : 35;

                const cells = [];
                for (let i = 0; i < totalCells; i++) {
                    const cellDate = new Date(gridStart.getFullYear(), gridStart.getMonth(), gridStart.getDate() + i);
                    const iso = this.toIsoDate(cellDate);
                    cells.push({
                        date: iso,
                        dayNumber: cellDate.getDate(),
                        inCurrentMonth: cellDate.getMonth() === this.currentMonth,
                        isToday: iso === this.todayIso,
                        items: this.occurrencesByDate.get(iso) || [],
                    });
                }

                return cells;
            },
            selectedDayItems() {
                if (!this.selectedDay) return [];
                return this.occurrences.filter((item) => item.occurrence_date === this.selectedDay);
            },
        },
        methods: {
            defaultForm(date = null) {
                return {
                    id: null,
                    title: '',
                    notes: '',
                    amount: '',
                    category_id: null,
                    billing_type: 'one_time',
                    due_date: date || this.toIsoDate(new Date()),
                    recurrence_frequency: 'monthly',
                    recurrence_end_date: '',
                    reminder_days_before: 1,
                    is_active: true,
                    sync_to_google: Boolean(this.googleStatus?.connected),
                };
            },
            toIsoDate(date) {
                const y = date.getFullYear();
                const m = String(date.getMonth() + 1).padStart(2, '0');
                const d = String(date.getDate()).padStart(2, '0');
                return `${y}-${m}-${d}`;
            },
            async fetchOccurrences() {
                this.isLoading = true;
                this.loadError = '';
                try {
                    const res = await axios.get('/api/calendar/occurrences', {
                        params: { month: this.currentMonthParam },
                    });
                    this.occurrences = Array.isArray(res.data?.occurrences) ? res.data.occurrences : [];
                    this.summary = res.data?.summary || this.summary;
                } catch (error) {
                    this.loadError = error.response?.data?.message || 'Failed to load billing calendar.';
                } finally {
                    this.isLoading = false;
                }
            },
            async loadCategories() {
                try {
                    const res = await axios.get('/api/categories', {
                        params: { type: 2 },
                    });
                    this.categories = Array.isArray(res.data)
                        ? res.data.filter((cat) => Number(cat.type) === 2)
                        : [];
                } catch {
                    this.categories = [];
                }
            },
            async loadActiveBudgets() {
                try {
                    const res = await axios.get('/budgets/active');
                    this.activeBudgets = Array.isArray(res.data) ? res.data : [];
                } catch {
                    this.activeBudgets = [];
                }
            },
            async fetchGoogleStatus() {
                this.googleStatusLoading = true;
                try {
                    const res = await axios.get('/api/calendar/google/status');
                    this.googleStatus = res.data || this.googleStatus;
                    this.selectedCalendarId = this.googleStatus.calendar_id || 'primary';
                } catch {
                    // Ignore silently; status defaults to not configured/disconnected
                } finally {
                    this.googleStatusLoading = false;
                }
            },
            prevMonth() {
                if (this.currentMonth === 0) {
                    this.currentMonth = 11;
                    this.currentYear -= 1;
                } else {
                    this.currentMonth -= 1;
                }
                this.fetchOccurrences();
            },
            nextMonth() {
                if (this.currentMonth === 11) {
                    this.currentMonth = 0;
                    this.currentYear += 1;
                } else {
                    this.currentMonth += 1;
                }
                this.fetchOccurrences();
            },
            goToToday() {
                const now = new Date();
                this.currentYear = now.getFullYear();
                this.currentMonth = now.getMonth();
                this.fetchOccurrences();
            },
            openAddBilling(date = null) {
                this.formErrors = {};
                this.formAlertError = '';
                this.form = this.defaultForm(date);
                this.openModal('billingCanvas');
                this.$nextTick(() => {
                    document.getElementById('billing_title')?.focus();
                });
            },
            async openEditBilling(id) {
                this.formErrors = {};
                this.formAlertError = '';
                try {
                    const res = await axios.get(`/api/calendar/${id}`);
                    const item = res.data;
                    this.form = {
                        id: item.id,
                        title: item.title || '',
                        notes: item.notes || '',
                        amount: item.amount ?? 0,
                        category_id: item.category_id ?? null,
                        billing_type: item.billing_type || 'one_time',
                        due_date: item.due_date ? String(item.due_date).split('T')[0] : this.todayIso,
                        recurrence_frequency: item.recurrence_frequency || 'monthly',
                        recurrence_end_date: item.recurrence_end_date ? String(item.recurrence_end_date).split('T')[0] : '',
                        reminder_days_before: item.reminder_days_before ?? 1,
                        is_active: Boolean(item.is_active),
                        sync_to_google: Boolean(item.sync_to_google),
                    };
                    this.openModal('billingCanvas');
                } catch (error) {
                    this.$swal('Error!', error.response?.data?.message || 'Failed to load billing details.', 'error');
                }
            },
            openDayDetail(date) {
                this.selectedDay = date;
                this.openModal('dayDetailCanvas');
            },
            addBillingFromDayDetail() {
                const targetDate = this.selectedDay || this.todayIso;
                this.runAfterOffcanvasHidden('dayDetailCanvas', () => {
                    this.openAddBilling(targetDate);
                });
            },
            editFromDayDetail(id) {
                this.runAfterOffcanvasHidden('dayDetailCanvas', () => {
                    this.openEditBilling(id);
                });
            },
            runAfterOffcanvasHidden(canvasId, callback) {
                const el = document.getElementById(canvasId);
                if (el && el.classList.contains('show')) {
                    const onHidden = () => {
                        el.removeEventListener('hidden.bs.offcanvas', onHidden);
                        callback();
                    };
                    el.addEventListener('hidden.bs.offcanvas', onHidden);
                    this.closeModal(canvasId);
                } else {
                    this.closeModal(canvasId);
                    callback();
                }
            },
            clearFormError(field) {
                if (this.formErrors[field]) {
                    const next = { ...this.formErrors };
                    delete next[field];
                    this.formErrors = next;
                }
                if (Object.keys(this.formErrors).length === 0) {
                    this.formAlertError = '';
                }
            },
            validateBillingForm() {
                const nextErrors = {};
                if (!String(this.form.title || '').trim()) {
                    nextErrors.title = 'Please enter a billing title.';
                }
                const rawAmount = this.form.amount;
                if (rawAmount === '' || rawAmount === null || rawAmount === undefined || Number.isNaN(Number(rawAmount))) {
                    nextErrors.amount = 'Please enter a valid amount.';
                } else if (Number(rawAmount) < 0) {
                    nextErrors.amount = 'Amount cannot be negative.';
                }
                if (!this.form.due_date) {
                    nextErrors.due_date = 'Please select a due date.';
                }
                if (this.form.billing_type === 'recurring' && !this.form.recurrence_frequency) {
                    nextErrors.recurrence_frequency = 'Please choose a frequency.';
                }
                if (this.form.billing_type === 'recurring' && this.form.recurrence_end_date && this.form.recurrence_end_date < this.form.due_date) {
                    nextErrors.recurrence_end_date = 'End date must be on or after the first due date.';
                }

                this.formErrors = nextErrors;
                if (Object.keys(nextErrors).length > 0) {
                    this.formAlertError = 'Please fix the highlighted fields before saving.';
                    return false;
                }
                this.formAlertError = '';
                return true;
            },
            async submitBilling() {
                if (this.isSubmitting || !this.validateBillingForm()) return;

                this.isSubmitting = true;
                const isEditing = Boolean(this.form.id);
                const payload = {
                    title: String(this.form.title).trim(),
                    notes: this.form.notes || null,
                    amount: Number(this.form.amount),
                    category_id: this.form.category_id ? Number(this.form.category_id) : null,
                    billing_type: this.form.billing_type,
                    due_date: this.form.due_date,
                    recurrence_frequency: this.form.billing_type === 'recurring' ? this.form.recurrence_frequency : null,
                    recurrence_end_date: this.form.billing_type === 'recurring' && this.form.recurrence_end_date
                        ? this.form.recurrence_end_date
                        : null,
                    reminder_days_before: Number(this.form.reminder_days_before ?? 1),
                    is_active: Boolean(this.form.is_active),
                    sync_to_google: Boolean(this.form.sync_to_google),
                };

                try {
                    const url = isEditing ? `/api/calendar/${this.form.id}` : '/api/calendar';
                    const method = isEditing ? 'put' : 'post';
                    const res = await axios[method](url, payload);

                    this.closeModal('billingCanvas');
                    await this.fetchOccurrences();

                    const syncError = res.data?.google_sync?.error;
                    if (syncError) {
                        this.$swal({
                            icon: 'warning',
                            title: isEditing ? 'Billing Updated (Sync Warning)' : 'Billing Saved (Sync Warning)',
                            text: `Saved locally, but Google Calendar sync reported: ${syncError}`,
                        });
                    } else {
                        this.$swal({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: isEditing ? 'Updated!' : 'Saved!',
                            text: res.data?.google_sync?.synced
                                ? 'Billing saved and synced to Google Calendar.'
                                : 'Billing reminder saved.',
                            showConfirmButton: false,
                            timer: 3500,
                            timerProgressBar: true,
                        });
                    }
                } catch (error) {
                    const serverErrors = error.response?.data?.errors;
                    if (error.response?.status === 422 && serverErrors) {
                        const mapped = {};
                        for (const [k, v] of Object.entries(serverErrors)) {
                            if (Array.isArray(v) && v.length > 0) mapped[k] = v[0];
                        }
                        this.formErrors = mapped;
                        this.formAlertError = error.response?.data?.message || 'Validation failed.';
                    } else {
                        this.formAlertError = error.response?.data?.message || 'Failed to save billing reminder.';
                    }
                } finally {
                    this.isSubmitting = false;
                }
            },
            getTagsForBudget(budgetId) {
                if (!budgetId) return [];
                return this.budgetTagsByBudgetId[budgetId] || [];
            },
            async onRecordBudgetChange(item) {
                const budgetId = this.recordBudgetIds[item.occurrence_key];
                this.recordBudgetItemIds[item.occurrence_key] = null;

                if (!budgetId || this.budgetTagsByBudgetId[budgetId]) {
                    return;
                }

                this.loadingTagsForBudget[budgetId] = true;
                try {
                    const res = await axios.get(`/budget-items/${budgetId}`);
                    this.budgetTagsByBudgetId[budgetId] = Array.isArray(res.data) ? res.data : [];
                } catch {
                    this.budgetTagsByBudgetId[budgetId] = [];
                } finally {
                    this.loadingTagsForBudget[budgetId] = false;
                }
            },
            async setOccurrenceStatus(item, nextStatus) {
                if (this.updatingOccurrenceKey) return;
                this.updatingOccurrenceKey = item.occurrence_key;

                const isRecordingTx = nextStatus === 'paid' && Boolean(this.recordTransactionFlags[item.occurrence_key]);
                const selectedBudgetId = this.recordBudgetIds[item.occurrence_key] || null;
                const selectedBudgetItemId = selectedBudgetId ? (this.recordBudgetItemIds[item.occurrence_key] || null) : null;

                try {
                    await axios.post(`/api/calendar/${item.billing_reminder_id}/occurrence-status`, {
                        occurrence_date: item.occurrence_date,
                        status: nextStatus,
                        record_transaction: isRecordingTx,
                        budget_id: selectedBudgetId,
                        budget_item_id: isRecordingTx ? selectedBudgetItemId : null,
                    });

                    await this.fetchOccurrences();
                    this.$swal({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: nextStatus === 'paid' ? 'Marked as Paid' : (nextStatus === 'skipped' ? 'Marked as Skipped' : 'Marked as Pending'),
                        showConfirmButton: false,
                        timer: 2500,
                        timerProgressBar: true,
                    });
                } catch (error) {
                    this.$swal('Error!', error.response?.data?.message || 'Failed to update occurrence status.', 'error');
                } finally {
                    this.updatingOccurrenceKey = null;
                }
            },
            deleteBilling(id, title) {
                this.$swal({
                    title: 'Delete Billing Reminder?',
                    text: `Delete "${title}"? Recurring schedules and linked Google Calendar events will also be removed.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it',
                }).then(async (result) => {
                    if (!result.isConfirmed) return;
                    try {
                        await axios.delete(`/api/calendar/${id}`);
                        await this.fetchOccurrences();
                        this.$swal({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Deleted',
                            text: 'Billing reminder deleted.',
                            showConfirmButton: false,
                            timer: 2500,
                        });
                    } catch (error) {
                        this.$swal('Error!', error.response?.data?.message || 'Failed to delete billing reminder.', 'error');
                    }
                });
            },
            async connectGoogleCalendar() {
                this.isConnectingGoogle = true;
                try {
                    const res = await axios.get('/api/calendar/google/connect');
                    if (res.data?.url) {
                        window.location.href = res.data.url;
                    }
                } catch (error) {
                    this.$swal('Google Calendar', error.response?.data?.message || 'Unable to start Google OAuth connection.', 'warning');
                    this.isConnectingGoogle = false;
                }
            },
            async openGoogleSettingsModal() {
                const modalEl = document.getElementById('googleCalendarModal');
                if (modalEl && window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }

                this.loadingCalendars = true;
                this.calendarListError = '';
                try {
                    const res = await axios.get('/api/calendar/google/calendars');
                    this.googleCalendars = Array.isArray(res.data?.calendars) ? res.data.calendars : [];
                } catch (error) {
                    this.calendarListError = error.response?.data?.message || 'Unable to fetch calendar list.';
                } finally {
                    this.loadingCalendars = false;
                }
            },
            async saveGoogleSettings() {
                this.savingGoogleSettings = true;
                try {
                    const selected = this.googleCalendars.find((c) => c.id === this.selectedCalendarId);
                    await axios.put('/api/calendar/google/settings', {
                        calendar_id: this.selectedCalendarId,
                        calendar_summary: selected ? selected.summary : 'Primary Calendar',
                    });
                    await this.fetchGoogleStatus();
                    const modalEl = document.getElementById('googleCalendarModal');
                    if (modalEl && window.bootstrap) {
                        window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    }
                    this.$swal({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Calendar Updated',
                        showConfirmButton: false,
                        timer: 2500,
                    });
                } catch (error) {
                    this.$swal('Error!', error.response?.data?.message || 'Failed to update Google Calendar settings.', 'error');
                } finally {
                    this.savingGoogleSettings = false;
                }
            },
            async syncAllToGoogle() {
                this.isSyncingAll = true;
                try {
                    const res = await axios.post('/api/calendar/google/sync');
                    await Promise.all([this.fetchOccurrences(), this.fetchGoogleStatus()]);
                    const synced = Number(res.data?.synced) || 0;
                    const failed = Number(res.data?.failed) || 0;
                    this.$swal({
                        icon: failed > 0 ? 'warning' : 'success',
                        title: 'Google Calendar Sync Complete',
                        text: failed > 0
                            ? `${synced} synced, ${failed} failed.`
                            : `${synced} billing reminder${synced === 1 ? '' : 's'} synced to Google Calendar.`,
                    });
                } catch (error) {
                    this.$swal('Sync Failed', error.response?.data?.message || 'Could not sync with Google Calendar.', 'error');
                } finally {
                    this.isSyncingAll = false;
                }
            },
            async disconnectGoogleCalendar() {
                try {
                    await axios.post('/api/calendar/google/disconnect');
                    const modalEl = document.getElementById('googleCalendarModal');
                    if (modalEl && window.bootstrap) {
                        window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    }
                    await Promise.all([this.fetchGoogleStatus(), this.fetchOccurrences()]);
                    this.$swal({
                        toast: true,
                        position: 'top-end',
                        icon: 'info',
                        title: 'Google Calendar Disconnected',
                        showConfirmButton: false,
                        timer: 2500,
                    });
                } catch (error) {
                    this.$swal('Error!', error.response?.data?.message || 'Failed to disconnect.', 'error');
                }
            },
            showGoogleSetupInfo() {
                this.$swal({
                    icon: 'info',
                    title: 'Google Calendar OAuth Setup',
                    text: 'Set GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, and GOOGLE_REDIRECT_URI in your .env file to enable Google Calendar sync.',
                });
            },
            handleOAuthRedirectFeedback() {
                const { google_connected, google_error } = this.$route.query;
                if (google_connected) {
                    this.$swal({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Google Calendar Connected',
                        showConfirmButton: false,
                        timer: 3500,
                    });
                    this.$router.replace({ path: '/calendar' });
                } else if (google_error) {
                    this.$swal('Google Connection Failed', String(google_error), 'error');
                    this.$router.replace({ path: '/calendar' });
                }
            },
            chipClass(status) {
                return {
                    'bg-danger-subtle text-danger border-danger-subtle': status === 'overdue',
                    'bg-warning-subtle text-warning-emphasis border-warning-subtle': status === 'due_soon',
                    'bg-success-subtle text-success-emphasis border-success-subtle': status === 'paid',
                    'bg-primary-subtle text-primary border-primary-subtle': status === 'upcoming',
                    'bg-secondary-subtle text-secondary border-secondary-subtle': status === 'skipped',
                };
            },
            statusBadgeClass(status) {
                return this.chipClass(status);
            },
            formatStatusLabel(status) {
                const map = {
                    overdue: 'Overdue',
                    due_soon: 'Due Soon',
                    paid: 'Paid',
                    upcoming: 'Upcoming',
                    skipped: 'Skipped',
                };
                return map[status] || 'Pending';
            },
            formatFrequency(freq) {
                const map = {
                    weekly: 'Weekly',
                    monthly: 'Monthly',
                    quarterly: 'Quarterly',
                    yearly: 'Yearly',
                };
                return map[freq] || 'Recurring';
            },
            formatReminderLead(days) {
                const d = Number(days ?? 0);
                if (d === 0) return 'On due date';
                if (d === 1) return '1 day before';
                if (d === 7) return '1 week before';
                return `${d} days before`;
            },
            formatCompactPeso(amount) {
                const n = Number(amount) || 0;
                if (n >= 1000) {
                    return '₱' + (n / 1000).toFixed(n % 1000 === 0 ? 0 : 1) + 'k';
                }
                return '₱' + n.toLocaleString();
            },
            formatDisplayDate(iso) {
                if (!iso) return '';
                const [y, m, d] = iso.split('-').map(Number);
                return new Date(y, m - 1, d).toLocaleDateString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                });
            },
            formatFullDate(iso) {
                if (!iso) return '';
                const [y, m, d] = iso.split('-').map(Number);
                return new Date(y, m - 1, d).toLocaleDateString('en-US', {
                    weekday: 'long',
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                });
            },
            formatWeekday(iso) {
                if (!iso) return '';
                const [y, m, d] = iso.split('-').map(Number);
                return new Date(y, m - 1, d).toLocaleDateString('en-US', { weekday: 'long' });
            },
            formatDateTime(iso) {
                if (!iso) return '';
                return new Date(iso).toLocaleString();
            },
        },
        async mounted() {
            this.handleOAuthRedirectFeedback();
            await Promise.all([
                this.fetchOccurrences(),
                this.fetchGoogleStatus(),
                this.loadCategories(),
                this.loadActiveBudgets(),
            ]);
        },
    };
</script>

<style scoped>
    .calendar-pill,
    .status-pill {
        padding: 0.32rem 0.75rem;
        gap: 0.45rem;
        line-height: 1.1;
    }

    .sync-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: var(--bs-success);
        box-shadow: 0 0 0 2px rgba(var(--bs-success-rgb), 0.22);
    }

    .calendar-weekdays,
    .calendar-days-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
    }

    .calendar-weekday-cell {
        padding: 0.65rem 0.75rem;
        text-align: center;
        border-right: 1px solid var(--bs-border-color-translucent);
    }

    .calendar-weekday-cell:last-child {
        border-right: 0;
    }

    .calendar-day-cell {
        min-height: 112px;
        padding: 0.5rem;
        border-right: 1px solid var(--bs-border-color-translucent);
        border-bottom: 1px solid var(--bs-border-color-translucent);
        background-color: #fff;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .calendar-day-cell:nth-child(7n) {
        border-right: 0;
    }

    .calendar-day-cell:hover {
        background-color: rgba(var(--bs-primary-rgb), 0.03);
    }

    .calendar-day-cell.is-outside-month {
        background-color: rgba(var(--bs-secondary-rgb), 0.04);
    }

    .calendar-day-cell.is-today {
        background-color: rgba(var(--bs-primary-rgb), 0.045);
    }

    .day-number.badge {
        width: 24px;
        height: 24px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }

    .day-quick-add {
        opacity: 0;
        transition: opacity 0.15s ease;
    }

    .calendar-day-cell:hover .day-quick-add {
        opacity: 1;
    }

    .billing-chip {
        width: 100%;
        line-height: 1.2;
        transition: transform 0.1s ease, filter 0.15s ease;
    }

    .billing-chip:hover {
        filter: brightness(0.97);
    }

    @media (max-width: 767.98px) {
        .calendar-day-cell {
            min-height: 76px;
            padding: 0.35rem;
        }
    }
</style>
