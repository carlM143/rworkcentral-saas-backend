<?php

return [

    // Shown on the HRIS Billing page and in the 402 (subscription ended) response.
    // A literal "\n" in the env value becomes a new line.
    'payment_instructions' => str_replace(
        '\n',
        "\n",
        (string) (env('BILLING_PAYMENT_INSTRUCTIONS') ?: 'Pay by GCash or bank transfer, then send the receipt to RWorkCentral. We will record it and extend your access.')
    ),

];
