<?php

class RPD_Custom_Code_Importer_Exporter {

    private $post_type = 'rpd_custom_code';

    /**
     * Export all posts of the custom post type and their metadata.
     *
     * @return string JSON encoded data
     */
    public function export_to_json() {
        $args = [
            'post_type'      => $this->post_type,
            'posts_per_page' => -1,
            'post_status'    => 'any',
        ];

        $posts = get_posts($args);
        $export_data = [];

        foreach ($posts as $post) {
            $meta = get_post_meta($post->ID);
            $export_data[] = [
                'post' => [
                    'post_title'   => $post->post_title,
                    'post_content' => $post->post_content,
                    'post_excerpt' => $post->post_excerpt,
                    'post_status'  => $post->post_status,
                    'post_name'    => $post->post_name,
                    'post_type'    => $this->post_type,
                    'menu_order'   => $post->menu_order,
                    'post_parent'  => $post->post_parent,
                ],
                'meta' => $meta,
            ];
        }

        return json_encode($export_data, JSON_PRETTY_PRINT);
    }

    /**
     * Import posts and metadata from JSON string.
     *
     * @param string $json JSON data
     * @return array Array of inserted post IDs or WP_Error
     */
    public function import_from_json($json) {
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('json_error', 'Invalid JSON data.');
        }

        $inserted_ids = [];

        foreach ($data as $entry) {
            $post_data = $entry['post'];
            $meta_data = $entry['meta'];

            $post_id = wp_insert_post($post_data);

            if (is_wp_error($post_id)) {
                return $post_id;
            }

            foreach ($meta_data as $key => $values) {
                foreach ($values as $value) {
                    add_post_meta($post_id, $key, maybe_unserialize($value));
                }
            }

            $inserted_ids[] = $post_id;
        }

        return $inserted_ids;
    }




	public function my_fb_log($msg) {

		$upload_dir = wp_upload_dir();
		$outFile = $upload_dir['basedir'];
		if ( is_local() ) {
			$outFile .= '\\';
		} else {
			$outFile .= '/';
		}
		$outFile .= basename(__DIR__).'.txt';
		
		date_default_timezone_set(get_option('timezone_string'));

		// Now write out to the file
		$log_handle = fopen($outFile, "a");
		if ($log_handle !== false) {
			fwrite($log_handle, date("Y-m-d H:i:s").": ".$msg."\r\n");
			fclose($log_handle);
		}
	}	




    /**
     * Download exported data as JSON file.
     */
    public function download_json_export() {
        // Clean all output buffers - so you don't have page HTML included before the JSON
        while (ob_get_level()) {
            ob_end_clean();
        }

        $json_data = $this->export_to_json();

        // Set HTTP Headers for Download
        $filename = $this->post_type.'.json';
        header('Content-Type: application/json');
        header("Content-Type: application/force-download");
        header("Content-Type: application/download");
        header("Content-disposition: " . $filename . ".json");
        header("Content-disposition: filename=" . $filename . ".json");

        // Output the JSON data
        echo $json_data;

        // Exit the script
        exit();
    }
}
