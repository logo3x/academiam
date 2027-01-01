<?php

namespace Tests\Unit;

use App\Support\ColombianCalendar;
use App\Support\VideoEmbed;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ColombianCalendarTest extends TestCase
{
    public function test_it_knows_the_2027_holidays(): void
    {
        $holidays = ColombianCalendar::holidays(2027);
        sort($holidays);

        $this->assertSame([
            '2027-01-01', '2027-01-11', '2027-03-22', '2027-03-25', '2027-03-26', '2027-05-01', '2027-05-10',
            '2027-05-31', '2027-06-07', '2027-07-05', '2027-07-20', '2027-08-07', '2027-08-16', '2027-10-18',
            '2027-11-01', '2027-11-15', '2027-12-08', '2027-12-25',
        ], $holidays);
    }

    public function test_business_days_skip_weekends_and_holidays(): void
    {
        $deadline = ColombianCalendar::addBusinessDays(CarbonImmutable::parse('2027-03-19 15:00'), 5);

        $this->assertSame('2027-03-31', $deadline->format('Y-m-d'));
    }

    #[DataProvider('videoLinks')]
    public function test_it_embeds_only_known_video_providers(string $url, ?string $expected): void
    {
        $this->assertSame($expected, VideoEmbed::url($url));
    }

    /** @return array<string, array{string, string|null}> */
    public static function videoLinks(): array
    {
        return [
            'youtube' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0'],
            'youtube corto' => ['https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0'],
            'vimeo privado' => ['https://vimeo.com/123456/abcdef', 'https://player.vimeo.com/video/123456?h=abcdef'],
            'drive' => ['https://drive.google.com/file/d/abc-123/view', 'https://drive.google.com/file/d/abc-123/preview'],
            'otro sitio' => ['https://youtube.com.example.org/watch?v=dQw4w9WgXcQ', null],
        ];
    }
}
