<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class AjaxController extends AbstractController
{
    /**
     * @Route("/ajax_request1", name="app_ajax_route1", methods={"POST"})
     */


    #[Route('/ajax_request1', name: 'app_ajax_route1')]
    public function ajaxAction(Request $request): JsonResponse
    {
        // Check if it's an AJAX request (optional, but good practice)
        if (!$request->isXmlHttpRequest()) {
            return new JsonResponse(['status' => 'Error', 'message' => 'Not an AJAX request'], 400);
        }

        // Get the data sent from the client
        // $someVar = $request->request->get('url_of_site');
        
        $datafromuser = $request->request->all(); // buni otdelniy kontrollerga yuborishim kerak !

        // Process the data (e.g., interact with the database)
        // ... some logic here ...

        $url_of_site = $datafromuser['url_of_site'];
        
        $client = HttpClient::create();
        
        $result = $client->request('GET',$url_of_site);
        
        $parsed_html = $result->getContent();

        $crawler = new Crawler($parsed_html);

        $imageSrcs = [];
        $crawler->filter('img')->each(function (Crawler $node, $i) use (&$imageSrcs) {
            $src = $node->attr('src');
            if ($src) {
                $imageSrcs[] = $src;
            }
        });


        // to check i made to string result of parsing.
        $var = $imageSrcs;

        // Prepare the response data
        $arrData = ['output' => $var, 'status' => 'Success'];

        // Return a JSON response
        return new JsonResponse($arrData);
    }
}
