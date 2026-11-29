<?php
/**
 * Shared helper functions — business logic centralized here
 */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/* ───────────── Translations ───────────── */

function supportedLocales(): array
{
    return [
        'en' => 'English',
        'ms' => 'Bahasa Melayu',
        'zh' => '华语',
    ];
}

function currentLocale(): string
{
    if (isset($_GET['lang']) && array_key_exists($_GET['lang'], supportedLocales())) {
        $_SESSION['locale'] = $_GET['lang'];
    }
    $locale = $_SESSION['locale'] ?? 'en';
    return array_key_exists($locale, supportedLocales()) ? $locale : 'en';
}

function localeTranslationMap(): array
{
    static $translations = [
        'en' => [],
        'ms' => [
            'Dashboard' => 'Papan Pemuka', 'Inventory' => 'Inventori', 'Batches' => 'Kelompok',
            'Flowers & Categories' => 'Bunga & Kategori', 'Stock & Batches' => 'Stok & Kelompok',
            'Orders & Delivery' => 'Pesanan & Penghantaran', 'Procurement' => 'Perolehan',
            'Analytics & Reports' => 'Analitik & Laporan', 'Settings & Users' => 'Tetapan & Pengguna',
            'View Storefront' => 'Lihat Kedai', 'Manage Categories' => 'Urus Kategori',
            'By Flower Summary' => 'Ringkasan Mengikut Bunga', 'By Batch Detail' => 'Butiran Kelompok',
            'Catalog & Inventory' => 'Katalog & Inventori', 'Procurement & Insights' => 'Perolehan & Wawasan',
            'Wastage' => 'Pembaziran', 'Management' => 'Pengurusan', 'Suppliers' => 'Pembekal',
            'Smart Reorder' => 'Pesanan Semula Pintar', 'Purchase Orders' => 'Pesanan Belian',
            'Analytics' => 'Analitik', 'Reports' => 'Laporan', 'Settings' => 'Tetapan',
            'Users' => 'Pengguna', 'Logout' => 'Log keluar', 'Flowers' => 'Bunga',
            'Delivery' => 'Penghantaran', 'DO No' => 'No. DO', 'Delivery Date' => 'Tarikh Penghantaran',
            'Record Delivery' => 'Rekod Penghantaran',
            'Record another delivery' => 'Rekod penghantaran lain',
            'Delivery recorded. Batch {number} created.' => 'Penghantaran direkod. Kelompok {number} dicipta.',
            'Record supplier delivery with DO number and create a batch.' => 'Rekod penghantaran pembekal dengan nombor DO dan cipta kelompok.',
            'Delivery creates a batch' => 'Penghantaran mencipta kelompok',
            'Record the supplier DO No when goods arrive. Each delivery creates a tracked batch with cost and expiry. Fresh-cut flowers need an expiry date; artificial flowers skip freshness tracking.' => 'Rekod No. DO pembekal apabila barang tiba. Setiap penghantaran mencipta kelompok dengan kos dan tarikh luput. Bunga potong segar memerlukan tarikh luput; bunga tiruan melangkau penjejakan kesegaran.',
            'Supplier delivery order number from the delivery note.' => 'Nombor delivery order pembekal daripada nota penghantaran.',
            'Storefront' => 'Kedai Dalam Talian', 'Cart' => 'Troli', 'Checkout' => 'Bayar', 'Add to Cart' => 'Tambah ke Troli',
            'Track Order' => 'Jejak Pesanan', 'Place Order' => 'Buat Pesanan', 'Online Order Revenue' => 'Hasil Pesanan Dalam Talian',
            'Online Orders Report' => 'Laporan Pesanan Dalam Talian', 'Confirm & FEFO deduct' => 'Sahkan & tolak stok FEFO',
            'Highlight Expiring Soon on storefront' => 'Serlahkan Hampir Luput di kedai dalam talian',
            'Gift message' => 'Mesej hadiah', 'Recipient' => 'Penerima', 'Order summary' => 'Ringkasan pesanan',
            'Your cart is empty.' => 'Troli anda kosong.', 'Continue Shopping' => 'Teruskan Membeli-belah',
            'confirmed storefront orders' => 'pesanan kedai dalam talian yang disahkan',
            'Only {qty} stem(s) available.' => 'Hanya {qty} tangkai tersedia.',
            'Order {number} confirmed. Stock deducted with FEFO.' => 'Pesanan {number} disahkan. Stok ditolak mengikut FEFO.',
            'Order placed successfully. We will confirm and prepare it shortly.' => 'Pesanan berjaya dibuat. Kami akan sahkan dan sediakan tidak lama lagi.',
            'Stock is reserved when the shop confirms your order (FEFO).' => 'Stok dikhaskan apabila kedai mengesahkan pesanan anda (FEFO).',
            'Delivery scheduling will be arranged by the shop after confirmation.' => 'Penjadualan penghantaran akan diatur oleh kedai selepas pengesahan.',
            'Detailed courier tracking coming in a later stage.' => 'Penjejakan kurier terperinci akan datang pada peringkat seterusnya.',
            'Shows a ribbon on catalog cards that include expiring batches.' => 'Memaparkan reben pada kad katalog yang mengandungi kelompok hampir luput.',
            'Includes expiring stock' => 'Termasuk stok hampir luput', 'Unavailable' => 'Tidak tersedia',
            'FEFO batch allocations' => 'Peruntukan kelompok FEFO', 'Primary batch' => 'Kelompok utama',
            'Cancel order' => 'Batalkan pesanan', 'Mark preparing' => 'Tanda sedang disediakan',
            'Courier workflows coming next' => 'Alur kerja kurier akan datang',
            'Review online orders. Confirm to deduct stock via FEFO.' => 'Semak pesanan dalam talian. Sahkan untuk tolak stok melalui FEFO.',
            'Order fresh flowers online.' => 'Pesan bunga segar dalam talian.',
            'Step into wonder' => 'Melangkah ke keajaiban',
            'Walk through the arch into our garden shop — fresh stems, curated bouquets, and blooms chosen with care.' => 'Melangkah melalui lengkungan ke kedai taman kami — tangkai segar, buket pilihan, dan bunga yang dipilih dengan teliti.',
            'Walk through the arch' => 'Melalui lengkungan',
            'Enter experience' => 'Masuk pengalaman',
            'Featured blooms' => 'Bunga pilihan',
            'Return to Arch' => 'Kembali ke Lengkungan',
            'Skip to shop' => 'Terus ke kedai',
            'Fresh stock' => 'Stok segar',
            'Enter contact and recipient details.' => 'Masukkan butiran hubungan dan penerima.',
            'Browse flowers' => 'Layari bunga', 'Clear Cart' => 'Kosongkan Troli', 'Remove' => 'Buang',
            'Pending confirmation' => 'Menunggu pengesahan', 'Out for delivery' => 'Dalam penghantaran',
            'Storefront orders and revenue' => 'Pesanan kedai dalam talian dan hasil',
            'Order not found. Check the order number and phone.' => 'Pesanan tidak dijumpai. Semak nombor pesanan dan telefon.',
            'This flower is currently unavailable.' => 'Bunga ini tidak tersedia buat masa ini.',
            'Added to cart.' => 'Ditambah ke troli.', 'Cart updated.' => 'Troli dikemas kini.', 'Cart cleared.' => 'Troli dikosongkan.',
            'Recipient name' => 'Nama penerima', 'Recipient phone' => 'Telefon penerima', 'Delivery address' => 'Alamat penghantaran',
            'Your contact' => 'Maklumat anda', 'Order number' => 'Nombor pesanan', 'Track' => 'Jejak',
            'awaiting confirmation' => 'menunggu pengesahan', 'On confirm' => 'Semasa sah', 'Earliest expiry first' => 'Luput paling awal dahulu',
            'Later' => 'Kemudian', 'Order # / name / phone' => 'No. pesanan / nama / telefon',
            'Confirm this order and deduct stock with FEFO?' => 'Sahkan pesanan ini dan tolak stok mengikut FEFO?',
            'Cancel this order? Allocated stock will be restored.' => 'Batalkan pesanan ini? Stok yang diperuntukkan akan dipulihkan.',
            'Order {number} cancelled.' => 'Pesanan {number} dibatalkan.',
            'Order details, FEFO allocations and delivery placeholders.' => 'Butiran pesanan, peruntukan FEFO dan ruang penghantaran.',
            'Delivery (placeholder)' => 'Penghantaran (sementara)',
            'Courier assignment and detailed delivery tracking will be added later.' => 'Tugasan kurier dan penjejakan penghantaran terperinci akan ditambah kemudian.',
            'Order items' => 'Item pesanan', 'Stock allocated' => 'Stok diperuntukkan', 'Cancel reason' => 'Sebab pembatalan',
            'Stock movements logged as STOCK_OUT' => 'Pergerakan stok direkod sebagai STOK_KELUAR',
            'Marked as preparing (delivery details later).' => 'Ditanda sedang disediakan (butiran penghantaran kemudian).',
            '{name} is out of sellable stock.' => '{name} kehabisan stok boleh jual.',
            '{name} quantity adjusted to {qty}.' => 'Kuantiti {name} diselaraskan kepada {qty}.',
            'Insufficient stock for {name}. Available: {qty}' => 'Stok tidak mencukupi untuk {name}. Tersedia: {qty}',
            'Customer name and phone are required.' => 'Nama dan telefon pelanggan diperlukan.',
            'Recipient name and address are required.' => 'Nama dan alamat penerima diperlukan.',
            'Invalid email address.' => 'Alamat e-mel tidak sah.',
            'Your cart is empty.' => 'Troli anda kosong.',
            'Order {number}' => 'Pesanan {number}',
            'Back to Cart' => 'Kembali ke Troli',
            'Unit price' => 'Harga unit',
            'Yes' => 'Ya', 'No' => 'Tidak',
            'Inventory Value' => 'Nilai Inventori', 'Purchase Cost' => 'Kos Belian',
            'current stock value' => 'nilai stok semasa', 'period loss' => 'kerugian tempoh',

            'Categories' => 'Kategori', 'Search' => 'Cari', 'Notifications' => 'Pemberitahuan',
            'Add Flower' => 'Tambah Bunga', 'Edit Flower' => 'Edit Bunga', 'Flower Name' => 'Nama Bunga',
            'Category' => 'Kategori', 'Description' => 'Penerangan', 'Product Type' => 'Jenis Produk',
            'Fresh Cut' => 'Potongan Segar', 'Artificial' => 'Buatan', 'Shelf Life (days)' => 'Jangka Hayat (hari)',
            'Recommended Temp' => 'Suhu Disyorkan', 'Minimum Stock' => 'Stok Minimum',
            'Maximum Stock' => 'Stok Maksimum', 'Purchase Price' => 'Harga Belian',
            'Selling Price' => 'Harga Jualan', 'Status' => 'Status', 'Active' => 'Aktif',
            'Inactive' => 'Tidak Aktif', 'Save' => 'Simpan', 'Update' => 'Kemaskini',
            'Cancel' => 'Batal', 'Back' => 'Kembali', 'Filter' => 'Tapis', 'Stock' => 'Stok',
            'Price' => 'Harga', 'Actions' => 'Tindakan', 'View details' => 'Lihat butiran',
            'Stock history' => 'Sejarah stok', 'Deactivate' => 'Nyahaktifkan', 'Reactivate' => 'Aktifkan semula',
            'Welcome Back' => 'Selamat Kembali', 'Sign In' => 'Log Masuk', 'Password' => 'Kata Laluan',
            'Email' => 'E-mel', 'Username' => 'Nama pengguna',
            'Flower Stock Login' => 'Log Masuk Sistem Kesegaran',
            'Please enter your credentials' => 'Sila masukkan maklumat akaun anda',
            'One click to try the app' => 'Klik sekali untuk cuba aplikasi',
            'Quick demo login' => 'Log masuk demo pantas', 'Admin' => 'Pentadbir',
            'Staff' => 'Kakitangan', 'Home' => 'Utama', 'More' => 'Lagi',
            'Language' => 'Bahasa', 'Status' => 'Status', 'Shelf' => 'Hayat',
            'Non-perishable' => 'Tidak mudah rosak',
            'Manage your flower inventory with care.' => 'Urus inventori bunga anda dengan teliti.',
            'Price shows selling on top, cost below. Use ··· for more actions.' => 'Harga jualan di atas, kos di bawah. Gunakan ··· untuk tindakan lain.',
            'Flower details and stock overview.' => 'Butiran bunga dan gambaran stok.',
            '{batch} — {qty} remaining (exp {date})' => '{batch} — {qty} berbaki (luput {date})',
            'Flower Stock Overview' => 'Gambaran Stok Bunga',
            'Monitor flower inventory, freshness and stock movement.' => 'Pantau inventori bunga, kesegaran dan pergerakan stok.',
            'Start with what needs attention' => 'Mulakan dengan perkara yang perlu diberi perhatian',
            'Check Low Stock and Expiring Soon first. Use Smart Reorder for order suggestions, then Stock In / Stock Out for daily shop work.' => 'Semak Stok Rendah dan Hampir Luput dahulu. Gunakan Pesanan Semula Pintar untuk cadangan pesanan, kemudian Stok Masuk / Stok Keluar untuk kerja harian.',
            'Stock In' => 'Stok Masuk', 'Stock Out' => 'Stok Keluar', 'Expiring Batches' => 'Kelompok Hampir Luput',
            'Total Stock' => 'Jumlah Stok', 'stems available' => 'tangkai tersedia',
            'Low Stock' => 'Stok Rendah', 'items below minimum · click to view' => 'item di bawah minimum · klik untuk lihat',
            'Expiring Soon' => 'Hampir Luput', 'batches within 3 days · click to view' => 'kelompok dalam 3 hari · klik untuk lihat',
            'Wastage Cost' => 'Kos Pembaziran', 'this month · Inventory value:' => 'bulan ini · Nilai inventori:',
            'Stock Movement' => 'Pergerakan Stok', 'Last 14 days — In, Out & Wastage' => '14 hari lalu — Masuk, Keluar & Pembaziran',
            'Freshness Distribution' => 'Taburan Kesegaran', 'Current batch freshness status' => 'Status kesegaran kelompok semasa',
            'View All' => 'Lihat Semua', 'Reorder' => 'Pesan Semula', 'Qty' => 'Kuantiti', 'Expiry' => 'Luput', 'Days' => 'Hari',
            'Recent Inventory Activity' => 'Aktiviti Inventori Terkini', 'Date' => 'Tarikh', 'Reference' => 'Rujukan', 'By' => 'Oleh',
            'Stock levels healthy' => 'Paras stok sihat', 'No flowers are below minimum stock.' => 'Tiada bunga di bawah stok minimum.',
            'No expiring batches' => 'Tiada kelompok hampir luput', 'All batches are within safe freshness range.' => 'Semua kelompok berada dalam julat kesegaran selamat.',
            'No activity yet' => 'Belum ada aktiviti', 'Stock movements will appear here.' => 'Pergerakan stok akan dipaparkan di sini.',
            'Fresh' => 'Segar', 'Expired' => 'Luput', 'Critical' => 'Kritikal',
            'STOCK_IN' => 'STOK_MASUK', 'STOCK_OUT' => 'STOK_KELUAR', 'WASTAGE' => 'PEMBAZIRAN', 'ADJUSTMENT' => 'Pelarasan',
            'Batch' => 'Kelompok', 'Min' => 'Min', 'Type' => 'Jenis', 'Stock status:' => 'Status stok:',
            'all' => 'semua', 'alerts' => 'pemberitahuan', 'All clear — no alerts' => 'Semua selesai — tiada pemberitahuan',
            'New Purchase Order' => 'Pesanan Belian Baharu',
            'Order flowers from a supplier.' => 'Pesan bunga daripada pembekal.',
            'From draft to stock' => 'Daripada draf kepada stok',
            'Save as Draft while planning, mark Ordered when sent to the supplier, then use Receive & Stock In on the PO page to create batches automatically. Use Simulate Impact to test a quantity before saving — simulation never changes inventory.' => 'Simpan sebagai Draf semasa merancang, tandakan Dipesan apabila dihantar kepada pembekal, kemudian gunakan Terima & Masuk Stok pada halaman pesanan belian untuk mencipta kelompok secara automatik. Gunakan Simulasi Kesan untuk menguji kuantiti sebelum menyimpan — simulasi tidak mengubah inventori.',
            'Simulate Impact' => 'Simulasikan Kesan', 'Order Details' => 'Butiran Pesanan',
            'Supplier' => 'Pembekal', 'Select supplier…' => 'Pilih pembekal…', 'Order Number' => 'Nombor Pesanan',
            'Draft' => 'Draf', 'Ordered' => 'Dipesan', 'Order Date' => 'Tarikh Pesanan',
            'Expected Date' => 'Tarikh Dijangka', 'Order Items' => 'Item Pesanan',
            'Add flowers and quantities' => 'Tambah bunga dan kuantiti', 'Add Row' => 'Tambah Baris',
            'Flower' => 'Bunga', 'Quantity' => 'Kuantiti', 'Unit Cost' => 'Kos Seunit',
            'Subtotal' => 'Jumlah Kecil', 'Select…' => 'Pilih…', 'Remove' => 'Buang',
            'Total' => 'Jumlah', 'Save Purchase Order' => 'Simpan Pesanan Belian',
            'Invalid security token.' => 'Token keselamatan tidak sah.',
            'Please select a supplier.' => 'Sila pilih pembekal.',
            'Order number is required.' => 'Nombor pesanan diperlukan.',
            'Order date is required.' => 'Tarikh pesanan diperlukan.',
            'Order number already exists. Regenerating…' => 'Nombor pesanan sudah wujud. Menjana semula…',
            'Each item quantity must be positive.' => 'Kuantiti setiap item mestilah lebih daripada sifar.',
            'Unit cost cannot be negative.' => 'Kos seunit tidak boleh negatif.',
            'Add at least one order item.' => 'Tambah sekurang-kurangnya satu item pesanan.',
            'Failed to save purchase order. Please try again.' => 'Gagal menyimpan pesanan belian. Sila cuba lagi.',
            'Mark as Ordered next' => 'Tandakan sebagai Dipesan',
            'Create another PO' => 'Cipta satu lagi pesanan belian',
            'Applied to PO' => 'Digunakan dalam pesanan belian',
            'Quantity {qty} filled into the purchase order form.' => 'Kuantiti {qty} telah dimasukkan ke dalam borang pesanan belian.',
            'Select a flower' => 'Pilih bunga',
            'Choose a flower in the first order row before simulating.' => 'Sila pilih bunga pada baris pesanan pertama sebelum membuat simulasi.',
            'Select a flower first.' => 'Sila pilih bunga dahulu.',
            'Inventory What-If Simulator' => 'Simulator Senario Inventori',
            'Read-only calculation — does not change inventory. Stock updates only after PO receive / stock-in.' => 'Pengiraan ini tidak mengubah inventori. Stok dikemas kini hanya selepas pesanan belian diterima dan stok dimasukkan.',
            'Running simulation…' => 'Simulasi sedang dijalankan…', 'Current Stock' => 'Stok Semasa',
            'Avg Daily Usage' => 'Purata Penggunaan Harian', 'Shelf Life' => 'Jangka Hayat', 'Cost Price' => 'Harga Kos',
            'What if I order?' => 'Bagaimana jika saya membuat pesanan?', 'Purchase Quantity' => 'Kuantiti Belian',
            'units' => 'unit', 'Simulation Period' => 'Tempoh Simulasi', '7 Days' => '7 Hari',
            '14 Days' => '14 Hari', '30 Days' => '30 Hari', 'Compare scenarios' => 'Bandingkan senario',
            'Simulate' => 'Simulasikan', 'Try another quantity' => 'Cuba kuantiti lain',
            'Simulation Result' => 'Hasil Simulasi', 'Simulated Purchase' => 'Belian Simulasi',
            'Projected Stock' => 'Unjuran Stok', 'Expected Demand' => 'Permintaan Dijangka',
            'Projected Remaining' => 'Baki Diunjurkan', 'Potential Wastage' => 'Pembaziran Berpotensi',
            'Potential Loss' => 'Kerugian Berpotensi', 'Recommendation' => 'Cadangan',
            'System recommendation uses Smart Reorder (lead time & max stock). Scenario demand uses average daily usage × simulation period.' => 'Cadangan sistem menggunakan Pesanan Semula Pintar (tempoh bekalan & stok maksimum). Permintaan senario dikira daripada purata penggunaan harian × tempoh simulasi.',
            'Scenario Comparison' => 'Perbandingan Senario', 'Scenario' => 'Senario', 'Projected' => 'Unjuran',
            'Demand' => 'Permintaan', 'Remaining' => 'Baki', 'Risk' => 'Risiko',
            'Close' => 'Tutup', 'Use quantity in PO' => 'Gunakan kuantiti dalam pesanan belian',
            'Use recommendation in PO' => 'Gunakan kuantiti cadangan',
            'Purchase order {number} created.' => 'Pesanan belian {number} berjaya dicipta.',
            'Low Risk' => 'Risiko Rendah', 'High Overstock Risk' => 'Risiko Lebihan Stok Tinggi',
            'Medium Overstock Risk' => 'Risiko Lebihan Stok Sederhana', 'Low Overstock Risk' => 'Risiko Lebihan Stok Rendah',
            'High Waste Risk' => 'Risiko Pembaziran Tinggi', 'Medium Waste Risk' => 'Risiko Pembaziran Sederhana',
            'Low Waste Risk' => 'Risiko Pembaziran Rendah',
            'Non-perishable — risk reflects overstock vs maximum stock, not expiry.' => 'Tidak mudah rosak — risiko menunjukkan lebihan stok berbanding stok maksimum, bukan tarikh luput.',
            'Simulation period is shorter than shelf life — potential wastage is not fully attributable in this horizon.' => 'Tempoh simulasi lebih pendek daripada jangka hayat — pembaziran berpotensi tidak dapat dianggarkan sepenuhnya dalam tempoh ini.',
            'Projected stock may not fully cover expected demand.' => 'Stok yang diunjurkan mungkin tidak mencukupi untuk memenuhi permintaan.',
            'Increase purchase quantity' => 'Tambah kuantiti belian',
            'The simulated quantity may not cover expected demand in this period.' => 'Kuantiti simulasi mungkin tidak mencukupi untuk permintaan dalam tempoh ini.',
            'Consider ordering approximately {qty} units.' => 'Pertimbangkan pesanan kira-kira {qty} unit.',
            'Increase the purchase quantity to cover expected demand.' => 'Tambah kuantiti belian untuk memenuhi permintaan.',
            'High overstock risk' => 'Risiko lebihan stok tinggi', 'High waste risk' => 'Risiko pembaziran tinggi',
            'The simulated purchase may create excess inventory beyond maximum stock.' => 'Belian simulasi mungkin menyebabkan stok melebihi paras maksimum.',
            'The simulated purchase quantity may create excess inventory and increase potential wastage.' => 'Kuantiti belian simulasi mungkin menghasilkan lebihan stok dan meningkatkan pembaziran.',
            'Reduce purchase quantity to approximately {qty} units.' => 'Kurangkan kuantiti belian kepada kira-kira {qty} unit.',
            'Reduce the purchase quantity.' => 'Kurangkan kuantiti belian.',
            'Moderate risk' => 'Risiko sederhana',
            'This quantity may leave more stock than needed for the simulation period.' => 'Kuantiti ini mungkin meninggalkan stok berlebihan untuk tempoh simulasi.',
            'Consider aligning closer to the Smart Reorder suggestion of {qty} units.' => 'Pertimbangkan kuantiti yang lebih hampir dengan cadangan Pesanan Semula Pintar iaitu {qty} unit.',
            'Review whether a slightly lower quantity still meets demand.' => 'Semak sama ada kuantiti yang sedikit lebih rendah masih memenuhi permintaan.',
            'Looks reasonable' => 'Kuantiti munasabah',
            'Projected remaining stock is within a lower-risk range for this scenario.' => 'Baki stok yang diunjurkan berada dalam julat risiko rendah untuk senario ini.',
            'You can proceed to create a purchase order with this quantity.' => 'Anda boleh meneruskan pesanan belian dengan kuantiti ini.',
            'Best among compared' => 'Terbaik antara yang dibandingkan',
            'Smart Rec' => 'Cadangan Pintar',
            'Recommended scenario among comparison:' => 'Senario disyorkan daripada perbandingan:',
            'Order' => 'Pesan', '— lowest risk option that best balances demand coverage and excess stock.' => '— pilihan berisiko paling rendah yang mengimbangi permintaan dan lebihan stok.',
            'N/A' => 'T/B', 'Not calculated (non-perishable)' => 'Tidak dikira (tidak mudah rosak)',
            'N/A (period < shelf life)' => 'T/B (tempoh < jangka hayat)',
            'No active suppliers' => 'Tiada pembekal aktif', '(lead {days}d)' => '(tempoh bekalan {days} hari)',
            'Simulation failed.' => 'Simulasi gagal.', 'Request failed' => 'Permintaan gagal',
            'Unable to run simulation.' => 'Tidak dapat menjalankan simulasi.',
            'Potential Loss (RM)' => 'Kerugian Berpotensi (RM)', 'Potential Loss by Purchase Quantity' => 'Kerugian Berpotensi mengikut Kuantiti Belian',
            'Use {qty} in PO' => 'Gunakan {qty} dalam pesanan belian',
            'Use {qty} recommendation in PO' => 'Gunakan cadangan {qty} dalam pesanan belian',
            'Expires in {days} day(s) — {qty} stems' => 'Luput dalam {days} hari — {qty} tangkai',
            'Expired — {qty} stems remaining' => 'Telah luput — baki {qty} tangkai',
            'Only {qty} stems (min: {minimum})' => 'Hanya {qty} tangkai (minimum: {minimum})',
            'Recommended: {qty} stems' => 'Disyorkan: {qty} tangkai',
            '{name} Batch {number}' => 'Kelompok {name} {number}',
            '{name} — Low Stock' => '{name} — Stok Rendah',
            '{name} — Reorder Required' => '{name} — Pesanan Semula Diperlukan',
            'flower_id is required.' => 'ID bunga diperlukan.',
            'Flower not found.' => 'Bunga tidak ditemui.',
            'Main' => 'Utama', 'Main navigation' => 'Navigasi utama',
            'System' => 'Sistem', 'Freshness Tracking' => 'Penjejakan Kesegaran',
            'Analytics' => 'Analitik', 'Home' => 'Utama', 'More' => 'Lagi',
            'Inventory performance, movement trends and financial insight.' => 'Prestasi inventori, trend pergerakan dan maklumat kewangan.',
            'From' => 'Dari', 'To' => 'Hingga', 'All Flowers' => 'Semua Bunga',
            'All Categories' => 'Semua Kategori', 'All Suppliers' => 'Semua Pembekal',
            'Current Stock' => 'Stok Semasa', 'stems available' => 'tangkai tersedia',
            'period total' => 'jumlah tempoh', 'Wastage Qty' => 'Kuantiti Pembaziran',
            'stems wasted' => 'tangkai dibazirkan', 'Stock Movement' => 'Pergerakan Stok',
            'Wastage by Flower' => 'Pembaziran Mengikut Bunga',
            'Top flowers by wastage quantity' => 'Bunga dengan kuantiti pembaziran tertinggi',
            'Wastage Cost by Reason' => 'Kos Pembaziran Mengikut Sebab',
            'Loss drivers in selected period' => 'Punca kerugian dalam tempoh dipilih',
            'By Reason' => 'Mengikut Sebab', 'No reason data' => 'Tiada data sebab',
            'Wastage reasons will show here once logged.' => 'Sebab pembaziran akan dipaparkan di sini selepas direkodkan.',
            'Reason' => 'Sebab', 'Qty' => 'Kuantiti', 'Cost' => 'Kos', 'Incidents' => 'Kejadian',
            'Fast Moving' => 'Pergerakan Pantas', 'Most STOCK_OUT' => 'STOK_KELUAR Terbanyak',
            'No stock-out data' => 'Tiada data stok keluar',
            'No outbound movements in this period.' => 'Tiada pergerakan keluar dalam tempoh ini.',
            'Slow Moving' => 'Pergerakan Perlahan', 'Least STOCK_OUT' => 'STOK_KELUAR Paling Sedikit',
            'No data' => 'Tiada data', 'No flowers to compare.' => 'Tiada bunga untuk dibandingkan.',
            'Most Wasted' => 'Pembaziran Terbanyak', 'Wasted' => 'Dibazirkan',
            'No wastage' => 'Tiada pembaziran', 'No wastage recorded in this period.' => 'Tiada pembaziran direkodkan dalam tempoh ini.',
            'Highest Value' => 'Nilai Tertinggi', 'Stock × unit cost' => 'Stok × kos seunit',
            'No stock value' => 'Tiada nilai stok', 'No inventory matching filters.' => 'Tiada inventori yang sepadan dengan penapis.',
            'Stock Out' => 'Stok Keluar', 'Value' => 'Nilai', 'Inventory Value' => 'Nilai Inventori',
            'current stock value' => 'nilai stok semasa', 'Purchase Cost' => 'Kos Belian',
            'STOCK_IN × unit cost' => 'STOK_MASUK × kos seunit', 'period loss' => 'kerugian tempoh',
            'Expired' => 'Luput', 'Wilted' => 'Layu', 'Damaged' => 'Rosak',
            'Over-stocked' => 'Stok Berlebihan', 'Customer Return' => 'Pemulangan Pelanggan', 'Other' => 'Lain-lain',
            'Roses' => 'Mawar', 'Tulips' => 'Tulip', 'Lilies' => 'Lili',
            'Sunflowers' => 'Bunga Matahari', 'Seasonal' => 'Musiman',
            'Filler Flowers' => 'Bunga Pengisi', 'Rose' => 'Mawar', 'Tulip' => 'Tulip',
            'Lily' => 'Lili', 'Sunflower' => 'Bunga Matahari', 'Carnation' => 'Kekwa',
            "Baby's Breath" => 'Bunga Nafas Bayi', 'Orchid' => 'Orkid',
            'Chrysanthemum' => 'Kekwa', 'Silk Rose Bouquet' => 'Jambak Mawar Sutera',
            'Classic rose varieties for bouquets and arrangements' => 'Varieti mawar klasik untuk jambangan dan gubahan',
            'Seasonal tulips in various colours' => 'Tulip bermusim dalam pelbagai warna',
            'Oriental and Asiatic lilies' => 'Lili Oriental dan Asiatic',
            'Bright sunflowers for cheerful arrangements' => 'Bunga matahari ceria untuk gubahan yang menarik',
            'Seasonal specialty flowers' => 'Bunga istimewa mengikut musim',
            'Baby\'s breath, greenery and filler blooms' => 'Baby\'s breath, dedaun hijau dan bunga pengisi',
            'Silk and artificial flowers — non-perishable' => 'Bunga sutera dan tiruan — tidak mudah rosak',
            'Premium red and mixed colour roses' => 'Mawar merah premium dan pelbagai warna',
            'Dutch-style tulips in assorted colours' => 'Tulip gaya Belanda dalam pelbagai warna',
            'Oriental lilies with strong fragrance' => 'Lili Oriental dengan haruman yang kuat',
            'Large-head sunflowers' => 'Bunga matahari berkepala besar',
            'Long-lasting carnations for arrangements' => 'Bunga anyelir tahan lama untuk gubahan',
            'Delicate filler flowers (Gypsophila)' => 'Bunga pengisi lembut (Gypsophila)',
            'Phalaenopsis and dendrobium orchids' => 'Orkid Phalaenopsis dan Dendrobium',
            'Spray chrysanthemums for volume' => 'Kekwa semburan untuk gubahan yang lebih penuh',
            'Non-perishable silk roses for lasting displays' => 'Mawar sutera tidak mudah rosak untuk hiasan tahan lama',
            'batches with stock' => 'kelompok dengan stok', 'act soon' => 'perlu tindakan segera',
            'priority use' => 'gunakan dahulu', 'record wastage' => 'rekod pembaziran',
            'Freshness Alerts' => 'Amaran Kesegaran', 'Record Wastage' => 'Rekod Pembaziran',
            'Days Left' => 'Hari Berbaki', 'Status' => 'Status', 'All Status' => 'Semua Status',
            'Clear' => 'Kosongkan', 'All Batches' => 'Semua Kelompok', 'batch(es)' => 'kelompok',
            'Batch Number' => 'Nombor Kelompok', 'Received' => 'Diterima', 'Received Qty' => 'Kuantiti Diterima',
            'Freshness' => 'Kesegaran', 'Adjust' => 'Laraskan',
            'Artificial flowers do not expire. Track stock quantity only.' => 'Bunga tiruan tidak luput. Jejak kuantiti stok sahaja.',
            'day(s) remaining · day shelf life' => 'hari berbaki · jangka hayat hari',
            'Batch Value' => 'Nilai Kelompok', 'Contact' => 'Kenalan', 'Phone' => 'Telefon',
            'Lead Time' => 'Tempoh Bekalan', 'days' => 'hari', 'View Supplier' => 'Lihat Pembekal',
            'Stock Movement History' => 'Sejarah Pergerakan Stok', 'Notes' => 'Catatan',
            'Wastage History' => 'Sejarah Pembaziran', 'Add Category' => 'Tambah Kategori',
            'Category Name' => 'Nama Kategori', 'Nama Kategori (Bahasa Melayu)' => 'Nama Kategori (Bahasa Melayu)',
            'Penerangan (Bahasa Melayu)' => 'Penerangan (Bahasa Melayu)', 'Save Category' => 'Simpan Kategori',
            'Edit Category' => 'Edit Kategori', 'Please enter a flower name.' => 'Sila masukkan nama bunga.',
            'Nama Bunga (Bahasa Melayu)' => 'Nama Bunga (Bahasa Melayu)', 'Select category' => 'Pilih kategori',
            'Please select a category.' => 'Sila pilih kategori.', 'Fresh Cut (tracks freshness)' => 'Bunga Potong Segar (jejak kesegaran)',
            'Artificial (non-perishable)' => 'Tiruan (tidak mudah rosak)', 'Image' => 'Imej',
            'JPG, PNG, WEBP or GIF · max 2MB' => 'JPG, PNG, WEBP atau GIF · maksimum 2MB',
            'Not required for artificial flowers.' => 'Tidak diperlukan untuk bunga tiruan.',
            'Save Flower' => 'Simpan Bunga', 'View' => 'Lihat',
            'Leave empty to keep current image' => 'Biarkan kosong untuk mengekalkan imej semasa',
            'Update Flower' => 'Kemas Kini Bunga', 'History' => 'Sejarah', 'Edit' => 'Edit',
            'stems' => 'tangkai', 'Min / Max' => 'Minimum / Maksimum', 'Temperature' => 'Suhu',
            'Quick Actions' => 'Tindakan Pantas', 'Common inventory operations' => 'Operasi inventori biasa',
            'View Batches' => 'Lihat Kelompok', 'Recent Transactions' => 'Transaksi Terkini',
            'Full History' => 'Sejarah Penuh', 'Select flower' => 'Pilih bunga', 'Select batch' => 'Pilih kelompok',
            '— remaining (exp )' => '— baki (luput )', 'Current Qty' => 'Kuantiti Semasa',
            'New Quantity' => 'Kuantiti Baharu', 'Notes / Reason' => 'Catatan / Sebab',
            'Apply Adjustment' => 'Gunakan Pelarasan', 'Select a flower to load its batches.' => 'Pilih bunga untuk memuatkan kelompoknya.',
            'at unit cost' => 'pada kos seunit', 'below minimum · click to filter' => 'di bawah minimum · klik untuk menapis',
            'Total Batches' => 'Jumlah Kelompok', 'with remaining stock' => 'dengan baki stok',
            'All Stock Levels' => 'Semua Paras Stok', 'Out of Stock' => 'Kehabisan Stok',
            'Healthy' => 'Sihat', 'Adjustment' => 'Pelarasan', 'Available' => 'Tersedia',
            'Minimum' => 'Minimum', 'Maximum' => 'Maksimum', 'Select supplier' => 'Pilih pembekal',
            'Received Date' => 'Tarikh Diterima', 'Expiry Date' => 'Tarikh Luput',
            'Artificial flowers are non-perishable — shelf life and expiry are not required.' => 'Bunga tiruan tidak mudah rosak — jangka hayat dan tarikh luput tidak diperlukan.',
            'Record Stock In' => 'Rekod Stok Masuk', '( available)' => '( tersedia)',
            'Available Stock' => 'Stok Tersedia', 'Override FEFO — pick a specific batch' => 'Ketepikan FEFO — pilih kelompok tertentu',
            '— exp ( left)' => '— luput ( berbaki)', 'FEFO order (will be used automatically):' => 'Turutan FEFO (akan digunakan secara automatik):',
            'Record Stock Out' => 'Rekod Stok Keluar', 'Save Changes' => 'Simpan Perubahan',
            'Order #' => 'No. Pesanan', 'Expected' => 'Dijangka', 'Created By' => 'Dicipta Oleh',
            'Goods arrived? Use' => 'Barang telah tiba? Gunakan',
            'Receive & Stock In' => 'Terima & Masuk Stok',
            'to mark this PO as Received and create batches for every line item in one step.' => 'untuk menandakan pesanan ini sebagai diterima dan mencipta kelompok bagi setiap item dalam satu langkah.',
            'This purchase order has been received and stocked into inventory.' => 'Pesanan belian ini telah diterima dan dimasukkan ke dalam inventori.',
            'Total Cost' => 'Jumlah Kos', 'Created At' => 'Dicipta Pada', 'Supplier Contact' => 'Maklumat Hubungan Pembekal',
            'Creates one batch per line using flower shelf life (skipped for artificial).' => 'Mencipta satu kelompok bagi setiap baris berdasarkan jangka hayat bunga (tidak digunakan untuk bunga tiruan).',
            'Update Status' => 'Kemas Kini Status', 'Draft → Ordered → Received (via Stock In)' => 'Draf → Dipesan → Diterima (melalui Stok Masuk)',
            'line(s)' => 'baris', 'Created Batches' => 'Kelompok Dicipta', 'Linked via PO reference' => 'Dipautkan melalui rujukan pesanan belian',
            'Qty Received' => 'Kuantiti Diterima', 'Urgent' => 'Segera', 'reorder required' => 'perlu dipesan semula',
            'Monitor' => 'Pantau', 'approaching reorder point' => 'menghampiri tahap pesanan semula',
            'stock within safe range' => 'stok dalam julat selamat', 'Active Flowers' => 'Bunga Aktif',
            'monitored' => 'dipantau', 'Reorder Required' => 'Pesanan Semula Diperlukan',
            'Reorder Soon' => 'Pesan Semula Tidak Lama Lagi', 'Stock OK' => 'Stok Mencukupi',
            'Low' => 'Rendah', 'Critical / Out of stock' => 'Kritikal / Kehabisan Stok',
            'Levels shows min on top, max below. Pace shows usage/day and lead time. Flask icon opens What-If Simulator. Use ··· for more actions.' => 'Paras menunjukkan minimum di atas dan maksimum di bawah. Kadar menunjukkan penggunaan harian dan tempoh bekalan. Ikon kelalang membuka Simulator Senario. Gunakan ··· untuk tindakan lain.',
            'Levels' => 'Paras', 'Pace' => 'Kadar Penggunaan', 'Rec. Qty' => 'Kuantiti Disyorkan',
            'Min' => 'Minimum', 'Max' => 'Maksimum', '/d' => '/hari', 'Lead d' => 'Tempoh hari',
            'What-If Simulate' => 'Simulasi Senario', 'Create Purchase Order' => 'Cipta Pesanan Belian',
            'View flower' => 'Lihat bunga', 'Edit flower' => 'Edit bunga', 'All Reports' => 'Semua Laporan',
            'Print' => 'Cetak', 'Export CSV' => 'Eksport CSV', 'All Stock Status' => 'Semua Status Stok',
            'Critical / Empty' => 'Kritikal / Kosong', 'All Types' => 'Semua Jenis',
            'All Freshness' => 'Semua Tahap Kesegaran', 'Next 7 days + expired' => '7 hari seterusnya + luput',
            'Expiring (3 days)' => 'Hampir Luput (3 hari)', 'All Reasons' => 'Semua Sebab',
            'Apply' => 'Gunakan', 'rows' => 'baris', 'User Management' => 'Pengurusan Pengguna',
            'Shop Information' => 'Maklumat Kedai', 'Freshness Thresholds' => 'Ambang Kesegaran',
            'Preferences' => 'Keutamaan', 'Displayed on reports and system branding.' => 'Dipaparkan pada laporan dan penjenamaan sistem.',
            'Shop Name' => 'Nama Kedai', 'Address' => 'Alamat', 'Save Shop Info' => 'Simpan Maklumat Kedai',
            'Days remaining until expiry used to classify batch freshness.' => 'Bilangan hari sebelum luput digunakan untuk mengelaskan kesegaran kelompok.',
            'Fresh (days remaining >)' => 'Segar (hari berbaki >)', 'Batches with more than this many days left are Fresh.' => 'Kelompok dengan baki hari melebihi nilai ini dianggap segar.',
            'Expiring Soon (≤ days)' => 'Hampir Luput (≤ hari)', 'At or below this threshold → Expiring Soon.' => 'Pada atau di bawah ambang ini → Hampir Luput.',
            'Critical (≤ days)' => 'Kritikal (≤ hari)', 'At or below this threshold → Critical.' => 'Pada atau di bawah ambang ini → Kritikal.',
            'Save Thresholds' => 'Simpan Ambang', 'Currency display and notification defaults.' => 'Tetapan lalai paparan mata wang dan pemberitahuan.',
            'Currency Symbol / Code' => 'Simbol / Kod Mata Wang', 'Enable low stock notifications' => 'Aktifkan pemberitahuan stok rendah',
            'Controls the header bell for items below minimum stock.' => 'Mengawal ikon loceng untuk item di bawah stok minimum.',
            'Save Preferences' => 'Simpan Keutamaan', 'Add or edit staff and admin accounts.' => 'Tambah atau edit akaun kakitangan dan pentadbir.',
            'Manage Users' => 'Urus Pengguna', 'Supplier Name' => 'Nama Pembekal',
            'Contact Person' => 'Orang Untuk Dihubungi', 'Lead Time (days)' => 'Tempoh Bekalan (hari)',
            'Save Supplier' => 'Simpan Pembekal', 'Update Supplier' => 'Kemas Kini Pembekal',
            'Add Supplier' => 'Tambah Pembekal', 'Batches Received' => 'Kelompok Diterima',
            'Total Quantity' => 'Jumlah Kuantiti', 'Avg Unit Cost' => 'Purata Kos Seunit',
            'Total Purchase Value' => 'Jumlah Nilai Belian', 'Contact Information' => 'Maklumat Hubungan',
            'Recent POs from this supplier' => 'Pesanan belian terkini daripada pembekal ini',
            'No purchase orders yet.' => 'Belum ada pesanan belian.', 'Batch Purchase History' => 'Sejarah Belian Kelompok',
            'Name' => 'Nama', 'Minimum 6 characters.' => 'Minimum 6 aksara.', 'Role' => 'Peranan',
            'Create User' => 'Cipta Pengguna', 'Leave blank to keep the current password.' => 'Biarkan kosong untuk mengekalkan kata laluan semasa.',
            'All Roles' => 'Semua Peranan', 'Add User' => 'Tambah Pengguna', 'Activity' => 'Aktiviti',
            'Created' => 'Dicipta', 'You' => 'Anda', 'tx · waste' => 'transaksi · pembaziran',
            'Has history — deactivate only' => 'Mempunyai sejarah — hanya boleh dinyahaktifkan',
            'Select flower…' => 'Pilih bunga…', 'Select batch…' => 'Pilih kelompok…',
            'Unit Cost (RM)' => 'Kos Seunit (RM)', 'Total Cost (RM)' => 'Jumlah Kos (RM)',
            'Select reason…' => 'Pilih sebab…', 'this month' => 'bulan ini', 'Wasted Qty' => 'Kuantiti Dibazirkan',
            'stems this month' => 'tangkai bulan ini', 'Wastage Rate' => 'Kadar Pembaziran',
            'waste / (in + out)' => 'pembaziran / (masuk + keluar)', 'Highest Loss' => 'Kerugian Tertinggi',
            'Wastage by Reason' => 'Pembaziran Mengikut Sebab', 'This month — quantity by reason' => 'Bulan ini — kuantiti mengikut sebab',
            'Monthly Wastage Cost' => 'Kos Pembaziran Bulanan', 'Last 6 months' => '6 bulan terakhir',
            'Recorded By' => 'Direkod Oleh', 'Access Denied' => 'Akses Ditolak',
            'You do not have permission to view this page.' => 'Anda tidak mempunyai kebenaran untuk melihat halaman ini.',
            'Go Back' => 'Kembali', 'View All Alerts' => 'Lihat Semua Amaran',
            'Your daily stock and freshness overview.' => 'Ringkasan stok dan kesegaran harian anda.',
            'Your daily stock and freshness overview.' => 'Ringkasan stok dan kesegaran harian anda.',
            'Manage flower catalog and stock levels.' => 'Urus katalog bunga dan paras stok.',
            'Track batch freshness, expiry and remaining stock.' => 'Jejak kesegaran kelompok, tarikh luput dan baki stok.',
            'Shop information, freshness thresholds and preferences.' => 'Maklumat kedai, ambang kesegaran dan keutamaan.',
            'Manage admin and staff accounts.' => 'Urus akaun pentadbir dan kakitangan.',
            'Create an admin or staff account.' => 'Cipta akaun pentadbir atau kakitangan.',
            'Manage flower suppliers and lead times.' => 'Urus pembekal bunga dan tempoh bekalan.',
            'View flower suppliers and lead times.' => 'Lihat pembekal bunga dan tempoh bekalan.',
            'Supplier profile and purchase history.' => 'Profil pembekal dan sejarah belian.',
            'Register a new flower supplier.' => 'Daftarkan pembekal bunga baharu.',
            'Create and track supplier purchase orders.' => 'Cipta dan jejak pesanan belian pembekal.',
            'Filter, print or export this report.' => 'Tapis, cetak atau eksport laporan ini.',
            'Select a report to view, print or export.' => 'Pilih laporan untuk dilihat, dicetak atau dieksport.',
            'Track discarded stock, reasons and cost impact.' => 'Jejak stok yang dibuang, sebab dan kesan kos.',
            'Log discarded stock and reduce batch quantity.' => 'Rekod stok yang dibuang dan kurangkan kuantiti kelompok.',
            'Correct batch quantities after physical count.' => 'Betulkan kuantiti kelompok selepas kiraan fizikal.',
            'Receive new flower inventory and create a batch.' => 'Terima inventori bunga baharu dan cipta kelompok.',
            'Issue stock using FEFO (First Expired, First Out).' => 'Keluarkan stok mengikut FEFO (luput dahulu, keluar dahulu).',
            'Current stock levels across all flowers.' => 'Paras stok semasa bagi semua bunga.',
            'Reorder recommendations based on usage, lead time and stock levels.' => 'Cadangan pesanan semula berdasarkan penggunaan, tempoh bekalan dan paras stok.',
            'Update draft purchase order details and items.' => 'Kemas kini butiran dan item draf pesanan belian.',
            'Purchase order details and receiving.' => 'Butiran dan penerimaan pesanan belian.',
            'Stock adjustment recorded successfully.' => 'Pelarasan stok berjaya direkodkan.',
            'Shop information saved.' => 'Maklumat kedai berjaya disimpan.',
            'Freshness thresholds saved.' => 'Ambang kesegaran berjaya disimpan.',
            'Preferences saved.' => 'Keutamaan berjaya disimpan.',
            'Invalid purchase order.' => 'Pesanan belian tidak sah.',
            'Purchase order not found.' => 'Pesanan belian tidak ditemui.',
            'Only Draft purchase orders can be edited. Update status on the view page.' => 'Hanya pesanan belian berstatus Draf boleh diedit. Kemas kini status pada halaman butiran.',
            'Purchase order updated.' => 'Pesanan belian berjaya dikemas kini.',
            'Purchase order details and receiving.' => 'Butiran dan penerimaan pesanan belian.',
            'Status updated to ' => 'Status dikemas kini kepada ',
            'Purchase order {number} created.' => 'Pesanan belian {number} berjaya dicipta.',
            'Upload failed.' => 'Muat naik gagal.',
            'Invalid image type. Allowed: JPG, PNG, WEBP, GIF.' => 'Jenis imej tidak sah. Format dibenarkan: JPG, PNG, WEBP, GIF.',
            'Image must be under 2MB.' => 'Imej mestilah kurang daripada 2MB.',
            'Failed to save image.' => 'Gagal menyimpan imej.',
            'Please enter email and password.' => 'Sila masukkan e-mel dan kata laluan.',
            'Invalid security token. Please try again.' => 'Token keselamatan tidak sah. Sila cuba lagi.',
            'Enter a valid email.' => 'Masukkan alamat e-mel yang sah.',
            'Password is required.' => 'Kata laluan diperlukan.',
            'Elegant inventory and freshness' => 'Pengurusan inventori dan kesegaran yang elegan',
            'tracking for your florist atelier.' => 'untuk kedai bunga anda.',
            'Inventory Snapshot' => 'Ringkasan Inventori',
            'White Peony - 42 stems' => 'Peony Putih - 42 tangkai',
            'Eucalyptus - In Stock' => 'Eucalyptus - Ada Stok',
            'Rose - Low Stock' => 'Mawar - Stok Rendah',
            'Quick demo login' => 'Log masuk demo pantas', 'One click to try the app' => 'Satu klik untuk mencuba aplikasi',
            'items below minimum' => 'item di bawah paras minimum', 'within 3 days' => 'dalam masa 3 hari',
            'Stock Out Today' => 'Stok Keluar Hari Ini', 'stems issued today' => 'tangkai dikeluarkan hari ini',
            'Recent Activity' => 'Aktiviti Terkini', 'Select a flower to load batches.' => 'Pilih bunga untuk memuatkan kelompok.',
            'Login' => 'Log Masuk', 'Invalid email or password.' => 'E-mel atau kata laluan tidak sah.',
            'Close' => 'Tutup', 'Error' => 'Ralat', 'Warning' => 'Amaran', 'Success' => 'Berjaya',
            'Search flowers…' => 'Cari bunga…', 'Receive this PO and create inventory batches?' => 'Terima pesanan belian ini dan cipta kelompok inventori?',
            'View batch' => 'Lihat kelompok', 'Optional details…' => 'Butiran pilihan…',
            'Mobile navigation' => 'Navigasi mudah alih', 'Inventory snapshot' => 'Ringkasan inventori',
            'Show password' => 'Tunjukkan kata laluan', 'e.g. 2–5°C' => 'cth. 2–5°C',
            'Generated' => 'Dijana', 'Categories' => 'Kategori', 'Stock Adjustment' => 'Pelarasan Stok',
            'Stock History' => 'Sejarah Stok', 'Add User' => 'Tambah Pengguna', 'Edit User' => 'Edit Pengguna',
            'Add Supplier' => 'Tambah Pembekal', 'Edit Supplier' => 'Edit Pembekal',
            'Edit PO {number}' => 'Edit Pesanan Belian {number}', 'Purchase Order {number}' => 'Pesanan Belian {number}',
            'Batch {number}' => 'Kelompok {number}', 'Update {name}' => 'Kemas kini {name}',
            'Organize flowers by category.' => 'Susun bunga mengikut kategori.',
            'Create a new flower in the catalog.' => 'Cipta bunga baharu dalam katalog.',
            'Register a new flower supplier.' => 'Daftarkan pembekal bunga baharu.',
            'Issue stock using FEFO (First Expired, First Out).' => 'Keluarkan stok mengikut FEFO (luput dahulu, keluar dahulu).',
            'Create an admin or staff account.' => 'Cipta akaun pentadbir atau kakitangan.',
            'Update draft purchase order details and items.' => 'Kemas kini butiran dan item draf pesanan belian.',
            'Receive new flower inventory and create a batch.' => 'Terima inventori bunga baharu dan cipta kelompok.',
            'Current stock levels across all flowers.' => 'Paras stok semasa bagi semua bunga.',
            'Create and track supplier purchase orders.' => 'Cipta dan jejak pesanan belian pembekal.',
            'Deactivate this user?' => 'Nyahaktifkan pengguna ini?', 'Activate this user?' => 'Aktifkan pengguna ini?',
            'Toggle status for {name}?' => 'Tukar status {name}?',
            'Deactivate {name}? It will be hidden from active catalog.' => 'Nyahaktifkan {name}? Bunga ini akan disembunyikan daripada katalog aktif.',
            'Reactivate {name}?' => 'Aktifkan semula {name}?',
            'Status updated to {status}.' => 'Status dikemas kini kepada {status}.',
            'Category name is required.' => 'Nama kategori diperlukan.',
            'Category created successfully.' => 'Kategori berjaya dicipta.',
            'Invalid category data.' => 'Data kategori tidak sah.',
            'Category updated successfully.' => 'Kategori berjaya dikemas kini.',
            'Category status updated.' => 'Status kategori berjaya dikemas kini.',
            'You cannot deactivate your own account.' => 'Anda tidak boleh menyahaktifkan akaun sendiri.',
            'User created successfully.' => 'Pengguna berjaya dicipta.',
            'User updated successfully.' => 'Pengguna berjaya dikemas kini.',
            'Supplier created successfully.' => 'Pembekal berjaya dicipta.',
            'Supplier updated successfully.' => 'Pembekal berjaya dikemas kini.',
            'Flower updated successfully.' => 'Bunga berjaya dikemas kini.',
            'Flower not found.' => 'Bunga tidak ditemui.',
            'Category not found.' => 'Kategori tidak ditemui.',
            'Supplier not found.' => 'Pembekal tidak ditemui.',
            'User not found.' => 'Pengguna tidak ditemui.',
            'Batch not found.' => 'Kelompok tidak ditemui.',
            'Invalid report type.' => 'Jenis laporan tidak sah.',
            'Flower is already active.' => 'Bunga ini sudah aktif.',
            'Flower is already inactive.' => 'Bunga ini sudah tidak aktif.',
            '{name} has been reactivated.' => '{name} telah diaktifkan semula.',
            '{name} has been deactivated.' => '{name} telah dinyahaktifkan.',
            'Flower {name} created successfully.' => 'Bunga {name} berjaya dicipta.',
            'Stock in recorded. Batch {number} created.' => 'Stok masuk direkodkan. Kelompok {number} telah dicipta.',
            'Stock out recorded from {batches}.' => 'Stok keluar direkodkan daripada kelompok {batches}.',
            'Wastage recorded. Loss: {amount}' => 'Pembaziran direkodkan. Kerugian: {amount}',
            'PO {number} received. Created {count} batch(es) and updated inventory.' => 'Pesanan belian {number} diterima. {count} kelompok dicipta dan inventori dikemas kini.',
            'Use “Receive & Stock In” to mark as Received and create batches.' => 'Gunakan “Terima & Masuk Stok” untuk menandakan diterima dan mencipta kelompok.',
            'Invalid image type. Allowed: JPG, PNG, WEBP, GIF.' => 'Jenis imej tidak sah. Format dibenarkan: JPG, PNG, WEBP, GIF.',
            'Only Draft purchase orders can be edited. Update status on the view page.' => 'Hanya pesanan belian berstatus Draf boleh diedit. Kemas kini status pada halaman butiran.',
            '{count} batch(es) available.' => '{count} kelompok tersedia.',
            'No batches with remaining stock for this flower.' => 'Tiada kelompok berbaki stok untuk bunga ini.',
            '— {qty} left · exp {date}' => '— baki {qty} · luput {date}',
            'available' => 'tersedia',
            '{batch} — exp {date} ({qty} left)' => '{batch} — luput {date} ({qty} berbaki)',
            'Freshness {percent} percent' => 'Kesegaran {percent} peratus',
            'Lead' => 'Tempoh', '/d' => '/hari', 'Simulate purchase for {name}' => 'Simulasikan belian untuk {name}',
            'Durability' => 'Ketahanan', 'In Stock' => 'Ada Stok',
            '{remaining} day(s) remaining · {total} day shelf life' => 'Baki {remaining} hari · jangka hayat {total} hari',
            'Leave unchecked for normal shop use. Override only when you must take from a later-expiring batch.' => 'Biarkan tidak ditanda untuk penggunaan biasa. Ketepikan hanya apabila perlu mengambil kelompok yang luput kemudian.',
            'Leave blank to auto-generate a unique batch code.' => 'Biarkan kosong untuk menjana kod kelompok unik secara automatik.',
            'How many days this flower typically stays sellable after receiving.' => 'Bilangan hari bunga ini biasanya boleh dijual selepas diterima.',
            'Suggested order quantity to bring stock back toward maximum after lead-time usage.' => 'Kuantiti pesanan yang dicadangkan untuk mengembalikan stok menghampiri paras maksimum selepas penggunaan sepanjang tempoh bekalan.',
            'When on, low-stock flowers appear in the bell alerts. Turn off to hide only low-stock alerts; expiry alerts still show.' => 'Apabila diaktifkan, bunga bers stok rendah akan muncul dalam pemberitahuan. Nyahaktifkan untuk menyembunyikan pemberitahuan stok rendah sahaja; amaran luput masih dipaparkan.',
            'Stock out recorded.' => 'Stok keluar berjaya direkodkan.',
            'Stock out again' => 'Rekod stok keluar lagi', 'Stock in again' => 'Rekod stok masuk lagi',
            'View inventory' => 'Lihat inventori', 'View batches' => 'Lihat kelompok',
            'View wastage log' => 'Lihat rekod pembaziran', 'Record another' => 'Rekod satu lagi',
            'Stay on this PO' => 'Kekal pada pesanan belian ini',
            'Use “Receive & Stock In” to mark as Received and create batches.' => 'Gunakan “Terima & Masuk Stok” untuk menandakan diterima dan mencipta kelompok.',
            'Invalid received date.' => 'Tarikh penerimaan tidak sah.', 'Failed to receive purchase order.' => 'Gagal menerima pesanan belian.',
            'Invalid status.' => 'Status tidak sah.', 'Stock out failed.' => 'Gagal merekodkan stok keluar.',
            'Stock in failed.' => 'Gagal merekodkan stok masuk.', 'Failed to record wastage.' => 'Gagal merekodkan pembaziran.',
            'Search suppliers…' => 'Cari pembekal…', 'Search name or email…' => 'Cari nama atau e-mel…',
            'Order #…' => 'No. Pesanan…', 'Auto-generated if empty' => 'Dijana secara automatik jika kosong',
            'Leave blank to keep current' => 'Biarkan kosong untuk mengekalkan yang semasa',
            'Toggle sidebar' => 'Togol bar sisi', 'User menu' => 'Menu pengguna',
            'View batches' => 'Lihat kelompok', 'Stock In' => 'Stok Masuk', 'Stock Out' => 'Stok Keluar',
            'More actions' => 'Tindakan lain', 'Record Wastage' => 'Rekod Pembaziran',
            'Toggle status' => 'Tukar status', 'Expiry from' => 'Luput dari', 'Expiry to' => 'Luput hingga',
            'Potential loss by purchase quantity' => 'Potensi kerugian mengikut kuantiti belian',
            'Cost (RM)' => 'Kos (RM)', 'Confirm' => 'Sahkan', 'Are you sure?' => 'Adakah anda pasti?',
            'Yes, continue' => 'Ya, teruskan', 'This action cannot be undone easily.' => 'Tindakan ini sukar dibatalkan.',
            'Done' => 'Selesai', 'OK' => 'OK',
            'Please select a flower.' => 'Sila pilih bunga.', 'Please select a batch.' => 'Sila pilih kelompok.',
            'Please select a valid reason.' => 'Sila pilih sebab yang sah.',
            'Please select a batch when overriding FEFO.' => 'Sila pilih kelompok apabila mengetepikan FEFO.',
            'Quantity must be positive.' => 'Kuantiti mestilah nombor positif.',
            'FEFO order (will be used automatically):' => 'Susunan FEFO (akan digunakan secara automatik):',
            'New quantity cannot be negative.' => 'Kuantiti baharu tidak boleh negatif.',
            'Please provide a reason/notes for the adjustment.' => 'Sila nyatakan sebab atau catatan bagi pelarasan.',
            'Adjustment failed.' => 'Pelarasan gagal.',
            'Received date is required.' => 'Tarikh penerimaan diperlukan.',
            'Expiry date is required for fresh-cut flowers.' => 'Tarikh luput diperlukan untuk bunga potong segar.',
            'Shelf life must be positive for fresh-cut flowers.' => 'Jangka hayat bunga potong segar mestilah nombor positif.',
            'Shelf life must be a positive number for fresh-cut flowers.' => 'Jangka hayat bunga potong segar mestilah nombor positif.',
            'Name is required.' => 'Nama diperlukan.', 'A valid email is required.' => 'Alamat e-mel yang sah diperlukan.',
            'Password must be at least 6 characters.' => 'Kata laluan mestilah sekurang-kurangnya 6 aksara.',
            'This email is already registered.' => 'E-mel ini telah didaftarkan.',
            'You cannot remove your own admin role.' => 'Anda tidak boleh membuang peranan pentadbir sendiri.',
            'Flower name is required.' => 'Nama bunga diperlukan.',
            'Stock levels cannot be negative.' => 'Paras stok tidak boleh negatif.',
            'Minimum stock cannot exceed maximum stock.' => 'Stok minimum tidak boleh melebihi stok maksimum.',
            'Prices cannot be negative.' => 'Harga tidak boleh negatif.',
            'Insufficient stock. Available: {qty}' => 'Stok tidak mencukupi. Tersedia: {qty}',
            'Shop name is required.' => 'Nama kedai diperlukan.', 'Invalid shop email.' => 'E-mel kedai tidak sah.',
            'Thresholds should satisfy: critical ≤ expiring ≤ fresh (days remaining).' => 'Ambang mesti mengikut turutan: kritikal ≤ hampir luput ≤ segar (hari berbaki).',
            'Currency code is too long.' => 'Kod mata wang terlalu panjang.',
            'Supplier name is required.' => 'Nama pembekal diperlukan.',
            'Lead time cannot be negative.' => 'Tempoh bekalan tidak boleh negatif.',
            'Invalid email address.' => 'Alamat e-mel tidak sah.',
            'Failed to update purchase order.' => 'Gagal mengemas kini pesanan belian.',
            'Order number already exists.' => 'Nombor pesanan sudah wujud.',
            'Receiving creates a batch' => 'Penerimaan akan mencipta satu kelompok',
            'Each stock-in creates a tracked batch with cost and expiry. Fresh-cut flowers need an expiry date; artificial flowers skip freshness tracking.' => 'Setiap kemasukan stok mencipta kelompok yang dijejaki bersama kos dan tarikh luput. Bunga potong segar memerlukan tarikh luput; bunga tiruan tidak memerlukan penjejakan kesegaran.',
            'FEFO keeps flowers fresher' => 'FEFO membantu mengekalkan kesegaran bunga',
            'Stock Out automatically uses the batch that expires soonest (First Expired, First Out). Only override when a customer needs a specific batch.' => 'Stok Keluar menggunakan kelompok yang paling hampir luput secara automatik (First Expired, First Out). Ketepikan aturan ini hanya jika pelanggan memerlukan kelompok tertentu.',
            'How Smart Reorder works' => 'Cara Pesanan Semula Pintar berfungsi',
            'We estimate daily usage from the last 30 days, add supplier lead time and a safety buffer, then suggest how many stems to order so stock stays between Min and Max. Use Simulate to test alternative quantities before creating a PO — inventory is never changed by simulation.' => 'Kami menganggarkan penggunaan harian berdasarkan 30 hari terakhir, menambah tempoh bekalan pembekal dan stok penampan, kemudian mencadangkan kuantiti pesanan supaya stok kekal antara minimum dan maksimum. Gunakan Simulasi untuk menguji kuantiti sebelum membuat pesanan belian — simulasi tidak mengubah inventori.',
            '{count} batch(es)' => '{count} kelompok',
            'No wastage this month' => 'Tiada pembaziran pada bulan ini',
            'Log losses as soon as you notice them' => 'Catat kerugian sebaik sahaja anda menyedarinya',
            'Your daily checklist' => 'Senarai semak harian anda',
            'Pick the batch that was wasted so cost and remaining stock stay accurate. Common reasons: wilted, damaged, expired, or quality reject.' => 'Pilih kelompok yang mengalami pembaziran supaya kos dan baki stok kekal tepat. Sebab lazim: layu, rosak, luput atau ditolak kerana kualiti.',
            'Use Stock In when goods arrive, Stock Out when selling or arranging, and check Expiring Soon so nothing wilts unused. Catalog and purchase orders are managed by Admin.' => 'Gunakan Stok Masuk apabila barang tiba, Stok Keluar apabila menjual atau membuat gubahan, dan semak Hampir Luput supaya tiada bunga layu tanpa digunakan. Katalog dan pesanan belian diuruskan oleh Pentadbir.',
            'Please enter a flower name.' => 'Sila masukkan nama bunga.',
            'Inventory Report' => 'Laporan Inventori', 'Current stock levels by flower' => 'Paras stok semasa mengikut bunga',
            'Stock Movement Report' => 'Laporan Pergerakan Stok', 'Stock in, out, adjustments & wastage' => 'Stok masuk, keluar, pelarasan dan pembaziran',
            'Batch Report' => 'Laporan Kelompok', 'Batch details, costs and status' => 'Butiran, kos dan status kelompok',
            'Freshness Report' => 'Laporan Kesegaran', 'Freshness status of active batches' => 'Status kesegaran kelompok aktif',
            'Expiry Report' => 'Laporan Luput', 'Batches nearing or past expiry' => 'Kelompok yang hampir atau telah luput',
            'Wastage Report' => 'Laporan Pembaziran', 'Recorded wastage and cost' => 'Pembaziran dan kos yang direkodkan',
            'Supplier Report' => 'Laporan Pembekal', 'Supplier performance summary' => 'Ringkasan prestasi pembekal',
            'Purchase Order Report' => 'Laporan Pesanan Belian', 'Purchase orders and totals' => 'Pesanan belian dan jumlah keseluruhan',
            'Purchase Value' => 'Nilai Belian', 'PO Number' => 'Nombor Pesanan Belian', 'Items' => 'Item',
            'Partially Received' => 'Diterima Sebahagian', 'Cancelled' => 'Dibatalkan',
            'Expiring' => 'Hampir Luput', 'Depleted' => 'Habis', 'active' => 'aktif', 'inactive' => 'tidak aktif',
            'fresh' => 'segar', 'expiring' => 'hampir luput', 'critical' => 'kritikal',
            'expired' => 'luput', 'depleted' => 'habis', 'healthy' => 'sihat',
            '{count} rows' => '{count} baris',
            'Cannot Record Wastage' => 'Tidak Dapat Merekod Pembaziran',
            'Search flowers, batches…' => 'Cari bunga, kelompok…',
            'Status updated to ' => 'Status dikemas kini kepada ',
            'Flower {name} has been reactivated.' => 'Bunga {name} telah diaktifkan semula.',
        ],
        'zh' => [
            'Dashboard' => '仪表板', 'Inventory' => '库存', 'Batches' => '批次',
            'Flowers & Categories' => '鲜花与分类', 'Stock & Batches' => '库存与批次',
            'Orders & Delivery' => '订单与配送', 'Procurement' => '采购',
            'Analytics & Reports' => '分析与报告', 'Settings & Users' => '设置与用户',
            'View Storefront' => '查看店面', 'Manage Categories' => '管理分类',
            'By Flower Summary' => '按鲜花汇总', 'By Batch Detail' => '按批次明细',
            'Catalog & Inventory' => '目录与库存', 'Procurement & Insights' => '采购与洞察',
            'Wastage' => '损耗', 'Management' => '管理', 'Suppliers' => '供应商',
            'Smart Reorder' => '智能补货', 'Purchase Orders' => '采购订单',
            'Analytics' => '分析', 'Reports' => '报告', 'Settings' => '设置',
            'Users' => '用户', 'Logout' => '退出登录', 'Flowers' => '鲜花',
            'Delivery' => '送货', 'DO No' => 'DO编号', 'Delivery Date' => '送货日期',
            'Record Delivery' => '记录送货',
            'Record another delivery' => '再录一笔送货',
            'Delivery recorded. Batch {number} created.' => '送货已记录。已创建批次 {number}。',
            'Record supplier delivery with DO number and create a batch.' => '记录供应商送货及DO编号，并创建批次。',
            'Delivery creates a batch' => '送货会创建批次',
            'Record the supplier DO No when goods arrive. Each delivery creates a tracked batch with cost and expiry. Fresh-cut flowers need an expiry date; artificial flowers skip freshness tracking.' => '到货时填写供应商DO编号。每次送货会创建带成本和到期日的批次。鲜切花需要到期日；仿真花无需新鲜度跟踪。',
            'Supplier delivery order number from the delivery note.' => '送货单上的供应商交货单号（DO）。',
            'Storefront' => '网上店面', 'Cart' => '购物车', 'Checkout' => '结算', 'Add to Cart' => '加入购物车',
            'Track Order' => '查询订单', 'Place Order' => '提交订单', 'Online Order Revenue' => '线上订单营收',
            'Online Orders Report' => '线上订单报表', 'Confirm & FEFO deduct' => '确认并按FEFO扣库存',
            'Highlight Expiring Soon on storefront' => '在店面突出显示即将过期',
            'Gift message' => '赠言', 'Recipient' => '收件人', 'Order summary' => '订单摘要',
            'Your cart is empty.' => '购物车是空的。', 'Continue Shopping' => '继续选购',
            'confirmed storefront orders' => '已确认的店面订单',
            'Only {qty} stem(s) available.' => '仅剩 {qty} 支可售。',
            'Order {number} confirmed. Stock deducted with FEFO.' => '订单 {number} 已确认，已按FEFO扣减库存。',
            'Order placed successfully. We will confirm and prepare it shortly.' => '下单成功，店家将尽快确认并准备。',
            'Stock is reserved when the shop confirms your order (FEFO).' => '店家确认订单时才会按FEFO预留/扣减库存。',
            'Delivery scheduling will be arranged by the shop after confirmation.' => '确认后由店家安排配送时间。',
            'Detailed courier tracking coming in a later stage.' => '详细物流跟踪将在后续阶段提供。',
            'Shows a ribbon on catalog cards that include expiring batches.' => '对含即将过期批次的商品卡片显示角标。',
            'Includes expiring stock' => '含即将过期库存', 'Unavailable' => '暂不可售',
            'FEFO batch allocations' => 'FEFO批次分配', 'Primary batch' => '主批次',
            'Cancel order' => '取消订单', 'Mark preparing' => '标记为备货中',
            'Courier workflows coming next' => '配送流程稍后实现',
            'Review online orders. Confirm to deduct stock via FEFO.' => '审核线上订单；确认时按FEFO扣库存。',
            'Order fresh flowers online.' => '在线下单购买鲜花。',
            'Step into wonder' => '步入奇境',
            'Walk through the arch into our garden shop — fresh stems, curated bouquets, and blooms chosen with care.' => '穿过花拱步入我们的花园店——新鲜花枝、精选花束，用心挑选的每一朵。',
            'Walk through the arch' => '穿过花拱',
            'Enter experience' => '进入体验',
            'Featured blooms' => '精选鲜花',
            'Return to Arch' => '返回花拱',
            'Skip to shop' => '直接进店',
            'Fresh stock' => '新鲜库存',
            'Enter contact and recipient details.' => '填写联系人与收件信息。',
            'Browse flowers' => '浏览鲜花', 'Clear Cart' => '清空购物车', 'Remove' => '移除',
            'Pending confirmation' => '待确认', 'Out for delivery' => '配送中',
            'Storefront orders and revenue' => '店面订单与营收',
            'Order not found. Check the order number and phone.' => '未找到订单，请核对订单号与手机号。',
            'This flower is currently unavailable.' => '该鲜花当前不可售。',
            'Added to cart.' => '已加入购物车。', 'Cart updated.' => '购物车已更新。', 'Cart cleared.' => '购物车已清空。',
            'Recipient name' => '收件人姓名', 'Recipient phone' => '收件人电话', 'Delivery address' => '配送地址',
            'Your contact' => '您的联系方式', 'Order number' => '订单号', 'Track' => '查询',
            'awaiting confirmation' => '等待确认', 'On confirm' => '确认时', 'Earliest expiry first' => '先到期先出',
            'Later' => '稍后', 'Order # / name / phone' => '订单号 / 姓名 / 电话',
            'Confirm this order and deduct stock with FEFO?' => '确认该订单并按FEFO扣减库存？',
            'Cancel this order? Allocated stock will be restored.' => '取消该订单？已分配库存将退回。',
            'Order {number} cancelled.' => '订单 {number} 已取消。',
            'Order details, FEFO allocations and delivery placeholders.' => '订单详情、FEFO分配与配送占位。',
            'Delivery (placeholder)' => '配送（占位）',
            'Courier assignment and detailed delivery tracking will be added later.' => '快递员指派与详细配送跟踪稍后添加。',
            'Order items' => '订单明细', 'Stock allocated' => '已分配库存', 'Cancel reason' => '取消原因',
            'Stock movements logged as STOCK_OUT' => '库存变动记为出库',
            'Marked as preparing (delivery details later).' => '已标记为备货中（配送细节稍后）。',
            '{name} is out of sellable stock.' => '{name} 无可售库存。',
            '{name} quantity adjusted to {qty}.' => '{name} 数量已调整为 {qty}。',
            'Insufficient stock for {name}. Available: {qty}' => '{name} 库存不足，可售：{qty}',
            'Customer name and phone are required.' => '请填写客户姓名和电话。',
            'Recipient name and address are required.' => '请填写收件人姓名和地址。',
            'Invalid email address.' => '电子邮箱无效。',
            'Order {number}' => '订单 {number}',
            'Back to Cart' => '返回购物车',
            'Unit price' => '单价',
            'Yes' => '是', 'No' => '否',
            'Inventory Value' => '库存价值', 'Purchase Cost' => '采购成本',
            'current stock value' => '当前库存价值', 'period loss' => '期间损耗',

            'Categories' => '分类', 'Search' => '搜索', 'Notifications' => '通知',
            'Add Flower' => '新增鲜花', 'Edit Flower' => '编辑鲜花', 'Flower Name' => '花名',
            'Category' => '分类', 'Description' => '描述', 'Product Type' => '产品类型',
            'Fresh Cut' => '鲜切花', 'Artificial' => '仿真花', 'Shelf Life (days)' => '保质期（天）',
            'Recommended Temp' => '建议温度', 'Minimum Stock' => '最低库存',
            'Maximum Stock' => '最高库存', 'Purchase Price' => '采购价',
            'Selling Price' => '售价', 'Status' => '状态', 'Active' => '启用',
            'Inactive' => '停用', 'Save' => '保存', 'Update' => '更新',
            'Cancel' => '取消', 'Back' => '返回', 'Filter' => '筛选', 'Stock' => '库存',
            'Price' => '价格', 'Actions' => '操作', 'View details' => '查看详情',
            'Stock history' => '库存记录', 'Deactivate' => '停用', 'Reactivate' => '重新启用',
            'Welcome Back' => '欢迎回来', 'Sign In' => '登录', 'Password' => '密码',
            'Email' => '电子邮箱', 'Username' => '用户名',
            'Flower Stock Login' => '鲜度追踪系统登录',
            'Please enter your credentials' => '请输入您的登录信息',
            'One click to try the app' => '一键体验应用',
            'Quick demo login' => '快速演示登录', 'Admin' => '管理员',
            'Staff' => '员工', 'Home' => '首页', 'More' => '更多',
            'Language' => '语言', 'Shelf' => '保质期',
            'Non-perishable' => '非易腐商品',
            'Manage your flower inventory with care.' => '用心管理您的鲜花库存。',
            'Price shows selling on top, cost below. Use ··· for more actions.' => '上方为售价，下方为成本。使用 ··· 查看更多操作。',
            'Flower details and stock overview.' => '鲜花详情与库存概览。',
            '{batch} — {qty} remaining (exp {date})' => '{batch} — 剩余 {qty}（到期 {date}）',
            'Flower Stock Overview' => '鲜花库存概览',
            'Monitor flower inventory, freshness and stock movement.' => '监控鲜花库存、新鲜度和库存变动。',
            'Start with what needs attention' => '从需要关注的事项开始',
            'Check Low Stock and Expiring Soon first. Use Smart Reorder for order suggestions, then Stock In / Stock Out for daily shop work.' => '请先检查低库存和即将过期项目。使用智能补货获取建议，然后通过入库/出库处理日常工作。',
            'Stock In' => '入库', 'Stock Out' => '出库', 'Expiring Batches' => '即将过期批次',
            'Total Stock' => '总库存', 'stems available' => '支可用',
            'Low Stock' => '低库存', 'items below minimum · click to view' => '低于最低库存的商品 · 点击查看',
            'Expiring Soon' => '即将过期', 'batches within 3 days · click to view' => '3天内到期的批次 · 点击查看',
            'Wastage Cost' => '损耗成本', 'this month · Inventory value:' => '本月 · 库存价值：',
            'Stock Movement' => '库存变动', 'Last 14 days — In, Out & Wastage' => '最近14天 — 入库、出库与损耗',
            'Freshness Distribution' => '新鲜度分布', 'Current batch freshness status' => '当前批次新鲜度状态',
            'View All' => '查看全部', 'Reorder' => '重新订购', 'Qty' => '数量', 'Expiry' => '到期日期', 'Days' => '天数',
            'Recent Inventory Activity' => '近期库存活动', 'Date' => '日期', 'Reference' => '参考号', 'By' => '操作人',
            'Stock levels healthy' => '库存水平正常', 'No flowers are below minimum stock.' => '没有鲜花低于最低库存。',
            'No expiring batches' => '没有即将过期批次', 'All batches are within safe freshness range.' => '所有批次均在安全新鲜度范围内。',
            'No activity yet' => '暂无活动', 'Stock movements will appear here.' => '库存变动将在此显示。',
            'Fresh' => '新鲜', 'Expired' => '已过期', 'Critical' => '紧急',
            'STOCK_IN' => '入库', 'STOCK_OUT' => '出库', 'WASTAGE' => '损耗', 'ADJUSTMENT' => '调整',
            'Batch' => '批次', 'Min' => '最小', 'Type' => '类型', 'Stock status:' => '库存状态：',
            'alerts' => '条提醒', 'All clear — no alerts' => '全部正常 — 没有提醒',
            'New Purchase Order' => '新建采购订单',
            'Order flowers from a supplier.' => '向供应商订购鲜花。',
            'From draft to stock' => '从草稿到入库',
            'Save as Draft while planning, mark Ordered when sent to the supplier, then use Receive & Stock In on the PO page to create batches automatically. Use Simulate Impact to test a quantity before saving — simulation never changes inventory.' => '规划时可先保存为草稿；发送给供应商后标记为已下单。之后在采购订单页面使用“接收并入库”自动创建批次。保存前可用“模拟影响”测试数量——模拟不会更改库存。',
            'Simulate Impact' => '模拟影响', 'Order Details' => '订单详情',
            'Supplier' => '供应商', 'Select supplier…' => '选择供应商…', 'Order Number' => '订单编号',
            'Draft' => '草稿', 'Ordered' => '已下单', 'Order Date' => '下单日期',
            'Expected Date' => '预计到货日期', 'Order Items' => '订单商品',
            'Add flowers and quantities' => '添加鲜花和数量', 'Add Row' => '添加一行',
            'Flower' => '鲜花', 'Quantity' => '数量', 'Unit Cost' => '单位成本',
            'Subtotal' => '小计', 'Select…' => '选择…', 'Remove' => '移除',
            'Total' => '总计', 'Save Purchase Order' => '保存采购订单',
            'Invalid security token.' => '安全令牌无效。',
            'Please select a supplier.' => '请选择供应商。',
            'Order number is required.' => '请填写订单编号。',
            'Order date is required.' => '请选择下单日期。',
            'Order number already exists. Regenerating…' => '订单编号已存在，正在重新生成…',
            'Each item quantity must be positive.' => '每项商品的数量必须大于零。',
            'Unit cost cannot be negative.' => '单位成本不能为负数。',
            'Add at least one order item.' => '请至少添加一项订单商品。',
            'Failed to save purchase order. Please try again.' => '保存采购订单失败，请重试。',
            'Mark as Ordered next' => '下一步：标记为已下单',
            'Create another PO' => '再创建一张采购订单',
            'Applied to PO' => '已填入采购订单',
            'Quantity {qty} filled into the purchase order form.' => '数量 {qty} 已填入采购订单表单。',
            'Select a flower' => '请选择鲜花',
            'Choose a flower in the first order row before simulating.' => '模拟前，请先在订单第一行选择鲜花。',
            'Select a flower first.' => '请先选择鲜花。',
            'flower_id is required.' => '缺少鲜花编号。',
            'Flower not found.' => '未找到鲜花。',
            'Main' => '主菜单', 'Main navigation' => '主导航',
            'System' => '系统', 'Freshness Tracking' => '鲜度追踪',
            'Home' => '首页', 'More' => '更多',
            'Inventory performance, movement trends and financial insight.' => '库存表现、变动趋势与财务概况。',
            'From' => '开始日期', 'To' => '结束日期', 'All Flowers' => '全部鲜花',
            'All Categories' => '全部分类', 'All Suppliers' => '全部供应商',
            'Current Stock' => '当前库存', 'stems available' => '支可用',
            'period total' => '期间总计', 'Wastage Qty' => '损耗数量',
            'stems wasted' => '支损耗', 'Stock Movement' => '库存变动',
            'Wastage by Flower' => '按鲜花统计损耗',
            'Top flowers by wastage quantity' => '损耗数量最多的鲜花',
            'Wastage Cost by Reason' => '按原因统计损耗成本',
            'Loss drivers in selected period' => '所选期间的损耗原因',
            'By Reason' => '按原因', 'No reason data' => '暂无原因数据',
            'Wastage reasons will show here once logged.' => '记录损耗后，原因将显示在这里。',
            'Reason' => '原因', 'Qty' => '数量', 'Cost' => '成本', 'Incidents' => '次数',
            'Fast Moving' => '畅销鲜花', 'Most STOCK_OUT' => '出库量最多',
            'No stock-out data' => '暂无出库数据',
            'No outbound movements in this period.' => '所选期间没有出库记录。',
            'Slow Moving' => '滞销鲜花', 'Least STOCK_OUT' => '出库量最少',
            'No data' => '暂无数据', 'No flowers to compare.' => '没有可比较的鲜花。',
            'Most Wasted' => '损耗最多', 'Wasted' => '损耗数量',
            'No wastage' => '暂无损耗', 'No wastage recorded in this period.' => '所选期间没有损耗记录。',
            'Highest Value' => '库存价值最高', 'Stock × unit cost' => '库存 × 单位成本',
            'No stock value' => '暂无库存价值', 'No inventory matching filters.' => '没有符合筛选条件的库存。',
            'Stock Out' => '出库', 'Value' => '价值', 'Inventory Value' => '库存价值',
            'current stock value' => '当前库存价值', 'Purchase Cost' => '采购成本',
            'STOCK_IN × unit cost' => '入库数量 × 单位成本', 'period loss' => '期间损耗',
            'Expired' => '过期', 'Wilted' => '枯萎', 'Damaged' => '损坏',
            'Over-stocked' => '库存过多', 'Customer Return' => '客户退货', 'Other' => '其他',
            'batches with stock' => '有库存的批次', 'act soon' => '请尽快处理',
            'priority use' => '优先使用', 'record wastage' => '记录损耗',
            'Freshness Alerts' => '新鲜度提醒', 'Record Wastage' => '记录损耗',
            'Days Left' => '剩余天数', 'Status' => '状态', 'All Status' => '全部状态',
            'Clear' => '清除', 'All Batches' => '全部批次', 'batch(es)' => '个批次',
            'Batch Number' => '批次编号', 'Received' => '收货日期', 'Received Qty' => '收货数量',
            'Freshness' => '新鲜度', 'Adjust' => '调整',
            'Artificial flowers do not expire. Track stock quantity only.' => '仿真花不会过期，只需跟踪库存数量。',
            'day(s) remaining · day shelf life' => '天剩余 · 天保质期',
            'Batch Value' => '批次价值', 'Contact' => '联系人', 'Phone' => '电话',
            'Lead Time' => '供货周期', 'days' => '天', 'View Supplier' => '查看供应商',
            'Stock Movement History' => '库存变动记录', 'Notes' => '备注',
            'Wastage History' => '损耗记录', 'Add Category' => '新增分类',
            'Category Name' => '分类名称', 'Nama Kategori (Bahasa Melayu)' => '分类名称（马来语）',
            'Penerangan (Bahasa Melayu)' => '描述（马来语）', 'Save Category' => '保存分类',
            'Edit Category' => '编辑分类', 'Please enter a flower name.' => '请输入鲜花名称。',
            'Nama Bunga (Bahasa Melayu)' => '鲜花名称（马来语）', 'Select category' => '选择分类',
            'Please select a category.' => '请选择分类。', 'Fresh Cut (tracks freshness)' => '鲜切花（跟踪新鲜度）',
            'Artificial (non-perishable)' => '仿真花（不易腐）', 'Image' => '图片',
            'JPG, PNG, WEBP or GIF · max 2MB' => 'JPG、PNG、WEBP 或 GIF · 最大 2MB',
            'Not required for artificial flowers.' => '仿真花无需填写。',
            'Save Flower' => '保存鲜花', 'View' => '查看',
            'Leave empty to keep current image' => '留空以保留当前图片',
            'Update Flower' => '更新鲜花', 'History' => '记录', 'Edit' => '编辑',
            'stems' => '支', 'Min / Max' => '最小 / 最大', 'Temperature' => '温度',
            'Quick Actions' => '快捷操作', 'Common inventory operations' => '常用库存操作',
            'View Batches' => '查看批次', 'Recent Transactions' => '近期交易',
            'Full History' => '完整记录', 'Select flower' => '选择鲜花', 'Select batch' => '选择批次',
            '— remaining (exp )' => '— 剩余（到期）', 'Current Qty' => '当前数量',
            'New Quantity' => '新数量', 'Notes / Reason' => '备注 / 原因',
            'Apply Adjustment' => '应用调整', 'Select a flower to load its batches.' => '请选择鲜花以载入批次。',
            'at unit cost' => '按单位成本计算', 'below minimum · click to filter' => '低于最低值 · 点击筛选',
            'Total Batches' => '批次数量', 'with remaining stock' => '仍有库存',
            'All Stock Levels' => '全部库存状态', 'Out of Stock' => '缺货',
            'Healthy' => '充足', 'Adjustment' => '库存调整', 'Available' => '可用',
            'Minimum' => '最低值', 'Maximum' => '最高值', 'Select supplier' => '选择供应商',
            'Received Date' => '收货日期', 'Expiry Date' => '到期日期',
            'Artificial flowers are non-perishable — shelf life and expiry are not required.' => '仿真花不易腐，无需填写保质期和到期日期。',
            'Record Stock In' => '记录入库', '( available)' => '（可用）',
            'Available Stock' => '可用库存', 'Override FEFO — pick a specific batch' => '覆盖 FEFO — 指定批次',
            '— exp ( left)' => '— 到期（剩余）', 'FEFO order (will be used automatically):' => 'FEFO 顺序（将自动使用）：',
            'Record Stock Out' => '记录出库', 'Save Changes' => '保存更改',
            'Order #' => '订单编号', 'Expected' => '预计日期', 'Created By' => '创建人',
            'Goods arrived? Use' => '货物已到？使用',
            'Receive & Stock In' => '收货并入库',
            'to mark this PO as Received and create batches for every line item in one step.' => '将此采购订单标记为已收货，并一次性为每个项目创建批次。',
            'This purchase order has been received and stocked into inventory.' => '此采购订单已收货并入库。',
            'Total Cost' => '总成本', 'Created At' => '创建时间', 'Supplier Contact' => '供应商联系信息',
            'Creates one batch per line using flower shelf life (skipped for artificial).' => '每个订单项目将按鲜花保质期创建一个批次（仿真花除外）。',
            'Update Status' => '更新状态', 'Draft → Ordered → Received (via Stock In)' => '草稿 → 已订购 → 已收货（通过入库）',
            'line(s)' => '个项目', 'Created Batches' => '已创建批次', 'Linked via PO reference' => '通过采购订单编号关联',
            'Qty Received' => '收货数量', 'Urgent' => '紧急', 'reorder required' => '需要补货',
            'Monitor' => '关注', 'approaching reorder point' => '接近补货点',
            'stock within safe range' => '库存处于安全范围', 'Active Flowers' => '启用的鲜花',
            'monitored' => '正在监控', 'Reorder Required' => '需要补货',
            'Reorder Soon' => '即将需要补货', 'Stock OK' => '库存正常',
            'Low' => '偏低', 'Critical / Out of stock' => '紧急 / 缺货',
            'Levels shows min on top, max below. Pace shows usage/day and lead time. Flask icon opens What-If Simulator. Use ··· for more actions.' => '库存数值上方为最低值，下方为最高值；消耗显示日均用量和供货周期。烧瓶图标打开情景模拟器。点击 ··· 查看其他操作。',
            'Levels' => '库存范围', 'Pace' => '消耗速度', 'Rec. Qty' => '建议数量',
            'Min' => '最低', 'Max' => '最高', '/d' => '/天', 'Lead d' => '供货天数',
            'What-If Simulate' => '情景模拟', 'Create Purchase Order' => '创建采购订单',
            'View flower' => '查看鲜花', 'Edit flower' => '编辑鲜花', 'All Reports' => '所有报表',
            'Print' => '打印', 'Export CSV' => '导出 CSV', 'All Stock Status' => '全部库存状态',
            'Critical / Empty' => '紧急 / 空库存', 'All Types' => '全部类型',
            'All Freshness' => '全部新鲜度', 'Next 7 days + expired' => '未来 7 天及已过期',
            'Expiring (3 days)' => '即将到期（3 天）', 'All Reasons' => '所有原因',
            'Apply' => '应用', 'rows' => '行', 'User Management' => '用户管理',
            'Shop Information' => '店铺信息', 'Freshness Thresholds' => '新鲜度阈值',
            'Preferences' => '偏好设置', 'Displayed on reports and system branding.' => '显示于报表和系统品牌信息。',
            'Shop Name' => '店铺名称', 'Address' => '地址', 'Save Shop Info' => '保存店铺信息',
            'Days remaining until expiry used to classify batch freshness.' => '用于判定批次新鲜度的到期剩余天数。',
            'Fresh (days remaining >)' => '新鲜（剩余天数 >）', 'Batches with more than this many days left are Fresh.' => '剩余天数超过此值的批次将标记为新鲜。',
            'Expiring Soon (≤ days)' => '即将到期（≤ 天）', 'At or below this threshold → Expiring Soon.' => '小于或等于此阈值 → 即将到期。',
            'Critical (≤ days)' => '紧急（≤ 天）', 'At or below this threshold → Critical.' => '小于或等于此阈值 → 紧急。',
            'Save Thresholds' => '保存阈值', 'Currency display and notification defaults.' => '货币显示和通知默认设置。',
            'Currency Symbol / Code' => '货币符号 / 代码', 'Enable low stock notifications' => '启用低库存通知',
            'Controls the header bell for items below minimum stock.' => '控制库存低于最低值时的顶部通知铃铛。',
            'Save Preferences' => '保存偏好设置', 'Add or edit staff and admin accounts.' => '新增或编辑员工和管理员账号。',
            'Manage Users' => '管理用户', 'Supplier Name' => '供应商名称',
            'Contact Person' => '联系人', 'Lead Time (days)' => '供货周期（天）',
            'Save Supplier' => '保存供应商', 'Update Supplier' => '更新供应商',
            'Add Supplier' => '新增供应商', 'Batches Received' => '收货批次',
            'Total Quantity' => '总数量', 'Avg Unit Cost' => '平均单位成本',
            'Total Purchase Value' => '采购总额', 'Contact Information' => '联系信息',
            'Recent POs from this supplier' => '该供应商的近期采购订单',
            'No purchase orders yet.' => '暂无采购订单。', 'Batch Purchase History' => '批次采购记录',
            'Name' => '姓名', 'Minimum 6 characters.' => '至少 6 个字符。', 'Role' => '角色',
            'Create User' => '创建用户', 'Leave blank to keep the current password.' => '留空以保留当前密码。',
            'All Roles' => '全部角色', 'Add User' => '新增用户', 'Activity' => '活动',
            'Created' => '创建时间', 'You' => '你', 'tx · waste' => '笔交易 · 损耗',
            'Has history — deactivate only' => '已有记录 — 只能停用',
            'Select flower…' => '选择鲜花…', 'Select batch…' => '选择批次…',
            'Unit Cost (RM)' => '单位成本（RM）', 'Total Cost (RM)' => '总成本（RM）',
            'Select reason…' => '选择原因…', 'this month' => '本月', 'Wasted Qty' => '损耗数量',
            'stems this month' => '支（本月）', 'Wastage Rate' => '损耗率',
            'waste / (in + out)' => '损耗 /（入库 + 出库）', 'Highest Loss' => '最高损耗',
            'Wastage by Reason' => '按原因统计损耗', 'This month — quantity by reason' => '本月 — 按原因统计数量',
            'Monthly Wastage Cost' => '每月损耗成本', 'Last 6 months' => '最近 6 个月',
            'Recorded By' => '记录人', 'Access Denied' => '拒绝访问',
            'You do not have permission to view this page.' => '你没有权限查看此页面。',
            'Go Back' => '返回', 'View All Alerts' => '查看所有提醒',
            'Your daily stock and freshness overview.' => '每日库存和新鲜度概览。',
            'Manage flower catalog and stock levels.' => '管理鲜花目录和库存。',
            'Track batch freshness, expiry and remaining stock.' => '跟踪批次新鲜度、到期日期和剩余库存。',
            'Shop information, freshness thresholds and preferences.' => '店铺信息、新鲜度阈值和偏好设置。',
            'Manage admin and staff accounts.' => '管理管理员和员工账号。',
            'Create an admin or staff account.' => '创建管理员或员工账号。',
            'Manage flower suppliers and lead times.' => '管理鲜花供应商和供货周期。',
            'View flower suppliers and lead times.' => '查看鲜花供应商和供货周期。',
            'Supplier profile and purchase history.' => '供应商资料和采购记录。',
            'Register a new flower supplier.' => '登记新的鲜花供应商。',
            'Create and track supplier purchase orders.' => '创建和跟踪供应商采购订单。',
            'Filter, print or export this report.' => '筛选、打印或导出此报表。',
            'Select a report to view, print or export.' => '选择要查看、打印或导出的报表。',
            'Track discarded stock, reasons and cost impact.' => '跟踪报废库存、原因和成本影响。',
            'Log discarded stock and reduce batch quantity.' => '记录报废库存并减少批次数量。',
            'Correct batch quantities after physical count.' => '盘点后更正批次数量。',
            'Receive new flower inventory and create a batch.' => '接收新的鲜花库存并创建批次。',
            'Issue stock using FEFO (First Expired, First Out).' => '按 FEFO（先到期先出库）发放库存。',
            'Current stock levels across all flowers.' => '所有鲜花的当前库存。',
            'Reorder recommendations based on usage, lead time and stock levels.' => '根据用量、供货周期和库存提供补货建议。',
            'Update draft purchase order details and items.' => '更新采购订单草稿的详情和项目。',
            'Purchase order details and receiving.' => '采购订单详情和收货。',
            'Stock adjustment recorded successfully.' => '库存调整已成功记录。',
            'Shop information saved.' => '店铺信息已保存。',
            'Freshness thresholds saved.' => '新鲜度阈值已保存。',
            'Preferences saved.' => '偏好设置已保存。',
            'Invalid purchase order.' => '采购订单无效。',
            'Purchase order not found.' => '找不到采购订单。',
            'Only Draft purchase orders can be edited. Update status on the view page.' => '只有草稿状态的采购订单可以编辑。请在详情页更新状态。',
            'Purchase order updated.' => '采购订单已更新。',
            'Status updated to ' => '状态已更新为 ',
            'Upload failed.' => '上传失败。',
            'Invalid image type. Allowed: JPG, PNG, WEBP, GIF.' => '图片格式无效。仅支持 JPG、PNG、WEBP、GIF。',
            'Image must be under 2MB.' => '图片大小必须小于 2MB。',
            'Failed to save image.' => '图片保存失败。',
            'Please enter email and password.' => '请输入电子邮箱和密码。',
            'Invalid security token. Please try again.' => '安全令牌无效，请重试。',
            'Enter a valid email.' => '请输入有效的电子邮箱。',
            'Password is required.' => '请输入密码。',
            'Elegant inventory and freshness' => '优雅地管理库存与鲜花新鲜度',
            'tracking for your florist atelier.' => '为您的花艺工作室提供追踪。',
            'Inventory Snapshot' => '库存概览',
            'White Peony - 42 stems' => '白牡丹 - 42 支',
            'Eucalyptus - In Stock' => '尤加利 - 有库存',
            'Rose - Low Stock' => '玫瑰 - 库存偏低',
            'Quick demo login' => '快速演示登录', 'One click to try the app' => '一键体验应用',
            'items below minimum' => '件低于最低库存', 'within 3 days' => '3 天内',
            'Stock Out Today' => '今日出库', 'stems issued today' => '今日发出数量',
            'Recent Activity' => '近期活动', 'Select a flower to load batches.' => '请选择鲜花以载入批次。',
            'Login' => '登录', 'Invalid email or password.' => '电子邮箱或密码错误。',
            'Close' => '关闭', 'Error' => '错误', 'Warning' => '警告', 'Success' => '成功',
            'Search flowers…' => '搜索鲜花…', 'Receive this PO and create inventory batches?' => '确认收货此采购订单并创建库存批次？',
            'View batch' => '查看批次', 'Optional details…' => '可选详情…',
            'Mobile navigation' => '移动导航', 'Inventory snapshot' => '库存概览',
            'Show password' => '显示密码', 'e.g. 2–5°C' => '例如 2–5°C',
            'Generated' => '生成时间', 'Categories' => '分类', 'Stock Adjustment' => '库存调整',
            'Stock History' => '库存记录', 'Add User' => '新增用户', 'Edit User' => '编辑用户',
            'Add Supplier' => '新增供应商', 'Edit Supplier' => '编辑供应商',
            'Edit PO {number}' => '编辑采购订单 {number}', 'Purchase Order {number}' => '采购订单 {number}',
            'Batch {number}' => '批次 {number}', 'Update {name}' => '更新 {name}',
            'Organize flowers by category.' => '按分类整理鲜花。',
            'Create a new flower in the catalog.' => '在目录中新增鲜花。',
            'Register a new flower supplier.' => '登记新的鲜花供应商。',
            'Create an admin or staff account.' => '创建管理员或员工账号。',
            'Deactivate this user?' => '确定停用此用户？', 'Activate this user?' => '确定启用此用户？',
            'Toggle status for {name}?' => '确定切换 {name} 的状态？',
            'Deactivate {name}? It will be hidden from active catalog.' => '确定停用 {name}？停用后将从启用目录中隐藏。',
            'Reactivate {name}?' => '确定重新启用 {name}？',
            'Status updated to {status}.' => '状态已更新为 {status}。',
            'Category name is required.' => '分类名称为必填项。',
            'Category created successfully.' => '分类已成功创建。',
            'Invalid category data.' => '分类资料无效。',
            'Category updated successfully.' => '分类已成功更新。',
            'Category status updated.' => '分类状态已更新。',
            'You cannot deactivate your own account.' => '不能停用自己的账号。',
            'User created successfully.' => '用户已成功创建。',
            'User updated successfully.' => '用户已成功更新。',
            'Supplier created successfully.' => '供应商已成功创建。',
            'Supplier updated successfully.' => '供应商已成功更新。',
            'Flower updated successfully.' => '鲜花已成功更新。',
            'Flower not found.' => '找不到鲜花。',
            'Category not found.' => '找不到分类。',
            'Supplier not found.' => '找不到供应商。',
            'User not found.' => '找不到用户。',
            'Batch not found.' => '找不到批次。',
            'Invalid report type.' => '报表类型无效。',
            'Flower is already active.' => '该鲜花已启用。',
            'Flower is already inactive.' => '该鲜花已停用。',
            '{name} has been reactivated.' => '{name} 已重新启用。',
            '{name} has been deactivated.' => '{name} 已停用。',
            'Flower {name} created successfully.' => '鲜花 {name} 已成功创建。',
            'Stock in recorded. Batch {number} created.' => '已记录入库，批次 {number} 已创建。',
            'Stock out recorded from {batches}.' => '已记录出库，来源批次：{batches}。',
            'Wastage recorded. Loss: {amount}' => '已记录损耗。损失：{amount}',
            'PO {number} received. Created {count} batch(es) and updated inventory.' => '采购订单 {number} 已收货，创建了 {count} 个批次并更新库存。',
            'Use “Receive & Stock In” to mark as Received and create batches.' => '请使用“收货并入库”来标记已收货并创建批次。',
            '{count} batch(es) available.' => '有 {count} 个批次可用。',
            'No batches with remaining stock for this flower.' => '该鲜花没有剩余库存批次。',
            '— {qty} left · exp {date}' => '— 剩余 {qty} · 到期 {date}',
            'available' => '可用',
            '{batch} — exp {date} ({qty} left)' => '{batch} — 到期 {date}（剩余 {qty}）',
            'Freshness {percent} percent' => '新鲜度 {percent}%',
            'Lead' => '供货周期', '/d' => '/天', 'Simulate purchase for {name}' => '模拟采购：{name}',
            'Durability' => '耐久性', 'In Stock' => '有库存',
            '{remaining} day(s) remaining · {total} day shelf life' => '剩余 {remaining} 天 · 保质期 {total} 天',
            'Leave unchecked for normal shop use. Override only when you must take from a later-expiring batch.' => '日常使用请勿勾选。仅在必须使用到期较晚的批次时才覆盖 FEFO。',
            'Leave blank to auto-generate a unique batch code.' => '留空以自动生成唯一批次编号。',
            'How many days this flower typically stays sellable after receiving.' => '鲜花收货后通常可销售的天数。',
            'Suggested order quantity to bring stock back toward maximum after lead-time usage.' => '建议补货数量，用于抵消供货周期内的消耗并使库存恢复至接近上限。',
            'When on, low-stock flowers appear in the bell alerts. Turn off to hide only low-stock alerts; expiry alerts still show.' => '启用后，低库存鲜花会显示在通知中。关闭后仅隐藏低库存提醒，到期提醒仍会显示。',
            'Stock out recorded.' => '出库已记录。',
            'Stock out again' => '再次出库', 'Stock in again' => '再次入库',
            'View inventory' => '查看库存', 'View batches' => '查看批次',
            'View wastage log' => '查看损耗记录', 'Record another' => '继续记录',
            'Stay on this PO' => '留在此采购订单',
            'Invalid received date.' => '收货日期无效。', 'Failed to receive purchase order.' => '采购订单收货失败。',
            'Invalid status.' => '状态无效。', 'Stock out failed.' => '出库失败。',
            'Stock in failed.' => '入库失败。', 'Failed to record wastage.' => '记录损耗失败。',
            'Search suppliers…' => '搜索供应商…', 'Search name or email…' => '搜索姓名或邮箱…',
            'Order #…' => '订单编号…', 'Auto-generated if empty' => '留空则自动生成',
            'Leave blank to keep current' => '留空以保留当前图片',
            'Toggle sidebar' => '切换侧边栏', 'User menu' => '用户菜单',
            'View batches' => '查看批次', 'More actions' => '更多操作',
            'Toggle status' => '切换状态', 'Expiry from' => '到期日期从', 'Expiry to' => '到期日期至',
            'Potential loss by purchase quantity' => '不同采购数量下的潜在损失',
            'Cost (RM)' => '成本（RM）', 'Confirm' => '确认', 'Are you sure?' => '确定要继续吗？',
            'Yes, continue' => '是，继续', 'This action cannot be undone easily.' => '此操作难以撤销。',
            'Done' => '完成', 'OK' => '确定',
            'Please select a flower.' => '请选择鲜花。', 'Please select a batch.' => '请选择批次。',
            'Please select a valid reason.' => '请选择有效原因。',
            'Please select a batch when overriding FEFO.' => '覆盖 FEFO 时请选择一个批次。',
            'Quantity must be positive.' => '数量必须为正数。',
            'FEFO order (will be used automatically):' => 'FEFO 顺序（将自动使用）：',
            'New quantity cannot be negative.' => '新数量不能为负数。',
            'Please provide a reason/notes for the adjustment.' => '请填写调整原因或备注。',
            'Adjustment failed.' => '调整失败。',
            'Received date is required.' => '收货日期为必填项。',
            'Expiry date is required for fresh-cut flowers.' => '鲜切花必须填写到期日期。',
            'Shelf life must be positive for fresh-cut flowers.' => '鲜切花的保质期必须为正数。',
            'Shelf life must be a positive number for fresh-cut flowers.' => '鲜切花的保质期必须为正数。',
            'Name is required.' => '姓名为必填项。', 'A valid email is required.' => '请输入有效的电子邮箱。',
            'Password must be at least 6 characters.' => '密码至少需要 6 个字符。',
            'This email is already registered.' => '该电子邮箱已注册。',
            'You cannot remove your own admin role.' => '不能移除自己的管理员角色。',
            'Flower name is required.' => '鲜花名称为必填项。',
            'Stock levels cannot be negative.' => '库存不能为负数。',
            'Minimum stock cannot exceed maximum stock.' => '最低库存不能超过最高库存。',
            'Prices cannot be negative.' => '价格不能为负数。',
            'Insufficient stock. Available: {qty}' => '库存不足。可用数量：{qty}',
            'Shop name is required.' => '店铺名称为必填项。', 'Invalid shop email.' => '店铺电子邮箱无效。',
            'Thresholds should satisfy: critical ≤ expiring ≤ fresh (days remaining).' => '阈值顺序应为：紧急 ≤ 即将到期 ≤ 新鲜（剩余天数）。',
            'Currency code is too long.' => '货币代码过长。',
            'Supplier name is required.' => '供应商名称为必填项。',
            'Lead time cannot be negative.' => '供货周期不能为负数。',
            'Invalid email address.' => '电子邮箱地址无效。',
            'Failed to update purchase order.' => '更新采购订单失败。',
            'Order number already exists.' => '订单编号已存在。',
            'Receiving creates a batch' => '收货时会创建批次',
            'Each stock-in creates a tracked batch with cost and expiry. Fresh-cut flowers need an expiry date; artificial flowers skip freshness tracking.' => '每次入库都会创建可追踪的批次，并记录成本和到期日期。鲜切花需要填写到期日期；仿真花无需追踪新鲜度。',
            'FEFO keeps flowers fresher' => 'FEFO 有助于保持鲜花新鲜',
            'Stock Out automatically uses the batch that expires soonest (First Expired, First Out). Only override when a customer needs a specific batch.' => '出库时会自动优先使用最早到期的批次（先到期先出）。只有客户指定批次时才覆盖此规则。',
            'How Smart Reorder works' => '智能补货的运作方式',
            'We estimate daily usage from the last 30 days, add supplier lead time and a safety buffer, then suggest how many stems to order so stock stays between Min and Max. Use Simulate to test alternative quantities before creating a PO — inventory is never changed by simulation.' => '系统根据过去 30 天的用量估算日均需求，并结合供应商供货周期和安全库存，建议采购数量，使库存保持在最低与最高库存之间。创建采购订单前可用模拟功能测试不同数量；模拟不会更改库存。',
            '{count} batch(es)' => '{count} 个批次',
            'No wastage this month' => '本月没有损耗',
            'Log losses as soon as you notice them' => '发现损耗后请及时记录',
            'Your daily checklist' => '每日工作清单',
            'Pick the batch that was wasted so cost and remaining stock stay accurate. Common reasons: wilted, damaged, expired, or quality reject.' => '请选择发生损耗的批次，以便准确记录成本和剩余库存。常见原因：枯萎、损坏、过期或质检不合格。',
            'Use Stock In when goods arrive, Stock Out when selling or arranging, and check Expiring Soon so nothing wilts unused. Catalog and purchase orders are managed by Admin.' => '货物到达时办理入库，销售或制作花艺时办理出库，并检查即将到期的批次，避免鲜花未使用便枯萎。商品目录和采购订单由管理员管理。',
            'Inventory Report' => '库存报表', 'Current stock levels by flower' => '按鲜花查看当前库存',
            'Stock Movement Report' => '库存变动报表', 'Stock in, out, adjustments & wastage' => '入库、出库、调整和损耗',
            'Batch Report' => '批次报表', 'Batch details, costs and status' => '批次详情、成本和状态',
            'Freshness Report' => '新鲜度报表', 'Freshness status of active batches' => '启用批次的新鲜度状态',
            'Expiry Report' => '到期报表', 'Batches nearing or past expiry' => '即将到期或已过期的批次',
            'Wastage Report' => '损耗报表', 'Recorded wastage and cost' => '已记录的损耗和成本',
            'Supplier Report' => '供应商报表', 'Supplier performance summary' => '供应商表现汇总',
            'Purchase Order Report' => '采购订单报表', 'Purchase orders and totals' => '采购订单和总额',
            'Purchase Value' => '采购价值', 'PO Number' => '采购订单编号', 'Items' => '项目',
            'Partially Received' => '部分收货', 'Cancelled' => '已取消',
            'Expiring' => '即将到期', 'Depleted' => '已耗尽', 'active' => '启用', 'inactive' => '停用',
            'fresh' => '新鲜', 'expiring' => '即将到期', 'critical' => '紧急',
            'expired' => '已过期', 'depleted' => '已耗尽', 'healthy' => '正常',
            '{count} rows' => '{count} 行',
            'Cannot Record Wastage' => '无法记录损耗',
            'Search flowers, batches…' => '搜索鲜花、批次…',
            'Flower {name} has been reactivated.' => '鲜花 {name} 已重新启用。',
            'Inventory What-If Simulator' => '库存情景模拟器',
            'Read-only calculation — does not change inventory. Stock updates only after PO receive / stock-in.' => '此计算仅供参考，不会更改库存。只有接收采购订单并入库后，库存才会更新。',
            'Running simulation…' => '正在模拟…', 'Current Stock' => '当前库存',
            'Avg Daily Usage' => '日均用量', 'Shelf Life' => '保质期', 'Cost Price' => '成本价',
            'What if I order?' => '如果我下单？', 'Purchase Quantity' => '采购数量',
            'units' => '件', 'Simulation Period' => '模拟周期', '7 Days' => '7 天',
            '14 Days' => '14 天', '30 Days' => '30 天', 'Compare scenarios' => '比较方案',
            'Simulate' => '开始模拟', 'Try another quantity' => '尝试其他数量',
            'Simulation Result' => '模拟结果', 'Simulated Purchase' => '模拟采购量',
            'Projected Stock' => '预计库存', 'Expected Demand' => '预计需求',
            'Projected Remaining' => '预计剩余', 'Potential Wastage' => '可能损耗',
            'Potential Loss' => '潜在损失', 'Recommendation' => '建议',
            'System recommendation uses Smart Reorder (lead time & max stock). Scenario demand uses average daily usage × simulation period.' => '系统建议依据智能补货（供货周期和最高库存）。方案需求按日均用量 × 模拟周期计算。',
            'Scenario Comparison' => '方案比较', 'Scenario' => '方案', 'Projected' => '预计库存',
            'Demand' => '需求', 'Remaining' => '剩余', 'Risk' => '风险',
            'Close' => '关闭', 'Use quantity in PO' => '将数量填入采购订单',
            'Use recommendation in PO' => '采用建议数量',
            'Purchase order {number} created.' => '采购订单 {number} 已创建。',
            'Low Risk' => '低风险', 'High Overstock Risk' => '高库存过剩风险',
            'Medium Overstock Risk' => '中等库存过剩风险', 'Low Overstock Risk' => '低库存过剩风险',
            'High Waste Risk' => '高损耗风险', 'Medium Waste Risk' => '中等损耗风险',
            'Low Waste Risk' => '低损耗风险',
            'Non-perishable — risk reflects overstock vs maximum stock, not expiry.' => '非易腐商品——风险反映库存是否超过上限，而非过期风险。',
            'Simulation period is shorter than shelf life — potential wastage is not fully attributable in this horizon.' => '模拟周期短于保质期，无法在此周期内完整估算潜在损耗。',
            'Projected stock may not fully cover expected demand.' => '预计库存可能无法满足预期需求。',
            'Increase purchase quantity' => '增加采购数量',
            'The simulated quantity may not cover expected demand in this period.' => '模拟的采购数量可能无法满足此周期的预期需求。',
            'Consider ordering approximately {qty} units.' => '建议采购约 {qty} 件。',
            'Increase the purchase quantity to cover expected demand.' => '请增加采购数量以满足预期需求。',
            'High overstock risk' => '库存过剩风险高', 'High waste risk' => '损耗风险高',
            'The simulated purchase may create excess inventory beyond maximum stock.' => '模拟采购可能导致库存超过上限。',
            'The simulated purchase quantity may create excess inventory and increase potential wastage.' => '模拟采购数量可能造成库存过剩并增加潜在损耗。',
            'Reduce purchase quantity to approximately {qty} units.' => '建议将采购数量减少至约 {qty} 件。',
            'Reduce the purchase quantity.' => '请减少采购数量。',
            'Moderate risk' => '中等风险',
            'This quantity may leave more stock than needed for the simulation period.' => '此数量可能使库存超过模拟周期的实际需求。',
            'Consider aligning closer to the Smart Reorder suggestion of {qty} units.' => '建议将数量调整至更接近智能补货建议的 {qty} 件。',
            'Review whether a slightly lower quantity still meets demand.' => '请确认略微减少数量后是否仍能满足需求。',
            'Looks reasonable' => '数量合理',
            'Projected remaining stock is within a lower-risk range for this scenario.' => '此方案的预计剩余库存处于较低风险范围。',
            'You can proceed to create a purchase order with this quantity.' => '可以按此数量继续创建采购订单。',
            'Best among compared' => '比较方案中的最佳选择',
            'Smart Rec' => '智能建议',
            'Recommended scenario among comparison:' => '比较方案中的推荐选项：',
            'Order' => '订购', '— lowest risk option that best balances demand coverage and excess stock.' => '— 在满足需求与避免库存过剩之间取得平衡的最低风险方案。',
            'N/A' => '不适用', 'Not calculated (non-perishable)' => '不计算（非易腐商品）',
            'N/A (period < shelf life)' => '不适用（周期短于保质期）',
            'No active suppliers' => '没有启用的供应商', '(lead {days}d)' => '（供货周期 {days} 天）',
            'Simulation failed.' => '模拟失败。', 'Request failed' => '请求失败',
            'Unable to run simulation.' => '无法运行模拟。',
            'Potential Loss (RM)' => '潜在损耗（RM）', 'Potential Loss by Purchase Quantity' => '不同采购数量的潜在损耗',
            'Use {qty} in PO' => '将 {qty} 件填入采购订单',
            'Use {qty} recommendation in PO' => '采用建议数量 {qty} 件',
            'Expires in {days} day(s) — {qty} stems' => '{days} 天后到期 — {qty} 支',
            'Expired — {qty} stems remaining' => '已过期 — 剩余 {qty} 支',
            'Only {qty} stems (min: {minimum})' => '仅剩 {qty} 支（最低：{minimum}）',
            'Recommended: {qty} stems' => '建议：{qty} 支',
            '{name} Batch {number}' => '{name} 批次 {number}',
            '{name} — Low Stock' => '{name} — 库存偏低',
            '{name} — Reorder Required' => '{name} — 需要补货',
            'Roses' => '玫瑰', 'Tulips' => '郁金香', 'Lilies' => '百合',
            'Sunflowers' => '向日葵', 'Seasonal' => '季节花', 'Filler Flowers' => '配花',
            'Rose' => '玫瑰', 'Tulip' => '郁金香', 'Lily' => '百合',
            'Sunflower' => '向日葵', 'Carnation' => '康乃馨', "Baby's Breath" => '满天星',
            'Orchid' => '兰花', 'Chrysanthemum' => '菊花', 'Silk Rose Bouquet' => '丝绢玫瑰花束',
            'Classic rose varieties for bouquets and arrangements' => '适用于花束和插花的经典玫瑰品种',
            'Seasonal tulips in various colours' => '多种颜色的时令郁金香',
            'Oriental and Asiatic lilies' => '东方百合和亚洲百合',
            'Bright sunflowers for cheerful arrangements' => '为花艺增添明亮气息的向日葵',
            'Seasonal specialty flowers' => '应季特色鲜花',
            'Baby\'s breath, greenery and filler blooms' => '满天星、绿叶和配花',
            'Silk and artificial flowers — non-perishable' => '丝绢花和仿真花 — 不易腐坏',
            'Premium red and mixed colour roses' => '优质红玫瑰及混色玫瑰',
            'Dutch-style tulips in assorted colours' => '多种颜色的荷兰风格郁金香',
            'Oriental lilies with strong fragrance' => '香气浓郁的东方百合',
            'Large-head sunflowers' => '大花盘向日葵',
            'Long-lasting carnations for arrangements' => '适合插花的长效康乃馨',
            'Delicate filler flowers (Gypsophila)' => '轻盈的配花（满天星）',
            'Phalaenopsis and dendrobium orchids' => '蝴蝶兰和石斛兰',
            'Spray chrysanthemums for volume' => '用于丰富花束层次的喷菊',
            'Non-perishable silk roses for lasting displays' => '适合长久陈列的不易腐丝绢玫瑰',
        ],
    ];
    return $translations[currentLocale()] ?? [];
}

