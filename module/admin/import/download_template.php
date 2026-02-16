<?php
// mett/module/admin/import/download_template.php

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=product_import_template.csv');

$output = fopen('php://output', 'w');

fputcsv($output, [
    'category_name',
    'sku',
    'name_mybiz',
    'name_view',
    'description',
    'price',
    'stock',
    'active',
    'image_url_0', // Main Image (Required/Primary)
    'image_url_1', // Optional
    'image_url_2', // Optional
    'image_url_3', // Optional
    'image_url_4', // Optional
    'image_url_5', // Optional
    'specs_1',
    'specs_2',
    'specs_3'
]);

fclose($output);
exit;