<?php

header('Content-Type: application/json; charset=utf-8');
error_reporting(0);

function getTracking($articleNo)
{
    $url = "https://ep.gov.pk/emtts/EPTrack_Live.aspx?ArticleIDz=" . urlencode($articleNo);

    $context = stream_context_create([
        'http' => [
            'timeout' => 15,
            'user_agent' => 'Mozilla/5.0'
        ]
    ]);

    $html = @file_get_contents($url, false, $context);

    if (!$html)
    {
        return [];
    }

    libxml_use_internal_errors(true);

    $dom = new DOMDocument();
    @$dom->loadHTML($html);

    $xpath = new DOMXPath($dom);

    $rows = $xpath->query("//div[@id='TrackDetailDiv']//tr");

    $history = [];
    $currentDate = '';

    foreach ($rows as $row)
    {
        $dateNode = $xpath->query(".//div[contains(@class,'date-heading')]", $row);

        if ($dateNode->length > 0)
        {
            $currentDate = trim($dateNode->item(0)->textContent);
            continue;
        }

        $tds = $row->getElementsByTagName('td');

        if ($tds->length < 4)
        {
            continue;
        }

        $time = trim($tds->item(1)->textContent);
        $location = trim($tds->item(2)->textContent);
        $statusText = trim($tds->item(3)->textContent);

        $status = '';

        if (stripos($statusText, 'Delivered') !== false)
            $status = 'Delivered';
        elseif (stripos($statusText, 'Undelivered') !== false)
            $status = 'Undelivered';
        elseif (stripos($statusText, 'Dispatch') !== false)
            $status = 'Dispatch';
        elseif (stripos($statusText, 'Returned') !== false)
            $status = 'Returned';
        elseif (stripos($statusText, 'Miss') !== false)
            $status = 'Missent';
        elseif (stripos($statusText, 'Sent') !== false)
            $status = 'Delivery Attempted';
        else
            $status = strtok($statusText, ' ');

        $history[] = [
            'date' => $currentDate,
            'time' => $time,
            'location' => $location,
            'status' => $status,
            'full_status' => $statusText
        ];
    }

    return $history;
}

/* =========================
   INPUT
========================= */
$article = $_GET['article'] ?? '';

echo json_encode([
    'history' => getTracking($article)
]);