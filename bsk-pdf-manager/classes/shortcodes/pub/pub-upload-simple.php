<?php

class BSKPDFM_Pub_Upload_Shortcode_Simple extends BSKPDFM_Pub_Upload_Shortcodes {

	function init_shortcode() {

        add_shortcode('bsk-pdfm-pub-upload', array($this, 'bsk_pdfm_pub_upload_fun'));
        
    }

    function bsk_pdfm_pub_upload_fun($atts, $content) {

        global $current_user;
    
        $is_logged_in   = is_user_logged_in();
        $user_can_upload = $this->_pub_allow_for_guests
                        || ($this->_pub_allow_for_subscribers && $is_logged_in);
    
        if (!$user_can_upload) {
            return '<p>Please make the option "Allow Front File Uploads for Subscribers and Guests" is enabled in Dashboard → BSK PDF Mngr → Settings → Global File Upload.</p>';
        }
    
        $atts = shortcode_atts( array(
            'category_id' => '',
            'submit_text' => 'Upload',
        ), $atts );
    
        ob_start();
        $message = '';
        $message_class = '';
        if (isset($_POST['bsk_pdfm_pub_upload_submit'])
            && isset($_FILES['bsk_pdfm_pub_upload_file'])
            && strlen($_FILES['bsk_pdfm_pub_upload_file']['name']) > 0) {
    
            if (!isset($_POST['bsk_pdfm_pub_upload_nonce'])
                || !wp_verify_nonce($_POST['bsk_pdfm_pub_upload_nonce'], 'bsk_pdfm_pub_upload')) {
    
                $message_class = 'bsk-pdfm-pub-upload-error';
                $message = 'Invalid security token. Please refresh the page and try again.';
    
            } elseif (!$this->_pub_allow_for_guests
                      && !($this->_pub_allow_for_subscribers && $is_logged_in)) {
    
                $message_class = 'bsk-pdfm-pub-upload-error';
                $message = 'You do not have permission to upload files.';
    
            } else {
    
                $categories = $this->_default_categories;
                if (isset($atts['category_id']) && $atts['category_id']) {
                    $temp_categories = explode(',', $atts['category_id']);
                    if (is_array($temp_categories) && count($temp_categories) > 0) {
                        foreach ($temp_categories as $key => $temp_category) {
                            if (intval($temp_category) < 1) {
                                unset($temp_categories[$key]);
                                continue;
                            }
                            $temp_categories[$key] = intval($temp_category);
                        }
                        if (count($temp_categories) > 0) {
                            $categories = $temp_categories;
                        }
                    }
                }
    
                $upload_result = $this->bsk_pdf_manager_pdf_upload_file(
                    $_FILES['bsk_pdfm_pub_upload_file'], $categories
                );
                if (!$upload_result['success']) {
                    $message_class = 'bsk-pdfm-pub-upload-error';
                    $message = $upload_result['message'];
                } else {
                    $message = 'The file has been successfully uploaded.';
                    $message_class = 'bsk-pdfm-pub-upload-success';
                }
            }
        }

        $supported_extension_and_mime_type = BSKPDFM_Common_Backend::get_supported_extension_with_mime_type();
        $accept_extensions = array();
        if (is_array($supported_extension_and_mime_type) && count($supported_extension_and_mime_type) > 0) {
            foreach ($supported_extension_and_mime_type as $ext => $mime_types) {
                $ext = strtolower(trim($ext));

                if ($ext === '' || $ext === 'svg') {
                    continue;
                }

                if (is_array($mime_types) && in_array('image/svg+xml', $mime_types, true)) {
                    continue;
                }

                $accept_extensions[] = '.' . $ext;
            }
        }
        $accept_attr = '';
        if (count($accept_extensions) > 0) {
            $accept_attr = implode(',', array_unique($accept_extensions));
        }
        ?>
        <div class="bsk-pdfm-pub-upload-container">
            <?php if ($message) { ?>
            <p class="<?php echo esc_attr($message_class); ?>"><?php echo esc_html($message); ?></p>
            <?php } ?>
            <form id="bsk_pdfm_pub_upload_form_ID" method="post" enctype="multipart/form-data" action="">
                <?php wp_nonce_field('bsk_pdfm_pub_upload', 'bsk_pdfm_pub_upload_nonce'); ?>
                <p>
                    <input type="file" name="bsk_pdfm_pub_upload_file" id="bsk_pdfm_pub_upload_file_ID" required <?php if ($accept_attr) { ?>accept="<?php echo esc_attr($accept_attr); ?>"<?php } ?> />
                </p>
                <p>
                    <input type="submit" name="bsk_pdfm_pub_upload_submit" value="<?php echo esc_attr($atts['submit_text']); ?>" />
                </p>
            </form>
        </div>
        <?php
    
        return ob_get_clean();
    }

}
