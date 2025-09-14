<?php
include '../config.php';

header('Content-Type: application/json');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$domain = isset($_GET['domain']) ? trim($_GET['domain']) : '';
$skill = isset($_GET['skill']) ? trim($_GET['skill']) : '';

$suggestions = [];
$didYouMean = '';

if (!empty($query)) {
    // Get all career titles and skills for spell checking
    $sql = "SELECT title, skills_required FROM Careers";
    $stmt = $pdo->query($sql);
    $allData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $allWords = [];
    foreach ($allData as $row) {
        // Add title words
        $titleWords = preg_split('/\s+/', $row['title']);
        $allWords = array_merge($allWords, $titleWords);
        
        // Add skill words
        if (!empty($row['skills_required'])) {
            $skills = array_map('trim', explode(',', $row['skills_required']));
            $allWords = array_merge($allWords, $skills);
        }
    }
    
    // Clean and filter words
    $allWords = array_map(function($word) {
        return preg_replace('/[^a-zA-Z0-9]/', '', strtolower($word));
    }, $allWords);
    
    $allWords = array_filter($allWords, function($word) {
        return strlen($word) > 2;
    });
    
    $allWords = array_unique($allWords);
    
    // Spell check implementation using similar_text and soundex
    $queryWords = explode(' ', $query);
    $correctedWords = [];
    $hasCorrection = false;
    
    foreach ($queryWords as $word) {
        if (strlen($word) < 3) {
            $correctedWords[] = $word;
            continue;
        }
        
        $cleanWord = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($word));
        $bestMatch = $word;
        $bestScore = 0;
        
        foreach ($allWords as $dictionaryWord) {
            // Calculate similarity using multiple methods
            $similarity = 0;
            similar_text($cleanWord, $dictionaryWord, $similarity);
            
            // Also check soundex for phonetic similarity
            $soundexSimilar = soundex($cleanWord) === soundex($dictionaryWord);
            
            // Give bonus for soundex matches
            $score = $similarity + ($soundexSimilar ? 20 : 0);
            
            if ($score > $bestScore && $score > 60) {
                $bestScore = $score;
                $bestMatch = $dictionaryWord;
            }
        }
        
        if ($bestMatch !== $cleanWord && $bestScore > 70) {
            $hasCorrection = true;
            $correctedWords[] = $bestMatch;
        } else {
            $correctedWords[] = $word;
        }
    }
    
    if ($hasCorrection) {
        $didYouMean = implode(' ', $correctedWords);
    }
    
    // Search for careers
    $sql = "SELECT title, 'job' as type FROM Careers 
            WHERE (title LIKE ? OR skills_required LIKE ? OR description LIKE ?)";
    
    $params = ["%$query%", "%$query%", "%$query%"];
    
    if (!empty($domain)) {
        $sql .= " AND domain = ?";
        $params[] = $domain;
    }
    
    if (!empty($skill)) {
        $sql .= " AND skills_required LIKE ?";
        $params[] = "%$skill%";
    }
    
    $sql .= " GROUP BY title LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as $row) {
        $suggestions[] = [
            'label' => $row['title'],
            'value' => $row['title'],
            'type' => $row['type']
        ];
    }
    
    // Also search for skills
    $skillsSql = "SELECT DISTINCT skills_required FROM Careers 
                  WHERE skills_required LIKE ? AND skills_required IS NOT NULL";
    $skillsStmt = $pdo->prepare($skillsSql);
    $skillsStmt->execute(["%$query%"]);
    $skillResults = $skillsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    $foundSkills = [];
    foreach ($skillResults as $skillString) {
        $skills = array_map('trim', explode(',', $skillString));
        foreach ($skills as $s) {
            if (stripos($s, $query) !== false && !in_array($s, $foundSkills)) {
                $foundSkills[] = $s;
                $suggestions[] = [
                    'label' => $s,
                    'value' => $s,
                    'type' => 'skill'
                ];
                
                if (count($foundSkills) >= 5) break 2;
            }
        }
    }
}

echo json_encode([
    'suggestions' => $suggestions,
    'didYouMean' => $didYouMean,
    'originalQuery' => $query
]);
?>