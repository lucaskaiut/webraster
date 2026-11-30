<?php

/*
| Link padrão do aplicativo na Play Store. Cada empresa pode ter o próprio
| (tenants.app_android_url); o link curto {domínio da empresa}/aplicativo
| é redirecionado para ele pelo painel web (Vercel).
*/

return [
    'android' => env('APP_LINK_ANDROID', 'https://play.google.com/store/apps/details?id=com.noxsolucoes.webrasterapp'),
];
