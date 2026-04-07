<?php

namespace App\Component;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class CreateClientHttp {

    public function __construct(private HttpClientInterface $client)
    {
    }
    
    // maybe in future client can send array with size of img , or somethings like that
    public function getSiteContent(array $dataFromUser): string
    {
        
        // $url_of_site = $datafromuser['url_of_site'];

        $result = $this->client->request('GET',$dataFromUser['url_of_site']);

        $parsed_html = $result->getContent();
        // $content = '{"id":521583, "name":"symfony-docs", ...}'

        return $parsed_html;
    }

}