function t(string $key, ?string $fallback = null): string
{
    $translations = localeTranslationMap();
    return $translations[$key] ?? ($fallback ?? $key);
}

function tf(string $key, array $values, ?string $fallback = null): string
{
    $replacements = [];
    foreach ($values as $name => $value) {
        $replacements['{' . $name . '}'] = (string) $value;
    }
    return strtr(t($key, $fallback), $replacements);
}

function localizedRowValue(array $row, string $field, string $fallbackField = ''): string
{
    $suffix = currentLocale();
    $localizedField = $field . '_' . $suffix;
    if (!empty($row[$localizedField])) {
        return (string) $row[$localizedField];
    }
    if (!empty($row[$field])) {
        $value = (string) $row[$field];
        return in_array($field, ['flower_name', 'category_name', 'description'], true)
            ? t($value, $value)
            : $value;
    }
    if ($fallbackField !== '' && !empty($row[$fallbackField])) {
        $value = (string) $row[$fallbackField];
        return in_array($field, ['flower_name', 'category_name', 'description'], true)
            ? t($value, $value)
            : $value;
    }
    return '';
}

function formatMoney($amount, string $currency = 'RM'): string
{
    return $currency . number_format((float) $amount, 2);
}

function formatDate(?string $date, ?string $format = null): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    $locale = currentLocale();
    $format = $format ?? ($locale === 'en' ? 'd M Y' : 'd/m/Y');
    if ($locale !== 'en') {
        $format = str_replace('M', 'm', $format);
    }
    return $ts ? date($format, $ts) : '—';
}

