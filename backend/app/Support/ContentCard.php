<?php

namespace App\Support;

use App\Enums\ContentArea;
use App\Models\ContentItem;

/**
 * How a published religious item appears as a card in a list (the mobile content list; the same rules as the web
 * content page): which filter tab it belongs to, and the collection named on it.
 */
class ContentCard
{
    /** Arabic book names in a HadeethEnc reference list, and how a card names them. */
    private const BOOKS = [
        'صحيح البخاري' => 'Sahih al-Bukhari',
        'صحيح مسلم' => 'Sahih Muslim',
        'سنن أبي داود' => 'Sunan Abi Dawud',
        'جامع الترمذي' => "Jami' at-Tirmidhi",
        'سنن الترمذي' => "Jami' at-Tirmidhi",
        'سنن النسائي' => "Sunan an-Nasa'i",
        'سنن ابن ماجه' => 'Sunan Ibn Majah',
        'مسند أحمد' => 'Musnad Ahmad',
        'موطأ مالك' => 'Muwatta Malik',
    ];

    /** The filter tab an area belongs to: hadith, Quran, dua, or a reminder (all other topics). */
    public static function group(ContentArea $area): string
    {
        return match ($area) {
            ContentArea::Hadith => 'hadith',
            ContentArea::Translation, ContentArea::Tafsir, ContentArea::Recitation, ContentArea::Tajweed, ContentArea::Hifz => 'quran',
            ContentArea::DuaAdhkar => 'dua',
            default => 'reminder',
        };
    }

    /**
     * For a HadeethEnc hadith, the first well-known book in its Arabic reference list (e.g. Sahih al-Bukhari); otherwise
     * the short name of the approved source ("HadeethEnc – Encyclopedia of ..." gives "HadeethEnc").
     */
    public static function collection(ContentItem $item): ?string
    {
        foreach (preg_split('/\R/u', (string) ($item->body['reference_detail'] ?? '')) as $line) {
            foreach (self::BOOKS as $arabic => $english) {
                if (str_starts_with(trim($line), $arabic)) {
                    return $english;
                }
            }
        }

        return $item->source ? trim(explode(' – ', $item->source->name)[0]) : null;
    }
}
