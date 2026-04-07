<?php
namespace App\Service;

class ImageCrawler
{
    public function normalizeImageUrls(array $urls, string $baseUrl): array
    {
        $normalized = [];
        $baseParts = parse_url($baseUrl);
        $baseDomain = $baseParts['scheme'] . '://' . $baseParts['host'];

        foreach ($urls as $url) {
            // фильтруем только изображения по расширению
            if (!preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $url)) {
                continue;
            }

            // абсолютный URL
            if (preg_match('/^https?:\/\//i', $url)) {
                $normalized[] = $url;
            }
            // относительный URL
            elseif (str_starts_with($url, '/')) {
                $normalized[] = $baseDomain . $url;
            }
            // относительный без слэша
            else {
                $normalized[] = rtrim($baseDomain, '/') . '/' . ltrim($url, '/');
            }
        }

        return array_unique($normalized);
    }
}
