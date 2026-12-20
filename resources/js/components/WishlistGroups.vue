<template>
    <div class="container-fluid">
        <div class="card shadow-sm border border-secondary-subtle rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center">
                    <div class="icon-box bg-primary-subtle text-primary me-3 px-3 py-2 rounded-pill">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold">Wishlist Groups</h5>
                        <small class="text-muted">Organize wishlist goals, sync budget sources, or disable groups from dropdown options.</small>
                    </div>
                </div>
                <router-link to="/wishlists" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i>Back to Wishlists
                </router-link>
            </div>

            <div class="card-body">
                <!-- Toolbar -->
                <div class="row g-3 mb-4 align-items-center">
                    <div class="col-md-5 d-flex gap-2 align-items-center">
                        <button class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" @click="add()">
                            <i class="fa-solid fa-plus me-2"></i>Add Group
                        </button>
                    </div>

                    <div class="col-md-7 d-flex flex-wrap gap-2 align-items-center justify-content-md-end">
                        <!-- Status Filter Pills -->
                        <div class="btn-group btn-group-sm rounded-pill border bg-light p-1 shadow-sm" role="group" aria-label="Filter groups by status">
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 fw-semibold border-0"
                                :class="statusFilter === 'all' ? 'btn-primary shadow-sm' : 'text-secondary bg-transparent'"
                                @click="statusFilter = 'all'"
                            >
                                All <span class="ms-1 opacity-75">({{ statusCounts.all }})</span>
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 fw-semibold border-0"
                                :class="statusFilter === 'enabled' ? 'btn-success shadow-sm' : 'text-secondary bg-transparent'"
                                @click="statusFilter = 'enabled'"
                            >
                                <i class="fa-solid fa-circle-check me-1 small"></i>Enabled
                                <span class="ms-1 opacity-75">({{ statusCounts.enabled }})</span>
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 fw-semibold border-0"
                                :class="statusFilter === 'disabled' ? 'btn-secondary shadow-sm' : 'text-secondary bg-transparent'"
                                @click="statusFilter = 'disabled'"
                            >
                                <i class="fa-solid fa-ban me-1 small"></i>Disabled
                                <span class="ms-1 opacity-75">({{ statusCounts.disabled }})</span>
                            </button>
                        </div>

                        <!-- Search Input -->
                        <div class="input-group input-group-sm rounded-pill overflow-hidden shadow-sm" style="max-width: 260px;">
                            <span class="input-group-text bg-light border-secondary-subtle border-end-0 text-muted rounded-start-pill ps-3">
                                <i class="fa-solid fa-magnifying-glass small"></i>
                            </span>
                            <BFormInput
                                v-model="filter"
                                placeholder="Search groups..."
                                size="sm"
                                class="border-secondary-subtle border-start-0 shadow-none fw-medium text-secondary"
                                :class="filter ? 'border-end-0' : 'rounded-end-pill pe-3'"
                            />
                            <button
                                v-if="filter"
                                type="button"
                                class="btn btn-light border border-secondary-subtle border-start-0 text-muted rounded-end-pill pe-3"
                                @click="filter = ''"
                                title="Clear search"
                            >
                                <i class="fa-solid fa-xmark small"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-responsive rounded-3 overflow-hidden border border-secondary-subtle">
                    <BTable
                        :items="filteredGroups"
                        :fields="fields"
                        :per-page="perPage"
                        :current-page="currentPage"
                        :busy="isTableLoading"
                        :tbody-tr-class="getRowClass"
                        show-empty
                        hover
                        small
                        class="align-middle border-top mb-0"
                        thead-class="table-light text-uppercase small fw-bold"
                    >
                        <template #table-busy>
                            <div class="text-center text-primary my-4 py-4">
                                <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                                <span class="fw-medium text-secondary">Loading wishlist groups...</span>
                            </div>
                        </template>

                        <template #empty>
                            <div class="text-center py-4 text-muted">
                                <i class="fa-regular fa-folder-open mb-2 fs-4 opacity-50 d-block"></i>
                                <span class="small fw-medium">No wishlist groups match the current filter.</span>
                            </div>
                        </template>

                        <template #cell(name)="{ item }">
                            <div class="fw-semibold text-dark">{{ item.name }}</div>
                            <div v-if="item.notes" class="small text-muted text-truncate" style="max-width: 280px;" :title="item.notes">
                                {{ item.notes }}
                            </div>
                        </template>

                        <template #cell(type)="{ item }">
                            <span
                                class="badge rounded-pill px-2 py-1"
                                :class="getTypeBadge(item.type).class"
                            >
                                <i :class="getTypeBadge(item.type).icon" class="me-1"></i>
                                {{ getTypeBadge(item.type).label }}
                            </span>
                        </template>

                        <template #cell(target_date)="{ item }">
                            <span class="small text-secondary">
                                {{ item.target_date ? formatShortDate(item.target_date) : '—' }}
                            </span>
                        </template>

                        <template #cell(items_count)="{ item }">
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">
                                {{ item.items_count ?? 0 }} {{ (item.items_count ?? 0) === 1 ? 'item' : 'items' }}
                            </span>
                        </template>

                        <template #cell(budget)="{ item }">
                            <span
                                v-if="item.budget"
                                class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"
                            >
                                <i class="fa-solid fa-wallet me-1"></i>{{ item.budget.budget_name }}
                            </span>
                            <span v-else class="small text-muted fst-italic">Not tagged</span>
                        </template>

                        <template #cell(is_active)="{ item }">
                            <span
                                class="badge rounded-pill px-2 py-1 border d-inline-flex align-items-center gap-1"
                                :class="isGroupEnabled(item)
                                    ? 'bg-success-subtle text-success-emphasis border-success-subtle'
                                    : 'bg-secondary-subtle text-secondary-emphasis border-secondary-subtle'"
                            >
                                <i :class="isGroupEnabled(item) ? 'fa-solid fa-circle-check' : 'fa-solid fa-ban'" style="font-size: 0.72rem;"></i>
                                {{ isGroupEnabled(item) ? 'Enabled' : 'Disabled' }}
                            </span>
                        </template>

                        <template #cell(actions)="{ item }">
                            <div class="d-flex justify-content-end gap-1">
                                <button
                                    type="button"
                                    class="btn btn-sm rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1 shadow-sm"
                                    :class="isGroupEnabled(item)
                                        ? 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle'
                                        : 'bg-success-subtle text-success-emphasis border border-success-subtle'"
                                    :title="isGroupEnabled(item) ? 'Disable group (hide from options)' : 'Enable group'"
                                    @click="toggleGroupStatus(item)"
                                >
                                    <i :class="isGroupEnabled(item) ? 'fa-solid fa-ban fa-xs' : 'fa-solid fa-circle-check fa-xs'"></i>
                                    <span class="small fw-semibold">{{ isGroupEnabled(item) ? 'Disable' : 'Enable' }}</span>
                                </button>

                                <BButton
                                    size="sm"
                                    variant="light"
                                    class="btn-icon rounded-circle bg-warning-subtle border-warning-subtle text-warning-emphasis shadow-sm px-2 py-1"
                                    @click="edit(item)"
                                    title="Edit Group"
                                >
                                    <i class="fa-solid fa-pen-to-square small"></i>
                                </BButton>

                                <BButton
                                    size="sm"
                                    variant="danger"
                                    class="btn-icon rounded-circle bg-danger-subtle border-danger-subtle text-danger-emphasis shadow-sm px-2 py-1"
                                    @click="remove(item)"
                                    title="Delete Group"
                                >
                                    <i class="fa-solid fa-trash small"></i>
                                </BButton>
                            </div>
                        </template>
                    </BTable>

                    <div class="d-flex justify-content-between align-items-center mb-0 py-3 px-3 border-top">
                        <p class="mb-0 text-muted small fw-medium">
                            Showing {{ Number(startRow).toLocaleString() }}–{{ Number(endRow).toLocaleString() }}
                            of {{ Number(filteredGroups.length).toLocaleString() }} rows
                        </p>
                        <BPagination
                            v-model="currentPage"
                            :total-rows="filteredGroups.length"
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

    <!-- Create / Edit Group Offcanvas -->
    <div class="offcanvas offcanvas-end border-0 shadow" tabindex="-1" id="wishlistGroupCanvas" style="width: 480px;">
        <div class="offcanvas-header border-bottom py-3 px-4 flex-shrink-0">
            <h5 class="offcanvas-title fw-bolder d-flex align-items-center mb-0">
                <i class="fa-solid fa-layer-group text-primary me-3 fs-5"></i>
                <span class="text-dark">{{ form.id ? 'Edit' : 'New' }} Wishlist Group</span>
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <form @submit.prevent="submitForm" novalidate class="d-flex flex-column h-100 mb-0 overflow-hidden">
            <div class="offcanvas-body p-4 flex-grow-1" style="overflow-y: auto; min-height: 0;">
                <div class="mb-3">
                    <label for="group_name" class="form-label small fw-semibold text-muted mb-1">
                        Group Name <span class="text-danger">*</span>
                    </label>
                    <input
                        id="group_name"
                        type="text"
                        class="form-control"
                        :class="{ 'is-invalid': errors.name }"
                        placeholder="e.g. Palawan 2027, Family Gifts"
                        v-model="form.name"
                        @input="delete errors.name"
                        required
                    />
                    <div class="invalid-feedback" v-if="errors.name">{{ errors.name }}</div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="group_type" class="form-label small fw-semibold text-muted mb-1">Type</label>
                        <select id="group_type" class="form-select" v-model="form.type">
                            <option :value="null">Mixed / Any</option>
                            <option :value="1">Purchase</option>
                            <option :value="2">Travel</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="group_target_date" class="form-label small fw-semibold text-muted mb-1">Target Date (Optional)</label>
                        <input
                            id="group_target_date"
                            type="date"
                            class="form-control"
                            v-model="form.target_date"
                        />
                    </div>
                </div>

                <!-- Status Switcher -->
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted d-block mb-1">Availability</label>
                    <div class="btn-group w-100 rounded-pill overflow-hidden border p-1 bg-light" role="group">
                        <input type="radio" class="btn-check" name="group_active" id="group_enabled" :value="true" v-model="form.is_active">
                        <label
                            class="btn border-0 py-1 small fw-semibold rounded-pill"
                            :class="form.is_active ? 'bg-success-subtle text-success shadow-sm' : 'bg-transparent text-secondary opacity-50'"
                            for="group_enabled"
                        >
                            <i class="fa-solid fa-circle-check me-1"></i>Enabled
                        </label>

                        <input type="radio" class="btn-check" name="group_active" id="group_disabled" :value="false" v-model="form.is_active">
                        <label
                            class="btn border-0 py-1 small fw-semibold rounded-pill"
                            :class="!form.is_active ? 'bg-secondary-subtle text-dark shadow-sm' : 'bg-transparent text-secondary opacity-50'"
                            for="group_disabled"
                        >
                            <i class="fa-solid fa-ban me-1"></i>Disabled
                        </label>
                    </div>
                    <div class="form-text small">
                        Disabled groups are hidden from dropdown options when creating or editing wishlist items.
                    </div>
                </div>

                <!-- Budget Source Tagging -->
                <div class="p-3 rounded-3 bg-light-subtle border border-secondary-subtle mb-3">
                    <div class="small fw-semibold text-muted mb-2 d-flex align-items-center gap-1">
                        <i class="fa-solid fa-wallet text-primary small"></i>
                        <span>Budget Source Sync <span class="fw-normal">(Optional)</span></span>
                    </div>

                    <div class="mb-2">
                        <label for="group_canvas_budget" class="form-label extra-small text-muted mb-1">Active Budget Source</label>
                        <select
                            id="group_canvas_budget"
                            class="form-select form-select-sm"
                            v-model="form.budget_id"
                        >
                            <option :value="null">None (Not tagged to a budget)</option>
                            <option v-for="b in availableBudgets" :key="b.id" :value="b.id">
                                {{ b.budget_name }}
                            </option>
                        </select>
                    </div>

                    <div v-if="form.budget_id">
                        <label for="group_canvas_category" class="form-label extra-small text-muted mb-1">Budget Item Category</label>
                        <select
                            id="group_canvas_category"
                            class="form-select form-select-sm"
                            v-model="form.category_id"
                        >
                            <option :value="null" disabled>Select category</option>
                            <option v-for="cat in budgetCategories" :key="cat.id" :value="cat.id">
                                {{ cat.name }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="group_notes" class="form-label small fw-semibold text-muted mb-1">Notes (Optional)</label>
                    <textarea
                        id="group_notes"
                        rows="3"
                        class="form-control"
                        placeholder="Optional notes for this group..."
                        v-model="form.notes"
                    ></textarea>
                </div>
            </div>

            <div class="offcanvas-footer p-3 border-top bg-light d-flex align-items-center justify-content-end gap-2 flex-shrink-0 mt-auto">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold" data-bs-dismiss="offcanvas">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold" :disabled="isSubmitting">
                    <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1" role="status"></span>
                    <i v-else class="fa-solid fa-check me-1"></i>
                    {{ form.id ? 'Update Group' : 'Save Group' }}
                </button>
            </div>
        </form>
    </div>
</template>

<script>
export default {
    data() {
        return {
            isTableLoading: true,
            isSubmitting: false,
            groups: [],
            availableBudgets: [],
            budgetCategories: [],
            filter: '',
            statusFilter: 'all',
            perPage: 10,
            currentPage: 1,
            fields: [
                { key: 'name', label: 'Group Name', sortable: true },
                { key: 'type', label: 'Type', sortable: true },
                { key: 'target_date', label: 'Target Date', sortable: true },
                { key: 'items_count', label: 'Items', sortable: true },
                { key: 'budget', label: 'Budget Source' },
                { key: 'is_active', label: 'Status', sortable: true },
                { key: 'actions', label: 'Actions', thClass: 'text-end' },
            ],
            form: {
                id: null,
                name: '',
                type: null,
                target_date: '',
                notes: '',
                is_active: true,
                budget_id: null,
                category_id: null,
            },
            errors: {},
        };
    },
    watch: {
        filter() {
            this.currentPage = 1;
        },
        statusFilter() {
            this.currentPage = 1;
        },
    },
    computed: {
        statusCounts() {
            const all = this.groups.length;
            const enabled = this.groups.filter((g) => this.isGroupEnabled(g)).length;
            return {
                all,
                enabled,
                disabled: all - enabled,
            };
        },
        filteredGroups() {
            const q = (this.filter || '').trim().toLowerCase();

            return this.groups.filter((group) => {
                const enabled = this.isGroupEnabled(group);
                if (this.statusFilter === 'enabled' && !enabled) return false;
                if (this.statusFilter === 'disabled' && enabled) return false;

                if (!q) return true;

                const statusLabel = enabled ? 'enabled' : 'disabled';
                const typeLabel = this.getTypeBadge(group.type).label.toLowerCase();
                const searchable = [
                    group.name,
                    group.notes,
                    group.budget?.budget_name,
                    typeLabel,
                    statusLabel,
                ]
                    .filter(Boolean)
                    .map((v) => String(v).toLowerCase());

                return searchable.some((val) => val.includes(q));
            });
        },
        startRow() {
            return this.filteredGroups.length === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
        },
        endRow() {
            return Math.min(this.currentPage * this.perPage, this.filteredGroups.length);
        },
    },
    methods: {
        isGroupEnabled(group) {
            return group?.is_active !== false && Number(group?.is_active ?? 1) !== 0;
        },
        getRowClass(item) {
            if (!item) return '';
            return this.isGroupEnabled(item) ? '' : 'table-light opacity-75';
        },
        getTypeBadge(type) {
            if (Number(type) === 1) {
                return {
                    label: 'Purchase',
                    class: 'bg-primary-subtle text-primary border border-primary-subtle',
                    icon: 'fa-solid fa-bag-shopping',
                };
            }
            if (Number(type) === 2) {
                return {
                    label: 'Travel',
                    class: 'bg-info-subtle text-info-emphasis border border-info-subtle',
                    icon: 'fa-solid fa-plane',
                };
            }
            return {
                label: 'Mixed',
                class: 'bg-light text-secondary border',
                icon: 'fa-solid fa-layer-group',
            };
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
        async fetchGroups() {
            this.isTableLoading = true;
            this.groups = await this.fetchRecords({ url: '/api/wishlist-groups' });
            this.isTableLoading = false;
        },
        async fetchAvailableBudgets() {
            const budgets = await this.fetchRecords({ url: '/budgets/active' });
            this.availableBudgets = Array.isArray(budgets) ? budgets : [];
        },
        async fetchBudgetCategories() {
            const allCats = await this.fetchRecords({ url: '/api/categories' });
            const list = Array.isArray(allCats) ? allCats : [];
            const expenses = list.filter((c) => Number(c.type) === 2);
            this.budgetCategories = expenses.length ? expenses : list;
        },
        add() {
            this.errors = {};
            this.form = {
                id: null,
                name: '',
                type: null,
                target_date: '',
                notes: '',
                is_active: true,
                budget_id: null,
                category_id: this.budgetCategories[0]?.id || null,
            };
            this.openModal('wishlistGroupCanvas');
            this.$nextTick(() => {
                document.getElementById('group_name')?.focus();
            });
        },
        edit(item) {
            this.errors = {};
            const activeBudgetIds = new Set((this.availableBudgets || []).map((b) => Number(b.id)));
            const preselectedBudgetId = item.budget_id && activeBudgetIds.has(Number(item.budget_id))
                ? Number(item.budget_id)
                : null;

            this.form = {
                id: item.id,
                name: item.name || '',
                type: item.type ? Number(item.type) : null,
                target_date: item.target_date ? String(item.target_date).slice(0, 10) : '',
                notes: item.notes || '',
                is_active: this.isGroupEnabled(item),
                budget_id: preselectedBudgetId,
                category_id: item.category_id || this.budgetCategories[0]?.id || null,
            };
            this.openModal('wishlistGroupCanvas');
        },
        async submitForm() {
            if (this.isSubmitting) return;

            this.errors = {};
            const name = String(this.form.name || '').trim();
            if (!name) {
                this.errors = { name: 'Please enter a group name.' };
                return;
            }

            const payload = {
                name,
                type: this.form.type || null,
                target_date: this.form.target_date || null,
                notes: (this.form.notes || '').trim() || null,
                is_active: Boolean(this.form.is_active),
                budget_id: this.form.budget_id || null,
                category_id: this.form.budget_id ? (this.form.category_id || null) : null,
                strict_unique: true,
            };

            this.isSubmitting = true;
            try {
                const url = this.form.id ? `/api/wishlist-groups/${this.form.id}` : '/api/wishlist-groups';
                const method = this.form.id ? 'put' : 'post';
                await axios[method](url, payload);

                this.$swal({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: this.form.id ? 'Updated!' : 'Created!',
                    text: this.form.id ? 'Wishlist group updated successfully.' : 'Wishlist group created successfully.',
                    showConfirmButton: false,
                    timer: 3500,
                    timerProgressBar: true,
                });

                this.closeModal('wishlistGroupCanvas');
                await this.fetchGroups();
            } catch (error) {
                const serverErrors = error.response?.data?.errors;
                if (serverErrors) {
                    this.errors = Object.fromEntries(
                        Object.entries(serverErrors).map(([k, msgs]) => [k, msgs[0]])
                    );
                } else {
                    this.$swal('Error', error.response?.data?.message || 'Failed to save wishlist group.', 'error');
                }
            } finally {
                this.isSubmitting = false;
            }
        },
        async toggleGroupStatus(item) {
            try {
                const { data } = await axios.patch(`/api/wishlist-groups/${item.id}/toggle`);
                const updated = data?.data;
                if (updated) {
                    const idx = this.groups.findIndex((g) => Number(g.id) === Number(updated.id));
                    if (idx !== -1) {
                        this.groups.splice(idx, 1, updated);
                    } else {
                        await this.fetchGroups();
                    }
                } else {
                    await this.fetchGroups();
                }

                this.$swal({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Updated!',
                    text: data?.message || 'Group status updated.',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                });
            } catch (error) {
                this.$swal('Error', error.response?.data?.message || 'Failed to toggle group status.', 'error');
            }
        },
        remove(item) {
            const count = Number(item.items_count || 0);
            const confirmHtml = `
                <div class="p-3 rounded-3 bg-light border text-start mb-2">
                    <div class="fw-bold text-dark">${item.name}</div>
                    <div class="small text-muted">${count} linked wishlist ${count === 1 ? 'item' : 'items'}</div>
                </div>
                <div class="small text-muted">Deleting this group will move its items to Ungrouped.</div>
            `;

            this.deleteItem({
                url: `/api/wishlist-groups/${item.id}`,
                confirmTitle: 'Delete Wishlist Group?',
                confirmHtml,
                successMessage: `"${item.name}" deleted successfully.`,
                errorMessage: `Failed to delete "${item.name}".`,
                callback: () => {
                    this.fetchGroups();
                },
            });
        },
    },
    mounted() {
        this.fetchGroups();
        this.fetchAvailableBudgets();
        this.fetchBudgetCategories();
    },
};
</script>