function formatNumber($n): string
{
    return number_format((float) $n);
}

/**
 * @param array<int, array{label:string,url:string,primary?:bool}> $actions
 */
function flash(string $type, string $message, array $actions = []): void
{
    foreach ($actions as &$action) {
        if (isset($action['label'])) {
            $action['label'] = t($action['label'], $action['label']);
        }
    }
    unset($action);

    $_SESSION['flash'] = [
        'type' => $type,
        'message' => t($message, $message),
        'actions' => $actions,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/** Soft page guidance banner */
function pageHint(string $title, string $text): string
{
    return '<div class="page-hint" role="note">'
        . '<div class="page-hint-icon" aria-hidden="true"><i class="fas fa-lightbulb"></i></div>'
        . '<div class="page-hint-body"><strong>' . e(t($title, $title)) . '</strong>'
        . '<p>' . e(t($text, $text)) . '</p></div>'
        . '</div>';
}

/** Inline ? tooltip next to a label */
function helpTip(string $text): string
{
    $text = t($text, $text);
    return ' <button type="button" class="help-tip" data-bs-toggle="tooltip" data-bs-placement="top"'
        . ' title="' . e($text) . '" aria-label="' . e($text) . '">'
        . '<i class="fas fa-circle-question" aria-hidden="true"></i></button>';
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/* ───────────── Settings ───────────── */

function getSetting(string $key, $default = null)
{
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? $row['setting_value'] : $default;
        return $cache[$key];
    } catch (Exception $e) {
        return $default;
    }
}

function setSetting(string $key, string $value): void
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

/* ───────────── Freshness ───────────── */

/** Sentinel expiry used for non-perishable (artificial) batches */
const ARTIFICIAL_EXPIRY_DATE = '2099-12-31';

function isArtificialProduct(?string $productType): bool
{
    return $productType === 'artificial';
}

function productTypeLabel(?string $productType): string
{
    return isArtificialProduct($productType) ? t('Artificial') : t('Fresh Cut');
}

function productTypeBadge(?string $productType): string
{
    if (isArtificialProduct($productType)) {
        return '<span class="badge badge-secondary"><i class="fas fa-spa me-1"></i>' . e(t('Artificial')) . '</span>';
    }
    return '<span class="badge badge-success"><i class="fas fa-leaf me-1"></i>' . e(t('Fresh Cut')) . '</span>';
}

function getFreshnessThresholds(): array
{
    return [
        'fresh'    => (int) getSetting('freshness_fresh_days', 3),
        'expiring' => (int) getSetting('freshness_expiring_days', 2),
        'critical' => (int) getSetting('freshness_critical_days', 1),
    ];
}

/**
 * Non-perishable / artificial flowers — no expiry tracking
 */
function artificialFreshness(): array
{
    return [
        'remaining_days' => null,
        'total_days'     => null,
        'percentage'     => 100,
        'status'         => 'artificial',
        'label'          => t('Non-perishable'),
        'color'          => 'secondary',
    ];
}

/**
 * Calculate freshness for a batch
 */
function calculateFreshness(string $receivedDate, string $expiryDate, ?string $today = null, ?string $productType = null): array
{
    if (isArtificialProduct($productType)) {
        return artificialFreshness();
    }

    $today = $today ?? date('Y-m-d');
    $received = new DateTime($receivedDate);
    $expiry   = new DateTime($expiryDate);
    $now      = new DateTime($today);

    $totalDays = max(1, (int) $received->diff($expiry)->days);
    $remaining = (int) $now->diff($expiry)->format('%r%a');

    $percentage = ($remaining / $totalDays) * 100;
    $percentage = max(0, min(100, round($percentage, 1)));

    $thresholds = getFreshnessThresholds();

    if ($remaining < 0) {
        $status = 'expired';
        $label  = t('Expired');
        $color  = 'info'; /* wisteria badge — visual only */
    } elseif ($remaining <= $thresholds['critical']) {
        $status = 'critical';
        $label  = t('Critical');
        $color  = 'danger';
    } elseif ($remaining <= $thresholds['expiring']) {
        $status = 'expiring';
        $label  = t('Expiring Soon');
        $color  = 'warning';
    } else {
        $status = 'fresh';
        $label  = t('Fresh');
        $color  = 'success';
    }

    return [
        'remaining_days' => $remaining,
        'total_days'     => $totalDays,
        'percentage'     => $percentage,
        'status'         => $status,
        'label'          => $label,
        'color'          => $color,
    ];
}

function freshnessBadge(array $freshness): string
{
    $icons = [
        'fresh'       => 'fa-leaf',
        'expiring'    => 'fa-clock',
        'critical'    => 'fa-exclamation-triangle',
        'expired'     => 'fa-calendar-xmark',
        'artificial'  => 'fa-infinity',
    ];
    $icon = $icons[$freshness['status']] ?? 'fa-circle';
    return '<span class="badge badge-' . e($freshness['color']) . '"><i class="fas ' . $icon . ' me-1"></i>' . e($freshness['label']) . '</span>';
}

function stockStatusBadge(int $available, int $minimum): string
{
    if ($available <= 0) {
        return '<span class="badge badge-danger"><i class="fas fa-exclamation-triangle me-1"></i>' . e(t('Critical')) . '</span>';
    }
    if ($available < $minimum) {
        return '<span class="badge badge-warning"><i class="fas fa-clock me-1"></i>' . e(t('Low')) . '</span>';
    }
    return '<span class="badge badge-success"><i class="fas fa-leaf me-1"></i>' . e(t('Healthy')) . '</span>';
}

/** Compact one-line stock + status for dense tables */
function stockStatusInline(int $available, int $minimum): string
{
    if ($available <= 0) {
        $cls = 'stock-critical';
        $label = t('Critical');
    } elseif ($available < $minimum) {
        $cls = 'stock-low';
        $label = t('Low');
    } else {
        $cls = 'stock-healthy';
        $label = t('Healthy');
    }
    return '<span class="stock-inline ' . $cls . '">'
        . '<span class="stock-dot" aria-hidden="true"></span>'
        . '<strong>' . e(formatNumber($available)) . '</strong>'
        . '<span class="stock-label">' . e($label) . '</span>'
        . '</span>';
}

/* ───────────── Inventory helpers ───────────── */

function getFlowerStock(int $flowerId): int
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(quantity_remaining), 0) AS stock
         FROM batches
         WHERE flower_id = ? AND status IN ('active','expiring','critical') AND quantity_remaining > 0"
    );
    $stmt->execute([$flowerId]);
    return (int) $stmt->fetchColumn();
}

