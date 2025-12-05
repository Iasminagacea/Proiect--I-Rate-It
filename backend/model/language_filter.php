<?php
// Language filtering functionality for inappropriate content

function loadBannedWords() {
    $file = __DIR__ . '/banned_words.json';
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        return $data ? $data : [];
    }
    return [];
}

function checkInappropriateLanguage($text) {
    $bannedWords = loadBannedWords();
    $text = strtolower($text);
    $matchedWords = [];
    
    foreach ($bannedWords as $word) {
        $pattern = '/\b' . preg_quote(strtolower($word), '/') . '\b/u';
        if (preg_match($pattern, $text)) {
            $matchedWords[] = $word;
        }
    }
    
    return [
        'contains_inappropriate' => !empty($matchedWords),
        'matched_words' => $matchedWords
    ];
}

function filterInappropriateLanguage($text) {
    $bannedWords = loadBannedWords();
    $filteredText = $text;
    
    foreach ($bannedWords as $word) {
        $pattern = '/\b' . preg_quote($word, '/') . '\b/ui';
        $replacement = str_repeat('*', strlen($word));
        $filteredText = preg_replace($pattern, $replacement, $filteredText);
    }
    
    return $filteredText;
}

function addBannedWord($word) {
    $bannedWords = loadBannedWords();
    $word = trim(strtolower($word));
    
    if (!in_array($word, $bannedWords)) {
        $bannedWords[] = $word;
        $file = __DIR__ . '/banned_words.json';
        file_put_contents($file, json_encode($bannedWords, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return true;
    }
    
    return false;
}

function removeBannedWord($word) {
    $bannedWords = loadBannedWords();
    $word = trim(strtolower($word));
    
    $index = array_search($word, $bannedWords);
    if ($index !== false) {
        unset($bannedWords[$index]);
        $bannedWords = array_values($bannedWords); // Reindex array
        $file = __DIR__ . '/banned_words.json';
        file_put_contents($file, json_encode($bannedWords, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return true;
    }
    
    return false;
}

function getBannedWords() {
    return loadBannedWords();
}
?> 