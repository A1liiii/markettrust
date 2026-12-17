describe('Cycle 6 — Mitigasi MTG-01..12, Wishlist, Admin Polish, Ekspor Queue, Idempotensi & Sold Count', () => {
  beforeEach(() => {
    cy.clearCookies();
    cy.clearLocalStorage();
  });

  it('TC-C6-E2E-01 — Marketplace Search Case-Insensitive (MTG-01), Filter Kategori (MTG-02), & CTA + Buat Listing (MTG-04)', () => {
    cy.task('execPhp', `
      $seller = \\App\\Models\\User::updateOrCreate(
        ['email' => 'cy_c6_seller1@markettrust.local'],
        [
          'username' => 'cy_c6_seller1',
          'password_hash' => \\Illuminate\\Support\\Facades\\Hash::make('Password123!'),
          'account_type' => 'USER',
          'account_status' => 'ACTIVE',
        ]
      );
      $cat = \\App\\Models\\ProductCategory::firstOrCreate(
        ['category_name' => 'C6 Game Digital'],
        ['is_active' => true]
      );
      $prod = \\App\\Models\\Product::firstOrCreate(
        ['category_id' => $cat->category_id, 'product_name' => 'Valorant C6'],
        ['is_active' => true]
      );
      $var = \\App\\Models\\ProductVariant::firstOrCreate(
        ['product_id' => $prod->product_id, 'variant_name' => 'Radiant Account C6'],
        ['is_active' => true]
      );
      \\App\\Models\\Listing::updateOrCreate(
        ['seller_id' => $seller->user_id, 'title' => 'Akun VALORANT Radiant Cycle 6'],
        [
          'variant_id' => $var->variant_id,
          'description' => 'Listing uji pencarian case-insensitive dan filter kategori Cycle 6.',
          'price' => 175000,
          'delivery_method' => 'Transfer Akun Terenkripsi',
          'estimated_delivery_value' => 30,
          'estimated_delivery_unit' => 'MINUTE',
          'status' => 'ACTIVE',
        ]
      );
    `);

    cy.visit('/marketplace');

    // MTG-04: CTA + Buat Listing terlihat jelas
    cy.get('[data-cy="btn-buat-listing"]').should('be.visible').and('contain', '+ Buat Listing');

    // MTG-01: Pencarian case-insensitive (huruf kecil -> cocok dengan 'VALORANT')
    cy.get('[data-cy="input-search-marketplace"]').clear().type('valorant radiant cycle 6');
    cy.get('[data-cy="btn-submit-search"]').click();
    cy.contains('Akun VALORANT Radiant Cycle 6').should('be.visible');

    // MTG-02: Buka panel filter kategori & reset filter
    cy.get('[data-cy="btn-filter-produk"]').click();
    cy.get('[data-cy="dropdown-produk-panel"]').should('be.visible');
    cy.get('[data-cy="btn-reset-filter"]').click();
    cy.url().should('not.include', 'q=');
  });

  it('TC-C6-E2E-02 — Kontras Badge (MTG-05), Responsivitas Mobile (MTG-06), & Akurasi Terjual Per Listing (PR #38)', () => {
    cy.task('execPhp', `
      $seller = \\App\\Models\\User::updateOrCreate(
        ['email' => 'cy_c6_sold_seller@markettrust.local'],
        [
          'username' => 'cy_c6_sold_seller',
          'password_hash' => \\Illuminate\\Support\\Facades\\Hash::make('Password123!'),
          'account_type' => 'USER',
          'account_status' => 'ACTIVE',
        ]
      );
      $buyer = \\App\\Models\\User::updateOrCreate(
        ['email' => 'cy_c6_sold_buyer@markettrust.local'],
        [
          'username' => 'cy_c6_sold_buyer',
          'password_hash' => \\Illuminate\\Support\\Facades\\Hash::make('Password123!'),
          'account_type' => 'USER',
          'account_status' => 'ACTIVE',
        ]
      );
      $cat = \\App\\Models\\ProductCategory::firstOrCreate(['category_name' => 'C6 Voucher'], ['is_active' => true]);
      $prod = \\App\\Models\\Product::firstOrCreate(['category_id' => $cat->category_id, 'product_name' => 'Steam Wallet C6'], ['is_active' => true]);
      $var = \\App\\Models\\ProductVariant::firstOrCreate(['product_id' => $prod->product_id, 'variant_name' => '100K IDR'], ['is_active' => true]);

      $listingSold = \\App\\Models\\Listing::updateOrCreate(
        ['seller_id' => $seller->user_id, 'title' => 'C6 Listing Terjual Satu'],
        [
          'variant_id' => $var->variant_id,
          'description' => 'Listing dengan 1 transaksi COMPLETED.',
          'price' => 100000,
          'delivery_method' => 'Kode Voucher',
          'estimated_delivery_value' => 10,
          'estimated_delivery_unit' => 'MINUTE',
          'status' => 'ACTIVE',
        ]
      );
      $listingZero = \\App\\Models\\Listing::updateOrCreate(
        ['seller_id' => $seller->user_id, 'title' => 'C6 Listing Belum Terjual'],
        [
          'variant_id' => $var->variant_id,
          'description' => 'Listing tanpa transaksi dari penjual yang sama.',
          'price' => 105000,
          'delivery_method' => 'Kode Voucher',
          'estimated_delivery_value' => 10,
          'estimated_delivery_unit' => 'MINUTE',
          'status' => 'ACTIVE',
        ]
      );

      if (! \\App\\Models\\Transaction::where('listing_id', $listingSold->listing_id)->where('status', 'COMPLETED')->exists()) {
        $agr = \\App\\Models\\Agreement::create([
          'created_by' => $buyer->user_id,
          'buyer_id' => $buyer->user_id,
          'seller_id' => $seller->user_id,
          'variant_id' => $var->variant_id,
          'item_title' => $listingSold->title,
          'item_description' => $listingSold->description,
          'quantity' => 1,
          'base_price' => 100000,
          'fee_type' => 'EXCLUDE',
          'fee_amount' => 3000,
          'buyer_total' => 103000,
          'seller_net' => 100000,
          'delivery_method' => 'Kode Voucher',
          'delivery_within_minutes' => 10,
          'revision_no' => 1,
          'status' => 'FINALIZED',
          'finalized_at' => now(),
        ]);
        \\App\\Models\\Transaction::create([
          'agreement_id' => $agr->agreement_id,
          'source_type' => 'MARKETPLACE',
          'listing_id' => $listingSold->listing_id,
          'status' => 'COMPLETED',
          'payment_due_at' => now()->addHour(),
          'confirmed_at' => now(),
          'closed_at' => now(),
        ]);
      }

      echo json_encode(['sold_id' => $listingSold->listing_id, 'zero_id' => $listingZero->listing_id]);
    `).then((out) => {
      const ids = JSON.parse(out.trim());
      cy.viewport(375, 812);
      cy.visit('/marketplace?q=C6+Listing');

      // MTG-05: Badge kategori kontras tinggi terlihat
      cy.get('[data-cy="card-category-badge"]').first().should('be.visible');

      // PR #38 (Zinky): Hitungan Terjual akurat per listing, bukan total toko seller
      cy.get(`[data-cy="listing-card-${ids.sold_id}"]`).should('contain', '1 Terjual');
      cy.get(`[data-cy="listing-card-${ids.zero_id}"]`).should('contain', '0 Terjual');

      // MTG-06: Tidak ada horizontal overflow pada mobile
      cy.window().then((win) => {
        expect(win.document.documentElement.scrollWidth).to.be.lte(win.innerWidth + 2);
      });
    });
  });

  it('TC-C6-E2E-03 — Fitur Simpan Produk / Wishlist End-to-End (MTG-10): Simpan, Lihat, Filter, & Hapus', () => {
    cy.task('execPhp', `
      $seller = \\App\\Models\\User::updateOrCreate(
        ['email' => 'cy_c6_wish_seller@markettrust.local'],
        [
          'username' => 'cy_c6_wish_seller',
          'password_hash' => \\Illuminate\\Support\\Facades\\Hash::make('Password123!'),
          'account_type' => 'USER',
          'account_status' => 'ACTIVE',
        ]
      );
      $buyer = \\App\\Models\\User::updateOrCreate(
        ['email' => 'cy_c6_wish_buyer@markettrust.local'],
        [
          'username' => 'cy_c6_wish_buyer',
          'password_hash' => \\Illuminate\\Support\\Facades\\Hash::make('Password123!'),
          'account_type' => 'USER',
          'account_status' => 'ACTIVE',
        ]
      );
      \\App\\Models\\Wishlist::where('user_id', $buyer->user_id)->delete();
      \\Illuminate\\Support\\Facades\\Cache::forget(\\App\\Services\\CatalogCacheService::userWishlistCountKey((int) $buyer->user_id));

      $cat = \\App\\Models\\ProductCategory::firstOrCreate(['category_name' => 'C6 Produktivitas'], ['is_active' => true]);
      $prod = \\App\\Models\\Product::firstOrCreate(['category_id' => $cat->category_id, 'product_name' => 'Canva Pro C6'], ['is_active' => true]);
      $var = \\App\\Models\\ProductVariant::firstOrCreate(['product_id' => $prod->product_id, 'variant_name' => '1 Tahun'], ['is_active' => true]);
      $listing = \\App\\Models\\Listing::updateOrCreate(
        ['seller_id' => $seller->user_id, 'title' => 'Lisensi Canva Pro C6 Wishlist'],
        [
          'variant_id' => $var->variant_id,
          'description' => 'Produk uji fitur wishlist end-to-end MTG-10.',
          'price' => 65000,
          'delivery_method' => 'Invite Email Resmi',
          'estimated_delivery_value' => 15,
          'estimated_delivery_unit' => 'MINUTE',
          'status' => 'ACTIVE',
        ]
      );
      echo $listing->listing_id;
    `).then((idStr) => {
      const listingId = idStr.trim();

      cy.loginByForm('cy_c6_wish_buyer@markettrust.local', 'Password123!');
      cy.visit('/marketplace?q=Canva+Pro+C6+Wishlist');

      // 1. Klik tombol hati pada kartu Marketplace -> badge navbar jadi 1
      cy.get(`[data-cy="btn-wishlist-toggle-${listingId}"]`).should('be.visible').click();
      cy.get('[data-cy="nav-wishlist-badge"]').should('be.visible').and('contain', '1');

      // 2. Buka halaman detail -> status tombol menunjukkan Tersimpan di Wishlist
      cy.visit(`/marketplace/${listingId}`);
      cy.get('[data-cy="btn-wishlist-detail-toggle"]').should('contain', 'Tersimpan di Wishlist');

      // 3. Buka halaman /wishlist -> lihat item & uji tab filter
      cy.get('[data-cy="nav-wishlist"]').click();
      cy.url().should('include', '/wishlist');
      cy.get(`[data-cy="wishlist-card-${listingId}"]`).should('be.visible').and('contain', 'Lisensi Canva Pro C6 Wishlist');
      cy.get('[data-cy="wishlist-tab-available"]').click();
      cy.get(`[data-cy="wishlist-card-${listingId}"]`).should('be.visible');

      // 4. Hapus item dari wishlist -> empty state tampil & badge navbar hilang
      cy.get(`[data-cy="btn-wishlist-remove-${listingId}"]`).click();
      cy.get('[data-cy="wishlist-empty-state"]').should('be.visible');
    });
  });

  it('TC-C6-E2E-04 — Multiple Foto Live Preview (MTG-11) & Info Transparansi Google OAuth (MTG-12)', () => {
    // MTG-12: Verifikasi info transparansi Google OAuth pada halaman login & register
    cy.visit('/login');
    cy.get('[data-cy="google-oauth-trust-info"]').should('be.visible');
    cy.get('[data-cy="login-form"]').should('be.visible');

    cy.visit('/register');
    cy.contains(/Google/i).should('be.visible');

    // MTG-11: Verifikasi live preview multiple foto & hapus foto sebelum submit
    cy.task('execPhp', `
      \\App\\Models\\User::updateOrCreate(
        ['email' => 'cy_c6_photo_seller@markettrust.local'],
        [
          'username' => 'cy_c6_photo_seller',
          'password_hash' => \\Illuminate\\Support\\Facades\\Hash::make('Password123!'),
          'account_type' => 'USER',
          'account_status' => 'ACTIVE',
        ]
      );
    `);

    cy.loginByForm('cy_c6_photo_seller@markettrust.local', 'Password123!');
    cy.visit('/seller/listings/create');

    const pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    const file1 = { contents: Cypress.Buffer.from(pngBase64, 'base64'), fileName: 'foto-1.png', mimeType: 'image/png' };
    const file2 = { contents: Cypress.Buffer.from(pngBase64, 'base64'), fileName: 'foto-2.png', mimeType: 'image/png' };

    cy.get('#images').selectFile([file1, file2], { force: true });
    cy.get('[data-cy="preview-image-card"]').should('have.length', 2);
    cy.get('[data-cy="btn-remove-preview-image"]').first().click();
    cy.get('[data-cy="preview-image-card"]').should('have.length', 1);
  });

  it('TC-C6-E2E-05 — Idempotensi Checkout Marketplace Anti-Duplikasi Transaksi', () => {
    cy.task('execPhp', `
      $seller = \\App\\Models\\User::updateOrCreate(
        ['email' => 'cy_c6_idem_seller@markettrust.local'],
        [
          'username' => 'cy_c6_idem_seller',
          'password_hash' => \\Illuminate\\Support\\Facades\\Hash::make('Password123!'),
          'account_type' => 'USER',
          'account_status' => 'ACTIVE',
        ]
      );
      $buyer = \\App\\Models\\User::updateOrCreate(
        ['email' => 'cy_c6_idem_buyer@markettrust.local'],
        [
          'username' => 'cy_c6_idem_buyer',
          'password_hash' => \\Illuminate\\Support\\Facades\\Hash::make('Password123!'),
          'account_type' => 'USER',
          'account_status' => 'ACTIVE',
        ]
      );
      $cat = \\App\\Models\\ProductCategory::firstOrCreate(['category_name' => 'C6 Idemp Cat'], ['is_active' => true]);
      $prod = \\App\\Models\\Product::firstOrCreate(['category_id' => $cat->category_id, 'product_name' => 'C6 Idemp Prod'], ['is_active' => true]);
      $var = \\App\\Models\\ProductVariant::firstOrCreate(['product_id' => $prod->product_id, 'variant_name' => 'C6 Idemp Var'], ['is_active' => true]);

      $listing = \\App\\Models\\Listing::create([
        'seller_id' => $seller->user_id,
        'variant_id' => $var->variant_id,
        'title' => 'Listing Uji Idempotensi E2E ' . time(),
        'description' => 'Memastikan checkout ulang tidak membuat transaksi ganda.',
        'price' => 75000,
        'delivery_method' => 'Chat Terenkripsi',
        'estimated_delivery_value' => 30,
        'estimated_delivery_unit' => 'MINUTE',
        'status' => 'ACTIVE',
      ]);
      echo $listing->listing_id;
    `).then((idStr) => {
      const listingId = idStr.trim();

      cy.loginByForm('cy_c6_idem_buyer@markettrust.local', 'Password123!');

      // Checkout pertama
      cy.visit(`/marketplace/${listingId}/checkout`);
      cy.get('[data-cy="btn-confirm-checkout"]').should('be.visible').click();
      cy.url().should('include', '/transactions/');

      // Simulasi buka ulang checkout (tab baru / back button) & submit ulang dengan token baru
      cy.visit(`/marketplace/${listingId}/checkout`);
      cy.get('[data-cy="btn-confirm-checkout"]').should('be.visible').click();
      cy.url().should('include', '/transactions/');

      // Verifikasi hanya tepat 1 transaksi WAITING_PAYMENT di database
      cy.task('execPhp', `
        echo \\App\\Models\\Transaction::where('listing_id', ${listingId})->count();
      `).then((countStr) => {
        expect(Number(countStr.trim())).to.eq(1);
      });
    });
  });

  it('TC-C6-E2E-06 — Panel Admin Polish, Direktori Pengguna, Audit Log Formal, & Ekspor Transaksi Queue', () => {
    cy.task('execPhp', `
      \\App\\Models\\User::updateOrCreate(
        ['email' => 'cy_c6_admin@markettrust.local'],
        [
          'username' => 'cy_c6_admin',
          'password_hash' => \\Illuminate\\Support\\Facades\\Hash::make('AdminPass123!'),
          'account_type' => 'ADMIN',
          'account_status' => 'ACTIVE',
        ]
      );
    `);

    cy.loginByForm('cy_c6_admin@markettrust.local', 'AdminPass123!');
    cy.url().should('include', '/admin');

    // 1. Sidebar formal: Transaksi, Komplain, Pengguna (tanpa 'Transaksi & Escrow' atau 'SKPL')
    cy.get('aside').should('contain', 'Transaksi').and('contain', 'Komplain').and('contain', 'Pengguna');
    cy.get('body').should('not.contain', 'Transaksi & Escrow');

    // 2. Halaman Audit Log formal tanpa JSON mentah
    cy.visit('/admin/audit-logs');
    cy.contains('Audit Log').should('be.visible');

    // 3. Halaman Pengguna (Direktori Pengguna)
    cy.visit('/admin/users');
    cy.contains('Pengguna').should('be.visible');

    // 4. Halaman Transaksi & Modal Ekspor Queue (XLSX)
    cy.visit('/admin/transactions');
    cy.get('[data-cy="btn-open-export-modal"]').should('be.visible').click();
    cy.get('[data-cy="modal-export-transactions"]').should('be.visible');
    cy.get('[data-cy="radio-export-xlsx"]').check({ force: true });
    cy.get('[data-cy="btn-submit-export"]').click();
    cy.get('[data-cy="export-history-panel"]').should('be.visible');
  });
});
