@extends('layouts.app')

@push('styles')
<style>
    .pin-card {
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(10px);
    }

    .pin-avatar {
        width: 68px;
        height: 68px;
        font-size: 1.5rem;
        font-weight: 700;
        background: linear-gradient(135deg, #153f7b 0%, #3b6fb6 100%);
        color: #fff;
        box-shadow: 0 8px 20px rgba(21, 63, 123, 0.22);
    }

    .user-chip {
        cursor: pointer;
        transition: all 0.15s ease;
        border: 1.5px solid #dee2e6;
        background-color: #f8f9fa;
    }

    .user-chip:hover {
        border-color: #86b7fe;
        background-color: #eef4ff;
    }

    .user-chip.active {
        border-color: var(--bs-primary);
        background-color: var(--bs-primary-bg-subtle);
        color: var(--bs-primary-text-emphasis);
        font-weight: 600;
    }

    .pin-dots-wrapper {
        display: flex;
        justify-content: center;
        gap: 0.65rem;
        padding: 0.75rem 1rem;
        background-color: #f8f9fa;
        border: 1.5px solid #dee2e6;
        border-radius: 0.85rem;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .pin-dots-wrapper.is-invalid {
        border-color: var(--bs-danger);
        background-color: #fff5f5;
    }

    .pin-dot {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        border: 2px solid #adb5bd;
        background-color: transparent;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .pin-dot.filled {
        border-color: var(--bs-primary);
        background-color: var(--bs-primary);
        transform: scale(1.1);
    }

    .pin-dot.revealed {
        width: 24px;
        height: 26px;
        border-radius: 0.35rem;
        border-color: var(--bs-primary);
        background-color: #fff;
        color: #212529;
        transform: none;
    }

    .pin-keypad {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.6rem;
        max-width: 270px;
        margin: 0 auto;
    }

    .pin-key {
        height: 52px;
        font-size: 1.25rem;
        font-weight: 600;
        border-radius: 0.75rem;
        border: 1px solid #e2e6ea;
        background-color: #ffffff;
        color: #212529;
        transition: all 0.1s ease;
        user-select: none;
    }

    .pin-key:hover {
        background-color: #f1f5f9;
        border-color: #cbd5e1;
    }

    .pin-key:active {
        transform: scale(0.95);
        background-color: #e2e8f0;
    }

    .pin-key-action {
        font-size: 0.9rem;
        font-weight: 600;
        color: #6c757d;
        background-color: #f8f9fa;
    }
</style>
@endpush

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-lg border-1 rounded-4 p-3 pin-card">
                <div class="card-body">
                    @if($pinUsers->isEmpty())
                        <div class="text-center py-3">
                            <div class="pin-avatar rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                                <i class="fa-solid fa-key"></i>
                            </div>
                            <h4 class="fw-bold mb-2">{{ __('Quick PIN Not Set Up') }}</h4>
                            <p class="text-muted small mb-4">
                                {{ __('No accounts have a quick login PIN configured yet. Sign in with your email and password, then enable your 4–6 digit PIN in Settings.') }}
                            </p>
                            <div class="d-grid">
                                <a href="{{ route('login', ['mode' => 'password']) }}" class="btn btn-primary btn-lg rounded-3 fw-bold">
                                    <i class="fa-solid fa-envelope me-2"></i>{{ __('Sign In with Password') }}
                                </a>
                            </div>
                        </div>
                    @else
                        @php
                            $selectedUserId = old('user_id', $pinUsers->first()->id);
                            $selectedUser = $pinUsers->firstWhere('id', $selectedUserId) ?? $pinUsers->first();
                            $getInitials = function ($name) {
                                $parts = preg_split('/\s+/', trim($name));
                                $initials = '';
                                foreach (array_slice($parts, 0, 2) as $part) {
                                    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
                                }
                                return $initials ?: 'U';
                            };
                        @endphp

                        <div class="text-center mb-3">
                            <div id="selectedAvatar" class="pin-avatar rounded-circle d-inline-flex align-items-center justify-content-center mb-3 overflow-hidden">
                                @if($selectedUser->profile_photo_url)
                                    <img src="{{ $selectedUser->profile_photo_url }}" alt="{{ $selectedUser->name }}" class="w-100 h-100" style="object-fit: cover;">
                                @else
                                    {{ $getInitials($selectedUser->name) }}
                                @endif
                            </div>
                            <h4 class="fw-bold mb-1" id="selectedUserName">{{ $selectedUser->name }}</h4>
                            <p class="text-muted small mb-0">{{ __('Enter your 4–6 digit PIN to unlock') }}</p>
                        </div>

                        @if($pinUsers->count() > 1)
                            <div class="d-flex flex-wrap justify-content-center gap-2 mb-3" id="userSwitcher">
                                @foreach($pinUsers as $pinUser)
                                    <button type="button"
                                            class="btn btn-sm rounded-pill px-3 py-1 user-chip {{ $pinUser->id == $selectedUser->id ? 'active' : '' }}"
                                            data-user-id="{{ $pinUser->id }}"
                                            data-user-name="{{ $pinUser->name }}"
                                            data-user-initials="{{ $getInitials($pinUser->name) }}"
                                            data-user-photo="{{ $pinUser->profile_photo_url ?? '' }}">
                                        <i class="fa-regular fa-user me-1"></i>{{ $pinUser->name }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.pin.submit') }}" id="pinLoginForm">
                            @csrf
                            <input type="hidden" name="user_id" id="userIdInput" value="{{ $selectedUser->id }}">
                            <input type="hidden" name="pin" id="pinInput" value="">

                            <div class="mb-2">
                                <div class="d-flex align-items-center justify-content-between mb-1 px-1">
                                    <span class="small text-muted fw-medium">
                                        <i class="fa-solid fa-shield-halved me-1"></i>{{ __('PIN') }}
                                    </span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted" id="togglePinVisibility" title="Show/Hide PIN">
                                        <i class="fa-regular fa-eye" id="togglePinIcon"></i>
                                        <span class="small ms-1" id="togglePinLabel">{{ __('Show') }}</span>
                                    </button>
                                </div>

                                <div class="pin-dots-wrapper @error('pin') is-invalid @enderror" id="pinDotsWrapper" tabindex="0" aria-label="PIN display, type digits 0 through 9">
                                    @for($i = 0; $i < 6; $i++)
                                        <span class="pin-dot" data-index="{{ $i }}"></span>
                                    @endfor
                                </div>

                                @error('pin')
                                    <div class="text-danger small text-center mt-2 fw-medium">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i>{{ $message }}
                                    </div>
                                @enderror
                                @error('user_id')
                                    <div class="text-danger small text-center mt-2 fw-medium">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i>{{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="pin-keypad my-3" id="pinKeypad">
                                @foreach([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
                                    <button type="button" class="pin-key" data-digit="{{ $digit }}">{{ $digit }}</button>
                                @endforeach
                                <button type="button" class="pin-key pin-key-action" id="pinClearBtn" title="Clear PIN">
                                    {{ __('Clear') }}
                                </button>
                                <button type="button" class="pin-key" data-digit="0">0</button>
                                <button type="button" class="pin-key pin-key-action" id="pinBackspaceBtn" title="Backspace">
                                    <i class="fa-solid fa-delete-left"></i>
                                </button>
                            </div>

                            <div class="d-flex justify-content-center mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remember" id="rememberPin" value="1" checked>
                                    <label class="form-check-label small text-muted" for="rememberPin">
                                        {{ __('Keep me signed in') }}
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-bold" id="pinSubmitBtn" disabled>
                                    <i class="fa-solid fa-unlock-keyhole me-2"></i>{{ __('Unlock') }}
                                </button>
                            </div>
                        </form>

                        <div class="text-center border-top pt-3">
                            <a href="{{ route('login', ['mode' => 'password']) }}" class="text-decoration-none small fw-medium">
                                <i class="fa-solid fa-keyboard me-1"></i>{{ __('Sign in with Email & Password') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($pinUsers->isNotEmpty())
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pinInput = document.getElementById('pinInput');
    const pinForm = document.getElementById('pinLoginForm');
    const pinSubmitBtn = document.getElementById('pinSubmitBtn');
    const dots = document.querySelectorAll('#pinDotsWrapper .pin-dot');
    const toggleBtn = document.getElementById('togglePinVisibility');
    const toggleIcon = document.getElementById('togglePinIcon');
    const toggleLabel = document.getElementById('togglePinLabel');
    const userIdInput = document.getElementById('userIdInput');
    const selectedAvatar = document.getElementById('selectedAvatar');
    const selectedUserName = document.getElementById('selectedUserName');
    const userChips = document.querySelectorAll('.user-chip');

    let pinValue = '';
    let showDigits = false;
    let isSubmitting = false;

    function renderPin() {
        pinInput.value = pinValue;

        dots.forEach((dot, idx) => {
            const char = pinValue[idx];
            dot.classList.remove('filled', 'revealed');
            dot.textContent = '';

            if (char !== undefined) {
                if (showDigits) {
                    dot.classList.add('revealed');
                    dot.textContent = char;
                } else {
                    dot.classList.add('filled');
                }
            }
        });

        pinSubmitBtn.disabled = isSubmitting || pinValue.length < 4;
    }

    function appendDigit(digit) {
        if (isSubmitting || pinValue.length >= 6) return;
        pinValue += String(digit);
        renderPin();
    }

    function removeDigit() {
        if (isSubmitting || pinValue.length === 0) return;
        pinValue = pinValue.slice(0, -1);
        renderPin();
    }

    function clearPin() {
        if (isSubmitting) return;
        pinValue = '';
        renderPin();
    }

    function submitIfReady() {
        if (isSubmitting || pinValue.length < 4) return;
        isSubmitting = true;
        pinSubmitBtn.disabled = true;
        pinSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Unlocking...';
        pinForm.submit();
    }

    document.querySelectorAll('.pin-key[data-digit]').forEach((btn) => {
        btn.addEventListener('click', () => appendDigit(btn.dataset.digit));
    });

    document.getElementById('pinBackspaceBtn')?.addEventListener('click', removeDigit);
    document.getElementById('pinClearBtn')?.addEventListener('click', clearPin);

    toggleBtn?.addEventListener('click', () => {
        showDigits = !showDigits;
        toggleIcon.className = showDigits ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        toggleLabel.textContent = showDigits ? 'Hide' : 'Show';
        renderPin();
    });

    userChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            userChips.forEach((c) => c.classList.remove('active'));
            chip.classList.add('active');
            userIdInput.value = chip.dataset.userId;
            selectedUserName.textContent = chip.dataset.userName;
            if (chip.dataset.userPhoto) {
                selectedAvatar.innerHTML = '';
                const img = document.createElement('img');
                img.src = chip.dataset.userPhoto;
                img.alt = chip.dataset.userName || 'Profile';
                img.className = 'w-100 h-100';
                img.style.objectFit = 'cover';
                selectedAvatar.appendChild(img);
            } else {
                selectedAvatar.textContent = chip.dataset.userInitials;
            }
            clearPin();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey) return;

        if (/^[0-9]$/.test(e.key)) {
            e.preventDefault();
            appendDigit(e.key);
        } else if (e.key === 'Backspace') {
            e.preventDefault();
            removeDigit();
        } else if (e.key === 'Escape') {
            e.preventDefault();
            clearPin();
        } else if (e.key === 'Enter') {
            if (pinValue.length >= 4) {
                e.preventDefault();
                submitIfReady();
            }
        }
    });

    pinForm.addEventListener('submit', (e) => {
        if (pinValue.length < 4) {
            e.preventDefault();
            return;
        }
        isSubmitting = true;
        pinSubmitBtn.disabled = true;
        pinSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Unlocking...';
    });

    renderPin();
});
</script>
@endif
@endpush
