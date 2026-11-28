import './bootstrap';

import Alpine from 'alpinejs';
import { registerAdmin } from './admin';

window.Alpine = Alpine;

// Register the dashboard pages (Alpine components) and the shared stores (toasts, confirm)
registerAdmin(Alpine);

Alpine.start();
