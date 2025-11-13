<?php
header("Content-Type: application/json");

$VERIFY_TOKEN = "Nactivi2025"; 
$PAGE_ACCESS_TOKEN = "EAARRlvmJ1MMBP8tnkpw0CgjZAgfGq9H2ekxQl8yClhzcMHNNWvgdwlBL3zNZAg8bzs3NBmQ9VDNronmCAQwG3zApXM7u0WtEzIgigyBkRUgg3MCQKL8oYyqKmPf5Ff1Rq23Qc5njfpc2X2hIhZC2ZCLawvlxeaJVBfeKe2y0H9jjMxZAj89ZCpL8H2ebE1MzRwkMhz5qAaowZDZD"; 
$OPENAI_API_KEY = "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";

// ✅ Webhook verification
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['hub_verify_token'])) {
    if ($_GET['hub_verify_token'] === $VERIFY_TOKEN) {
        echo $_GET['hub_challenge'];
        exit;
    } else {
        http_response_code(403);
        echo "Verification *token mismatch";
        exit;
    }
}

// ✅ Handle Messenger events=
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!empty($input['entry'][0]['messaging'][0]['message']['text'])) {
        $senderId = $input['entry'][0]['messaging'][0]['sender']['id'];
        $userText = $input['entry'][0]['messaging'][0]['message']['text'];

        // 🔹 Send to OpenAI
        $ch = curl_init("https://api.openai.com/v1/chat/completions");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "Authorization: Bearer $OPENAI_API_KEY"
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            "model" => "gpt-4o-mini",
            "messages" => [
                ["role" => "user", "content" => $userText]
            ]
        ]));
        $result = curl_exec($ch);
        curl_close($ch);

        $aiResponse = json_decode($result, true);
        $reply = $aiResponse['choices'][0]['message']['content'] 
                 ?? $aiResponse['choices'][0]['delta']['content'] 
                 ?? "لم أفهم، حاول إعادة الصياغة.";

        // 🔹 Send reply to Facebook
        $url = "https://graph.facebook.com/v19.0/me/messages?access_token=$PAGE_ACCESS_TOKEN";
        $data = [
            "recipient" => ["id" => $senderId],
            "message" => ["text" => $reply]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        $fbResult = curl_exec($ch);
        if (curl_errno($ch)) {
            error_log('Facebook Send API error: ' . curl_error($ch));
        }
        curl_close($ch);
    }

    echo "EVENT_RECEIVED";
    exit;
}