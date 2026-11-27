<?php
namespace Application\Service;

use TCPDF;

class MyTcpdf extends TCPDF
{
    // Custom Header
    public function Header()
    {
        // Example: Set image and title in header
        $image_file = getcwd() . '/public/images/tourism_print_header1.jpg';
        if (file_exists($image_file)) {
            $this->Image($image_file, 10, 10, 190, 30, '', '', '', false, 300);
        }

        // Optional: Draw a line below the header
        $this->SetY(35);
        //$this->Line(10, $this->GetY(), 200, $this->GetY());
    }

    public function Footer()
    {
        // Position at 15 mm from bottom
        $this->SetY(-15);
        // Set font
        $this->SetFont('courier','u', 12);

        // Footer content
        $footerText = 'travels@dheyma.com | www.dheymatravels.com';

        // Add the text in the center
        $this->Cell(0, 10, $footerText, 0, false, 'C');
    }
}