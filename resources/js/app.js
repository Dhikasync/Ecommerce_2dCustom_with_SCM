import './bootstrap';
import './auth';
import './chrome';
import './katalog';
import './detail-produk';
import './tabs';
import { pasangIkon } from './icons';
import { munculkan } from './motion';

pasangIkon();
document.querySelectorAll('[data-muncul]').forEach(munculkan);
