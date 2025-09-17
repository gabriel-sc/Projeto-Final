<?php
class CAPTCHA {
    public static function generate() {
        $code = '';
        $characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        
        for ($i = 0; $i < 5; $i++) {
            $code .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        $_SESSION['captcha_code'] = $code;
        
        // Criar imagem
        $image = imagecreate(120, 40);
        $bg_color = imagecolorallocate($image, 255, 255, 255);
        $text_color = imagecolorallocate($image, 0, 0, 0);
        $line_color = imagecolorallocate($image, 64, 64, 64);
        
        // Adicionar linhas de ruído
        for ($i = 0; $i < 5; $i++) {
            imageline($image, 0, rand(0, 40), 120, rand(0, 40), $line_color);
        }
        
        // Adicionar texto
        imagestring($image, 5, 25, 10, $code, $text_color);
        
        // Adicionar pontos de ruído
        for ($i = 0; $i < 100; $i++) {
            imagesetpixel($image, rand(0, 120), rand(0, 40), $line_color);
        }
        
        header('Content-Type: image/png');
        imagepng($image);
        imagedestroy($image);
    }
    
    public static function verify($input) {
        return isset($_SESSION['captcha_code']) && 
               strtoupper($input) === $_SESSION['captcha_code'];
    }
}
?>
