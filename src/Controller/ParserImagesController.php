<?php

// src/Controller/ParserImagesController.php
namespace App\Controller;

use App\Component\CreateClientHttp;
use App\Component\GetListUrlCrawler;
use App\Entity\ParsedImage;
use App\Service\ImageCrawler;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use JsonException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ParserImagesController extends AbstractController
{

    public function __construct(
        private EntityManagerInterface $em,
        private HttpClientInterface $client,
    )
    {
    }


    /**
     * @Route("/ajax_request", name="app_ajax_route", methods={"POST"})
    */


    #[Route('/ajax_request', name: 'app_ajax_route', methods: ['POST'])]

    public function index(Request $request,ImageCrawler $new_crawler):JsonResponse
    {

        $pageUrl = $request->request->get('url_of_site');
        $minSizeMb = (float) $request->request->get('size_of_img', 0);
        $overlayText = (string) $request->request->get('text_from_user', '');

        $result = $this->client->request('GET', $pageUrl);
        $parsed_html = $result->getContent();
        
        $crawler = new Crawler ($parsed_html);

        $imageUrls = [];
        $crawler->filter('img')->each(function (Crawler $node, $i) use (&$imageUrls) {
            $src = $node->attr('src');
            if ($src) {
                $imageUrls[] = $src;
            }
        });

       
        $imageUrls = $new_crawler->normalizeImageUrls($imageUrls, $pageUrl);

                        
        $uploadsDir = $this->getParameter('uploads_dir');
        $saved = [];
        
        foreach ($imageUrls as $imgUrl) {
            
            // 3) Стримим в файл по частям
            $uniqueName = 'img_' . uniqid() . '.tmp';
            $tmpPath = $uploadsDir . '/tmp_' . $uniqueName;
            //dd($imgUrl);
            try {
                $response = $this->client->request('GET', $imgUrl, [
                    'max_redirects' => 5,
                    'timeout' => 20,
                    'buffer' => false,
                ]);

                if ($response->getStatusCode() !== 200) {
                    continue;
                }
                
                $stream = $this->client->stream($response);
                
                $handle = fopen($tmpPath, 'w');
                foreach ($stream as $chunk) {
                    if ($chunk->isTimeout()) {
                        break;
                    }
                    fwrite($handle, $chunk->getContent());
                }
                fclose($handle);

                // 4) Проверяем реальный размер и MIME
                $realSize = filesize($tmpPath);
                $realSizeMb = $realSize / 1024 / 1024;  // Converting to MB
                if ($realSizeMb < $minSizeMb) {
                    @unlink($tmpPath);
                    continue;
                }

             
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($tmpPath);
    
                if (!str_starts_with($mime, 'image/')) {
                    if (!unlink($tmpPath)){
                        throw new Exception ("Не удалось удалить файл: " . $tmpPath);
                    }
                    continue;
                } 

                // 5) Обработка изображения: resize height -> 200, crop width -> 200, наложение текста
                // Здесь используй Imagine или GD. Пример с GD (упрощённо):
                $finalName = 'img_' . uniqid() . '.jpg';
                $finalPath = $uploadsDir . '/' . $finalName;

                // Простейшая обработка через GD (псевдокод, нужно доработать)
                $src = imagecreatefromstring(file_get_contents($tmpPath));
                if (!$src) {
                    // Если мы здесь, значит GD не смог собрать картинку
                    unlink($tmpPath); // Удаляем плохой файл
                    throw new Exception("Файл по пути $tmpPath не является валидным изображением.");
                }

                $srcW = imagesx($src);
                $srcH = imagesy($src);

                // масштабируем по высоте до 200
                $newH = 200;
                $scale = $newH / $srcH;
                $newW = (int)($srcW * $scale);
                $resized = imagecreatetruecolor($newW, $newH);
                imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);

                // обрезаем по ширине до 200 (центрируем)
                $cropX = max(0, (int)(($newW - 200) / 2));
                $finalImg = imagecreatetruecolor(200, 200);
                imagecopy($finalImg, $resized, 0, 0, $cropX, 0, 200, 200);

                // наложение текста (пример)
                $textColor = imagecolorallocate($finalImg, 255, 0, 0);
                $fontSize = 10;
                imagestring($finalImg, $fontSize, 5, 5, $overlayText, $textColor);
                
                // сохраняем финальный файл
                imagejpeg($finalImg, $finalPath, 85);

                // чистим временные ресурсы
                unset($src);
                unset($resized);
                unset($finalImg);
                @unlink($tmpPath);

                // 6) Сохраняем в БД
                $parsed = new ParsedImage();
                $parsed->setName($finalName);
                $parsed->setPathOfImage('/uploads/' . $finalName);
                $this->em->persist($parsed);
                $this->em->flush();
                

                $saved[] = $parsed->getPathOfImage();

            } catch (\Throwable $e) {
                dump("Ошибка для файла $tmpPath: " . $e->getMessage());
                @unlink($tmpPath);
                // логирование ошибки
                continue;
            }
        }
        return $this->json([
            'images' => $saved,
        ]);
    }
}