function getInventoryValue(): float
{
    $pdo = getDB();
    $stmt = $pdo->query(
        "SELECT COALESCE(SUM(quantity_remaining * unit_cost), 0)
         FROM batches
         WHERE quantity_remaining > 0 AND status != 'depleted'"
    );
    return (float) $stmt->fetchColumn();
}

/**
 * Generate next batch number e.g. R-2026-001
 */
function generateBatchNumber(string $flowerName): string
{
    $pdo = getDB();
    $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $flowerName), 0, 1));
    if ($prefix === '') {
        $prefix = 'B';
    }
    $year = date('Y');
    $like = $prefix . '-' . $year . '-%';
    $stmt = $pdo->prepare('SELECT batch_number FROM batches WHERE batch_number LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$like]);
    $last = $stmt->fetchColumn();
    $seq = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $m)) {
        $seq = (int) $m[1] + 1;
    }
    return sprintf('%s-%s-%03d', $prefix, $year, $seq);
}

/**
 * Generate PO number
 */
function generateOrderNumber(): string
{
    $pdo = getDB();
    $year = date('Y');
    $prefix = 'PO-' . $year . '-';
    $stmt = $pdo->prepare('SELECT order_number FROM purchase_orders WHERE order_number LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $seq = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $m)) {
        $seq = (int) $m[1] + 1;
    }
    return sprintf('PO-%s-%04d', $year, $seq);
}

