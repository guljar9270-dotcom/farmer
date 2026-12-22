<?php
// print_api.php - Final Build v6 (Full Data + Multi-Bot)

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

require_once __DIR__ . '/PdfController.php';

// === Helper Functions ===
function px2mm($px) { return $px * 0.264583333; }

function makeAddress($parts, $pincodeKey = null, $data = []) {
    $filtered = array_filter($parts, function($v) { return !empty($v); });
    $address = implode(', ', $filtered);
    if ($pincodeKey && !empty($data[$pincodeKey])) {
        $address .= ' - ' . $data[$pincodeKey];
    }
    return $address;
}

function outputError($message) {
    echo json_encode(["status" => "error", "message" => $message], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit();
}

// === 1. Validate Inputs ===
$rawUid   = $_GET['uid'] ?? $_GET['uid_number'] ?? null;
$rawState = $_GET['state'] ?? $_GET['state_code'] ?? null;

if ($rawUid === null || $rawState === null) {
    outputError("Missing uid or state parameters");
}

$uidno = preg_replace('/[^0-9]+/', '', (string)$rawUid);
$stateCode = strtoupper(trim((string)$rawState));

if (strlen($uidno) !== 12 || empty($stateCode)) {
    outputError("Invalid input parameters provided");
}

$isDetailsMode = (isset($_GET['detils']) && $_GET['detils'] == '1')
              || (isset($_GET['details']) && $_GET['details'] == '1');

if ($isDetailsMode && function_exists('fetchFarmerDetailsFromWrapper')) {
    $detailsData = fetchFarmerDetailsFromWrapper($uidno, $stateCode);
    echo json_encode($detailsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit();
}

// Extra form data (Optional for PDF)
$castename = $_GET['caste'] ?? '';
$areatype = $_GET['area'] ?? '';
$landkhata = $_GET['khata'] ?? '';
$landkhasra = $_GET['khasra'] ?? '';
$landarea = $_GET['landarea'] ?? '';

// === 2. State Code Mapping ===
$stateConfigs = [
    "AP" => ["https://apfr.agristack.gov.in/farmer-registry-api-ap", "https://apfr.agristack.gov.in", "andhrapradesh.png", "te"],
    "AR" => ["https://ardcs.agristack.gov.in/agristack_ag_ar/crop-survey-api", "https://ardcs.agristack.gov.in", "ashok.png", "en"],
    "AS" => ["https://asfr.agristack.gov.in/farmer-registry-api-as-mis", "https://asfr.agristack.gov.in", "assam.png", "bn"],
    "BR" => ["https://bhfr.agristack.gov.in/farmer-registry-api-bh", "https://bhfr.agristack.gov.in", "bihar.png", "hi"],
    "CG" => ["https://cgfr.agristack.gov.in/farmer-registry-api-cg", "https://cgfr.agristack.gov.in", "chhattisgarh.png", "hi"],
    "GJ" => ["https://gjfr.agristack.gov.in/farmer-registry-api-gj", "https://gjfr.agristack.gov.in", "gujarat.png", "gu"],
    "HR" => ["https://hrfr.agristack.gov.in/farmer-registry-api-hr", "https://hrfr.agristack.gov.in", "haryana.png", "hi"],
    "MH" => ["https://mhfr.agristack.gov.in/farmer-registry-api-mh", "https://mhfr.agristack.gov.in", "maharashtra.png", "mr"],
    "OD" => ["https://odfr.agristack.gov.in/farmer-registry-api-od", "https://odfr.agristack.gov.in", "odisha.png", "or"],
    "PB" => ["https://pbfr.agristack.gov.in/farmer-registry-api-pb", "https://pbfr.agristack.gov.in", "punjab.png", "pa"],
    "RJ" => ["https://rjfr.agristack.gov.in/farmer-registry-api-rj", "https://rjfr.agristack.gov.in", "rajasthan.png", "hi"],
    "TL" => ["https://tlfr.agristack.gov.in/farmer-registry-api-tl", "https://tlfr.agristack.gov.in", "telangana.png", "te"],
    "TN" => ["https://tnfr.agristack.gov.in/farmer-registry-api-tn", "https://tnfr.agristack.gov.in", "tamilnadu.png", "ta"],
    "UK" => ["https://ukfr.agristack.gov.in/farmer-registry-api-uk", "https://ukfr.agristack.gov.in", "uttarakhand.png", "hi"],
    "UP" => ["https://upfr.agristack.gov.in/farmer-registry-api-up", "https://upfr.agristack.gov.in", "uttarpradesh.png", "hi"],
    "WB" => ["https://wbfr.agristack.gov.in/farmer-registry-api-wb", "https://wbfr.agristack.gov.in", "westbengal.png", "bn"],
    "MP" => ["https://mpfr.agristack.gov.in/farmer-registry-api-mp-web", "https://mpfr.agristack.gov.in", "madhyapradesh.png", "hi"],
    "JH" => ["https://jhfr.agristack.gov.in/farmer-registry-api-jh", "https://jhfr.agristack.gov.in", "jharkhand.png", "hi"],
    "KL" => ["https://klfr.agristack.gov.in/farmer-registry-api-kl", "https://klfr.agristack.gov.in", "kerala.png", "ml"],
    "HP" => ["https://hpfr.agristack.gov.in/farmer-registry-api-hp", "https://hpfr.agristack.gov.in", "himachalpradesh.png", "hi"],
    "TR" => ["https://trfr.agristack.gov.in/farmer-registry-api-tr", "https://trfr.agristack.gov.in", "tripura.png", "bn"],
    "MZ" => ["https://mzdcs.agristack.gov.in/agristack_ag_mz/crop-survey-api-beta", "https://mzdcs.agristack.gov.in", "ashok.png", "en"],
    "WB" => ["https://wbfr.agristack.gov.in/farmer-registry-api-wb", "https://wbfr.agristack.gov.in", "westbengal.png", "bn"]
];

if (!isset($stateConfigs[$stateCode])) {
    outputError("Service is not available for State Code: " . $stateCode);
}

$weburl = $stateConfigs[$stateCode][0];
$origin = $stateConfigs[$stateCode][1];
$statelogo = "statelogo/" . $stateConfigs[$stateCode][2];
$defaultLang = $stateConfigs[$stateCode][3];

$locallanguage = $_GET['language'] ?? $defaultLang;
$docFont = ($locallanguage === 'ta') ? 'tamil' : 'freeserif';

// === 3. Crypto & API Fetching ===
class EsaCrypto {
    private $key; private $iv;
    public function __construct($key, $iv) { $this->key = $key; $this->iv = $iv; }
    private function normalizeBase64($b64) {
        $b64 = str_replace(['-', '_'], ['+', '/'], $b64);
        $pad = 4 - (strlen($b64) % 4);
        if ($pad !== 4) $b64 .= str_repeat('=', $pad);
        return $b64;
    }
    public function encrypt($plainText) {
        return base64_encode(openssl_encrypt($plainText, "AES-256-CBC", $this->key, OPENSSL_RAW_DATA, $this->iv));
    }
    public function decrypt($cipherB64) {
        $cipherRaw = base64_decode($this->normalizeBase64($cipherB64), true);
        if ($cipherRaw === false) throw new Exception("Decode failed");
        return openssl_decrypt($cipherRaw, "AES-256-CBC", $this->key, OPENSSL_RAW_DATA, $this->iv);
    }
}

$key = "etatsnoitacilppa23bewRCkcatsirga";
$iv  = "1224222432244424";
$esa = new EsaCrypto($key, $iv);

// Headers
$curlHeaders = [
    'accept: application/json, text/plain, */*',
    'content-type: application/json',
    'origin: '.$origin,
    'referer: '.$weburl,
    'user-agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
];

// 1. Check Status
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $weburl.'/agristack/v1/api/farmerRegistryWorkFlowConfiguration/checkApprovalStatus');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    "isCheckStatusAgainstEnrolmentNumber" => false,
    "isCheckStatusAgainstCentralId" => false,
    "aadhaarNumber" => $uidno
]));
$response = curl_exec($ch);
curl_close($ch);
$responsejson = json_decode($response, true);

