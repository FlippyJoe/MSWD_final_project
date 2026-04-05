<?php
require 'com/icemalta/kahuna/util/ApiUtil.php';
require 'com/icemalta/kahuna/model/Product.php';
require 'com/icemalta/kahuna/model/User.php';
require 'com/icemalta/kahuna/model/AccessToken.php';
require 'com/icemalta/kahuna/model/Registrations.php';

use com\icemalta\kahuna\model\AccessToken;
use com\icemalta\kahuna\util\ApiUtil;
use com\icemalta\kahuna\model\Product;
use com\icemalta\kahuna\model\User;
use com\icemalta\kahuna\model\DBConnect;
use com\icemalta\kahuna\model\Registration;

cors();

$endPoints = [];
$requestData = [];
header("Content-Type: application/json; charset=UTF-8");

/* BASE URI */
$BASE_URI = '/kahuna/api/';

function sendResponse(mixed $data = null, int $code = 200, mixed $error = null): void
{
    if (!is_null($data)) {
        $response['data'] = $data;
    }
    if (!is_null($error)) {
        $response['error'] = $error;
    }
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    http_response_code($code);
}

function checkToken(array $requestData):bool{
    if(!isset($requestData['user']) || !isset($requestData['token'])){
        return false;
    } 
    $token = new AccessToken((int)$requestData['user'], $requestData['token']);
    return AccessToken::verify($token);
}

/* Get Request Data */
$requestMethod = $_SERVER['REQUEST_METHOD'];
switch ($requestMethod) {
    case 'GET':
        $requestData = $_GET;
        break;
    case 'POST':
        $requestData = $_POST;
        break;
    case 'PATCH':
        parse_str(file_get_contents('php://input'), $requestData);
        ApiUtil::parse_raw_http_request($requestData);
        $requestData = is_array($requestData) ? $requestData : [];
        break;
    case 'DELETE':
        break;
    default:
        sendResponse(null, 405, 'Method not allowed.');
}

/* Extract EndPoint */
$parsedURI = parse_url($_SERVER["REQUEST_URI"]);
$path = explode('/', str_replace($BASE_URI, "", $parsedURI["path"]));
$endPoint = $path[0];

$requestData['dataId'] = isset($path[1]) ? $path[1] : null;
if (empty($endPoint)) {
    $endPoint = "/";
}



/* Extract Token */
if (isset($_SERVER["HTTP_X_API_USER"])) { // It was HTTP_X_API_KEY
    $requestData["user"] = $_SERVER["HTTP_X_API_USER"];
}
if (isset($_SERVER["HTTP_X_API_KEY"])) {
    $requestData["token"] = $_SERVER["HTTP_X_API_KEY"];
}

/* EndPoint Handlers */
$endpoints["/"] = function (string $requestMethod, array $requestData): void {
    sendResponse('Welcome to Kahuna API!');
};

$endpoints["404"] = function (string $requestMethod, array $requestData): void {
    sendResponse(null, 404, "Endpoint " . $requestData["endPoint"] . " not found.");
};

