<?php

namespace App\Domain\Magazine;

use App\Domain\Homepage\HomepageCanonicalUrl;
use InvalidArgumentException;

/** Metadata only for an already resolved, publicly readable edition. */
final class MagazineArchiveMetadata
{
    /**
     * @return array{canonical: ?string, robots: string, siteName: string, title: string, description: string, ogTitle: string, ogDescription: string, ogImage: ?string, twitterTitle: string, twitterDescription: string, twitterImage: ?string, jsonLd: null, archiveJsonLd: ?string}
     */
    public static function resolve(mixed $data, mixed $requestedKey, mixed $configuredUrl, mixed $siteName, mixed $appName, bool $indexSite): array
    {
        $site = self::text($siteName) ?? self::text($appName) ?? 'Website';
        $base = HomepageCanonicalUrl::fromConfiguredUrl($configuredUrl);
        $data = is_array($data) ? $data : [];
        $edition = $data['edition'] ?? null;
        $period = is_string($requestedKey) ? self::period($requestedKey) : null;
        $title = is_array($edition) ? self::text($edition['title'] ?? null) : null;
        $canonical = null;
        $image = null;
        $graph = null;
        $robots = 'noindex, nofollow';
        if ($period !== null && is_array($edition) && $title !== null
            && ($edition['edition_key'] ?? null) === $period->key
            && ($edition['edition_type'] ?? null) === $period->type->value
            && ($edition['period_start'] ?? null) === $period->start->format('Y-m-d')
            && ($edition['period_end'] ?? null) === $period->endDate()
            && is_array($data['articles'] ?? null) && $data['articles'] !== []) {
            $label = $period->type === MagazineEditionType::Weekly ? 'সাপ্তাহিক ম্যাগাজিন' : 'মাসিক ম্যাগাজিন';
            $description = self::text($data['description'] ?? null) ?? $label.' — '.$period->start->format('Y-m-d').' – '.$period->endDate();
            $title = $title.' | '.$site;
            if ($base !== null) {
                $canonical = $base.'/magazine/editions/'.$period->key;
                $robots = $indexSite ? 'index, follow' : 'noindex, nofollow';
                $cover = $data['cover_url'] ?? null;
                if (is_string($cover) && strlen($cover) <= 264 && preg_match('#\A/storage/magazine-covers/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)\z#i', $cover) === 1) {
                    $image = $base.$cover;
                }
                $node = ['@context' => 'https://schema.org', '@type' => 'CollectionPage', '@id' => $canonical.'#webpage', 'url' => $canonical, 'name' => $title, 'description' => $description, 'isPartOf' => ['@id' => $base.'#website']];
                if ($image !== null) {
                    $node['image'] = $image;
                }
                $graph = json_encode($node, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            }
        } else {
            $title = 'সংস্করণটি পাওয়া যাচ্ছে না | '.$site;
            $description = 'নির্বাচিত সংস্করণটি বর্তমানে প্রকাশিত ও পাঠযোগ্য নয়।';
        }

        return [
            'canonical' => $canonical,
            'robots' => $robots,
            'siteName' => $site,
            'title' => $title,
            'description' => $description,
            'ogTitle' => $title,
            'ogDescription' => $description,
            'ogImage' => $image,
            'twitterTitle' => $title,
            'twitterDescription' => $description,
            'twitterImage' => $image,
            'jsonLd' => null,
            'archiveJsonLd' => $graph,
        ];
    }

    private static function period(string $key): ?MagazineEditionPeriod
    {
        try {
            if (preg_match('/\Aweekly-([0-9]{4})-w([0-9]{2})\z/', $key, $matches) === 1) {
                return MagazineEditionPeriod::weekly((int) $matches[1], (int) $matches[2]);
            }
            if (preg_match('/\Amonthly-([0-9]{4})-([0-9]{2})\z/', $key, $matches) === 1) {
                return MagazineEditionPeriod::monthly((int) $matches[1], (int) $matches[2]);
            }
        } catch (InvalidArgumentException) {
            return null;
        }

        return null;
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
}
