import Alpine from 'alpinejs';
import { loginForm, registerForm } from './auth-forms';
import { datePicker } from './date-picker';

window.Alpine = Alpine;
Alpine.data('loginForm', loginForm);
Alpine.data('registerForm', registerForm);
Alpine.data('datePicker', datePicker);
Alpine.start();

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
