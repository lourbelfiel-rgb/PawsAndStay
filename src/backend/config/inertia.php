<?php

return [
    // Auth boundaries use server navigation; Back navigation revalidates auth.
    // Do not make page updates depend on browser Web Crypto support.
    'history' => ['encrypt' => false],
];
