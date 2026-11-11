kategori: teknis
cabang: fix/botwa-install-app-loop-20261112
masalah: pending install_app tidak dihapus saat aplikasi tidak dikenali -> template sama terkirim 3x berturut (6282173117651, 11 Nov 02:32-02:33 UTC)
perbaikan: expClearPending di cabang else, pesan berikutnya ke AI
uji: php -l bersih; perlu uji webhook nomor palsu 6200000000015
