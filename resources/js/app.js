/**
 * SD Negeri 1 Jatinom — Frontend entry point
 *
 * Bootstrap 5 JS is imported here for Vite bundling.
 * Component-specific behaviour should be added in separate modules.
 */

import '../css/app.css';

// Bootstrap 5 (JS components)
import * as bootstrap from 'bootstrap';

// Make Bootstrap globally available for inline scripts if needed
window.bootstrap = bootstrap;

// Image upload preview (auto-initializes)
import './image-upload-preview';

// Phase 8 AI features (feature-flagged in Blade)
import './school-chatbot';
import './content-assistant';

// Phase 9 guided PPDB and complaint chatbot foundations
