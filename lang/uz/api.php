<?php

return [
    'success' => 'Muvaffaqiyatli',
    'created' => 'Yaratildi',
    'updated' => 'Yangilandi.',
    'deleted' => 'O‘chirildi',
    'ping' => 'Taqsim API ishlayapti',

    'errors' => [
        'account_blocked' => 'Hisobingiz bloklangan. Iltimos, administrator bilan bog‘laning.',
        'generic' => 'Xatolik',
        'unauthenticated' => 'Avtorizatsiyadan o‘tilmagan.',
        'validation_failed' => 'Ma’lumotlar noto‘g‘ri.',
        'not_found' => 'Ma’lumot topilmadi.',
        'not_found_http' => 'Sahifa topilmadi.',
        'forbidden' => 'Ruxsat yo‘q.',
        'forbidden_shop' => 'Bu biznesga kirishga ruxsat yo‘q.',
        'forbidden_shop_bakery' => 'Bu nonvoyxonaga kirishga ruxsat yo‘q.',
        'forbidden_owner_only' => 'Faqat egasi bu amalni bajara oladi.',
        'forbidden_permission' => 'Bu bo‘lim uchun ruxsatingiz yo‘q.',
        'feature_unavailable' => 'Bu bo‘lim hisobingizda yoqilmagan.',
        'rate_limit' => 'Juda ko‘p so‘rov. Biroz kuting.',
        'server_error' => 'Serverda xatolik yuz berdi.',
        'invalid_expense_category' => 'Xarajat turi noto‘g‘ri yoki sizga tegishli emas.',
        'expense_category_duplicate' => 'Bu nom bilan kategoriya allaqachon mavjud yoki tizim kategoriyasi bilan mos keladi.',
        'expense_category_in_use' => 'Bu kategoriya yozuvlarda ishlatilgan — avval ularni o‘zgartiring.',
        'batch_unit_duplicate' => 'Bu nom bilan partiya birligi allaqachon mavjud.',
        'batch_unit_in_use' => 'Bu birlik retseptda ishlatilgan — avval retseptni o‘zgartiring.',
        'batch_unit_limit' => 'Maxsus birliklar soni chegaraga yetdi (20 ta).',
        'return_production_mismatch' => 'Tanlangan partiya ushbu mahsulot turi yoki sanaga mos kelmaydi.',
        'customer_has_orders' => 'Bu mijozda zakazlar mavjud. Avval zakazlarni o‘chiring yoki bekor qiling.',
        'customer_order_customer_required' => 'Mijozni tanlang yoki yangi mijoz ma’lumotlarini kiriting.',
        'order_not_active' => 'Faqat faol zakaz ustida bu amal bajariladi.',
        'order_total_below_paid' => 'Yangi summa allaqachon to‘langan mablag‘dan kam bo‘lishi mumkin emas.',
        'payment_exceeds_remaining' => 'To‘lov qoldiq summadan oshib ketdi.',
        'payment_amount_invalid' => 'To‘lov summasi noto‘g‘ri.',
        'bread_category_not_in_shop' => 'Tanlangan mahsulot ushbu biznesga tegishli emas.',
        'order_has_payments' => 'To‘lovlar mavjud bo‘lgan zakazni o‘chirib bo‘lmaydi. Uni bekor qiling.',
    ],

    'auth' => [
        'send_code_phone_exists' => 'Bu raqam allaqachon ro‘yxatdan o‘tgan. Kod yuborildi.',
        'send_code_new' => 'Tasdiqlash kodi yuborildi.',
        'register_phone_taken' => 'Bu telefon raqami allaqachon ro‘yxatdan o‘tgan. Iltimos, tizimga kiring.',
        'invalid_code' => 'Tasdiqlash kodi noto‘g‘ri yoki muddati o‘tgan.',
        'password_reset_success' => 'Parol yangilandi.',
        'register_success' => 'Ro‘yxatdan o‘tildi.',
        'login_invalid' => 'Telefon raqam yoki parol noto‘g‘ri.',
        'login_success' => 'Tizimga kirdingiz.',
        'profile_updated' => 'Profil yangilandi.',
        'avatar_updated' => 'Avatar yangilandi.',
        'avatar_removed' => 'Avatar olib tashlandi.',
        'password_changed' => 'Parol o‘zgartirildi.',
        'phone_change_code_sent' => 'Yangi raqamga tasdiqlash kodi yuborildi.',
        'phone_changed' => 'Telefon raqam o‘zgartirildi.',
        'phone_change_taken' => 'Bu raqam allaqachon ro‘yxatdan o‘tgan. Boshqa raqam kiriting.',
        'phone_change_same' => 'Bu sizning joriy raqamingiz.',
        'account_deleted' => 'Hisob o‘chirildi.',
        'logout_success' => 'Tizimdan chiqdingiz.',
        'device_revoked' => 'Qurilma chiqarildi.',
        'apple_invalid_token' => 'Apple identifikatsiya tokeni yaroqsiz yoki muddati o‘tgan.',
        'apple_login_success' => 'Apple ID orqali tizimga kirdingiz.',
        'google_invalid_token' => 'Google identifikatsiya tokeni yaroqsiz yoki muddati o‘tgan.',
        'google_login_success' => 'Google orqali tizimga kirdingiz.',
        'social_auth_conflict' => 'Bu ijtimoiy tarmoq hisobi boshqa foydalanuvchiga bog‘langan yoki vaqtincha band.',
    ],

    'shop' => [
        'created' => 'Biznes muvaffaqiyatli yaratildi.',
        'deleted' => 'Biznes o‘chirildi.',
    ],

    'recipe' => [
        'duplicate_bread_category' => 'Bu mahsulot turi uchun retsept allaqachon mavjud.',
    ],
    'production' => [
        'items_empty' => 'Kamida bitta mahsulot miqdorini kiriting.',
        'item_has_returns' => 'Bu mahsulotga vozvrat yozilgan — uni partiyadan olib tashlab bo‘lmaydi. Avval vozvratni o‘chiring.',
    ],

    'rating' => [
        'phone_required' => 'Reytingda telefon ko‘rinishi uchun avval profilingizga telefon raqam ulang.',
    ],

    'inventory' => [
        'consumption_locked' => 'Sarf mahsulot chiqimidan kelgan — uni chiqimni tahrirlab o‘zgartiring.',
    ],

    'employees' => [
        'code_sent' => 'Tasdiqlash kodi xodim raqamiga yuborildi.',
        'created' => 'Xodim qo‘shildi.',
        'phone_taken' => 'Bu raqam allaqachon ro‘yxatdan o‘tgan. Boshqa raqam kiriting.',
        'invite_expired' => 'Taklif muddati tugadi. Qaytadan urinib ko‘ring.',
    ],

    'cash' => [
        'auto_entry_readonly' => 'Bu yozuv mahsulot chiqimi yoki vozvratdan avtomatik olingan — uni asosiy sahifadan o‘zgartiring.',
    ],
];