// Product handler /product ----------------------------------------------------------------------------------------------------------
// This will handle /product
$endpoints["product"] = function (string $requestMethod, array $requestData): void {
    if($requestMethod === 'GET'){
        // provide data to user
        $products = Product::load();
        sendResponse($products);
    } elseif ($requestMethod === 'POST'){
        /*
         Requirements to add a product are:
         - accessLevel: admin
         - logged in: true
         */

         if(!checkToken($requestData)){
            sendResponse(null, 403, 'Missing, invalid or expired token');
            return;
         }

        // Check if user is admin
        $user = User::loadUser((int)$requestData['user']); // As in class constructor the id is strictly string I apply a type cast here -> accepting only int file type
        if(!$user || $user->getAccessLevel() !== 'admin'){
            sendResponse(null, 403, 'Admin access required');
            return;
        }
        // If all met (logged in and admin)
       $serial = $requestData['serial'] ?? null;
        $name = $requestData['name'] ?? null;
        $warrantyLength = $requestData['warrantyLength'] ?? null; // ?? null creates a falsy value, which triggers the next line in the event of missing data

        if(!$serial || !$name || !$warrantyLength){
            sendResponse(null, 400, 'Serial, name and warranty length are required');
            return;
        }
        
        $product = new Product($serial, $name, $warrantyLength);
        $product = Product::save($product);
        sendResponse($product, 201);
    } else {
        sendResponse(null, 405, 'Method not allowed');
    }
};
// Handle user -------------------------------------------------------------------------------------------------------------------------
// Sign up a user
$endpoints['signup'] = function(string $requestMethod, array $requestData)
{
        if($requestMethod === 'POST'){
            // Register a new user
            $email = $requestData['email'] ?? null;
            $password = $requestData['password'] ?? null;// ?? null coalesce, same purpose as for adding products by admin
            $accessLevel = !empty($requestData['accessLevel']) ? $requestData['accessLevel'] : "client"; 

            if(!$email || !$password){
                sendResponse(null, 400, 'Email and password are required');
                return;
            }

            $user = new User(email: $email, password: $password, accessLevel: $accessLevel);
            $user = User::save($user);
            sendResponse($user, 201);
        } elseif ($requestMethod === 'PATCH'){
            // Edit an existing user
            sendResponse(null, 501, 'Updating a user was not a requirement for this project');
        } elseif ($requestMethod === 'DELETE'){
            // Delete user
             sendResponse(null, 501, 'Delete a user was not a requirement for this project');
        } else {
            sendResponse(null, 405, 'Method not allowed');
        }
};
// Log in a user -> requires registration
$endpoints['login'] = function (string $requestMethod, array $requestData){
    if($requestMethod === 'POST'){
        $email = $requestData['email'];
        $password = $requestData['password'];


        // Check if there was input -> if not, deny
        if(!$email || !$password){
            sendResponse(null, 400, 'Email and password required');
            return;
        }

        // Create a User object first, then pass it to authenticate
        $user = new User($email, $password);
        $user = User::authenticate($user);
        if($user){
            // Login ok
            $token = new AccessToken($user->getId());
            $token = AccessToken::save($token);
            sendResponse(data: ['user' => $user->getId(), 'token' => $token->getToken()]);

        }
        else
        // Login failed    
        {
            sendResponse(null, 401, 'Invalid credentials');
            return;
        }

    } else {
        sendResponse(null, 405, 'Method not allowed');
    }
};
// Log out an existing, logged in user
$endpoints['logout'] = function (string $requestMethod, array $requestData){
    if($requestMethod === 'POST'){
     if(checkToken($requestData)){
        $userId = $requestData['user'];
        $token = new AccessToken($userId);
        $token = AccessToken::delete($token);
        sendResponse('We are sorry to see you go');
     } else {
        sendResponse(null, 403, 'Missing, invalid or expired token');
     }
       

} else {
    sendResponse(null, 405, 'Method not allowed');
}};

// Register a product to start the warranty

$endpoints['registration'] = function (string $requestMethod, array $requestData) 
{
    if(!checkToken($requestData)){
        sendResponse(null, 403, 'Missing, invalid or expired token');
        return;
    }

    $userId = (int)$requestData['user']; // Type casting to ensure that id is in int format

    if($requestMethod === 'POST'){
        $serial = $requestData['serial'] ?? null; // ?? The same null coalesce logic as for adding new product by admin and sign up user -> missing serial number -> warns the user

        if(!$serial){
            sendResponse(null, 400, 'Serial is required');
            return;
        }

        $product = Product::loadBySerial($serial);
        if(!$product){
            sendResponse(null, 404, 'Product not found');
            return;
        }

        $registration = new Registration($userId, $product->getId(), $serial);
        $registration = Registration::save($registration);
        sendResponse($registration, 200);
    } elseif ($requestMethod === 'GET'){
        $serial = $requestData['dataId'] ?? null;
            if($serial){
                $registration = Registration::getBySerial($serial);
                if(!$registration){
                    sendResponse(null, 404, 'Registration not found');
                    return;
                }
                sendResponse($registration);
            } else {
                $registrations = Registration::getByUser($userId);
                sendResponse($registrations);
            }
        }
    
    
    else {
        sendResponse(null, 405, 'Method not allowed');
    }
};


/*------------------------------------------------------------------------------------------------------------------------------- */
function cors()
{
    // Allow from any origin
    if (isset($_SERVER['HTTP_ORIGIN'])) {
        // Decide if the origin in $_SERVER['HTTP_ORIGIN'] is one
        // you want to allow, and if so:
        header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');    // cache for 1 day
    }

    // Access-Control headers are received during OPTIONS requests
    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

        if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD']))
            // may also be using PUT, PATCH, HEAD etc
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PATCH, DELETE");

        if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']))
            header("Access-Control-Allow-Headers: {$_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']}");

        exit(0);
    }
}

try {
    if (isset($endpoints[$endPoint])) {
        $endpoints[$endPoint]($requestMethod, $requestData);
    } else {
        $endpoints["404"]($requestMethod, array("endPoint" => $endPoint));
    }
} catch (Exception $e) {
    sendResponse(null, 500, $e->getMessage());
} catch (Error $e) {
    sendResponse(null, 500, $e->getMessage());
}




