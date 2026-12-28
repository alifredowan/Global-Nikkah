const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const DRAFT_KEY = 'nikah_registration_draft';

const STEP_FIELDS = {
    1: ['role'],
    2: ['name', 'email', 'phone_country', 'phone', 'gender', 'dob', 'marital_status', 'relationship_type'],
    3: ['password', 'password_confirmation', 'cf-turnstile-response', 'terms'],
};

const DRAFT_FIELDS = ['role', 'name', 'email', 'phone', 'phone_country', 'gender', 'dob', 'marital_status', 'relationship_type'];

function emailError(value) {
    if (!value.trim()) {
        return 'Please enter your email address.';
    }

    return EMAIL_PATTERN.test(value.trim()) ? '' : 'Please enter a valid email address, such as name@example.com.';
}

function birthDateError(value) {
    if (!value) {
        return 'Please enter your date of birth.';
    }

    const parts = value.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    if (!parts) {
        return 'Use the format dd/mm/yyyy.';
    }

    const [day, month, year] = parts.slice(1).map(Number);
    const date = new Date(year, month - 1, day);
    if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) {
        return 'That date does not exist. Please check it.';
    }

    const now = new Date();
    if (date > new Date(now.getFullYear() - 18, now.getMonth(), now.getDate())) {
        return 'You must be at least 18 years old to register.';
    }

    return year < now.getFullYear() - 100 ? 'Please check the year of your date of birth.' : '';
}

function focusFirstError(root, fields) {
    const name = fields[0];
    const field = root.querySelector(`[data-field="${name}"]`) || root.querySelector(`[name="${name}"]:not([type="hidden"])`);
    field?.focus();
}

export function loginForm(initial) {
    return {
        email: initial.email ?? '',
        password: '',
        errors: {},
        submitting: false,

        init() {
            this.$root.noValidate = true;
        },

        submit(event) {
            this.errors = {};
            const emailMessage = emailError(this.email);
            if (emailMessage) {
                this.errors.email = emailMessage;
            }
            if (!this.password) {
                this.errors.password = 'Please enter your password.';
            }

            const invalid = Object.keys(this.errors);
            if (invalid.length || this.submitting) {
                event.preventDefault();
                this.$nextTick(() => focusFirstError(this.$root, invalid));

                return;
            }

            this.submitting = true;
        },
    };
}

