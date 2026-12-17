<?php

return [
    // Where Canadian students send Interac e-Transfers. Set ETRANSFER_EMAIL in .env.
    'etransfer_email' => env('ETRANSFER_EMAIL'),
    // Optional extra line shown under the instructions, e.g. a security question or answer.
    'etransfer_note' => env('ETRANSFER_NOTE'),
];
