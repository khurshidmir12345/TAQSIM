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
use Illuminate\Support\Facades\Log;

/**
 * Telegram endi ulangan foydalanuvchiga video qo'llanma: kanal postidagi
 * videoning o'zi (copyMessage), bo'lmasa havola bilan matn.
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
            // Asosiy yo'l: kanal postidagi videoni o'zini (havola emas) yuborish.
            $post = self::parsePostLink($link);
            if ($post !== null) {
                $caption = __('broadcast.tutorial_video_caption', ['contact' => $contact], $locale);
                if ($telegram->copyMessage($token, $chatId, $post[0], $post[1], $caption)) {
                    return;
                }
            }

            // Zaxira: video nusxalanmasa — eskicha havola bilan matn.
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
     * `https://t.me/kanal/29` → ['@kanal', 29]. Ochiq kanal posti bo'lmasa null.
     *
     * @return array{0: string, 1: int}|null
     */
    public static function parsePostLink(string $link): ?array
    {
        if (preg_match('~^https?://t\.me/([A-Za-z][A-Za-z0-9_]{3,})/(\d+)/?$~', trim($link), $m) !== 1) {
            return null;
        }

        return ['@' . $m[1], (int) $m[2]];
    }
}
