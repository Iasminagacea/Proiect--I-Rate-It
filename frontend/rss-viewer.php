<?php
// filepath: c:\xampp\htdocs\IRI_GaPi\rss-viewer.php
$feedType = isset($_GET['type']) ? $_GET['type'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Build the RSS URL
$rssUrl = "rss.php";
if (!empty($feedType)) {
    $rssUrl .= "?type=" . urlencode($feedType);
} elseif (!empty($category)) {
    $rssUrl .= "?category=" . urlencode($category);
}

// Get title based on feed type
$pageTitle = "Flux RSS";
if ($feedType === 'toprated') {
    $pageTitle = "RSS - Top cele mai apreciate entități";
} elseif ($feedType === 'disliked') {
    $pageTitle = "RSS - Top cele mai puțin apreciate entități";
} elseif (!empty($category)) {
    $pageTitle = "RSS - Entități din categoria: " . ucfirst($category);
} else {
    $pageTitle = "RSS - Cele mai recente entități evaluate";
}

include '../backend/view/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h1 class="text-2xl font-bold text-blue-600 mb-4"><?php echo htmlspecialchars($pageTitle); ?></h1>
        
        <div class="mb-6">
            <p class="text-gray-700 mb-4">
                Utilizați acest flux RSS pentru a urmări cele mai recente evaluări din IRI - I Rate It!
            </p>
              <div class="flex flex-wrap items-center gap-4 mb-4">                <a href="<?php echo htmlspecialchars($rssUrl . (strpos($rssUrl, '?') !== false ? '&' : '?') . 'download=1'); ?>" class="bg-orange-500 hover:bg-orange-600 text-white font-semibold py-2 px-4 rounded inline-flex items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Descarcă în format text
                </a>
                
                <a href="<?php echo htmlspecialchars($rssUrl); ?>" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded inline-flex items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                    </svg>
                    Vizualizează RSS XML
                </a>
                
                <div class="flex-1 ml-4">
                    <div class="relative">
                        <input type="text" value="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/' . $rssUrl; ?>" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                               id="rssUrlInput" readonly>
                        <button onclick="copyRssUrl()" class="absolute right-2 top-1/2 transform -translate-y-1/2 text-blue-600 hover:text-blue-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" />
                            </svg>
                        </button>
                    </div>
                    <p class="text-sm text-gray-500 mt-1">Copiați acest URL pentru a-l adăuga în cititorul dvs. de RSS</p>
                </div>
            </div>
        </div>
        
        <div class="bg-gray-50 p-4 rounded-lg">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Previzualizare Flux RSS</h2>
            
            <div class="rss-preview bg-white border border-gray-200 rounded-lg p-4 overflow-auto" style="max-height: 500px;">
                <?php
                // Fetch and display RSS content
                $rssContent = file_get_contents('http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/' . $rssUrl);
                
                try {
                    $xml = new SimpleXMLElement($rssContent);
                    
                    echo '<div class="mb-4">';
                    echo '<h3 class="text-lg font-bold text-blue-700">' . htmlspecialchars($xml->channel->title) . '</h3>';
                    echo '<p class="text-gray-600">' . htmlspecialchars($xml->channel->description) . '</p>';
                    echo '<p class="text-sm text-gray-500">Data publicării: ' . htmlspecialchars($xml->channel->pubDate) . '</p>';
                    echo '</div>';
                    
                    echo '<div class="divide-y divide-gray-200">';
                    foreach ($xml->channel->item as $item) {
                        echo '<div class="py-4">';
                        echo '<h4 class="font-bold"><a href="' . htmlspecialchars($item->link) . '" class="text-blue-600 hover:underline">' . htmlspecialchars($item->title) . '</a></h4>';
                        echo '<div class="text-gray-700 mt-1">' . $item->description . '</div>';
                        echo '<p class="text-sm text-gray-500 mt-2">Publicat: ' . htmlspecialchars($item->pubDate) . '</p>';
                        echo '</div>';
                    }
                    echo '</div>';
                } catch (Exception $e) {
                    echo '<div class="text-red-500">Eroare la procesarea fluxului RSS: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<script>
function copyRssUrl() {
    var copyText = document.getElementById("rssUrlInput");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    document.execCommand("copy");
    
    // Show feedback
    var btn = copyText.nextElementSibling;
    var originalHTML = btn.innerHTML;
    btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>';
    
    setTimeout(function() {
        btn.innerHTML = originalHTML;
    }, 2000);
}
</script>

<?php include '../backend/view/footer.php'; ?>
