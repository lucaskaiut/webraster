<?php

/*
| Links curtos de download do aplicativo. O cliente final recebe um endereço
| da Nuvemax (ex.: https://app.nuvemax.srv.br) e é redirecionado para a loja
| certa conforme o celular, sem ver o link real da loja.
*/

return [
    // Domínio dedicado aos links (a raiz "/" redireciona para a loja).
    // Também precisa constar em API_DOMAIN para o Traefik rotear o tráfego.
    'domain' => env('APP_LINKS_DOMAIN'),

    'android' => env('APP_LINK_ANDROID', 'https://play.google.com/store/apps/details?id=com.noxsolucoes.webrasterapp'),

    'ios' => env('APP_LINK_IOS'),
];
