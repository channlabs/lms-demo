<?php

use App\Enums\VideoProvider;
use App\Models\Lesson;

test('youtube and vimeo page urls are converted to embed urls', function (VideoProvider $provider, string $url, ?string $expected) {
    expect(Lesson::embedUrlFor($provider, $url))->toBe($expected);
})->with([
    'youtube watch' => [VideoProvider::Youtube, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    'youtube watch with extra params' => [VideoProvider::Youtube, 'https://youtube.com/watch?list=abc&v=dQw4w9WgXcQ&t=10', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    'youtube short link' => [VideoProvider::Youtube, 'https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    'youtube shorts' => [VideoProvider::Youtube, 'https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    'vimeo' => [VideoProvider::Vimeo, 'https://vimeo.com/76979871', 'https://player.vimeo.com/video/76979871'],
    'other host for youtube' => [VideoProvider::Youtube, 'https://evil.example/watch?v=dQw4w9WgXcQ', null],
    'vimeo url for youtube' => [VideoProvider::Youtube, 'https://vimeo.com/76979871', null],
]);