/**
 * Stock In — creates batch + transaction
 */
function stockIn(array $data): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $flowerId      = (int) $data['flower_id'];
        $supplierId    = (int) $data['supplier_id'];
        $quantity      = (int) $data['quantity'];
        $unitCost      = (float) $data['unit_cost'];
        $receivedDate  = $data['received_date'];
        $expiryDate    = $data['expiry_date'];
        $batchNumber   = $data['batch_number'] ?: generateBatchNumber($data['flower_name'] ?? 'B');
        $doNumber      = trim((string) ($data['do_number'] ?? ''));
        $notes         = $data['notes'] ?? '';
        $userId        = (int) $data['user_id'];

        if ($quantity <= 0) {
            throw new Exception('Quantity must be positive.');
        }

        $typeStmt = $pdo->prepare('SELECT product_type FROM flowers WHERE id = ? LIMIT 1');
        $typeStmt->execute([$flowerId]);
        $productType = $typeStmt->fetchColumn() ?: 'fresh';

        if (isArtificialProduct($productType)) {
            $expiryDate = ARTIFICIAL_EXPIRY_DATE;
            $batchStatus = 'active';
        } else {
            $freshness = calculateFreshness($receivedDate, $expiryDate, null, $productType);
            $batchStatus = match ($freshness['status']) {
                'expired'  => 'expired',
                'critical' => 'critical',
                'expiring' => 'expiring',
                default    => 'active',
            };
        }

        $stmt = $pdo->prepare(
            'INSERT INTO batches (flower_id, supplier_id, batch_number, do_number, received_date, expiry_date,
             quantity_received, quantity_remaining, unit_cost, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $flowerId, $supplierId, $batchNumber, $doNumber !== '' ? $doNumber : null,
            $receivedDate, $expiryDate, $quantity, $quantity, $unitCost, $batchStatus
        ]);
        $batchId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $reference = trim((string) ($data['reference'] ?? '')) ?: ($doNumber !== '' ? $doNumber : $batchNumber);
        $stmt->execute([
            $flowerId, $batchId, 'STOCK_IN', $quantity, $reference, $notes, $userId
        ]);

        $pdo->commit();
        return ['success' => true, 'batch_id' => $batchId, 'batch_number' => $batchNumber];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('StockIn Error: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Receive a purchase order and create stock-in batches for every line item.
 */
function receivePurchaseOrder(int $poId, int $userId, ?string $receivedDate = null, ?string $doNumber = null): array
{
    $pdo = getDB();
    $receivedDate = $receivedDate ?: date('Y-m-d');
    $doNumber = trim((string) ($doNumber ?? ''));

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT po.*, s.supplier_name
             FROM purchase_orders po
             JOIN suppliers s ON s.id = po.supplier_id
             WHERE po.id = ?
             FOR UPDATE"
        );
        $stmt->execute([$poId]);
        $po = $stmt->fetch();
        if (!$po) {
            throw new Exception('Purchase order not found.');
        }
        if ($po['status'] === 'Received') {
            throw new Exception('This purchase order was already received and stocked.');
        }
        if ($po['status'] === 'Cancelled') {
            throw new Exception('Cancelled purchase orders cannot be received.');
        }
        if ($po['status'] === 'Draft') {
            throw new Exception('Mark the purchase order as Ordered before receiving.');
        }

        $items = $pdo->prepare(
            "SELECT poi.*, f.flower_name, f.shelf_life_days, f.product_type
             FROM purchase_order_items poi
             JOIN flowers f ON f.id = poi.flower_id
             WHERE poi.purchase_order_id = ?
             ORDER BY poi.id ASC"
        );
        $items->execute([$poId]);
        $poItems = $items->fetchAll();
        if (empty($poItems)) {
            throw new Exception('Purchase order has no line items.');
        }

        $created = [];
        foreach ($poItems as $item) {
            $flowerId = (int) $item['flower_id'];
            $quantity = (int) $item['quantity'];
            $unitCost = (float) $item['unit_cost'];
            $productType = $item['product_type'] ?? 'fresh';

            if ($quantity <= 0) {
                continue;
            }

            if (isArtificialProduct($productType)) {
                $expiryDate = ARTIFICIAL_EXPIRY_DATE;
                $batchStatus = 'active';
            } else {
                $shelfDays = max(1, (int) $item['shelf_life_days']);
                $expiryDate = date('Y-m-d', strtotime($receivedDate . ' +' . $shelfDays . ' days'));
                $freshness = calculateFreshness($receivedDate, $expiryDate, null, $productType);
                $batchStatus = match ($freshness['status']) {
                    'expired'  => 'expired',
                    'critical' => 'critical',
                    'expiring' => 'expiring',
                    default    => 'active',
                };
            }

            $batchNumber = generateBatchNumber($item['flower_name'] ?? 'B');
            $notes = 'Received from ' . $po['order_number'];
            if ($doNumber !== '') {
                $notes .= ' · DO ' . $doNumber;
            }

            $ins = $pdo->prepare(
                'INSERT INTO batches (flower_id, supplier_id, batch_number, do_number, received_date, expiry_date,
                 quantity_received, quantity_remaining, unit_cost, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
            );
            $ins->execute([
                $flowerId,
                (int) $po['supplier_id'],
                $batchNumber,
                $doNumber !== '' ? $doNumber : null,
                $receivedDate,
                $expiryDate,
                $quantity,
                $quantity,
                $unitCost,
                $batchStatus,
            ]);
            $batchId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
            )->execute([
                $flowerId,
                $batchId,
                'STOCK_IN',
                $quantity,
                $po['order_number'],
                $notes,
                $userId,
            ]);

            $created[] = [
                'flower_name' => $item['flower_name'],
                'batch_number' => $batchNumber,
                'quantity' => $quantity,
            ];
        }

        if (empty($created)) {
            throw new Exception('No receivable quantities found on this purchase order.');
        }

        $pdo->prepare('UPDATE purchase_orders SET status = ? WHERE id = ?')
            ->execute(['Received', $poId]);

        $pdo->commit();
        return [
            'success' => true,
            'order_number' => $po['order_number'],
            'batches' => $created,
            'count' => count($created),
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('ReceivePO Error: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Stock Out with FEFO — First Expired, First Out
 */
function stockOut(array $data): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $flowerId  = (int) $data['flower_id'];
        $quantity  = (int) $data['quantity'];
        $notes     = $data['notes'] ?? '';
        $userId    = (int) $data['user_id'];
        $overrideBatchId = isset($data['batch_id']) ? (int) $data['batch_id'] : null;
        $allowOverride   = !empty($data['override_fefo']) && canAccess('override_fefo');

        if ($quantity <= 0) {
            throw new Exception('Quantity must be positive.');
        }

        $available = getFlowerStock($flowerId);
        if ($quantity > $available) {
            throw new Exception("Insufficient stock. Available: {$available}");
        }

        // FEFO: earliest expiry first
        if ($overrideBatchId && $allowOverride) {
            $stmt = $pdo->prepare(
                "SELECT * FROM batches WHERE id = ? AND flower_id = ? AND quantity_remaining > 0
                 AND status IN ('active','expiring','critical') FOR UPDATE"
            );
            $stmt->execute([$overrideBatchId, $flowerId]);
            $batches = $stmt->fetchAll();
        } else {
            $stmt = $pdo->prepare(
                "SELECT * FROM batches
                 WHERE flower_id = ? AND quantity_remaining > 0
                 AND status IN ('active','expiring','critical')
                 ORDER BY expiry_date ASC, id ASC
                 FOR UPDATE"
            );
            $stmt->execute([$flowerId]);
            $batches = $stmt->fetchAll();
        }

        $remaining = $quantity;
        $usedBatches = [];

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, (int) $batch['quantity_remaining']);
            $newQty = (int) $batch['quantity_remaining'] - $take;

            $newStatus = $batch['status'];
            if ($newQty <= 0) {
                $newStatus = 'depleted';
                $newQty = 0;
            }

            $upd = $pdo->prepare('UPDATE batches SET quantity_remaining = ?, status = ?, updated_at = NOW() WHERE id = ?');
            $upd->execute([$newQty, $newStatus, $batch['id']]);

            $tx = $pdo->prepare(
                'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $tx->execute([
                $flowerId, $batch['id'], 'STOCK_OUT', $take,
                'OUT-' . $batch['batch_number'], $notes, $userId
            ]);

            $usedBatches[] = ['batch' => $batch['batch_number'], 'qty' => $take];
            $remaining -= $take;
        }

        if ($remaining > 0) {
            throw new Exception('Could not fulfill stock-out from available batches.');
        }

        $pdo->commit();
        return ['success' => true, 'batches' => $usedBatches];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('StockOut Error: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Record wastage — reduces batch stock + creates transaction
 */
function recordWastage(array $data): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $flowerId = (int) $data['flower_id'];
        $batchId  = (int) $data['batch_id'];
        $quantity = (int) $data['quantity'];
        $reason   = $data['reason'];
        $notes    = $data['notes'] ?? '';
        $userId   = (int) $data['user_id'];

        if ($quantity <= 0) {
            throw new Exception('Quantity must be positive.');
        }

        $stmt = $pdo->prepare('SELECT * FROM batches WHERE id = ? AND flower_id = ? FOR UPDATE');
        $stmt->execute([$batchId, $flowerId]);
        $batch = $stmt->fetch();

        if (!$batch) {
            throw new Exception('Batch not found.');
        }
        if ($quantity > (int) $batch['quantity_remaining']) {
            throw new Exception('Wastage quantity exceeds remaining stock (' . $batch['quantity_remaining'] . ').');
        }

        $unitCost  = (float) $batch['unit_cost'];
        $totalCost = $unitCost * $quantity;
        $newQty    = (int) $batch['quantity_remaining'] - $quantity;
        $newStatus = $newQty <= 0 ? 'depleted' : $batch['status'];

        $pdo->prepare('UPDATE batches SET quantity_remaining = ?, status = ?, updated_at = NOW() WHERE id = ?')
            ->execute([max(0, $newQty), $newStatus, $batchId]);

        $pdo->prepare(
            'INSERT INTO wastage (flower_id, batch_id, quantity, reason, unit_cost, total_cost, notes, recorded_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        )->execute([$flowerId, $batchId, $quantity, $reason, $unitCost, $totalCost, $notes, $userId]);

        $pdo->prepare(
            'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        )->execute([
            $flowerId, $batchId, 'WASTAGE', $quantity,
            'WASTE-' . $batch['batch_number'], $reason . ($notes ? ': ' . $notes : ''), $userId
        ]);

        $pdo->commit();
        return ['success' => true, 'total_cost' => $totalCost];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Wastage Error: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Stock adjustment
 */
function adjustStock(array $data): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $flowerId = (int) $data['flower_id'];
        $batchId  = (int) $data['batch_id'];
        $newQty   = (int) $data['new_quantity'];
        $notes    = $data['notes'] ?? 'Stock adjustment';
        $userId   = (int) $data['user_id'];

        if ($newQty < 0) {
            throw new Exception('Quantity cannot be negative.');
        }

        $stmt = $pdo->prepare('SELECT * FROM batches WHERE id = ? AND flower_id = ? FOR UPDATE');
        $stmt->execute([$batchId, $flowerId]);
        $batch = $stmt->fetch();
        if (!$batch) {
            throw new Exception('Batch not found.');
        }

        $diff = $newQty - (int) $batch['quantity_remaining'];
        $newStatus = $newQty <= 0 ? 'depleted' : $batch['status'];
        if ($newQty > 0 && $newStatus === 'depleted') {
            $typeStmt = $pdo->prepare('SELECT product_type FROM flowers WHERE id = ? LIMIT 1');
            $typeStmt->execute([$flowerId]);
            $productType = $typeStmt->fetchColumn() ?: 'fresh';
            if (isArtificialProduct($productType)) {
                $newStatus = 'active';
            } else {
                $freshness = calculateFreshness($batch['received_date'], $batch['expiry_date'], null, $productType);
                $newStatus = match ($freshness['status']) {
                    'expired'  => 'expired',
                    'critical' => 'critical',
                    'expiring' => 'expiring',
                    default    => 'active',
                };
            }
        }

        $pdo->prepare('UPDATE batches SET quantity_remaining = ?, status = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$newQty, $newStatus, $batchId]);

        $pdo->prepare(
            'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        )->execute([
            $flowerId, $batchId, 'ADJUSTMENT', abs($diff),
            'ADJ-' . $batch['batch_number'],
            $notes . ' (from ' . $batch['quantity_remaining'] . ' to ' . $newQty . ')',
            $userId
        ]);

        $pdo->commit();
        return ['success' => true];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Adjust Error: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/* ───────────── Smart Reorder ───────────── */

function getAverageDailyUsage(int $flowerId, int $days = 30): float
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(quantity), 0) AS total
         FROM inventory_transactions
         WHERE flower_id = ?
           AND transaction_type IN ('STOCK_OUT', 'WASTAGE')
           AND created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)"
    );
    $stmt->execute([$flowerId, $days]);
    $total = (float) $stmt->fetchColumn();
    return round($total / max(1, $days), 2);
}

