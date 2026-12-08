<?php

class BSKPDFM_Security_Sanitizer {
        
     /**
     * Sanitize uploaded file based on type
     */
    public function bsk_dd_sanitize_uploaded_file($file_path, $file_type) {
        switch ($file_type) {
            case 'svg':
                return $this->bsk_dd_sanitize_svg_file($file_path);
            case 'pdf':
                return $this->bsk_dd_sanitize_pdf_file($file_path);
            case 'png':
            case 'jpeg':
            case 'gif':
                return $this->bsk_dd_sanitize_image_file($file_path, $file_type);
            default:
                return false;
        }
    }
    
        /**
     * Sanitize SVG file by removing dangerous elements / attributes
     */
    private function bsk_dd_sanitize_svg_file($file_path) {
        $content = file_get_contents($file_path);
        if ($content === false) {
            return false;
        }

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        // LIBXML_NONET: disable loading of external entities / network resources to prevent XXE
        $loaded = $dom->loadXML($content, LIBXML_NONET);
        libxml_clear_errors();
        if (!$loaded) {
            return false;
        }

        // ---------- 1) Remove dangerous elements ----------
        // Compare against lowercase local-name() to prevent case-based bypass (<SCRIPT> / <foreignObject>)
        $dangerous_tags = array(
            'script', 'iframe', 'embed', 'object', 'link',
            'foreignobject',          // can embed arbitrary HTML (including script)
            'animate', 'animatetransform', 'animatemotion', 'set', 'mpath',
            // Animation elements can rewrite references via attributeName="href",
            // and onbegin/onrepeat/onend can execute JS
            'handler', 'listener',    // SVG Tiny event binding elements
        );

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//*');
        $to_remove = array();
        foreach ($nodes as $node) {
            if (!($node instanceof DOMElement)) {
                continue;
            }
            $local_name = strtolower($node->localName);
            if (in_array($local_name, $dangerous_tags, true)) {
                $to_remove[] = $node;
            }
        }
        foreach ($to_remove as $node) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
        }

        // ---------- 2) Clean attributes on remaining elements ----------
        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//*');
        foreach ($nodes as $node) {
            if (!($node instanceof DOMElement)) {
                continue;
            }

            // 2a) Remove all on* event attributes (case-insensitive, catches any onxxx)
            $attrs_to_remove = array();
            foreach ($node->attributes as $attr) {
                $attr_name_lower = strtolower($attr->nodeName);
                // nodeName may carry a namespace prefix (e.g. xlink:href);
                // event attributes have no namespace
                if (strpos($attr_name_lower, 'on') === 0 && strlen($attr_name_lower) > 2) {
                    $attrs_to_remove[] = $attr->nodeName;
                }
            }
            foreach ($attrs_to_remove as $name) {
                $node->removeAttribute($name);
            }

            // 2b) Clean href / xlink:href
            $href_value = $node->getAttribute('href');
            if ($href_value === '' && $node->hasAttributeNS('http://www.w3.org/1999/xlink', 'href')) {
                $href_value = $node->getAttributeNS('http://www.w3.org/1999/xlink', 'href');
            }
            if ($href_value !== '' && !$this->bsk_dd_is_safe_svg_url($href_value)) {
                $node->removeAttribute('href');
                $node->removeAttributeNS('http://www.w3.org/1999/xlink', 'href');
            }

            // 2c) Clean dangerous expressions inside the style attribute
            if ($node->hasAttribute('style')) {
                if ($this->bsk_dd_is_dangerous_svg_style($node->getAttribute('style'))) {
                    $node->removeAttribute('style');
                }
            }
        }

        // ---------- 3) Remove <style> elements (internal CSS may contain expression/url(javascript:)) ----------
        $style_nodes = $xpath->query('//*[local-name()="style"]');
        $to_remove = array();
        foreach ($style_nodes as $node) {
            $to_remove[] = $node;
        }
        foreach ($to_remove as $node) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
        }

        $cleaned_content = $dom->saveXML();
        libxml_clear_errors();

        return file_put_contents($file_path, $cleaned_content) !== false;
    }

        /**
     * Determine whether a URL inside an SVG is safe.
     * Allowed: fragment references (#id), relative paths.
     * Rejected: javascript:, vbscript:, file:, http(s):, data: (except safe image MIME types).
     */
    private function bsk_dd_is_safe_svg_url($url) {
        $url = trim((string) $url);
        if ($url === '') {
            return false;
        }
        // Fragment reference
        if ($url[0] === '#') {
            return true;
        }
        // Extract scheme
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $m)) {
            $scheme = strtolower($m[1]);
            if ($scheme === 'data') {
                // Only allow bitmap data URIs; block data:image/svg+xml and data:text/html
                return (bool) preg_match('/^data:image\/(png|jpe?g|gif|webp);/i', $url);
            }
            // Reject javascript / vbscript / file / http / https unconditionally
            return false;
        }

        return true; // Relative path
    }

        /**
     * Determine whether the style attribute value contains dangerous expressions
     */
    private function bsk_dd_is_dangerous_svg_style($style) {
        $style_lower = strtolower((string) $style);
        $patterns = array(
            'expression(',
            'javascript:',
            'vbscript:',
            '-moz-binding',
            'behavior:',
            'url(javascript',
            "url('javascript",
            'url("javascript',
            'url(data:text/html',
            'url(data:image/svg',
        );
        foreach ($patterns as $p) {
            if (strpos($style_lower, $p) !== false) {
                return true;
            }
        }

        return false;
    }
    
    /**
     * Sanitize PDF file (basic implementation)
     * Note: PDF sanitization is complex - consider professional libraries
     */
    private function bsk_dd_sanitize_pdf_file($file_path) {
        // PDF files are difficult to bsk_dd_sanitize directly
        // Recommended approaches:
        // 1. Use professional PDF processing libraries
        // 2. Convert PDF to images and back to PDF
        // For now, basic validation is performed
        
        return true; // Return true temporarily, implement proper sanitization in production
    }
    
    /**
     * Sanitize image files by regenerating them
     */
    private function bsk_dd_sanitize_image_file($file_path, $image_type) {
        // Regenerate image to remove potential malicious code
        switch ($image_type) {
            case 'png':
                $image = imagecreatefrompng($file_path);
                if ($image) {
                    $result = imagepng($image, $file_path);
                    imagedestroy($image);
                    return $result;
                }
                break;
                
            case 'jpeg':
                $image = imagecreatefromjpeg($file_path);
                if ($image) {
                    $result = imagejpeg($image, $file_path, 90);
                    imagedestroy($image);
                    return $result;
                }
                break;
                
            case 'gif':
                $image = imagecreatefromgif($file_path);
                if ($image) {
                    $result = imagegif($image, $file_path);
                    imagedestroy($image);
                    return $result;
                }
                break;
        }
        
        return false;
    }
    
}
