<?php

return [
    'success' => 'Başarılı',
    'created' => 'Oluşturuldu',
    'updated' => 'Güncellendi.',
    'deleted' => 'Silindi',
    'ping' => 'Taqsim API çalışıyor',

    'errors' => [
        'account_blocked' => 'Hesabınız engellendi. Lütfen yönetici ile iletişime geçin.',
        'generic' => 'Hata',
        'unauthenticated' => 'Oturum açılmadı.',
        'validation_failed' => 'Veriler geçersiz.',
        'not_found' => 'Kayıt bulunamadı.',
        'not_found_http' => 'Sayfa bulunamadı.',
        'forbidden' => 'Erişim yok.',
        'forbidden_shop' => 'Bu işletmeye erişim yok.',
        'forbidden_shop_bakery' => 'Bu fırına erişim yok.',
        'forbidden_owner_only' => 'Bu işlemi yalnızca sahip yapabilir.',
        'forbidden_permission' => 'Bu bölüm için yetkiniz yok.',
        'feature_unavailable' => 'Bu bölüm hesabınızda etkin değil.',
        'rate_limit' => 'Çok fazla istek. Lütfen bekleyin.',
        'server_error' => 'Sunucu hatası.',
        'invalid_expense_category' => 'Geçersiz gider kategorisi veya size ait değil.',
        'expense_category_duplicate' => 'Bu isimde bir kategori zaten var veya sistem kategorisiyle çakışıyor.',
        'expense_category_in_use' => 'Bu kategori mevcut kayıtlarda kullanılıyor — önce onları değiştirin.',
        'batch_unit_duplicate' => 'Bu isimde bir parti birimi zaten var.',
        'batch_unit_in_use' => 'Bu birim bir tarifte kullanılıyor — önce tarifi değiştirin.',
        'batch_unit_limit' => 'Özel birim sınırına ulaşıldı (20).',
        'return_production_mismatch' => 'Seçilen parti ürün türü veya tarihle uyuşmuyor.',
        'customer_has_orders' => 'Bu müşterinin siparişleri var. Önce siparişleri silin veya iptal edin.',
        'customer_order_customer_required' => 'Müşteri seçin veya yeni müşteri bilgilerini girin.',
        'order_not_active' => 'Bu işlem yalnızca aktif siparişlerde yapılabilir.',
        'order_total_below_paid' => 'Yeni tutar, ödenen tutardan az olamaz.',
        'payment_exceeds_remaining' => 'Ödeme kalan tutarı aşıyor.',
        'payment_amount_invalid' => 'Ödeme tutarı geçersiz.',
        'bread_category_not_in_shop' => 'Seçilen ürün bu işletmeye ait değil.',
        'order_has_payments' => 'Ödemesi olan sipariş silinemez. Bunun yerine iptal edin.',
    ],

    'auth' => [
        'send_code_phone_exists' => 'Bu numara zaten kayıtlı. Kod gönderildi.',
        'send_code_new' => 'Doğrulama kodu gönderildi.',
        'register_phone_taken' => 'Bu telefon zaten kayıtlı. Lütfen giriş yapın.',
        'invalid_code' => 'Kod hatalı veya süresi dolmuş.',
        'password_reset_success' => 'Şifre güncellendi.',
        'register_success' => 'Kayıt tamamlandı.',
        'login_invalid' => 'Telefon veya şifre hatalı.',
        'login_success' => 'Giriş yaptınız.',
        'profile_updated' => 'Profil güncellendi.',
        'avatar_updated' => 'Avatar güncellendi.',
        'avatar_removed' => 'Avatar kaldırıldı.',
        'password_changed' => 'Şifre değiştirildi.',
        'phone_change_code_sent' => 'Yeni numaraya doğrulama kodu gönderildi.',
        'phone_changed' => 'Telefon numarası değiştirildi.',
        'phone_change_taken' => 'Bu numara zaten kayıtlı. Başka bir numara girin.',
        'phone_change_same' => 'Bu zaten mevcut numaranız.',
        'account_deleted' => 'Hesap silindi.',
        'logout_success' => 'Çıkış yaptınız.',
        'device_revoked' => 'Cihaz çıkarıldı.',
    ],

    'shop' => [
        'created' => 'İşletme başarıyla oluşturuldu.',
        'deleted' => 'İşletme silindi.',
    ],

    'recipe' => [
        'duplicate_bread_category' => 'Bu ürün kategorisi için tarif zaten mevcut.',
    ],
    'production' => [
        'items_empty' => 'En az bir ürünün miktarını girin.',
        'item_has_returns' => 'Bu ürün için iade kaydı var — partiden çıkarılamaz. Önce iadeyi silin.',
    ],

    'rating' => [
        'phone_required' => 'Sıralamada telefonun görünmesi için önce profilinize telefon numarası ekleyin.',
    ],

    'inventory' => [
        'consumption_locked' => 'Bu tüketim bir üretim kaydından geliyor — o kaydı düzenleyin.',
    ],

    'employees' => [
        'code_sent' => 'Doğrulama kodu çalışanın numarasına gönderildi.',
        'created' => 'Çalışan eklendi.',
        'phone_taken' => 'Bu numara zaten kayıtlı. Başka bir numara girin.',
        'invite_expired' => 'Davet süresi doldu. Tekrar deneyin.',
    ],

    'cash' => [
        'auto_entry_readonly' => 'Bu kayıt üretim veya iade kaydından otomatik oluşturuldu — ana sayfadan düzenleyin.',
    ],
];
