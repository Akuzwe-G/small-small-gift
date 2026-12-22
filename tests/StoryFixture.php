<?php

namespace Tests;

class StoryFixture
{
    /** @return array<string, mixed> */
    public static function data(): array
    {
        return [
            'version' => 1,
            'memories' => array_map(fn ($id) => ['id' => $id, 'title' => 'Private fixture memory '.$id, 'paragraphs' => ['Confidential fixture paragraph '.$id]], range(1, 16)),
            'letter' => ['Confidential fixture letter.'],
            'copy' => array_fill_keys(config('gift-content.copy_keys'), 'Private fixture copy'),
            'chapter_titles' => [1 => 'Fixture lessons', 2 => 'Fixture memories', 3 => 'Fixture growth'],
            'illustrations' => array_fill_keys(range(1, 16), '<svg viewBox="0 0 10 10" role="img"><title>__GIFT_SCENE_CAPTION__</title><circle cx="5" cy="5" r="4" fill="#183d35"/></svg>'),
            'lists' => [
                'metrics' => array_fill_keys(array_map(fn ($id) => 'Fixture metric '.$id, range(1, 8)), 100),
                'tasks' => ['Fixture task'], 'notes' => ['Fixture note'], 'ideas' => ['Fixture idea'],
                'subscriptions' => ['Fixture subscription'], 'product_steps' => ['Fixture step'],
            ],
        ];
    }

    public static function json(): string
    {
        return json_encode(self::data(), JSON_THROW_ON_ERROR);
    }
}
