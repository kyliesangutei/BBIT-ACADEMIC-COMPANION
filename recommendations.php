<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

$type = $_GET['type'] ?? '';
$q = $_GET['q'] ?? '';

if (!$type || !$q) {
    echo json_encode([]);
    exit;
}

try {
    // --- Lecturer-based recommendations ---
    if ($type === 'lecturer') {
        $stmt = $conn->prepare("SELECT unit_code, unit_name, lecturer, year, semester 
                                FROM materials 
                                WHERE lecturer = ?");
        $stmt->execute([$q]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($results);
        exit;
    }

    // --- Unit-based recommendations using TF-IDF ---
    if ($type === 'unit') {
        // Fetch all units
        $stmt = $conn->query("SELECT id, unit_code, unit_name, lecturer, year, semester FROM materials");
        $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Utility functions
        function tokenize($text)
        {
            $text = strtolower(preg_replace('/[^a-z0-9 ]/', ' ', $text));
            return array_filter(explode(' ', $text));
        }
        function computeTF($tokens)
        {
            $tf = [];
            $count = count($tokens);
            foreach ($tokens as $t) {
                $tf[$t] = ($tf[$t] ?? 0) + 1 / $count;
            }
            return $tf;
        }
        function computeIDF($corpus)
        {
            $idf = [];
            $N = count($corpus);
            foreach ($corpus as $doc) {
                $tokens = array_unique(tokenize($doc));
                foreach ($tokens as $t) {
                    $idf[$t] = ($idf[$t] ?? 0) + 1;
                }
            }
            foreach ($idf as $t => $df) {
                $idf[$t] = log($N / $df);
            }
            return $idf;
        }
        function buildVector($text, $idf)
        {
            $tokens = tokenize($text);
            $tf = computeTF($tokens);
            $vector = [];
            foreach ($tf as $t => $val) {
                $vector[$t] = $val * ($idf[$t] ?? 0);
            }
            return $vector;
        }
        function cosineSimilarity($vecA, $vecB)
        {
            $dot = 0;
            $normA = 0;
            $normB = 0;
            foreach ($vecA as $t => $valA) {
                $dot += $valA * ($vecB[$t] ?? 0);
                $normA += $valA * $valA;
            }
            foreach ($vecB as $valB) {
                $normB += $valB * $valB;
            }
            if ($normA == 0 || $normB == 0)
                return 0;
            return $dot / (sqrt($normA) * sqrt($normB));
        }

        // Build corpus from unit names
        $corpus = array_column($materials, 'unit_name');
        $idf = computeIDF($corpus);

        // Find current unit
        $currentUnit = $q;
        $currentDesc = '';
        foreach ($materials as $m) {
            if (strcasecmp($m['unit_name'], $currentUnit) === 0) {
                $currentDesc = $m['unit_name'];
                break;
            }
        }
        if (!$currentDesc) {
            echo json_encode([]);
            exit;
        }

        $currentVec = buildVector($currentDesc, $idf);

        // Compute similarities
        $recommendations = [];
        foreach ($materials as $m) {
            if (strcasecmp($m['unit_name'], $currentUnit) === 0)
                continue;
            $vec = buildVector($m['unit_name'], $idf);
            $sim = cosineSimilarity($currentVec, $vec);
            if ($sim > 0.1) { // threshold
                $m['similarity'] = $sim;
                $recommendations[] = $m;
            }
        }

        // Sort by similarity
        usort($recommendations, fn($a, $b) => $b['similarity'] <=> $a['similarity']);

        echo json_encode($recommendations);
        exit;
    }

    // Default: nothing
    echo json_encode([]);

} catch (PDOException $e) {
    error_log("Recommendations error: " . $e->getMessage());
    echo json_encode([]);
}
