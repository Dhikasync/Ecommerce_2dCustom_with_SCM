import './bootstrap';
import './admin';
import './auth';
import './chrome';
import './katalog';
import './detail-produk';
import './tabs';
import './editor-desain';
import './preview-desain';
import './keranjang';
import './checkout';
import './pesanan';
import { pasangIkon } from './icons';
import { munculkan } from './motion';

pasangIkon();
document.querySelectorAll('[data-muncul]').forEach(munculkan);
