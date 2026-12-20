<template>
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h3 class="fw-bold mb-1">
                            <i class="fa-solid fa-user-gear text-primary me-2"></i>Profile &amp; Security
                        </h3>
                        <p class="text-muted small mb-0">
                            Update your profile details, avatar image, and quick login PIN.
                        </p>
                    </div>
                </div>

                <!-- Profile Information Card -->
                <div id="profile-settings" class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h5 class="mb-0 fw-semibold">Profile Information</h5>
                        <small class="text-muted">Manage your display name, email address, and profile photo.</small>
                    </div>

                    <div class="card-body p-4">
                        <div v-if="loading" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                            Loading profile...
                        </div>

                        <template v-else>
                            <div v-if="!profileMigrationReady" class="alert alert-warning mb-4">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                                Profile photo column is pending migration. Run <code>php artisan migrate</code> to enable profile image uploads.
                            </div>

                            <form @submit.prevent="saveProfile">
                                <div class="d-flex flex-column flex-sm-row align-items-center gap-4 pb-4 mb-4 border-bottom">
                                    <div class="position-relative flex-shrink-0">
                                        <img
                                            v-if="displayedAvatarUrl"
                                            :src="displayedAvatarUrl"
                                            :alt="profileForm.name || 'Profile Photo'"
                                            class="rounded-circle shadow-sm border border-2 border-primary-subtle"
                                            style="width: 88px; height: 88px; object-fit: cover;"
                                        />
                                        <div
                                            v-else
                                            class="rounded-circle shadow-sm d-flex align-items-center justify-content-center fw-bold text-white"
                                            style="width: 88px; height: 88px; font-size: 1.75rem; background: linear-gradient(135deg, #153f7b 0%, #3b6fb6 100%);"
                                        >
                                            {{ currentInitials }}
                                        </div>
                                    </div>

                                    <div class="flex-grow-1 text-center text-sm-start">
                                        <div class="fw-semibold text-dark mb-1">Profile Photo</div>
                                        <p class="text-muted small mb-2">
                                            JPG, PNG, WEBP, or GIF up to 2 MB. Shown in the top navigation bar and PIN unlock screen.
                                        </p>

                                        <input
                                            ref="photoInput"
                                            type="file"
                                            class="d-none"
                                            accept="image/jpeg,image/png,image/webp,image/gif"
                                            @change="onPhotoSelected"
                                        />

                                        <div class="d-flex flex-wrap justify-content-center justify-content-sm-start gap-2">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary rounded-pill px-3"
                                                :disabled="!profileMigrationReady || profileSubmitting"
                                                @click="$refs.photoInput?.click()"
                                            >
                                                <i class="fa-solid fa-camera me-1"></i>
                                                {{ displayedAvatarUrl ? 'Change Photo' : 'Upload Photo' }}
                                            </button>

                                            <button
                                                v-if="displayedAvatarUrl"
                                                type="button"
                                                class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                                :disabled="profileSubmitting"
                                                @click="clearSelectedPhoto"
                                            >
                                                <i class="fa-solid fa-trash-can me-1"></i>Remove
                                            </button>
                                        </div>

                                        <div v-if="profileErrors.photo" class="text-danger small mt-2">
                                            <i class="fa-solid fa-circle-exclamation me-1"></i>{{ profileErrors.photo }}
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="profileName" class="form-label fw-medium">Full Name</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light">
                                                <i class="fa-regular fa-user text-muted"></i>
                                            </span>
                                            <input
                                                id="profileName"
                                                type="text"
                                                class="form-control"
                                                :class="{ 'is-invalid': profileErrors.name }"
                                                v-model="profileForm.name"
                                                @input="delete profileErrors.name"
                                                placeholder="Enter your name"
                                                required
                                            />
                                            <div class="invalid-feedback" v-if="profileErrors.name">{{ profileErrors.name }}</div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="profileEmail" class="form-label fw-medium">Email Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light">
                                                <i class="fa-regular fa-envelope text-muted"></i>
                                            </span>
                                            <input
                                                id="profileEmail"
                                                type="email"
                                                class="form-control"
                                                :class="{ 'is-invalid': profileErrors.email }"
                                                v-model="profileForm.email"
                                                @input="delete profileErrors.email"
                                                placeholder="name@example.com"
                                                required
                                            />
                                            <div class="invalid-feedback" v-if="profileErrors.email">{{ profileErrors.email }}</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end">
                                    <button
                                        type="submit"
                                        class="btn btn-primary rounded-pill px-4 fw-semibold"
                                        :disabled="profileSubmitting"
                                    >
                                        <span v-if="profileSubmitting" class="spinner-border spinner-border-sm me-2"></span>
                                        <i v-else class="fa-solid fa-floppy-disk me-2"></i>
                                        Save Profile
                                    </button>
                                </div>
                            </form>
                        </template>
                    </div>
                </div>

                <!-- Quick Login PIN Card -->
                <div id="pin-security" class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="mb-0 fw-semibold">Quick Login PIN</h5>
                            <small class="text-muted">Set up a 4–6 digit PC-style PIN for fast, one-step login.</small>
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
                                        class="btn btn-primary rounded-pill px-4 fw-semibold"
                                        :disabled="submitting || !migrationReady"
                                    >
                                        <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
                                        <i v-else class="fa-solid fa-floppy-disk me-2"></i>
                                        {{ hasPin ? 'Update PIN' : 'Enable Quick PIN' }}
                                    </button>

                                    <button
                                        v-if="hasPin"
                                        type="button"
                                        class="btn btn-outline-danger rounded-pill px-3"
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
            profileSubmitting: false,
            migrationReady: true,
            profileMigrationReady: true,
            hasPin: false,
            showPin: false,
            user: {
                name: '',
                email: '',
                initials: 'U',
                profile_photo_url: null,
            },
            profileForm: {
                name: '',
                email: '',
                photo: null,
                remove_photo: false,
            },
            photoPreviewUrl: null,
            profileErrors: {},
            form: {
                pin: '',
                pin_confirmation: '',
                current_password: '',
            },
            errors: {},
        };
    },
    computed: {
        displayedAvatarUrl() {
            if (this.photoPreviewUrl) return this.photoPreviewUrl;
            if (this.profileForm.remove_photo) return null;
            return this.user.profile_photo_url || null;
        },
        currentInitials() {
            const parts = String(this.profileForm.name || this.user.name || '')
                .trim()
                .split(/\s+/)
                .filter(Boolean)
                .slice(0, 2);
            return parts.map((p) => p.charAt(0).toUpperCase()).join('') || this.user.initials || 'U';
        },
    },
    mounted() {
        this.fetchPinStatus();
    },
    beforeUnmount() {
        this.revokePreviewUrl();
    },
    methods: {
        revokePreviewUrl() {
            if (this.photoPreviewUrl) {
                URL.revokeObjectURL(this.photoPreviewUrl);
                this.photoPreviewUrl = null;
            }
        },
        async fetchPinStatus() {
            this.loading = true;
            try {
                const { data } = await axios.get('/api/settings/pin-status');
                this.migrationReady = data.migration_ready;
                this.profileMigrationReady = data.profile_migration_ready ?? true;
                this.hasPin = data.has_pin;
                this.user = data.user || {};
                this.profileForm.name = this.user.name || '';
                this.profileForm.email = this.user.email || '';
                this.profileForm.remove_photo = false;
            } catch (error) {
                console.error('Failed to load settings:', error);
                this.$swal('Error', 'Could not load profile and security settings.', 'error');
            } finally {
                this.loading = false;
            }
        },
        onPhotoSelected(event) {
            const file = event.target.files?.[0];
            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                this.profileErrors = {
                    ...this.profileErrors,
                    photo: 'Profile photo must not exceed 2 MB.',
                };
                event.target.value = '';
                return;
            }

            this.revokePreviewUrl();
            this.photoPreviewUrl = URL.createObjectURL(file);
            this.profileForm.photo = file;
            this.profileForm.remove_photo = false;
            if (this.profileErrors.photo) {
                delete this.profileErrors.photo;
            }
        },
        clearSelectedPhoto() {
            this.revokePreviewUrl();
            this.profileForm.photo = null;
            this.profileForm.remove_photo = true;
            if (this.$refs.photoInput) {
                this.$refs.photoInput.value = '';
            }
            if (this.profileErrors.photo) {
                delete this.profileErrors.photo;
            }
        },
        validateProfileForm() {
            this.profileErrors = {};
            if (!String(this.profileForm.name || '').trim()) {
                this.profileErrors.name = 'Please enter your name.';
            }
            if (!String(this.profileForm.email || '').trim()) {
                this.profileErrors.email = 'Please enter your email address.';
            }
            return Object.keys(this.profileErrors).length === 0;
        },
        async saveProfile() {
            if (this.profileSubmitting || !this.validateProfileForm()) return;

            const payload = new FormData();
            payload.append('name', String(this.profileForm.name).trim());
            payload.append('email', String(this.profileForm.email).trim());
            payload.append('remove_photo', this.profileForm.remove_photo ? '1' : '0');
            if (this.profileForm.photo) {
                payload.append('photo', this.profileForm.photo);
            }

            this.profileSubmitting = true;
            try {
                const { data } = await axios.post('/api/settings/profile', payload, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                });

                this.user = data.user || this.user;
                this.profileForm.name = this.user.name || '';
                this.profileForm.email = this.user.email || '';
                this.profileForm.photo = null;
                this.profileForm.remove_photo = false;
                this.revokePreviewUrl();
                if (this.$refs.photoInput) {
                    this.$refs.photoInput.value = '';
                }
                this.profileErrors = {};

                window.dispatchEvent(new CustomEvent('user-profile-updated', { detail: this.user }));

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
                    this.profileErrors = Object.fromEntries(
                        Object.entries(serverErrors).map(([key, msgs]) => [key, msgs[0]])
                    );
                } else {
                    this.$swal('Error', error.response?.data?.message || 'Failed to update profile.', 'error');
                }
            } finally {
                this.profileSubmitting = false;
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
