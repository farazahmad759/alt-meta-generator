<?php

/**
 * Database handler for Alt Meta Generator
 *
 * @package AltMetaGenerator
 * @author Faraz Ahmad
 * @version 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Database handler for Alt Meta Generator
 */
class AMG_Database
{

    private $wpdb;
    private $table_name;

    public function __construct()
    {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_name = $wpdb->prefix . 'amg_image_meta_history';
    }

    public function create_tables()
    {
        $charset_collate = $this->wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            image_id bigint(20) NOT NULL,
            ai_service varchar(50) NOT NULL,
            generated_alt_tag text,
            generated_name text,
            generated_description text,
            original_alt_tag text,
            original_name text,
            original_description text,
            prompt_used text,
            generation_date datetime DEFAULT CURRENT_TIMESTAMP,
            status varchar(20) DEFAULT 'success',
            error_message text,
            PRIMARY KEY (id),
            KEY image_id (image_id),
            KEY ai_service (ai_service),
            KEY generation_date (generation_date)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function save_generation_history($data)
    {
        $defaults = array(
            'image_id' => 0,
            'ai_service' => '',
            'generated_alt_tag' => '',
            'generated_name' => '',
            'generated_description' => '',
            'original_alt_tag' => '',
            'original_name' => '',
            'original_description' => '',
            'prompt_used' => '',
            'status' => 'success',
            'error_message' => ''
        );

        $data = wp_parse_args($data, $defaults);

        $result = $this->wpdb->insert(
            $this->table_name,
            array(
                'image_id' => $data['image_id'],
                'ai_service' => $data['ai_service'],
                'generated_alt_tag' => $data['generated_alt_tag'],
                'generated_name' => $data['generated_name'],
                'generated_description' => $data['generated_description'],
                'original_alt_tag' => $data['original_alt_tag'],
                'original_name' => $data['original_name'],
                'original_description' => $data['original_description'],
                'prompt_used' => $data['prompt_used'],
                'status' => $data['status'],
                'error_message' => $data['error_message']
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        return $result ? $this->wpdb->insert_id : false;
    }

    public function get_generation_history($image_id)
    {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE image_id = %d ORDER BY generation_date DESC",
                $image_id
            )
        );
    }

    public function get_latest_generation($image_id)
    {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE image_id = %d AND status = 'success' ORDER BY generation_date DESC LIMIT 1",
                $image_id
            )
        );
    }

    public function has_generated_meta($image_id, $meta_type = 'alt_tag')
    {
        $column = 'generated_' . $meta_type;

        $result = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} WHERE image_id = %d AND {$column} IS NOT NULL AND {$column} != '' AND status = 'success'",
                $image_id
            )
        );

        return $result > 0;
    }

    public function get_statistics()
    {
        $stats = array();

        // Total images processed
        $stats['total_processed'] = $this->wpdb->get_var(
            "SELECT COUNT(DISTINCT image_id) FROM {$this->table_name} WHERE status = 'success'"
        );

        // Total generations
        $stats['total_generations'] = $this->wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'success'"
        );

        // Service usage
        $stats['service_usage'] = $this->wpdb->get_results(
            "SELECT ai_service, COUNT(*) as count FROM {$this->table_name} WHERE status = 'success' GROUP BY ai_service"
        );

        // Recent activity
        $stats['recent_activity'] = $this->wpdb->get_results(
            "SELECT * FROM {$this->table_name} ORDER BY generation_date DESC LIMIT 10"
        );

        return $stats;
    }

    public function delete_history($image_id)
    {
        return $this->wpdb->delete(
            $this->table_name,
            array('image_id' => $image_id),
            array('%d')
        );
    }

    public function cleanup_old_records($days = 30)
    {
        $date = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        return $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$this->table_name} WHERE generation_date < %s",
                $date
            )
        );
    }
}