function getPrimarySupplier(int $flowerId): ?array
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT s.*, COUNT(b.id) AS supply_count
         FROM batches b
         JOIN suppliers s ON s.id = b.supplier_id
         WHERE b.flower_id = ?
         GROUP BY s.id
         ORDER BY supply_count DESC
         LIMIT 1"
    );
    $stmt->execute([$flowerId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function calculateReorder(array $flower, ?array $supplier = null): array
{
    $currentStock = getFlowerStock((int) $flower['id']);
    $minStock     = (int) $flower['minimum_stock'];
    $maxStock     = (int) $flower['maximum_stock'];
    $avgDaily     = getAverageDailyUsage((int) $flower['id']);
    $leadTime     = $supplier ? (int) $supplier['lead_time_days'] : 3;
    $safetyStock  = max(ceil($avgDaily * 1), (int) ceil($minStock * 0.2));

    $reorderPoint = ($avgDaily * $leadTime) + $safetyStock;
    $projected    = max(0, $currentStock - ($avgDaily * $leadTime));
    $recommended  = max(0, (int) ceil($maxStock - $projected));

    if ($currentStock <= 0 || $currentStock < $minStock || $currentStock <= $reorderPoint) {
        $status = 'required';
        $label  = 'Reorder Required';
    } elseif ($currentStock <= $reorderPoint * 1.2) {
        $status = 'soon';
        $label  = 'Reorder Soon';
    } else {
        $status = 'ok';
        $label  = 'Stock OK';
        $recommended = 0;
    }

    return [
        'current_stock'       => $currentStock,
        'minimum_stock'       => $minStock,
        'maximum_stock'       => $maxStock,
        'avg_daily_usage'     => $avgDaily,
        'lead_time_days'      => $leadTime,
        'safety_stock'        => $safetyStock,
        'reorder_point'       => round($reorderPoint, 1),
        'recommended_qty'     => $recommended,
        'status'              => $status,
        'label'               => $label,
        'supplier'            => $supplier,
    ];
}

/* ───────────── What-If Inventory Simulator (read-only) ───────────── */

function defaultSimulationPeriod(array $flower): int
{
    if (isArtificialProduct($flower['product_type'] ?? null)) {
        return 14;
    }
    $shelf = (int) ($flower['shelf_life_days'] ?? 7);
    if ($shelf <= 7) {
        return 7;
    }
    if ($shelf <= 14) {
        return 14;
    }
    return 30;
}

/**
 * Pure calculation for one purchase quantity. Does not write inventory.
 *
 * @param array{
 *   current_stock:int|float,
 *   avg_daily:float,
 *   period_days:int,
 *   unit_cost:float,
 *   shelf_life:int,
 *   is_artificial:bool,
 *   minimum_stock:int,
 *   maximum_stock:int,
 *   recommended_qty:int
 * } $ctx
 */
function simulatePurchaseScenario(array $ctx, int $purchaseQty): array
{
    $purchaseQty = max(0, $purchaseQty);
    $current = (float) $ctx['current_stock'];
    $avgDaily = (float) $ctx['avg_daily'];
    $period = max(1, (int) $ctx['period_days']);
    $unitCost = (float) $ctx['unit_cost'];
    $isArtificial = !empty($ctx['is_artificial']);
    $shelfLife = max(0, (int) $ctx['shelf_life']);
    $maxStock = max(0, (int) $ctx['maximum_stock']);

    $projectedStock = $current + $purchaseQty;
    $expectedDemand = round($avgDaily * $period, 2);
    $rawRemaining = round($projectedStock - $expectedDemand, 2);
    $shortfall = $rawRemaining < 0 ? round(abs($rawRemaining), 2) : 0.0;
    $projectedRemaining = max(0.0, $rawRemaining);

    $wastageApplicable = false;
    $potentialWastage = null;
    $potentialLoss = null;
    $risk = 'low';
    $riskLabel = t('Low Risk');
    $riskNote = '';

    if ($isArtificial) {
        $riskNote = t('Non-perishable — risk reflects overstock vs maximum stock, not expiry.');
        if ($maxStock <= 0) {
            $risk = $projectedRemaining > ($expectedDemand * 0.5) ? 'medium' : 'low';
        } elseif ($projectedStock <= $maxStock) {
            $risk = 'low';
        } elseif ($projectedStock <= (int) ceil($maxStock * 1.3)) {
            $risk = 'medium';
        } else {
            $risk = 'high';
        }
        $riskLabel = match ($risk) {
            'high' => t('High Overstock Risk'),
            'medium' => t('Medium Overstock Risk'),
            default => t('Low Overstock Risk'),
        };
    } else {
        $wastageApplicable = $shelfLife > 0 && $period >= $shelfLife;
        if ($wastageApplicable) {
            $potentialWastage = (int) round($projectedRemaining);
            $potentialLoss = round($potentialWastage * $unitCost, 2);
        } else {
            $potentialWastage = 0;
            $potentialLoss = 0.0;
            $riskNote = t('Simulation period is shorter than shelf life — potential wastage is not fully attributable in this horizon.');
        }

        if ($projectedStock <= 0) {
            $risk = 'low';
        } else {
            $ratio = $projectedRemaining / $projectedStock;
            if ($ratio <= 0.10) {
                $risk = 'low';
            } elseif ($ratio <= 0.30) {
                $risk = 'medium';
            } else {
                $risk = 'high';
            }
        }
        // If wastage model not applicable, cap at medium unless remaining is clearly large
        if (!$wastageApplicable && $risk === 'high') {
            $risk = 'medium';
        }
        $riskLabel = match ($risk) {
            'high' => t('High Waste Risk'),
            'medium' => t('Medium Waste Risk'),
            default => t('Low Waste Risk'),
        };
    }

    if ($shortfall > 0) {
        $riskNote = trim(($riskNote ? $riskNote . ' ' : '') . t('Projected stock may not fully cover expected demand.'));
    }

    $recommendedQty = max(0, (int) ($ctx['recommended_qty'] ?? 0));
    $advice = buildSimulationAdvice($risk, $isArtificial, $purchaseQty, $recommendedQty, $shortfall);

    return [
        'purchase_qty'         => $purchaseQty,
        'current_stock'        => (int) round($current),
        'projected_stock'      => (int) round($projectedStock),
        'expected_demand'      => $expectedDemand,
        'projected_remaining'  => round($projectedRemaining, 2),
        'shortfall'            => $shortfall,
        'covers_demand'        => $shortfall <= 0,
        'is_artificial'        => $isArtificial,
        'wastage_applicable'   => $wastageApplicable,
        'potential_wastage'    => $potentialWastage,
        'potential_loss'       => $potentialLoss,
        'unit_cost'            => $unitCost,
        'risk'                 => $risk,
        'risk_label'           => $riskLabel,
        'risk_note'            => $riskNote,
        'advice'               => $advice,
        'recommended_qty'      => $recommendedQty,
    ];
}

function buildSimulationAdvice(
    string $risk,
    bool $isArtificial,
    int $purchaseQty,
    int $recommendedQty,
    float $shortfall
): array {
    if ($shortfall > 0) {
        $target = $recommendedQty > 0 ? $recommendedQty : (int) ceil($purchaseQty + $shortfall);
        return [
            'title' => t('Increase purchase quantity'),
            'message' => t('The simulated quantity may not cover expected demand in this period.'),
            'action' => $target > 0
                ? str_replace('{qty}', (string) $target, t('Consider ordering approximately {qty} units.'))
                : t('Increase the purchase quantity to cover expected demand.'),
            'suggested_qty' => $target,
        ];
    }

    if ($risk === 'high') {
        $target = $recommendedQty > 0 ? $recommendedQty : max(0, (int) floor($purchaseQty * 0.4));
        return [
            'title' => t($isArtificial ? 'High overstock risk' : 'High waste risk'),
            'message' => $isArtificial
                ? t('The simulated purchase may create excess inventory beyond maximum stock.')
                : t('The simulated purchase quantity may create excess inventory and increase potential wastage.'),
            'action' => $target > 0
                ? str_replace('{qty}', (string) $target, t('Reduce purchase quantity to approximately {qty} units.'))
                : t('Reduce the purchase quantity.'),
            'suggested_qty' => $target,
        ];
    }

    if ($risk === 'medium') {
        $target = $recommendedQty > 0 ? $recommendedQty : $purchaseQty;
        return [
            'title' => t('Moderate risk'),
            'message' => t('This quantity may leave more stock than needed for the simulation period.'),
            'action' => ($recommendedQty > 0 && $recommendedQty !== $purchaseQty)
                ? str_replace('{qty}', (string) $recommendedQty, t('Consider aligning closer to the Smart Reorder suggestion of {qty} units.'))
                : t('Review whether a slightly lower quantity still meets demand.'),
            'suggested_qty' => $target,
        ];
    }

    return [
        'title' => t('Looks reasonable'),
        'message' => t('Projected remaining stock is within a lower-risk range for this scenario.'),
        'action' => t('You can proceed to create a purchase order with this quantity.'),
        'suggested_qty' => $purchaseQty,
    ];
}

/**
 * @param int[] $compareQtys
 * @return array{primary:array,scenarios:array<int,array>,best_compare_qty:?int,ctx:array}
 */
function runWhatIfSimulation(array $flower, int $purchaseQty, int $periodDays, array $compareQtys = [], ?array $supplier = null): array
{
    $supplier = $supplier ?? getPrimarySupplier((int) $flower['id']);
    $reorder = calculateReorder($flower, $supplier);
    $isArtificial = isArtificialProduct($flower['product_type'] ?? null);

    $ctx = [
        'current_stock'   => (int) $reorder['current_stock'],
        'avg_daily'       => (float) $reorder['avg_daily_usage'],
        'period_days'     => max(1, $periodDays),
        'unit_cost'       => (float) ($flower['purchase_price'] ?? 0),
        'shelf_life'      => (int) ($flower['shelf_life_days'] ?? 0),
        'is_artificial'   => $isArtificial,
        'minimum_stock'   => (int) $reorder['minimum_stock'],
        'maximum_stock'   => (int) $reorder['maximum_stock'],
        'recommended_qty' => (int) $reorder['recommended_qty'],
    ];

    $purchaseQty = max(0, $purchaseQty);
    if ($purchaseQty <= 0) {
        $purchaseQty = max(1, (int) $reorder['recommended_qty'], (int) $reorder['minimum_stock']);
    }

    $primary = simulatePurchaseScenario($ctx, $purchaseQty);

    $qtySet = [];
    foreach (array_merge($compareQtys, [(int) $reorder['recommended_qty'], $purchaseQty]) as $q) {
        $q = (int) $q;
        if ($q > 0) {
            $qtySet[$q] = true;
        }
    }
    $sorted = array_keys($qtySet);
    sort($sorted, SORT_NUMERIC);

    $scenarios = [];
    foreach ($sorted as $q) {
        $scenarios[] = simulatePurchaseScenario($ctx, $q);
    }

    $bestCompareQty = selectBestCompareScenario($scenarios);

    return [
        'flower' => [
            'id'              => (int) $flower['id'],
            'name'            => $flower['flower_name'] ?? '',
            'product_type'    => $flower['product_type'] ?? 'fresh',
            'is_artificial'   => $isArtificial,
            'shelf_life_days' => (int) ($flower['shelf_life_days'] ?? 0),
            'purchase_price'  => (float) ($flower['purchase_price'] ?? 0),
            'minimum_stock'   => (int) $reorder['minimum_stock'],
            'maximum_stock'   => (int) $reorder['maximum_stock'],
            'image'           => $flower['image'] ?? null,
        ],
        'supplier' => $supplier ? [
            'id'             => (int) $supplier['id'],
            'name'           => $supplier['supplier_name'] ?? '',
            'lead_time_days' => (int) ($supplier['lead_time_days'] ?? 0),
        ] : null,
        'reorder' => [
            'recommended_qty' => (int) $reorder['recommended_qty'],
            'avg_daily_usage' => (float) $reorder['avg_daily_usage'],
            'current_stock'   => (int) $reorder['current_stock'],
            'status'          => $reorder['status'],
            'label'           => $reorder['label'],
            'lead_time_days'  => (int) $reorder['lead_time_days'],
        ],
        'period_days'       => (int) $ctx['period_days'],
        'default_period'    => defaultSimulationPeriod($flower),
        'primary'           => $primary,
        'scenarios'         => $scenarios,
        'best_compare_qty'  => $bestCompareQty,
        'read_only_notice'  => 'Simulation does not change inventory. Stock updates only after a purchase order is received.',
    ];
}

/**
 * Among compared scenarios, prefer demand coverage then lower waste/overstock risk, then lower qty.
 * @param array<int,array> $scenarios
 */
function selectBestCompareScenario(array $scenarios): ?int
{
    if (empty($scenarios)) {
        return null;
    }

    $riskRank = ['low' => 0, 'medium' => 1, 'high' => 2];
    $covering = array_values(array_filter($scenarios, static fn($s) => !empty($s['covers_demand'])));
    $pool = $covering ?: $scenarios;

    usort($pool, static function ($a, $b) use ($riskRank) {
        $ra = $riskRank[$a['risk']] ?? 9;
        $rb = $riskRank[$b['risk']] ?? 9;
        if ($ra !== $rb) {
            return $ra <=> $rb;
        }
        $lossA = (float) ($a['potential_loss'] ?? 0);
        $lossB = (float) ($b['potential_loss'] ?? 0);
        if ($lossA !== $lossB) {
            return $lossA <=> $lossB;
        }
        return ((int) $a['purchase_qty']) <=> ((int) $b['purchase_qty']);
    });

    return (int) $pool[0]['purchase_qty'];
}

/* ───────────── Notifications ───────────── */

function getNotifications(): array
{
    $pdo = getDB();
    $items = [];
    $thresholds = getFreshnessThresholds();

    // Expiring soon (fresh-cut only)
    $stmt = $pdo->query(
        "SELECT b.*, f.flower_name, f.flower_name_ms, f.flower_name_zh
         FROM batches b
         JOIN flowers f ON f.id = b.flower_id
         WHERE b.quantity_remaining > 0
           AND f.product_type = 'fresh'
           AND b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL {$thresholds['expiring']} DAY)
         ORDER BY b.expiry_date ASC
         LIMIT 10"
    );
    foreach ($stmt->fetchAll() as $row) {
        $days = (int) ((strtotime($row['expiry_date']) - strtotime(date('Y-m-d'))) / 86400);
        $items[] = [
            'type'  => 'expiring',
            'icon'  => 'fa-clock',
            'color' => 'warning',
            'title' => tf('{name} Batch {number}', [
                'name' => localizedRowValue($row, 'flower_name'),
                'number' => $row['batch_number'],
            ]),
            'text'  => tf('Expires in {days} day(s) — {qty} stems', [
                'days' => $days,
                'qty' => $row['quantity_remaining'],
            ]),
            'url'   => roleBase() . '/batches/view.php?id=' . $row['id'],
        ];
    }

    // Expired (fresh-cut only)
    $stmt = $pdo->query(
        "SELECT b.*, f.flower_name, f.flower_name_ms, f.flower_name_zh
         FROM batches b
         JOIN flowers f ON f.id = b.flower_id
         WHERE b.quantity_remaining > 0
           AND f.product_type = 'fresh'
           AND b.expiry_date < CURDATE()
         ORDER BY b.expiry_date ASC
         LIMIT 10"
    );
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'type'  => 'expired',
            'icon'  => 'fa-times-circle',
            'color' => 'danger',
            'title' => tf('{name} Batch {number}', [
                'name' => localizedRowValue($row, 'flower_name'),
                'number' => $row['batch_number'],
            ]),
            'text'  => tf('Expired — {qty} stems remaining', [
                'qty' => $row['quantity_remaining'],
            ]),
            'url'   => roleBase() . '/batches/view.php?id=' . $row['id'],
        ];
    }

    // Low stock (respect Settings → Preferences toggle)
    if (getSetting('low_stock_notify', '1') === '1') {
        $stmt = $pdo->query(
            "SELECT f.*,
                    COALESCE((SELECT SUM(quantity_remaining) FROM batches b
                              WHERE b.flower_id = f.id AND b.quantity_remaining > 0
                              AND b.status IN ('active','expiring','critical')), 0) AS stock
             FROM flowers f
             WHERE f.status = 'active'
             HAVING stock < minimum_stock
             ORDER BY stock ASC
             LIMIT 10"
        );
        foreach ($stmt->fetchAll() as $row) {
            $items[] = [
                'type'  => 'low_stock',
                'icon'  => 'fa-box-open',
                'color' => 'warning',
                'title' => tf('{name} — Low Stock', [
                    'name' => localizedRowValue($row, 'flower_name'),
                ]),
                'text'  => tf('Only {qty} stems (min: {minimum})', [
                    'qty' => $row['stock'],
                    'minimum' => $row['minimum_stock'],
                ]),
                'url'   => isAdmin()
                    ? APP_URL . '/admin/reorder/index.php?status=required'
                    : roleBase() . '/inventory/index.php?flower_id=' . $row['id'],
            ];
        }
    }

    // Reorder required (admin)
    if (isAdmin()) {
        $stmt = $pdo->query("SELECT * FROM flowers WHERE status = 'active'");
        foreach ($stmt->fetchAll() as $flower) {
            $supplier = getPrimarySupplier((int) $flower['id']);
            $reorder  = calculateReorder($flower, $supplier);
            if ($reorder['status'] === 'required') {
                $items[] = [
                    'type'  => 'reorder',
                    'icon'  => 'fa-shopping-cart',
                    'color' => 'info',
                    'title' => tf('{name} — Reorder Required', [
                        'name' => localizedRowValue($flower, 'flower_name'),
                    ]),
                    'text'  => tf('Recommended: {qty} stems', [
                        'qty' => $reorder['recommended_qty'],
                    ]),
                    'url'   => APP_URL . '/admin/reorder/index.php',
                ];
            }
        }
    }

    return $items;
}

