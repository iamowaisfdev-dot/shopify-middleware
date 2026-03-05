<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$SHOP = "multistep-form.myshopify.com";
$TOKEN = getenv("SHOPIFY_TOKEN");

$input = json_decode(file_get_contents("php://input"), true);

if(!$input){
    echo json_encode(["error"=>"No data received"]);
    exit;
}

$state = $input["state"];

$delivery = $state["Delivery Option"];

$basePrice = 339;

if(strpos($delivery,"319") !== false){
    $basePrice = 319;
}

if(strpos($delivery,"329") !== false){
    $basePrice = 329;
}

$total = $basePrice;

if($state["Diploma Cover"] != "None"){
    $total += 35;
}

if($state["Emblem Upgrade"] != "No Upgrade"){
    $total += 50;
}

if($state["Proofing Selection"] != "No Proof"){
    $total += 20;
}

$payload = [
 "draft_order" => [
  "line_items" => [
   [
    "title" => "Custom Diploma",
    "quantity" => 1,
    "price" => $total
   ]
  ],
  "note_attributes" => [
   [
    "name" => "Student Name",
    "value" => $state["Student Name"]
   ],
   [
    "name" => "School Name",
    "value" => $state["School Name"]
   ],
   [
    "name" => "Degree",
    "value" => $state["Degree Selection"]
   ],
   [
    "name" => "Major",
    "value" => $state["Major/Field"]
   ],
   [
    "name" => "Delivery",
    "value" => $state["Delivery Option"]
   ],
   [
    "name" => "Diploma Cover",
    "value" => $state["Diploma Cover"]
   ],
   [
    "name" => "Emblem Upgrade",
    "value" => $state["Emblem Upgrade"]
   ],
   [
    "name" => "Proofing",
    "value" => $state["Proofing Selection"]
   ]
  ]
 ]
];

$url = "https://$SHOP/admin/api/2024-10/draft_orders.json";

$ch = curl_init($url);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);

curl_setopt($ch, CURLOPT_HTTPHEADER, [
 "X-Shopify-Access-Token: $TOKEN",
 "Content-Type: application/json"
]);

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

$response = curl_exec($ch);

curl_close($ch);

$data = json_decode($response, true);

if(isset($data['draft_order']['invoice_url'])){

    echo json_encode([
        "success" => true,
        "checkout_url" => $data['draft_order']['invoice_url']
    ]);

}else{

    echo json_encode([
        "success" => false,
        "error" => $response
    ]);

}