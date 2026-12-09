<?php

namespace App\Jobs;

use App\Models\SystemBot;
use App\Models\User;
use App\Services\TelegramBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Telegram endi ulangan foydalanuvchiga video qo'llanma: videoning o'zi
 * (sendVideo, tagida izoh), bo'lmasa havola bilan matn.
 *
 * "Muvaffaqiyatli ulandi" xabaridan bir necha soniya keyin ketadi, shuning
 * uchun navbatda kechiktirib yuboriladi.
 */
class SendTelegramTutorial implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    /** Birinchi yuborishda ~30 MB fayl yuklanadi. */
    public int $timeout = 180;

    public function __construct(public readonly string $userId) {}

    public function handle(TelegramBotService $telegram): void
    {
        $user = User::query()->find($this->userId);
        if ($user === null || ! $user->telegram_chat_id || $user->isBlocked()) {
            return;
        }

        $token = SystemBot::query()
            ->where('type', 'register')
            ->where('is_active', true)
            ->latest()
            ->value('token');
        if ($token === null) {
            return;
        }

        $link = (string) config('access.tutorial_video_url');
        $chatId = (int) $user->telegram_chat_id;
        $locale = $user->messageLocale();
        $contact = (string) config('access.contact');

        try {
            // Asosiy yo'l: videoning o'zi (havola emas), tagida izoh.
            $caption = __('broadcast.tutorial_video_caption', ['contact' => $contact], $locale);
            if ($this->sendVideo($telegram, $token, $chatId, $caption)) {
                return;
            }

            // Zaxira: video ketmasa — eskicha havola bilan matn.
            $telegram->sendMessage($token, $chatId, __('broadcast.tutorial_video', [
                'link' => $link,
                'contact' => $contact,
            ], $locale));
        } catch (\Throwable $e) {
            Log::warning('[tutorial] Telegram qo\'llanma yuborilmadi', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Birinchi marta fayl serverdan Telegram'ga yuklanadi; qaytgan file_id
     * keshda saqlanadi va keyingilarga qayta yuklamasdan shu bilan ketadi.
     * file_id bot tokeniga bog'liq — kalitda token va fayl (yo'li, hajmi) bor,
     * fayl almashtirilsa avtomatik qayta yuklanadi.
     */
    private function sendVideo(TelegramBotService $telegram, string $token, int $chatId, string $caption): bool
    {
        $path = (string) config('access.tutorial_video_path');
        if ($path === '' || ! is_file($path)) {
            Log::warning('[tutorial] video fayl topilmadi', ['path' => $path]);

            return false;
        }

        $meta = array_filter([
            'width' => (int) config('access.tutorial_video_width'),
            'height' => (int) config('access.tutorial_video_height'),
            'duration' => (int) config('access.tutorial_video_duration'),
        ]);

        $key = 'tutorial_video_file_id:'.sha1($token.'|'.$path.'|'.filesize($path).'|'.filemtime($path));
        $fileId = Cache::get($key);

        if (is_string($fileId) && $fileId !== '') {
            if ($telegram->sendVideo($token, $chatId, $fileId, $caption, $meta) !== null) {
                return true;
            }
            Cache::forget($key); // file_id eskirgan bo'lsa — qayta yuklaymiz
        }

        $newId = $telegram->sendVideo($token, $chatId, $path, $caption, $meta);
        if ($newId === null) {
            return false;
        }
        Cache::forever($key, $newId);

        return true;
    }
}
