import './bootstrap';

import '@fontsource-variable/newsreader/index.css';
import '@fontsource-variable/newsreader/wght-italic.css';
import '@fontsource-variable/inter/index.css';
import '@fontsource/jetbrains-mono/latin-400.css';
import '@fontsource/jetbrains-mono/latin-500.css';

import Alpine from 'alpinejs';
import auditWalkthrough from './components/audit-walkthrough';

window.Alpine = Alpine;

Alpine.data('auditWalkthrough', auditWalkthrough);

Alpine.start();
