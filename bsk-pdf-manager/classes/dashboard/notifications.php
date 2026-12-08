<?php

if ( !defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}

class BSKPDFM_Dashboard_Notifications extends WP_List_Table {
    
    function __construct() {
        global $wpdb;
		
        //Set parent defaults
        parent::__construct( array( 
            'singular' => 'bsk-pdf-manager-notifications',  //singular name of the listed records
            'plural'   => 'bsk-pdf-manager-notifications', //plural name of the listed records
            'ajax'     => false                          //does this table support ajax?
        ) );
    }

    

    function get_columns() {
    
        $columns = array( 
			'id'			=> __( 'ID', 'bskpdfmanager' ), 
            'status'     	=> __( 'Status', 'bskpdfmanager' ), 
            'name'     	    => __( 'Name', 'bskpdfmanager' ), 
			'trigger_by'    => __( 'Trigger by', 'bskpdfmanager' ), 
            'send_to'       => __( 'Send to', 'bskpdfmanager' ), 
            'subject'       => __( 'Subject', 'bskpdfmanager' ), 
        );
        
        return $columns;
    }

    function get_column_info() {
		
		$columns = array( 
                            'id'			=> __( 'ID', 'bskpdfmanager' ), 
                            'status'     	=> __( 'Status', 'bskpdfmanager' ), 
                            'name'     	    => __( 'Name', 'bskpdfmanager' ), 
                            'trigger_by' => __( 'Trigger by', 'bskpdfmanager' ), 
                            'send_to'       => __( 'Send to', 'bskpdfmanager' ), 
                            'subject'       => __( 'Subject', 'bskpdfmanager' ), 
                        );
		
		$hidden = array();
		$sortable = array();

		$_column_headers = array( $columns, $hidden, $sortable, array() );

		return $_column_headers;
	}

    function column_default( $item, $column_name ) {
        switch( $column_name ) {
			case 'id':
				echo $item['id_link'];
			break;
            case 'status':
                $status_text = 'Active';
                $status_class = ' is-checked';
                if ( ! $item['status'] ) {
                    $status_text = 'Inactive';
                    $status_class = '';
                }
                ?>
                <div class="bsk-pdfm-status-container">
                    <div class="bsk-pdfm-status-switch-container">
                        <div class="bsk-pdfm-status-switch<?php echo $status_class; ?>" data-notification_id="<?php echo $item['id']; ?>">
                            <input type="checkbox" name="" class="bsk-pdfm-status-switch-input" /><!---->
                            <span class="bsk-pdfm-status-switch-core" style="width: 40px;"></span><!---->
                        </div>
                        <span class="bsk-pdfm-status-text">
                            <span><?php echo $status_text; ?></span>
                        </span>
                    </div>
                    <div class="bsk-pdfm-status-change-ajax-loader" style="display: none;"><img src="<?php echo BSKPDFManager::$_ajax_loader_img_url; ?>" /></div>
                    <div class="bsk-pdfm-status-error bsk-pdfm-error" style="display: inline-block;"></div>
                </div>
                <?php
            break;
			case 'name':
				echo $item['name'];
			break;
            case 'subject':
				echo $item['subject'];
			break;
			case 'trigger_by':
                echo $item['trigger_by_str'];
            break;
            case 'send_to':
                echo $item['send_to'];
            break;
        }
    }

