import './bootstrap';
import './auth';
import { pasangIkon } from './icons';
import { munculkan } from './motion';

pasangIkon();
document.querySelectorAll('[data-muncul]').forEach(munculkan);
