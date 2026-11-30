<template>
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h3 class="fw-bold mb-1">
                            <i class="fa-solid fa-shield-halved text-primary me-2"></i>PIN &amp; Security
                        </h3>
                        <p class="text-muted small mb-0">
                            Set up a 4–6 digit PC-style PIN for fast, one-step login.
                        </p>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="mb-0 fw-semibold">Quick Login PIN</h5>
                            <small class="text-muted" v-if="user.name">
                                Signed in as <strong>{{ user.name }}</strong> ({{ user.email }})
                            </small>
                        </div>
                        <span v-if="!loading" class="badge rounded-pill px-3 py-2" :class="hasPin ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'">
                            <i class="fa-solid me-1" :class="hasPin ? 'fa-circle-check' : 'fa-circle-minus'"></i>
                            {{ hasPin ? 'PIN Active' : 'Not Set' }}
                        </span>
                    </div>

                    <div class="card-body p-4">
                        <div v-if="loading" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                            Loading security settings...
                        </div>

                        <template v-else>
                            <div v-if="!migrationReady" class="alert alert-warning mb-4">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                                Database migration pending. Run <code>php artisan migrate</code> to enable Quick PIN login.
                            </div>

                            <form @submit.prevent="savePin">
                                <div class="mb-3">
                                    <label for="newPin" class="form-label fw-medium">
                                        {{ hasPin ? 'New PIN (4–6 digits)' : 'Create PIN (4–6 digits)' }}
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="fa-solid fa-key text-muted"></i>
                                        </span>
                                        <input
                                            id="newPin"
                                            :type="showPin ? 'text' : 'password'"
                                            inputmode="numeric"
                                            maxlength="6"
                                            class="form-control"
                                            :class="{ 'is-invalid': errors.pin }"
                                            v-model="form.pin"
                                            @input="sanitizePin('pin')"
                                            placeholder="Enter 4–6 numeric digits"
                                            autocomplete="off"
                                            required
                                        />
                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary"
                                            @click="showPin = !showPin"
                                            :title="showPin ? 'Hide PIN' : 'Show PIN'"
                                        >
                                            <i class="fa-regular" :class="showPin ? 'fa-eye-slash' : 'fa-eye'"></i>
                                        </button>
                                        <div class="invalid-feedback" v-if="errors.pin">{{ errors.pin }}</div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="confirmPin" class="form-label fw-medium">Confirm PIN</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="fa-solid fa-check-double text-muted"></i>
                                        </span>
                                        <input
                                            id="confirmPin"
                                            :type="showPin ? 'text' : 'password'"
                                            inputmode="numeric"
                                            maxlength="6"
                                            class="form-control"
                                            :class="{ 'is-invalid': errors.pin_confirmation }"
                                            v-model="form.pin_confirmation"
                                            @input="sanitizePin('pin_confirmation')"
                                            placeholder="Re-enter your PIN"
                                            autocomplete="off"
                                            required
                                        />
                                        <div class="invalid-feedback" v-if="errors.pin_confirmation">{{ errors.pin_confirmation }}</div>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="currentPassword" class="form-label fw-medium">Current Account Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="fa-solid fa-lock text-muted"></i>
                                        </span>
                                        <input
                                            id="currentPassword"
                                            type="password"
                                            class="form-control"
                                            :class="{ 'is-invalid': errors.current_password }"
                                            v-model="form.current_password"
                                            placeholder="Verify with your account password"
                                            autocomplete="current-password"
                                            required
                                        />
                                        <div class="invalid-feedback" v-if="errors.current_password">{{ errors.current_password }}</div>
                                    </div>
                                    <div class="form-text">
                                        Required to protect your account when setting or changing your quick PIN.
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                                    <button
                                        type="submit"
                                        class="btn btn-primary px-4 fw-semibold"
                                        :disabled="submitting || !migrationReady"
                                    >
                                        <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
                                        <i v-else class="fa-solid fa-floppy-disk me-2"></i>
                                        {{ hasPin ? 'Update PIN' : 'Enable Quick PIN' }}
                                    </button>

                                    <button
                                        v-if="hasPin"
                                        type="button"
                                        class="btn btn-outline-danger"
                                        :disabled="submitting"
                                        @click="confirmRemovePin"
                                    >
                                        <i class="fa-solid fa-trash-can me-1"></i>
                                        Disable PIN
                                    </button>
                                </div>
                            </form>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    data() {
        return {
            loading: true,
            submitting: false,
            migrationReady: true,
            hasPin: false,
            showPin: false,
            user: {
                name: '',
                email: '',
            },
            form: {
                pin: '',
                pin_confirmation: '',
                current_password: '',
            },
            errors: {},
        };
    },
    mounted() {
        this.fetchPinStatus();
    },
    methods: {
        async fetchPinStatus() {
            this.loading = true;
            try {
                const { data } = await axios.get('/api/settings/pin-status');
                this.migrationReady = data.migration_ready;
                this.hasPin = data.has_pin;
                this.user = data.user || {};
            } catch (error) {
                console.error('Failed to load PIN status:', error);
                this.$swal('Error', 'Could not load security settings.', 'error');
            } finally {
                this.loading = false;
            }
        },
        sanitizePin(field) {
            this.form[field] = String(this.form[field] || '').replace(/\D/g, '').slice(0, 6);
            if (this.errors[field]) {
                delete this.errors[field];
            }
        },
        validateForm() {
            this.errors = {};
            if (!/^\d{4,6}$/.test(this.form.pin)) {
                this.errors.pin = 'PIN must be 4 to 6 numeric digits.';
            }
            if (this.form.pin !== this.form.pin_confirmation) {
                this.errors.pin_confirmation = 'PIN confirmation does not match.';
            }
            if (!this.form.current_password) {
                this.errors.current_password = 'Current password is required.';
            }
            return Object.keys(this.errors).length === 0;
        },
        async savePin() {
            if (!this.validateForm()) return;

            this.submitting = true;
            try {
                const { data } = await axios.post('/api/settings/pin', this.form);
                this.hasPin = data.has_pin;
                this.form.pin = '';
                this.form.pin_confirmation = '';
                this.form.current_password = '';
                this.errors = {};

                this.$swal({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Saved!',
                    text: data.message,
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                });
            } catch (error) {
                const serverErrors = error.response?.data?.errors;
                if (serverErrors) {
                    this.errors = Object.fromEntries(
                        Object.entries(serverErrors).map(([key, msgs]) => [key, msgs[0]])
                    );
                } else {
                    this.$swal('Error', error.response?.data?.message || 'Failed to save PIN.', 'error');
                }
            } finally {
                this.submitting = false;
            }
        },
        async confirmRemovePin() {
            if (!this.form.current_password) {
                this.errors = {
                    current_password: 'Enter your current password above to disable your PIN.',
                };
                return;
            }

            const result = await this.$swal({
                title: 'Disable Quick PIN?',
                text: 'You will need to use your email and password to sign in until you set a new PIN.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Yes, disable PIN',
            });

            if (!result.isConfirmed) return;

            this.submitting = true;
            try {
                const { data } = await axios.delete('/api/settings/pin', {
                    data: { current_password: this.form.current_password },
                });
                this.hasPin = data.has_pin;
                this.form.pin = '';
                this.form.pin_confirmation = '';
                this.form.current_password = '';
                this.errors = {};

                this.$swal({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Removed',
                    text: data.message,
                    showConfirmButton: false,
                    timer: 4000,
                });
            } catch (error) {
                const serverErrors = error.response?.data?.errors;
                if (serverErrors) {
                    this.errors = Object.fromEntries(
                        Object.entries(serverErrors).map(([key, msgs]) => [key, msgs[0]])
                    );
                } else {
                    this.$swal('Error', error.response?.data?.message || 'Failed to remove PIN.', 'error');
                }
            } finally {
                this.submitting = false;
            }
        },
    },
};
</script>
