<?php

function sendOrderEmail($orderId,$email,$books,$subtotalCents,$taxCents,$total) {
    $apiKey = getenv('RESEND_API_KEY');
    $adminEmail = getenv('ADMIN_EMAIL');
    $senderEmail = getenv('EMAIL_FROM');

    if (!$apiKey || !$adminEmail || !$senderEmail) {
        error_log("Missing email configuration.");
        return false;
    }

    $subtotal = number_format($subtotalCents / 100, 2);
    $tax = number_format($taxCents / 100, 2);
    $formattedTotal = number_format($total, 2);

    // Construct email content
    $message = "A new order has been placed!\n\n";
    $message .= "Order ID: $orderId\n";
    $message .= "Customer Email: $email\n\n";
    $message .= "Purchased Books:\n";

    foreach ($books as $book) {
        $name = $book['name'];
        $quantity = $book['quantity'];
        $price = number_format($book['price'], 2);

        $message .= "$name x $quantity (USD $price each)\n";
    }

    $message .= "\nSubtotal: USD $subtotal\n";
    $message .= "Tax: USD $tax\n";
    $message .= "Total: USD $formattedTotal\n";

    // Prepare API request data
    $data = [
        'from' => "Books On The Go! <$senderEmail>",
        'to' => [$adminEmail],
        'subject' => "New Order #$orderId",
        'text' => $message
    ];

    // Initialize cURL
    $curl = curl_init("https://api.resend.com/emails");

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,

        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $apiKey",
            "Content-Type: application/json"
        ],

        CURLOPT_POSTFIELDS => json_encode($data)
    ]);

    // Execute HTTP request
    $response = curl_exec($curl);

    $statusCode = curl_getinfo(
        $curl,
        CURLINFO_HTTP_CODE
    );

    $error = curl_error($curl);

    curl_close($curl);

    if ($response === false ||
        $statusCode < 200 ||
        $statusCode >= 300) {

        error_log("Email API failed. HTTP $statusCode. $error");
        return false;
    }

    return true;
}