export function registerForm(initial) {
    return {
        step: 1,
        errors: initial.errors ?? {},
        submitting: false,
        draftRestored: false,
        terms: false,
        password: '',
        password_confirmation: '',
        ...initial.values,

        init() {
            this.$root.noValidate = true;

            const failedStep = [1, 2, 3].find((step) => STEP_FIELDS[step].some((field) => this.errors[field]));
            if (failedStep) {
                this.step = failedStep;
            } else {
                this.restoreDraft();
            }

            DRAFT_FIELDS.forEach((field) => this.$watch(field, () => {
                this.saveDraft();
                delete this.errors[field];
            }));
            ['password', 'password_confirmation', 'terms'].forEach((field) => this.$watch(field, () => delete this.errors[field]));
        },

        get isWali() {
            return this.role === 'wali';
        },

        get passwordRules() {
            return [
                { label: '8 or more characters', met: this.password.length >= 8 },
                { label: 'Upper and lower case letters', met: /\p{Lu}/u.test(this.password) && /\p{Ll}/u.test(this.password) },
                { label: 'A number', met: /\p{N}/u.test(this.password) },
                { label: 'A symbol, such as ! or #', met: /[\p{Z}\p{S}\p{P}]/u.test(this.password) },
            ];
        },

        get passwordScore() {
            return this.passwordRules.filter((rule) => rule.met).length;
        },

        messageFor(field) {
            switch (field) {
                case 'role':
                    return ['seeker', 'wali'].includes(this.role) ? '' : 'Please choose an account type.';
                case 'name':
                    if (!this.name.trim()) {
                        return 'Please enter your full name.';
                    }

                    return /\p{L}.*\p{L}/u.test(this.name) ? '' : 'Please enter your real name using letters.';
                case 'email':
                    return emailError(this.email);
                case 'phone_country':
                    return this.phone.trim() && !this.phone_country ? 'Please choose the country code for your phone number.' : '';
                case 'phone':
                    return this.phone.trim() && this.phone.replace(/\D/g, '').length < 5 ? 'Please enter a valid phone number, or leave it empty.' : '';
                case 'gender':
                    return this.gender ? '' : 'Please select your gender.';
                case 'dob':
                    return birthDateError(this.dob);
                case 'marital_status':
                    return this.isWali || this.marital_status ? '' : 'Please select your marital status.';
                case 'relationship_type':
                    return !this.isWali || this.relationship_type ? '' : 'Please select your relationship to the candidate.';
                case 'password':
                    if (!this.password) {
                        return 'Please choose a password.';
                    }

                    return this.passwordScore === 4 ? '' : 'Your password needs everything in the list below.';
                case 'password_confirmation':
                    if (!this.password_confirmation) {
                        return 'Please repeat your password.';
                    }

                    return this.password === this.password_confirmation ? '' : 'The two passwords do not match.';
                case 'terms':
                    return this.terms ? '' : 'Please accept the Terms of Service and Privacy Policy to continue.';
                default:
                    return '';
            }
        },

        check(field) {
            const message = this.messageFor(field);
            if (message) {
                this.errors[field] = message;
            } else {
                delete this.errors[field];
            }

            return !message;
        },

        validateStep(step) {
            return STEP_FIELDS[step].filter((field) => !this.check(field));
        },

        goTo(target) {
            for (let step = 1; step < target; step++) {
                const invalid = this.validateStep(step);
                if (invalid.length) {
                    this.step = step;
                    this.$nextTick(() => focusFirstError(this.$root, invalid));

                    return;
                }
            }

            this.step = target;
            this.$nextTick(() => this.$refs.heading?.focus({ preventScroll: false }));
        },

        submit(event) {
            if (this.step < 3) {
                event.preventDefault();
                this.goTo(this.step + 1);

                return;
            }

            for (const step of [1, 2, 3]) {
                const invalid = this.validateStep(step);
                if (invalid.length) {
                    event.preventDefault();
                    this.step = step;
                    this.$nextTick(() => focusFirstError(this.$root, invalid));

                    return;
                }
            }

            if (this.submitting) {
                event.preventDefault();

                return;
            }

            this.submitting = true;
        },

        formatBirthDate(event) {
            const digits = event.target.value.replace(/\D/g, '').slice(0, 8);
            this.dob = [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4)].filter(Boolean).join('/');
            event.target.value = this.dob;
        },

        // Kept in sessionStorage so personal details disappear when the tab closes.
        saveDraft() {
            try {
                sessionStorage.setItem(DRAFT_KEY, JSON.stringify(Object.fromEntries(DRAFT_FIELDS.map((field) => [field, this[field]]))));
            } catch {
                // Storage can be unavailable in private windows; the form still works without a draft.
            }
        },

        restoreDraft() {
            try {
                const draft = JSON.parse(sessionStorage.getItem(DRAFT_KEY) ?? 'null');
                if (!draft) {
                    return;
                }
                DRAFT_FIELDS.forEach((field) => {
                    if (typeof draft[field] === 'string' && draft[field]) {
                        this[field] = draft[field];
                    }
                });
                this.draftRestored = Boolean(this.name || this.email);
            } catch {
                // Ignore an unreadable draft.
            }
        },

        clearDraft() {
            try {
                sessionStorage.removeItem(DRAFT_KEY);
            } catch {
                // Nothing stored.
            }
            DRAFT_FIELDS.filter((field) => field !== 'role').forEach((field) => (this[field] = ''));
            this.draftRestored = false;
            this.$nextTick(() => {
                sessionStorage.removeItem(DRAFT_KEY);
                this.errors = {};
            });
        },
    };
}
