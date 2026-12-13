<?php

namespace App\Domain\Homepage;

/** Site-level metadata for the public root, independent of the selected layout. */
final class HomepageMetadata
{
    /**
     * @param  array<string, mixed>  $settings
     * @return array{siteName: string, title: string, description: string, ogTitle: string, ogDescription: string, ogImage: ?string, twitterTitle: string, twitterDescription: string, twitterImage: ?string, jsonLd: ?string}
     */
    public static function resolve(array $settings, mixed $appName, ?string $canonical, bool $defaultImageAvailable): array
    {
        $siteName = self::text($settings['site_name'] ?? null) ?? self::text($appName) ?? self::text($settings['meta_title'] ?? null) ?? 'Website';
        $title = self::text($settings['meta_title'] ?? null) ?? $siteName;
        $description = self::text($settings['meta_description'] ?? null) ?? '';
        $ogImage = self::image($settings['og_image'] ?? null, $canonical);
        if ($ogImage === null && $defaultImageAvailable && $canonical !== null) {
            $ogImage = $canonical.'/images/default-og.jpg';
        }

        $graph = null;
        if ($canonical !== null) {
            $website = ['@type' => 'WebSite', '@id' => $canonical.'#website', 'url' => $canonical, 'name' => $siteName];
            $page = ['@type' => 'WebPage', '@id' => $canonical.'#webpage', 'url' => $canonical, 'name' => $title, 'isPartOf' => ['@id' => $canonical.'#website']];
            if ($description !== '') {
                $website['description'] = $description;
                $page['description'] = $description;
            }
            $graph = json_encode(['@context' => 'https://schema.org', '@graph' => [$website, $page]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }

        return [
            'siteName' => $siteName,
            'title' => $title,
            'description' => $description,
            'ogTitle' => self::text($settings['og_title'] ?? null) ?? $title,
            'ogDescription' => self::text($settings['og_description'] ?? null) ?? $description,
            'ogImage' => $ogImage,
            'twitterTitle' => self::text($settings['twitter_title'] ?? null) ?? $title,
            'twitterDescription' => self::text($settings['twitter_description'] ?? null) ?? $description,
            'twitterImage' => self::image($settings['twitter_image'] ?? null, $canonical) ?? $ogImage,
            'jsonLd' => $graph,
        ];
    }

    private static function text(mixed $value): ?string
    {
        if (! is_string($value) || strlen($value) > 4096 || preg_match('//u', $value) !== 1 || preg_match('/[<>\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', $value) !== 0) {
            return null;
        }
        $text = preg_replace('/\s+/u', ' ', $value);
        $text = $text === null ? '' : trim($text);

        return $text === '' ? null : $text;
    }

    private static function image(mixed $path, ?string $canonical): ?string
    {
        if ($canonical === null || ! is_string($path) || strlen($path) > 255 || preg_match('#\A(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)\z#i', $path) !== 1) {
            return null;
        }

        return $canonical.'/storage/'.$path;
    }
}
