import './bootstrap';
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
import './profil';
import './alamat';
import { pasangIkon } from './icons';
import { munculkan } from './motion';

pasangIkon();
document.querySelectorAll('[data-muncul]').forEach(munculkan);
