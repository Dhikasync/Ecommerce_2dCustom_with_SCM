import {
    ArrowLeft,
    Bell,
    ChevronLeft,
    ChevronRight,
    CircleAlert,
    CircleCheck,
    CircleX,
    Check,
    Clock,
    createIcons,
    Eye,
    EyeOff,
    Funnel,
    Gift,
    House,
    Info,
    LoaderCircle,
    LogIn,
    LogOut,
    Mail,
    MapPin,
    Menu,
    Minus,
    Pencil,
    Plus,
    RefreshCw,
    RotateCw,
    Search,
    ShoppingCart,
    Star,
    Store,
    TriangleAlert,
    Truck,
    User,
    X,
} from 'lucide';

/*
 * Daftar ikon Lucide yang dipakai aplikasi (DESIGN-SYSTEM.md bagian 13).
 * Import per ikon, bukan `icons` utuh, supaya bundle tetap kecil.
 * Tambahkan ikon baru di sini saat layar baru membutuhkannya.
 *
 * Pemakaian di Blade:
 *   <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
 */
const daftarIkon = {
    ArrowLeft,
    Bell,
    ChevronLeft,
    ChevronRight,
    CircleAlert,
    CircleCheck,
    CircleX,
    Check,
    Clock,
    Eye,
    EyeOff,
    Funnel,
    Gift,
    House,
    Info,
    LoaderCircle,
    LogIn,
    LogOut,
    Mail,
    MapPin,
    Menu,
    Minus,
    Pencil,
    Plus,
    RefreshCw,
    RotateCw,
    Search,
    ShoppingCart,
    Star,
    Store,
    TriangleAlert,
    Truck,
    User,
    X,
};

/** Ganti semua elemen `[data-lucide]` di dalam `akar` menjadi SVG Lucide. */
export function pasangIkon(akar = document) {
    createIcons({
        icons: daftarIkon,
        root: akar,
        attrs: { 'stroke-width': 2, 'aria-hidden': 'true' },
    });
}
