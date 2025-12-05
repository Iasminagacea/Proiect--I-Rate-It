<?php
/**
 * Language Filter for IRI GaPi
 * This file contains functions for detecting and filtering inappropriate language
 */

/**
 * Check if text contains inappropriate language
 * 
 * @param string $text The text to check
 * @return array An array with a boolean 'contains_inappropriate' and 'matched_words' array
 */
function checkInappropriateLanguage($text) {
    $result = [
        'contains_inappropriate' => false,
        'matched_words' => []
    ];
    
    // Normalize text for checking (lowercase, remove diacritics)
    $normalizedText = strtolower(removeDiacritics($text));
    $originalText = strtolower($text);
    
    // Get banned words from JSON file
    $bannedWordsJson = file_get_contents(__DIR__ . '/../backend/model/banned_words.json');
    $bannedWordsData = json_decode($bannedWordsJson, true);
    
    if (!$bannedWordsData) {
        // If JSON parsing fails, return no inappropriate content
        return $result;
    }
    
    // Check for exact inappropriate words in both original and normalized text
    if (isset($bannedWordsData['inappropriate_words'])) {
        foreach ($bannedWordsData['inappropriate_words'] as $word) {
            $normalizedWord = strtolower(removeDiacritics($word));
            
            // Check in normalized text (without diacritics)
            if (preg_match('/\b' . preg_quote($normalizedWord, '/') . '\b/i', $normalizedText)) {
                $result['contains_inappropriate'] = true;
                
                // Find what word actually matched in the original text
                if (preg_match('/\b(\w+)\b/i', $text, $matches, PREG_OFFSET_CAPTURE, 
                    strpos($normalizedText, $normalizedWord))) {
                    $actualWord = $matches[0][0];
                    if (!in_array($actualWord, $result['matched_words'])) {
                        $result['matched_words'][] = $actualWord;
                    }
                } else {
                    if (!in_array($word, $result['matched_words'])) {
                        $result['matched_words'][] = $word;
                    }
                }
            }
            
            // Also check in original text (with diacritics)
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $originalText)) {
                $result['contains_inappropriate'] = true;
                if (!in_array($word, $result['matched_words'])) {
                    $result['matched_words'][] = $word;
                }
            }
        }
    }
    
    // Check for regex patterns
    if (isset($bannedWordsData['offensive_patterns']) && !empty($bannedWordsData['offensive_patterns'])) {
        foreach ($bannedWordsData['offensive_patterns'] as $pattern) {
            if (preg_match('/' . $pattern . '/i', $normalizedText, $matches)) {
                $result['contains_inappropriate'] = true;
                $result['matched_words'][] = $matches[0];
            }
        }
    }
    
    return $result;
}

/**
 * Remove diacritics (accents) from text
 * 
 * @param string $text The text with diacritics
 * @return string The text without diacritics
 */
function removeDiacritics($text) {
    $diacritics = [
        'ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ț' => 't',
        'Ă' => 'A', 'Â' => 'A', 'Î' => 'I', 'Ș' => 'S', 'Ț' => 'T',
        'ţ' => 't', 'ş' => 's', 'Ţ' => 'T', 'Ş' => 'S',
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
        'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        'À' => 'A', 'È' => 'E', 'Ì' => 'I', 'Ò' => 'O', 'Ù' => 'U'
    ];
    
    return strtr($text, $diacritics);
}

/**
 * Filter inappropriate words from text, replacing them with asterisks
 * 
 * @param string $text The text to filter
 * @return string The filtered text
 */
function filterInappropriateLanguage($text) {
    // Get banned words from JSON file
    $bannedWordsJson = file_get_contents(__DIR__ . '/../backend/model/banned_words.json');
    $bannedWordsData = json_decode($bannedWordsJson, true);
    
    if (!$bannedWordsData) {
        // If JSON parsing fails, return original text
        return $text;
    }
    
    $filteredText = $text;
    $normalizedText = strtolower(removeDiacritics($text));
    
    // Replace exact inappropriate words
    if (isset($bannedWordsData['inappropriate_words'])) {
        foreach ($bannedWordsData['inappropriate_words'] as $word) {
            $normalizedWord = strtolower(removeDiacritics($word));
            
            // Find and replace words with diacritics or without them
            $pattern = '/\b' . preg_quote($word, '/') . '\b/i';
            $filteredText = preg_replace_callback($pattern, function($matches) {
                return str_repeat('*', strlen($matches[0]));
            }, $filteredText);
            
            // Also check for matches in the normalized version (without diacritics)
            if (preg_match('/\b' . preg_quote($normalizedWord, '/') . '\b/i', $normalizedText, $matches, PREG_OFFSET_CAPTURE)) {
                // Find position in original text and replace
                $startPos = $matches[0][1];
                $length = strlen($matches[0][0]);
                $originalWord = substr($filteredText, $startPos, $length);
                $replacement = str_repeat('*', strlen($originalWord));
                $filteredText = substr_replace($filteredText, $replacement, $startPos, $length);
            }
        }
    }
      // Replace regex patterns
    if (isset($bannedWordsData['offensive_patterns'])) {
        foreach ($bannedWordsData['offensive_patterns'] as $pattern) {
            $filteredText = preg_replace_callback('/' . $pattern . '/i', function($matches) {
                return str_repeat('*', strlen($matches[0]));
            }, $filteredText);
        }
    }
    
    return $filteredText;
}