function getNotificationSummary(): array
{
    $all = getNotifications();
    $summary = [
        'total'    => count($all),
        'expiring' => 0,
        'expired'  => 0,
        'low_stock'=> 0,
        'reorder'  => 0,
        'items'    => array_slice($all, 0, 8),
    ];
    foreach ($all as $n) {
        if (isset($summary[$n['type']])) {
            $summary[$n['type']]++;
        }
    }
    return $summary;
}

/* ───────────── Image upload ───────────── */

function uploadFlowerImage(array $file): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed.'];
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed, true)) {
        return ['success' => false, 'message' => 'Invalid image type. Allowed: JPG, PNG, WEBP, GIF.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Image must be under 2MB.'];
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        default      => 'jpg',
    };

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }

    $filename = 'flower_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $filename)) {
        return ['success' => false, 'message' => 'Failed to save image.'];
    }
    return ['success' => true, 'filename' => $filename];
}

function flowerImageUrl(?string $image): string
{
    if ($image && file_exists(UPLOAD_PATH . $image)) {
        return UPLOAD_URL . $image;
    }
    return APP_URL . '/public/assets/images/flower-placeholder.svg';
}

/* ───────────── Pagination ───────────── */

function paginate(int $total, int $page, int $perPage = 15): array
{
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $page,
        'total_pages' => $totalPages,
        'offset'      => ($page - 1) * $perPage,
    ];
}