if (!isset($responsejson['data']['centralId']) || $responsejson['data']['centralId'] === "Not Registered" || empty($responsejson['data']['farmerNumber'])) {
    outputError("Farmer is Not Registered or Pending Approval");
}

$farmerId = $responsejson['data']['centralId'];
$verifiedOn = $responsejson['data']['verifiedOn'] ?? time();

// 2. Get EKYC (This returns the BIG JSON with Land, Photo, etc.)
$dataPayload = ["farmerAadhaarHash" => $uidno];
$encrypted = $esa->encrypt(json_encode($dataPayload));

$curlHeadersEkyc = [
    'accept: application/json, text/plain, */*',
    'content-type: text/plain',
    'origin: '.$origin,
    'referer: '.$weburl,
    'user-agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $weburl.'/agristack/v1/api/admin/general/getFarmerEkycDetailsV2');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeadersEkyc);
curl_setopt($ch, CURLOPT_POSTFIELDS, $encrypted);
$responseEkyc = curl_exec($ch);
curl_close($ch);

$myjsonde = json_decode($responseEkyc, true);
if (!isset($myjsonde['code']) || $myjsonde['code'] != "200") {
    outputError("Failed to fetch EKYC details");
}

// Decrypt the main data payload
$decrypted = $esa->decrypt($myjsonde['data']);
$farmerData = json_decode($decrypted, true);

// === KEY FIX: Extract nested farmerDetails ===
$fd = $farmerData['data']['farmerDetails'] ?? $farmerData['farmerDetails'] ?? $farmerData;
$landList = $farmerData['data']['farmerLandOwnerShips'] ?? $farmerData['farmerLandOwnerShips'] ?? [];

// === 4. PDF Generation Mode ===
try {
    date_default_timezone_set("Asia/Kolkata");

    // DOB
    $dobRaw = $fd['dob'] ?? $fd['farmerDob'] ?? time();
    if (is_numeric($dobRaw)) {
        $sec = $dobRaw / 1000;
    } else {
        $sec = strtotime($dobRaw);
    }
    $formattedDob = date("d/m/Y", $sec);

    // Address from nested structure
    $addrLine1 = $fd['ekycLLCo'] ?? $fd['farmerAddressLocal'] ?? $fd['farmerAddressEn'] ?? '';
    $addrLine2 = $fd['ekycLLVtc'] ?? $fd['villageLgdMaster']['villageName'] ?? '';
    $addrLine3 = $fd['ekycLLDist'] ?? $fd['villageLgdMaster']['districtLgdCode']['districtName'] ?? '';
    $addrLine4 = $fd['ekycLLState'] ?? $fd['villageLgdMaster']['stateLgdCode']['stateName'] ?? '';
    $pincode   = $fd['ekycLLPincode'] ?? $fd['farmerPinCode'] ?? '';

    $address = makeAddress([$addrLine1, $addrLine2, $addrLine3, $addrLine4], null, []);
    if ($pincode) $address .= ' - ' . $pincode;

    $genderDesc = $fd['gender']['genderDescEng'] ?? $fd['farmerGenederType']['genderDescEng'] ?? '';
    $genderShort = (strtolower($genderDesc) === 'male') ? 'M' : ((strtolower($genderDesc) === 'female') ? 'F' : 'T');

    $genderOptsM = ['hi'=>'पुरुष/Male', 'kn'=>'ಪುರುಷ/Male', 'bn'=>'পুরুষ/Male', 'pa'=>'ਮਰਦ/Male', 'gu'=>'પુરુષ/Male', 'te'=>'పురుషుడు/Male', 'or'=>'ପୁରୁଷ/Male', 'mr'=>'पुरुष/Male', 'en'=>'Male', 'ta'=>'ஆண்/Male', 'ml'=>'ആൺ/Male'];
    $genderOptsF = ['hi'=>'महिला/Female', 'kn'=>'ಹೆಣ್ಣು/Female', 'bn'=>'মহিলা/Female', 'pa'=>'ਔਰਤ/Female', 'gu'=>'સ્ત્રી/Female', 'te'=>'స్త్రీ/Female', 'or'=>'ମହିଳା/Female', 'mr'=>'महिला/Female', 'en'=>'Female', 'ta'=>'பெண்/Female', 'ml'=>'പെൺ/Female'];
    $genderTrans = ($genderShort == 'M') ? ($genderOptsM[$locallanguage] ?? 'Male') : (($genderShort == 'F') ? ($genderOptsF[$locallanguage] ?? 'Female') : $genderDesc);

    $aadhaarNumberPlain = base64_decode($fd['aadhaarNumberBase64'] ?? $fd['farmerAadhaarBase64'] ?? '');
    $careofname = $fd['ekycLLCo'] ?? $fd['farmerIdentifierNameLocal'] ?? '';
    $distt = $fd['ekycLLDist'] ?? $fd['villageLgdMaster']['districtLgdCode']['districtName'] ?? '';
    $stateStr = $fd['ekycLLState'] ?? $fd['villageLgdMaster']['stateLgdCode']['stateName'] ?? $stateCode;
    $originsite = preg_replace('#^https?://#', '', $origin);

    // Land (first ownership) for PDF Khata/Khasra
    $firstLand = $landList[0] ?? [];
    if (empty($landkhata))  $landkhata  = $firstLand['khataNumber'] ?? ($firstLand['farmlandPlotRegistryId']['landParcelId'] ?? '');
    if (empty($landkhasra)) $landkhasra = $firstLand['farmlandPlotRegistryId']['surveyNumber'] ?? '';

    // PDF Setup
    $pageW = px2mm(893);
    $pageH = px2mm(1262);
    $pdf = new PdfController('P', 'mm', [$pageW, $pageH], true, 'UTF-8', false);
    $pdf->SetMargins(0, 0, 0);
    $pdf->SetAutoPageBreak(FALSE, 0);
    $pdf->AddPage('P', [$pageW, $pageH]);

    if (file_exists('farmerbgnews.png')) $pdf->addImage(0, 0, 'farmerbgnews.png', ['width' => $pageW, 'height' => $pageH]);
    elseif (file_exists('farmerbgnews.jpg')) $pdf->addImage(0, 0, 'farmerbgnews.jpg', ['width' => $pageW, 'height' => $pageH]);

    if (file_exists($statelogo)) $pdf->addImage(px2mm(759), px2mm(47), $statelogo, ['width' => px2mm(38), 'height' => px2mm(41)]);

    // Photo — from farmerExtendedRegistry
    $photoStr = $fd['ekycPhotoBaseStr']
             ?? $fd['farmerExtendedRegistry']['ferFarmerPhotograph']
             ?? $farmerData['data']['farmerDetails']['farmerExtendedRegistry']['ferFarmerPhotograph']
             ?? '';
    if (!empty($photoStr)) {
        $imgData = base64_decode($photoStr);
        $tempImg = tempnam(sys_get_temp_dir(), 'img') . '.jpg';
        file_put_contents($tempImg, $imgData);
        $pdf->addImage(px2mm(88), px2mm(108), $tempImg, ['width' => px2mm(82.6), 'height' => px2mm(103)]);
        unlink($tempImg);
    }

    // QR
    $xmlData = '<?xml version="1.0"?><QDB farmerId="'.$farmerId.'" AadhaarNo="XXXX-XXXX-'.substr($aadhaarNumberPlain,-4).'" Name="'.($fd['aadhaarName'] ?? $fd['farmerNameLocal'] ?? '').'" Dob="'.$formattedDob.'" Gender="'.$genderShort.'" Address="'.$address.'" District="'.$distt.'" State="'.$stateStr.'"/>';
    $pdf->addQrCode(px2mm(346), px2mm(161), $xmlData, ['size' => px2mm(68)/2.83465]);

    // Text
    $govtLocals = ['hi' => 'भारत सरकार', 'en' => 'Government of India', 'bn' => 'ভারত সরকার', 'pa' => 'ਭਾਰਤ ਸਰਕਾਰ', 'gu' => 'ભારત સરકાર', 'mr' => 'भारत सरकार', 'kn' => 'ಭಾರತ ಸರ್ಕಾರ', 'te' => 'భారత ప్రభుత్వం', 'ta' => 'இந்திய அரசு', 'ml' => 'ഇന്ത്യ സർക്കാർ', 'or' => 'ଭାରତ ସରକାର'];
    $pdf->addText(px2mm(214), px2mm(52), $govtLocals[$locallanguage] ?? 'Govt of India', ['font' => $docFont, 'size' => 8, 'style' => 'B', 'color' => [255, 164, 0]]);

    $ministryText = ['hi' => 'कृषि एवं किसान कल्याण मंत्रालय', 'en' => 'Ministry of Agriculture', 'ta' => 'வேளாண்மை அமைச்சகம்'];
    $pdf->addText(px2mm(536), px2mm(55), $ministryText[$locallanguage] ?? 'Ministry of Agriculture', ['font' => $docFont, 'size' => 6, 'style' => 'B', 'color' => [255, 164, 0]]);

    $nameLocals = ['hi'=>'नाम', 'en'=>'Name', 'ta'=>'பெயர்', 'te'=>'పేరు', 'mr'=>'नाव', 'bn'=>'নাম'];
    $pdf->addText(px2mm(186), px2mm(106), $nameLocals[$locallanguage] ?? 'Name', ['font' => $docFont, 'size' => 7.5, 'style' => 'B']);
    $pdf->addText(px2mm(186), px2mm(120), "Name", ['font' => 'freeserif', 'size' => 7.5, 'style' => 'B']);
    $pdf->addText(px2mm(186), px2mm(133), "Gender", ['font' => 'freeserif', 'size' => 7.5, 'style' => 'B']);
    $pdf->addText(px2mm(186), px2mm(146), "DOB", ['font' => 'freeserif', 'size' => 7.5, 'style' => 'B']);
    $pdf->addText(px2mm(186), px2mm(159), "Caste", ['font' => 'freeserif', 'size' => 7.5, 'style' => 'B']);
    $pdf->addText(px2mm(186), px2mm(173), "Area", ['font' => 'freeserif', 'size' => 7.5, 'style' => 'B']);
    $pdf->addText(px2mm(186), px2mm(186), "Aadhaar", ['font' => 'freeserif', 'size' => 7.5, 'style' => 'B']);

    $nameVal = $fd['ekycLLAadhaarName'] ?? $fd['farmerNameLocal'] ?? $fd['aadhaarName'] ?? '';
    $pdf->addText(px2mm(248), px2mm(106), $nameVal, ['font' => $docFont, 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(248), px2mm(120), $fd['aadhaarName'] ?? $fd['farmerNameEn'] ?? '', ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(248), px2mm(133), $genderTrans, ['font' => $docFont, 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(248), px2mm(146), $formattedDob, ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(248), px2mm(159), $castename, ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(248), px2mm(173), $areatype, ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(248), px2mm(186), '[Aadhaar Redacted]', ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);

    $pdf->addText(px2mm(154), px2mm(219), "Farmer ID : " . $farmerId, ['font' => 'freeserif', 'size' => 10.5, 'style' => 'B', 'color' => [0, 127, 0]]);
    $pdf->addText(px2mm(169), px2mm(253), $stateStr . " Farmer Registry", ['font' => $docFont, 'size' => 9, 'style' => 'B']);

    $pdf->addText(px2mm(466), px2mm(99), "Address:", ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(466), px2mm(111), $address, ['font' => $docFont, 'size' => 6, 'style' => 'B', 'maxwidth' => px2mm(260)]);

    $pdf->addText(px2mm(504), px2mm(140), "Khata", ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(608), px2mm(140), "Khasra", ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(516), px2mm(161), $landkhata, ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);
    $pdf->addText(px2mm(617), px2mm(161), $landkhasra, ['font' => 'freeserif', 'size' => 6, 'style' => 'B']);

    $pdfString = $pdf->Output('', 'S');
    $base64Pdf = base64_encode($pdfString);

    echo json_encode([
        "status" => "success",
        "message" => "PDF Generated Successfully",
        "txn_id" => "TXN" . strtoupper(uniqid()),
        "pdf_base64" => $base64Pdf
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    outputError("PDF Generation Failed: " . $e->getMessage());
}