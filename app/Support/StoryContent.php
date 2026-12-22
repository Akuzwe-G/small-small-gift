<?php

namespace App\Support;

use DOMDocument;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class StoryContent
{
    public const MAX_BYTES = 2_000_000;

    /** @return array<string, mixed> */
    public function decode(string $json): array
    {
        if (strlen($json) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Invalid story package.');
        }

        $story = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        if (! is_array($story)) {
            throw new InvalidArgumentException('Invalid story package.');
        }
        $memoryCount = is_array($story['memories'] ?? null) ? count($story['memories']) : 0;
        if (! in_array($memoryCount, [16, 17], true)) {
            throw new InvalidArgumentException('Invalid story package.');
        }

        $rules = [
            'version' => ['required', 'integer', 'in:1'],
            'memories' => ['required', 'array', 'size:'.$memoryCount],
            'memories.*.id' => ['required', 'integer', 'distinct', 'between:1,'.$memoryCount],
            'memories.*.title' => ['required', 'string'],
            'memories.*.paragraphs' => ['required', 'array', 'min:1'],
            'memories.*.paragraphs.*' => ['required', 'string'],
            'memories.*.reference' => ['sometimes', 'array:title,label,url'],
            'memories.*.reference.title' => ['required_with:memories.*.reference', 'string', 'max:255'],
            'memories.*.reference.label' => ['required_with:memories.*.reference', 'string', 'max:255'],
            'memories.*.reference.url' => ['required_with:memories.*.reference', 'string', 'max:2048', 'regex:#^https://drive\\.google\\.com/file/d/[A-Za-z0-9_-]+/view(?:\\?[^\\s"<>]*)?$#D'],
            'letter' => ['required', 'array', 'min:1'],
            'letter.*' => ['required', 'string'],
            'copy' => ['required', 'array'],
            'copy.*' => ['required', 'string'],
            'chapter_titles' => ['required', 'array', 'size:3'],
            'chapter_titles.*' => ['required', 'string'],
            'illustrations' => ['required', 'array', 'size:'.$memoryCount],
            'illustrations.*' => ['required', 'string'],
            'lists.metrics' => ['required', 'array', 'size:8'],
            'lists.metrics.*' => ['required', 'integer', 'between:0,100'],
        ];
        foreach (config('gift-content.copy_keys') as $key) {
            $rules['copy.'.$key] = ['required', 'string'];
        }
        foreach (['tasks', 'notes', 'ideas', 'subscriptions', 'product_steps'] as $key) {
            $rules['lists.'.$key] = ['required', 'array', 'min:1'];
            $rules['lists.'.$key.'.*'] = ['required', 'string'];
        }
        foreach (range(1, 3) as $id) {
            $rules['chapter_titles.'.$id] = ['required', 'string'];
        }
        foreach (range(1, $memoryCount) as $id) {
            $rules['illustrations.'.$id] = ['required', 'string'];
        }
        if (Validator::make($story, $rules)->fails()) {
            throw new InvalidArgumentException('Invalid story package.');
        }
        foreach ($story['illustrations'] as $svg) {
            $this->validateIllustration($svg);
        }

        return $story;
    }

    /** @return array<string, mixed> */
    public function load(): array
    {
        try {
            $payload = DB::table('private_stories')->where('id', 1)->value('payload');
            if (! is_string($payload)) {
                throw new RuntimeException('Story not imported.');
            }

            return $this->decode(Crypt::decryptString($payload));
        } catch (Throwable) {
            abort(503, 'This private gift is temporarily unavailable.');
        }
    }

    public function store(string $json, bool $replace = false): void
    {
        $this->decode($json);
        $payload = Crypt::encryptString($json);
        DB::transaction(function () use ($payload, $replace): void {
            if ($replace) {
                DB::table('private_stories')->upsert([
                    ['id' => 1, 'payload' => $payload, 'updated_at' => now()],
                ], ['id'], ['payload', 'updated_at']);
            } else {
                DB::table('private_stories')->insert(['id' => 1, 'payload' => $payload, 'updated_at' => now()]);
            }
        });
    }

    private function validateIllustration(string $svg): void
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument;
            if (str_contains($svg, '<!') || str_contains($svg, '<?') || ! $document->loadXML($svg, LIBXML_NONET) || $document->documentElement?->tagName !== 'svg') {
                throw new InvalidArgumentException('Invalid illustration.');
            }
            $tags = ['svg', 'title', 'defs', 'pattern', 'circle', 'rect', 'path', 'g', 'ellipse', 'text'];
            $attributes = ['viewBox', 'role', 'aria-labelledby', 'class', 'id', 'width', 'height', 'patternUnits', 'cx', 'cy', 'r', 'fill', 'opacity', 'rx', 'ry', 'x', 'y', 'd', 'stroke', 'stroke-width', 'transform', 'stroke-linecap', 'stroke-dasharray', 'text-anchor', 'font-family', 'font-size'];
            foreach ($document->getElementsByTagName('*') as $element) {
                if (! in_array($element->tagName, $tags, true)) {
                    throw new InvalidArgumentException('Invalid illustration.');
                }
                foreach ($element->attributes as $attribute) {
                    if (! in_array($attribute->name, $attributes, true) || preg_match('/[<>\\\\]|(?:javascript|data|https?):/i', $attribute->value)) {
                        throw new InvalidArgumentException('Invalid illustration.');
                    }
                    if (stripos($attribute->value, 'url(') !== false && ! preg_match('/^url\(#[A-Za-z0-9_-]+\)$/D', $attribute->value)) {
                        throw new InvalidArgumentException('Invalid illustration.');
                    }
                }
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
