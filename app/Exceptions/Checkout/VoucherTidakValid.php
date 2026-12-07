<?php

namespace App\Exceptions\Checkout;

use RuntimeException;

/**
 * FR-CKOT-02 #2/#3/#5: voucher tidak boleh dipakai, sehingga pesanan tidak
 * dibentuk. Pesan yang dibawa sudah pesan dokumen, bukan pesan karangan.
 */
class VoucherTidakValid extends RuntimeException {}
