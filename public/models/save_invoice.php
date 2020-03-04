<?php

    // // gets entire POST body
    // $data = file_get_contents('php://input');
    // $_POST = json_decode(file_get_contents('php://input'), true);
    // // write the data out to the file
    // file_put_contents('C:\\xampp\\htdocs\\doc\\public\\models\\lindt.txt', $data);

    $str_arr = explode(',', $_POST['pdfFile']);
    $base64_data = $str_arr[1];
    // Decode the Base64 string, making sure that it contains only valid characters
    $bin = base64_decode($base64_data, true);

    // Perform a basic validation to make sure that the result is a valid PDF file
    // Be aware! The magic number (file signature) is not 100% reliable solution to validate PDF files
    // Moreover, if you get Base64 from an untrusted source, you must sanitize the PDF contents
    if (0 !== strpos($bin, '%PDF')) {
        throw new Exception('Missing the PDF file signature');
    }

    file_put_contents('C:/Users/aldig/OneDrive/Desktop 1/invoices/'.$_POST['fileName'].'.pdf', $bin);