    protected function _column_name( $item, $classes, $data, $primary ) {

        $confirm_msg = 'Are you sure to delete?<a class="bsk-pdfm-notification-delete-cfm-yes-anchor" style="margin-left: 10px;" data-notification_id="' . $item['id'] . '">' . __( 'Yes', 'bskpdfmanager' ) . '</a>' . 
                       '<a class="bsk-pdfm-notification-delete-cfm-no-anchor" style="margin-left: 10px;">' . __( 'No', 'bskpdfmanager' ) . '</a>' . 
                       '<span class="bsk-pdfm-notification-delete-ajax-loader" style="display: none; margin-left: 10px;"><img src="' . BSKPDFManager::$_ajax_loader_img_url . '" /></span>';
        
        $send_confirm_msg = '<a class="bsk-pdfm-notification-send-cfm-no-anchor">This feature only available in Pro version with a <span style="font-weight: bold;">CREATOR</span>( or above ) license.</a>';
        $test_input = '<a class="bsk-pdfm-notification-test-cancel-anchor" style="color: #FE5B00;">This feature only available in Pro version with a <span style="font-weight: bold;">CREATOR</span>( or above ) license.</a>';

        echo '<td class="' . $classes . ' notification-name" ', $data, '>';
		echo $item['name'];
		echo $this->handle_row_actions( $item, 'name', 'name' );
        echo '<p class="bsk-pdfm-notification-delete-confirm" style="display: none; margin-top: 10px;">' . $confirm_msg . '</p>';
        echo '<p class="bsk-pdfm-notification-send-confirm" style="display: none; margin-top: 10px;">' . $send_confirm_msg . '</p>';
        echo '<p class="bsk-pdfm-notification-test-email" style="display: none; margin-top: 10px;">' . $test_input . '</p>';
        echo '<p class="bsk-pdfm-notification-send-msg" style="display: none; margin-top: 10px;">' . __( 'The notificaiton has been sent out.', 'bskpdfmanager' ) . '</p>';
        echo '<p class="bsk-pdfm-error" style="display: none;"></p>';
		echo '</td>';

	}

    protected function handle_row_actions( $item, $column_name, $primary ) {
		if ( $primary !== $column_name ) {
			return '';
		}
        
        $title = $item['row_title'];
        
        $pdfs_page_url = admin_url( 'admin.php?page='.BSKPDFM_Dashboard::$_bsk_pdfm_pro_pages['base']  );
        if( isset( $_REQUEST['pdf_status'] ) && sanitize_text_field( $_REQUEST['pdf_status'] ) ){
            $pdfs_page_url = add_query_arg( 'pdf_status', sanitize_text_field( $_REQUEST['pdf_status'] ), $pdfs_page_url );
        }
        
        $edit_url = admin_url( 'admin.php?page='.BSKPDFM_Dashboard::$_bsk_pdfm_pro_pages['notification'].'&view=edit&notificationid='.$item['id'] );        
        //$delete_url = admin_url( 'admin.php?page='.BSKPDFM_Dashboard::$_bsk_pdfm_pro_pages['notification'].'&action=delete&notificationid='.$item['id'] ); 
        
        $action_edit = sprintf(
                            '<a href="%s" aria-label="%s">%s</a>',
                            $edit_url,
                            /* translators: %s: Post title. */
                            esc_attr( sprintf( __( 'Edit &#8220;%s&#8221;' ), $title ) ),
                            __( 'Edit' )
                        );
        $action_delete = sprintf(
                            '<a href="javascript:void(0);" class="bsk-pdfm-notification-delete" aria-label="%s" data-notification_id="'.$item['id'].'">%s</a>',
                            esc_attr( sprintf( __( 'Delete &#8220;%s&#8221;' ), $title ) ),
                            __( 'Delete' )
                          );
       
        $action_send = sprintf(
                            '<a href="javascript:void(0);" class="bsk-pdfm-notification-send" aria-label="%s" data-notification_id="'.$item['id'].'">%s</a>',
                            esc_attr( sprintf( __( 'Send &#8220;%s&#8221;' ), $title ) ),
                            __( 'Send' )
                            );

        $action_test = sprintf(
                            '<a href="javascript:void(0);" class="bsk-pdfm-notification-test" aria-label="%s" data-notification_id="'.$item['id'].'">%s</a>',
                            esc_attr( sprintf( __( 'Test &#8220;%s&#8221;' ), $title ) ),
                            __( 'Test' )
                            );
            
        $actions = array();
        
        $actions['edit'] = $action_edit;
        $actions['delete'] = $action_delete;
        if ( $item['trigger_by'] == 'MANUALLY' && $item['status'] ) {
            $actions['send'] = $action_send;
        }
        $actions['test'] = $action_test;

		return $this->row_actions( $actions );
	}
    
    function get_data() {
		return NULL;
    }

    function prepare_items() {

        $data = array();
        $data = $this->get_data();
        $total_items = 0;
        if( $data && is_array( $data ) ){
            $total_items = count( $data );
        }
        $this->items = $data;
        $this->set_pagination_args( array( 
            'total_items' => $total_items,                  // We have to calculate the total number of items
            'per_page'    => $total_items,                     // We have to determine how many items to show on a page
            'total_pages' => 1 // We have to calculate the total number of pages
        ) );
    }
	
}