function renderPagination(array $p, string $baseUrl): string
{
    if ($p['total_pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pagination-nav"><ul class="pagination">';
    $sep = str_contains($baseUrl, '?') ? '&' : '?';

    $prev = $p['current'] - 1;
    $html .= '<li class="page-item' . ($p['current'] <= 1 ? ' disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . e($baseUrl . $sep . 'page=' . $prev) . '">&laquo;</a></li>';

    for ($i = 1; $i <= $p['total_pages']; $i++) {
        if ($i === 1 || $i === $p['total_pages'] || abs($i - $p['current']) <= 2) {
            $active = $i === $p['current'] ? ' active' : '';
            $html .= '<li class="page-item' . $active . '"><a class="page-link" href="'
                . e($baseUrl . $sep . 'page=' . $i) . '">' . $i . '</a></li>';
        } elseif (abs($i - $p['current']) === 3) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }

    $next = $p['current'] + 1;
    $html .= '<li class="page-item' . ($p['current'] >= $p['total_pages'] ? ' disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . e($baseUrl . $sep . 'page=' . $next) . '">&raquo;</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

function emptyState(string $title, string $message, ?string $actionUrl = null, ?string $actionLabel = null): string
{
    $title = t($title, $title);
    $message = t($message, $message);
    $actionLabel = $actionLabel === null ? null : t($actionLabel, $actionLabel);
    $html = '<div class="empty-state">';
    $html .= '<div class="empty-icon"><i class="fas fa-seedling"></i></div>';
    $html .= '<h3>' . e($title) . '</h3>';
    $html .= '<p>' . e($message) . '</p>';
    if ($actionUrl && $actionLabel) {
        $html .= '<a href="' . e($actionUrl) . '" class="btn btn-primary">' . e($actionLabel) . '</a>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Update batch freshness statuses (run on dashboard load)
 * Artificial / non-perishable flowers stay active and are skipped.
 */
function refreshBatchStatuses(): void
{
    $pdo = getDB();
    $stmt = $pdo->query(
        "SELECT b.id, b.received_date, b.expiry_date, b.quantity_remaining, b.status, f.product_type
         FROM batches b
         JOIN flowers f ON f.id = b.flower_id
         WHERE b.quantity_remaining > 0 AND b.status != 'depleted'"
    );
    $upd = $pdo->prepare('UPDATE batches SET status = ?, updated_at = NOW() WHERE id = ?');
    foreach ($stmt->fetchAll() as $batch) {
        if (isArtificialProduct($batch['product_type'] ?? null)) {
            if ($batch['status'] !== 'active') {
                $upd->execute(['active', $batch['id']]);
            }
            continue;
        }
        $f = calculateFreshness($batch['received_date'], $batch['expiry_date'], null, $batch['product_type'] ?? 'fresh');
        $newStatus = match ($f['status']) {
            'expired'  => 'expired',
            'critical' => 'critical',
            'expiring' => 'expiring',
            default    => 'active',
        };
        if ($newStatus !== $batch['status']) {
            $upd->execute([$newStatus, $batch['id']]);
        }
    }
}
